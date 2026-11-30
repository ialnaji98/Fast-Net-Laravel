<?php

namespace App\Http\Controllers\Api;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;

class SmsController extends BaseApiController
{
    // ── Config ──────────────────────────────────────────────────────────────

    private function cfg(): array
    {
        return DB::table('settings')
            ->whereIn('key', ['sms_username', 'sms_password', 'sms_sender'])
            ->pluck('value', 'key')
            ->toArray();
    }

    // ── Send SMS via HotSMS API ──────────────────────────────────────────────

    private function callApi(string $sender, array $phones, string $message): array
    {
        $cfg = $this->cfg();

        if (empty($cfg['sms_username']) || empty($cfg['sms_password'])) {
            return ['ok' => false, 'error' => 'بيانات API غير مضبوطة — اذهب إلى الإعدادات وأدخل اسم المستخدم وكلمة المرور.'];
        }

        $useSender = $sender ?: ($cfg['sms_sender'] ?? '');

        try {
            $res = Http::timeout(30)->asForm()->post('https://www.hotsms.ps/api/sendsms/', [
                'username' => $cfg['sms_username'],
                'password' => $cfg['sms_password'],
                'sender'   => $useSender,
                'mobile'   => implode(',', $phones),
                'message'  => $message,
                'type'     => 'unicode',
            ]);

            $body = $res->body();
            $ok   = $res->successful();

            return ['ok' => $ok, 'raw' => $body];
        } catch (\Throwable $e) {
            return ['ok' => false, 'error' => $e->getMessage()];
        }
    }

    // ── Resolve recipients by app group ─────────────────────────────────────

    private function groupPhones(string $group): array
    {
        $today = date('Y-m-d');

        switch ($group) {
            case 'bb_expired':
                return DB::table('bb_subscribers')
                    ->where('active', true)->where('expires_on', '<', $today)
                    ->whereNotNull('phone')->where('phone', '!=', '')
                    ->pluck('phone')->filter()->unique()->values()->all();

            case 'bb_expiring':
                return DB::table('bb_subscribers')
                    ->where('active', true)
                    ->whereBetween('expires_on', [$today, date('Y-m-d', strtotime('+3 days'))])
                    ->whereNotNull('phone')->where('phone', '!=', '')
                    ->pluck('phone')->filter()->unique()->values()->all();

            case 'bb_all':
                return DB::table('bb_subscribers')
                    ->where('active', true)
                    ->whereNotNull('phone')->where('phone', '!=', '')
                    ->pluck('phone')->filter()->unique()->values()->all();

            case 'sub_expired':
                return DB::table('subscribers')
                    ->where('active', true)->where('end_date', '<', $today)
                    ->whereNotNull('phone')->where('phone', '!=', '')
                    ->pluck('phone')->filter()->unique()->values()->all();

            case 'sub_expiring':
                return DB::table('subscribers')
                    ->where('active', true)
                    ->whereBetween('end_date', [$today, date('Y-m-d', strtotime('+3 days'))])
                    ->whereNotNull('phone')->where('phone', '!=', '')
                    ->pluck('phone')->filter()->unique()->values()->all();

            case 'sub_all':
                return DB::table('subscribers')
                    ->where('active', true)
                    ->whereNotNull('phone')->where('phone', '!=', '')
                    ->pluck('phone')->filter()->unique()->values()->all();

            default:
                return [];
        }
    }

    // ── Detect encoding ──────────────────────────────────────────────────────

    private function encoding(string $msg): array
    {
        $gsm = '@£$¥èéùìòÇ' . "\nØø\rÅå" . 'Δ_ΦΓΛΩΠΨΣΘΞ' . 'ÆæßÉ !"#¤%&\'()*+,-./0123456789:;<=>?¡' .
               'ABCDEFGHIJKLMNOPQRSTUVWXYZÄÖÑÜabcdefghijklmnopqrstuvwxyzäöñüà§¿';

        $isUnicode = false;
        $len = mb_strlen($msg);
        for ($i = 0; $i < $len; $i++) {
            if (mb_strpos($gsm, mb_substr($msg, $i, 1)) === false) {
                $isUnicode = true;
                break;
            }
        }

        $single = $isUnicode ? 70 : 160;
        $multi  = $isUnicode ? 67 : 153;
        $parts  = $len === 0 ? 1 : ($len <= $single ? 1 : (int)ceil($len / $multi));

        return ['unicode' => $isUnicode, 'parts' => $parts];
    }

    // ── POST /api/sms/send ───────────────────────────────────────────────────

    public function send(Request $request)
    {
        $this->requireAdmin();

        $mode    = $request->input('mode', 'manual'); // manual | group
        $sender  = $this->str($request->input('sender', ''), 30);
        $message = $this->str($request->input('message', ''), 1600);

        if (!$message) {
            return response()->json(['error' => 'نص الرسالة مطلوب.'], 422);
        }

        // Resolve phones
        if ($mode === 'group') {
            $group  = $request->input('group', '');
            $phones = $this->groupPhones($group);
            $groupName = $group;

            // Apply exclusions
            $rawExclude = $request->input('exclude', '');
            if ($rawExclude) {
                $excluded = array_filter(
                    preg_split('/[\n,;\s]+/', $rawExclude),
                    fn($p) => preg_match('/^\d{7,15}$/', trim($p))
                );
                $excluded = array_map('trim', $excluded);
                $phones = array_values(array_diff($phones, $excluded));
            }
        } else {
            $raw    = $request->input('phones', '');
            $phones = array_values(array_unique(array_filter(
                preg_split('/[\n,;\s]+/', $raw),
                fn($p) => preg_match('/^\d{7,15}$/', trim($p))
            )));
            $groupName = null;
        }

        if (empty($phones)) {
            return response()->json(['error' => 'لا توجد أرقام صالحة للإرسال.'], 422);
        }

        $enc    = $this->encoding($message);
        $result = $this->callApi($sender, $phones, $message);
        $status = $result['ok'] ? 'sent' : 'failed';

        // Log
        DB::table('sms_logs')->insert([
            'user_id'          => auth()->id(),
            'sender'           => $sender,
            'group_name'       => $groupName,
            'recipients_count' => count($phones),
            'message'          => $message,
            'encoding'         => $enc['unicode'] ? 'unicode' : 'gsm',
            'sms_parts'        => $enc['parts'],
            'status'           => $status,
            'api_response'     => mb_substr($result['raw'] ?? $result['error'] ?? '', 0, 400),
            'created_at'       => time(),
        ]);

        if (!$result['ok']) {
            return response()->json(['error' => $result['error'] ?? 'فشل الإرسال.', 'raw' => $result['raw'] ?? ''], 500);
        }

        return response()->json([
            'ok'    => true,
            'sent'  => count($phones),
            'parts' => $enc['parts'],
            'raw'   => $result['raw'] ?? '',
        ]);
    }

    // ── GET /api/sms/balance ─────────────────────────────────────────────────

    public function balance()
    {
        $this->requireAdmin();
        $cfg = $this->cfg();

        if (empty($cfg['sms_username']) || empty($cfg['sms_password'])) {
            return response()->json(['balance' => null, 'error' => 'غير مضبوط']);
        }

        try {
            $res  = Http::timeout(10)->get('https://www.hotsms.ps/api/balance/', [
                'username' => $cfg['sms_username'],
                'password' => $cfg['sms_password'],
            ]);
            $body = $res->body();
            // Response is typically a plain number (balance) or JSON
            $balance = is_numeric(trim($body)) ? (int)trim($body) : null;
            return response()->json(['balance' => $balance, 'raw' => $body]);
        } catch (\Throwable $e) {
            return response()->json(['balance' => null, 'error' => $e->getMessage()]);
        }
    }

    // ── GET /api/sms/history ─────────────────────────────────────────────────

    public function history(Request $request)
    {
        $this->requireAdmin();

        $rows = DB::table('sms_logs')
            ->orderByDesc('created_at')
            ->limit(100)
            ->get()
            ->map(fn($r) => (array)$r);

        return response()->json(['rows' => $rows]);
    }

    // ── GET /api/sms/group-count ─────────────────────────────────────────────

    public function groupCount(Request $request)
    {
        $this->requireAdmin();
        $group  = $request->query('group', '');
        $phones = $this->groupPhones($group);
        return response()->json(['count' => count($phones)]);
    }

    // ── POST /api/sms/parse-variable ────────────────────────────────────────

    public function parseVariable(Request $request)
    {
        $this->requireAdmin();

        if (!$request->hasFile('file')) {
            return response()->json(['error' => 'لا يوجد ملف.'], 422);
        }

        try {
            $spreadsheet = \PhpOffice\PhpSpreadsheet\IOFactory::load($request->file('file')->getPathname());
        } catch (\Throwable $e) {
            return response()->json(['error' => 'تعذر قراءة الملف: ' . $e->getMessage()], 422);
        }

        $rows = $spreadsheet->getActiveSheet()->toArray(null, true, true, true);
        if (empty($rows)) {
            return response()->json(['error' => 'الملف فارغ.'], 422);
        }

        $firstKey  = array_key_first($rows);
        $firstRow  = $rows[$firstKey];
        $columns   = [];
        foreach ($firstRow as $letter => $val) {
            if ($val !== null && trim((string)$val) !== '') {
                $columns[] = ['letter' => $letter, 'header' => trim((string)$val)];
            }
        }

        if (empty($columns)) {
            return response()->json(['error' => 'الصف الأول فارغ — يجب أن يحتوي على عناوين الأعمدة.'], 422);
        }

        // Up to 200 preview rows (data rows after header)
        $preview  = [];
        $allKeys  = array_keys($rows);
        $dataKeys = array_slice($allKeys, 1, 200);
        foreach ($dataKeys as $k) {
            $entry = [];
            foreach ($columns as $col) {
                $entry[$col['letter']] = trim((string)($rows[$k][$col['letter']] ?? ''));
            }
            $preview[] = $entry;
        }

        $totalRows = max(0, count($rows) - 1); // exclude header
        return response()->json(['columns' => $columns, 'preview' => $preview, 'total_rows' => $totalRows]);
    }

    // ── POST /api/sms/send-variable ──────────────────────────────────────────

    public function sendVariable(Request $request)
    {
        $this->requireAdmin();

        if (!$request->hasFile('file')) {
            return response()->json(['error' => 'لا يوجد ملف.'], 422);
        }

        $phoneCol = strtoupper(trim($request->input('phone_col', 'A')));
        $sender   = $this->str($request->input('sender', ''), 30);
        $message  = $this->str($request->input('message', ''), 1600);

        if (!$message) {
            return response()->json(['error' => 'نص الرسالة مطلوب.'], 422);
        }

        try {
            $spreadsheet = \PhpOffice\PhpSpreadsheet\IOFactory::load($request->file('file')->getPathname());
        } catch (\Throwable $e) {
            return response()->json(['error' => 'تعذر قراءة الملف.'], 422);
        }

        $rows    = $spreadsheet->getActiveSheet()->toArray(null, true, true, true);
        $allKeys = array_keys($rows);

        if (count($allKeys) < 2) {
            return response()->json(['error' => 'الملف لا يحتوي على بيانات.'], 422);
        }

        $sent   = 0;
        $failed = 0;
        $errors = [];

        foreach (array_slice($allKeys, 1) as $k) {
            $row   = $rows[$k];
            $phone = preg_replace('/\D/', '', trim((string)($row[$phoneCol] ?? '')));

            if (!preg_match('/^\d{7,15}$/', $phone)) {
                $failed++;
                continue;
            }

            // Substitute {A}, {B}, … with column values
            $text = $message;
            foreach ($row as $letter => $val) {
                $text = str_replace('{' . $letter . '}', trim((string)$val), $text);
            }

            $result = $this->callApi($sender, [$phone], $text);
            if ($result['ok']) {
                $sent++;
            } else {
                $failed++;
                if (count($errors) < 10) {
                    $errors[] = $phone . ': ' . ($result['error'] ?? $result['raw'] ?? '');
                }
            }
        }

        $enc    = $this->encoding($message);
        $status = $sent === 0 ? 'failed' : 'sent';

        DB::table('sms_logs')->insert([
            'user_id'          => auth()->id(),
            'sender'           => $sender,
            'group_name'       => 'variable_excel',
            'recipients_count' => $sent,
            'message'          => $message,
            'encoding'         => $enc['unicode'] ? 'unicode' : 'gsm',
            'sms_parts'        => $enc['parts'],
            'status'           => $status,
            'api_response'     => mb_substr(implode('; ', $errors), 0, 400),
            'created_at'       => time(),
        ]);

        return response()->json(['ok' => $sent > 0, 'sent' => $sent, 'failed' => $failed, 'errors' => $errors]);
    }

    // ── POST /api/sms/schedule ───────────────────────────────────────────────

    public function schedule(Request $request)
    {
        $this->requireAdmin();

        $type        = $request->input('type', 'manual'); // manual|group|variable
        $sender      = $this->str($request->input('sender', ''), 30);
        $message     = $this->str($request->input('message', ''), 1600);
        $scheduledAt = (int)$request->input('scheduled_at'); // unix timestamp

        if (!$message) {
            return response()->json(['error' => 'نص الرسالة مطلوب.'], 422);
        }
        if ($scheduledAt <= time()) {
            return response()->json(['error' => 'وقت الجدولة يجب أن يكون في المستقبل.'], 422);
        }

        if ($type === 'variable') {
            $payload = [
                'phone_col' => strtoupper(trim($request->input('phone_col', 'A'))),
                'rows'      => $request->input('rows', []),
            ];
            if (empty($payload['rows'])) {
                return response()->json(['error' => 'لا توجد بيانات للجدولة.'], 422);
            }
        } elseif ($type === 'group') {
            $group = $request->input('group', '');
            if (!$group) {
                return response()->json(['error' => 'المجموعة مطلوبة.'], 422);
            }
            $payload = ['group' => $group, 'exclude' => $request->input('exclude', [])];
        } else {
            $raw    = $request->input('phones', '');
            $phones = array_values(array_unique(array_filter(
                preg_split('/[\n,;\s]+/', $raw),
                fn($p) => preg_match('/^\d{7,15}$/', trim($p))
            )));
            if (empty($phones)) {
                return response()->json(['error' => 'لا توجد أرقام صالحة للجدولة.'], 422);
            }
            $payload = ['phones' => $phones];
        }

        $id = DB::table('sms_scheduled')->insertGetId([
            'user_id'      => auth()->id(),
            'type'         => $type,
            'sender'       => $sender,
            'message'      => $message,
            'payload'      => json_encode($payload, JSON_UNESCAPED_UNICODE),
            'scheduled_at' => $scheduledAt,
            'status'       => 'pending',
            'created_at'   => time(),
        ]);

        return response()->json(['ok' => true, 'id' => $id]);
    }

    // ── GET /api/sms/scheduled ───────────────────────────────────────────────

    public function scheduledList()
    {
        $this->requireAdmin();

        $rows = DB::table('sms_scheduled')
            ->orderByDesc('scheduled_at')
            ->limit(50)
            ->get()
            ->map(fn($r) => [
                'id'           => $r->id,
                'type'         => $r->type,
                'sender'       => $r->sender,
                'message'      => mb_substr($r->message, 0, 80),
                'scheduled_at' => $r->scheduled_at,
                'status'       => $r->status,
                'result'       => $r->result,
                'sent_at'      => $r->sent_at,
                'created_at'   => $r->created_at,
            ]);

        return response()->json(['rows' => $rows]);
    }

    // ── DELETE /api/sms/scheduled/{id} ───────────────────────────────────────

    public function cancelScheduled(int $id)
    {
        $this->requireAdmin();

        $row = DB::table('sms_scheduled')->where('id', $id)->first();
        if (!$row) {
            return response()->json(['error' => 'السجل غير موجود.'], 404);
        }
        if ($row->status !== 'pending') {
            return response()->json(['error' => 'لا يمكن إلغاء هذا السجل.'], 422);
        }

        DB::table('sms_scheduled')->where('id', $id)->update(['status' => 'cancelled']);
        return response()->json(['ok' => true]);
    }

    // ── GET /api/sms/group-members ───────────────────────────────────────────

    public function groupMembers(Request $request)
    {
        $this->requireAdmin();
        $group = $request->query('group', '');
        $today = date('Y-m-d');

        switch ($group) {
            case 'bb_expired':
                $rows = DB::table('bb_subscribers')
                    ->where('active', true)->where('expires_on', '<', $today)
                    ->whereNotNull('phone')->where('phone', '!=', '')
                    ->select('id', 'name', 'phone', 'expires_on as extra')
                    ->orderBy('name')->get();
                break;
            case 'bb_expiring':
                $rows = DB::table('bb_subscribers')
                    ->where('active', true)
                    ->whereBetween('expires_on', [$today, date('Y-m-d', strtotime('+3 days'))])
                    ->whereNotNull('phone')->where('phone', '!=', '')
                    ->select('id', 'name', 'phone', 'expires_on as extra')
                    ->orderBy('name')->get();
                break;
            case 'bb_all':
                $rows = DB::table('bb_subscribers')
                    ->where('active', true)
                    ->whereNotNull('phone')->where('phone', '!=', '')
                    ->select('id', 'name', 'phone', 'expires_on as extra')
                    ->orderBy('name')->get();
                break;
            case 'sub_expired':
                $rows = DB::table('subscribers')
                    ->where('active', true)->where('end_date', '<', $today)
                    ->whereNotNull('phone')->where('phone', '!=', '')
                    ->select('id', 'name', 'phone', 'end_date as extra')
                    ->orderBy('name')->get();
                break;
            case 'sub_expiring':
                $rows = DB::table('subscribers')
                    ->where('active', true)
                    ->whereBetween('end_date', [$today, date('Y-m-d', strtotime('+3 days'))])
                    ->whereNotNull('phone')->where('phone', '!=', '')
                    ->select('id', 'name', 'phone', 'end_date as extra')
                    ->orderBy('name')->get();
                break;
            case 'sub_all':
                $rows = DB::table('subscribers')
                    ->where('active', true)
                    ->whereNotNull('phone')->where('phone', '!=', '')
                    ->select('id', 'name', 'phone', 'end_date as extra')
                    ->orderBy('name')->get();
                break;
            default:
                $rows = collect();
        }

        return response()->json([
            'members' => $rows->map(fn($r) => (array)$r)->values(),
        ]);
    }
}
