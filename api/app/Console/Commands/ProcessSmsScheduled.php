<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;

class ProcessSmsScheduled extends Command
{
    protected $signature   = 'sms:send-scheduled';
    protected $description = 'Send pending scheduled SMS messages';

    public function handle(): void
    {
        $now  = time();
        $rows = DB::table('sms_scheduled')
            ->where('status', 'pending')
            ->where('scheduled_at', '<=', $now)
            ->get();

        foreach ($rows as $row) {
            DB::table('sms_scheduled')->where('id', $row->id)->update(['status' => 'processing']);

            try {
                $cfg = DB::table('settings')
                    ->whereIn('key', ['sms_username', 'sms_password', 'sms_sender'])
                    ->pluck('value', 'key')
                    ->toArray();

                $sender  = $row->sender ?: ($cfg['sms_sender'] ?? '');
                $payload = json_decode($row->payload, true);
                $sent    = 0;
                $failed  = 0;
                $errors  = [];

                if ($row->type === 'variable') {
                    $phoneCol = $payload['phone_col'];
                    foreach ($payload['rows'] as $dataRow) {
                        $phone = preg_replace('/\D/', '', $dataRow[$phoneCol] ?? '');
                        if (!preg_match('/^\d{7,15}$/', $phone)) { $failed++; continue; }

                        $text = $row->message;
                        foreach ($dataRow as $letter => $val) {
                            $text = str_replace('{' . $letter . '}', $val, $text);
                        }

                        $res = $this->callApi($cfg, $sender, [$phone], $text);
                        $res['ok'] ? $sent++ : ($errors[] = $phone);
                        if (!$res['ok']) $failed++;
                    }
                } elseif ($row->type === 'group') {
                    $phones = $this->resolveGroup($payload['group'] ?? '');
                    if ($payload['exclude'] ?? []) {
                        $phones = array_values(array_diff($phones, $payload['exclude']));
                    }
                    if ($phones) {
                        $res = $this->callApi($cfg, $sender, $phones, $row->message);
                        $res['ok'] ? ($sent = count($phones)) : ($failed = count($phones));
                    }
                } else {
                    $phones = $payload['phones'] ?? [];
                    if ($phones) {
                        $res = $this->callApi($cfg, $sender, $phones, $row->message);
                        $res['ok'] ? ($sent = count($phones)) : ($failed = count($phones));
                    }
                }

                $status = $sent > 0 ? 'sent' : 'failed';
                $result = json_encode(['sent' => $sent, 'failed' => $failed], JSON_UNESCAPED_UNICODE);

                DB::table('sms_scheduled')->where('id', $row->id)->update([
                    'status'  => $status,
                    'result'  => $result,
                    'sent_at' => time(),
                ]);

                DB::table('sms_logs')->insert([
                    'user_id'          => $row->user_id,
                    'sender'           => $row->sender,
                    'group_name'       => $row->type === 'variable' ? 'variable_excel' : ($payload['group'] ?? null),
                    'recipients_count' => $sent,
                    'message'          => $row->message,
                    'encoding'         => 'unicode',
                    'sms_parts'        => 1,
                    'status'           => $status,
                    'api_response'     => mb_substr($result, 0, 400),
                    'created_at'       => time(),
                ]);

                $this->info("Sent ID={$row->id}: {$sent} ok, {$failed} failed");
            } catch (\Throwable $e) {
                DB::table('sms_scheduled')->where('id', $row->id)->update([
                    'status'  => 'failed',
                    'result'  => $e->getMessage(),
                    'sent_at' => time(),
                ]);
                $this->error("Failed ID={$row->id}: " . $e->getMessage());
            }
        }

        $this->info("Done. Processed {$rows->count()} item(s).");
    }

    private function callApi(array $cfg, string $sender, array $phones, string $message): array
    {
        try {
            $res = Http::timeout(30)->asForm()->post('https://www.hotsms.ps/api/sendsms/', [
                'username' => $cfg['sms_username'] ?? '',
                'password' => $cfg['sms_password'] ?? '',
                'sender'   => $sender,
                'mobile'   => implode(',', $phones),
                'message'  => $message,
                'type'     => 'unicode',
            ]);
            return ['ok' => $res->successful(), 'raw' => $res->body()];
        } catch (\Throwable $e) {
            return ['ok' => false, 'error' => $e->getMessage()];
        }
    }

    private function resolveGroup(string $group): array
    {
        $today = date('Y-m-d');
        return match ($group) {
            'bb_expired'  => DB::table('bb_subscribers')
                ->where('active', true)->where('expires_on', '<', $today)
                ->whereNotNull('phone')->where('phone', '!=', '')
                ->pluck('phone')->filter()->unique()->values()->all(),

            'bb_expiring' => DB::table('bb_subscribers')
                ->where('active', true)
                ->whereBetween('expires_on', [$today, date('Y-m-d', strtotime('+3 days'))])
                ->whereNotNull('phone')->where('phone', '!=', '')
                ->pluck('phone')->filter()->unique()->values()->all(),

            'bb_all'      => DB::table('bb_subscribers')
                ->where('active', true)
                ->whereNotNull('phone')->where('phone', '!=', '')
                ->pluck('phone')->filter()->unique()->values()->all(),

            'sub_expired' => DB::table('subscribers')
                ->where('active', true)->where('end_date', '<', $today)
                ->whereNotNull('phone')->where('phone', '!=', '')
                ->pluck('phone')->filter()->unique()->values()->all(),

            'sub_expiring'=> DB::table('subscribers')
                ->where('active', true)
                ->whereBetween('end_date', [$today, date('Y-m-d', strtotime('+3 days'))])
                ->whereNotNull('phone')->where('phone', '!=', '')
                ->pluck('phone')->filter()->unique()->values()->all(),

            'sub_all'     => DB::table('subscribers')
                ->where('active', true)
                ->whereNotNull('phone')->where('phone', '!=', '')
                ->pluck('phone')->filter()->unique()->values()->all(),

            default => [],
        };
    }
}
