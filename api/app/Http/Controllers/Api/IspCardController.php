<?php

namespace App\Http\Controllers\Api;

use App\Filters\IspCardFilter;
use App\Helpers\DateHelper as D;
use App\Helpers\SettingsHelper;
use App\Services\IspCardService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class IspCardController extends BaseApiController
{
    public function __construct(private IspCardService $ispCards) {}

    // GET /api/admin/isp-cards?cat=&status=&q=
    public function index(Request $request, IspCardFilter $filter)
    {
        $this->requirePerm('accounts', 'view');

        $q = DB::table('isp_cards as ic')
            ->leftJoin('card_categories as cc', 'cc.id', '=', 'ic.category_id')
            ->select('ic.*', 'cc.name as category_name');

        $filter->apply($q, $request);

        // Stats always from full set (not filtered by status, but optionally by cat)
        $statsQ = DB::table('isp_cards');
        if ($request->query('cat')) $statsQ->where('category_id', (int) $request->query('cat'));
        $stats = [
            'total'     => $statsQ->count(),
            'available' => (clone $statsQ)->where('status', 'available')->count(),
            'used'      => (clone $statsQ)->where('status', 'used')->count(),
            'blocked'   => (clone $statsQ)->where('status', 'blocked')->count(),
        ];

        $total   = (clone $q)->count();
        $perPage = max(10, min(200, (int)($request->query('per_page', 50))));
        $page    = max(1, (int)($request->query('page', 1)));
        $lastPage = $total > 0 ? (int)ceil($total / $perPage) : 1;
        $page    = min($page, $lastPage);

        $rows = $q->orderBy('ic.id')->offset(($page - 1) * $perPage)->limit($perPage)->get();

        return response()->json([
            'rows'      => $rows,
            'stats'     => $stats,
            'total'     => $total,
            'page'      => $page,
            'per_page'  => $perPage,
            'last_page' => $lastPage,
        ]);
    }

    // POST /api/admin/isp-cards  — create single card
    public function store(Request $request)
    {
        $this->requirePerm('accounts', 'add');
        $request->validate([
            'username' => 'required|string|max:100|unique:isp_cards,username',
        ]);

        $id = DB::table('isp_cards')->insertGetId([
            'category_id'    => $request->category_id ? (int)$request->category_id : null,
            'username'       => $this->str($request->username, 100),
            'password'       => $this->str($request->password ?? '', 100),
            'alias'          => $this->str($request->alias ?? '', 200) ?: null,
            'alias_password' => $this->str($request->alias_password ?? '', 200) ?: null,
            'status'         => 'available',
            'note'           => $this->str($request->note ?? '', 300),
            'created_at'     => D::now(),
        ]);

        return response()->json(['id' => $id]);
    }

    // GET /api/admin/isp-cards/export
    public function export(Request $request, IspCardFilter $filter)
    {
        $this->requirePerm('accounts', 'view');
        $q = DB::table('isp_cards as ic')
            ->leftJoin('card_categories as cc', 'cc.id', '=', 'ic.category_id')
            ->select('ic.id', 'ic.username', 'ic.password', 'ic.alias', 'ic.alias_password',
                     'ic.status', 'ic.note', 'cc.name as category');

        $filter->apply($q, $request);

        $rows = $q->get();
        $csv  = "\xEF\xBB\xBF"; // UTF-8 BOM for Excel
        $csv .= "ID,اسم المستخدم,كلمة المرور,الاسم المستعار,كلمة مرور الاسم المستعار,الحالة,النوع,ملاحظة\n";
        foreach ($rows as $r) {
            $csv .= implode(',', [
                $r->id,
                '"' . str_replace('"', '""', $r->username) . '"',
                '"' . str_replace('"', '""', $r->password) . '"',
                '"' . str_replace('"', '""', $r->alias ?? '') . '"',
                '"' . str_replace('"', '""', $r->alias_password ?? '') . '"',
                $r->status,
                '"' . str_replace('"', '""', $r->category ?? '') . '"',
                '"' . str_replace('"', '""', $r->note ?? '') . '"',
            ]) . "\n";
        }

        return response($csv, 200, [
            'Content-Type'        => 'text/csv; charset=utf-8',
            'Content-Disposition' => 'attachment; filename="isp-cards.csv"',
        ]);
    }

    // GET /api/admin/isp-cards/printdata?ids=&cat=&status=
    public function printData(Request $request)
    {
        $this->requirePerm('accounts', 'view');
        $s = DB::table('settings')->pluck('value', 'key')->toArray();

        $q = DB::table('isp_cards as ic')
            ->leftJoin('card_categories as cc', 'cc.id', '=', 'ic.category_id')
            ->select('ic.*', 'cc.name as category_name');

        if ($request->query('ids')) {
            $ids = array_map('intval', explode(',', $request->query('ids')));
            $q->whereIn('ic.id', $ids);
        } else {
            if ($request->query('cat'))    $q->where('ic.category_id', (int)$request->query('cat'));
            if ($request->query('status')) $q->where('ic.status', $request->query('status'));
        }

        return response()->json([
            'cards'    => $q->get(),
            'settings' => [
                'card_per_row'   => (int)($s['card_per_row'] ?? 2),
                'card_qr_prefix' => $s['card_qr_prefix'] ?? '',
                'card_template'  => $s['card_template'] ?? null,
            ],
        ]);
    }

    // POST /api/admin/isp-cards/template  — upload print template image
    public function uploadTemplate(Request $request)
    {
        $this->requirePerm('accounts', 'add');
        if (!$request->hasFile('template')) {
            return response()->json(['error' => 'لا يوجد ملف.'], 422);
        }

        $file = $request->file('template');
        $ext  = $file->getClientOriginalExtension();
        $name = 'card-template-' . time() . '.' . $ext;
        $file->storeAs('public/uploads', $name);
        $url = "/storage/uploads/{$name}";

        SettingsHelper::set('card_template', $url);
        return response()->json(['url' => $url]);
    }

    // GET /api/admin/card-batches
    public function batches(Request $request)
    {
        $this->requirePerm('accounts', 'view');
        $rows = DB::table('card_batches as b')
            ->leftJoin('card_categories as cc', 'cc.id', '=', 'b.category_id')
            ->leftJoin('users as u', 'u.id', '=', 'b.imported_by')
            ->select('b.*', 'cc.name as category_name', 'u.name as importer_name')
            ->orderByDesc('b.id')
            ->get();
        return response()->json(['rows' => $rows]);
    }

    // DELETE /api/admin/card-batches/:id
    public function destroyBatch(int $id)
    {
        $this->requirePerm('accounts', 'delete');
        $this->ispCards->destroyBatch($id);
        return response()->json(['ok' => true]);
    }

    // POST /api/admin/card-batches/:id/apply-template
    public function applyBatchTemplate(Request $request, int $id)
    {
        $this->requirePerm('accounts', 'edit');
        $request->validate(['template_id' => 'required|integer']);
        $tpl = DB::table('card_templates')->where('id', (int) $request->template_id)->first();
        if (!$tpl) return response()->json(['error' => 'القالب غير موجود.'], 404);

        return response()->json(['updated' => $this->ispCards->applyBatchTemplate($id, $tpl)]);
    }

    // POST /api/admin/isp-cards/import  — import from Excel / CSV
    public function import(Request $request)
    {
        $this->requirePerm('accounts', 'add');

        if (!class_exists('\PhpOffice\PhpSpreadsheet\IOFactory')) {
            return response()->json(['error' => 'PhpSpreadsheet غير مثبت.'], 500);
        }
        if (!$request->hasFile('file')) {
            return response()->json(['error' => 'لا يوجد ملف.'], 422);
        }

        $file        = $request->file('file');
        $catId       = $request->category_id ? (int) $request->category_id : null;
        $tplId       = $request->template_id ? (int) $request->template_id : null;
        $tpl         = $tplId ? DB::table('card_templates')->where('id', $tplId)->first() : null;
        $batchName   = $this->str($request->batch_name ?? $file->getClientOriginalName(), 200);
        $destination = in_array($request->destination, ['store', 'jawwal_store', 'palpay_store', 'distributors']) ? $request->destination : null;

        $result = $this->ispCards->importBatch($file, $catId, $tpl, $batchName, auth()->id(), $destination);

        return response()->json($result);
    }

    // PUT /api/admin/isp-cards/:id
    public function update(Request $request, int $id)
    {
        $this->requirePerm('accounts', 'edit');
        $data = [];
        if ($request->has('category_id'))   $data['category_id']   = $request->category_id ? (int)$request->category_id : null;
        if ($request->has('password'))      $data['password']      = $this->str($request->password ?? '', 100);
        if ($request->has('alias'))         $data['alias']         = $this->str($request->alias ?? '', 200) ?: null;
        if ($request->has('alias_password'))$data['alias_password']= $this->str($request->alias_password ?? '', 200) ?: null;
        if ($request->has('status'))        $data['status']        = $this->str($request->status);
        if ($request->has('note'))          $data['note']          = $this->str($request->note ?? '', 300);
        if ($data) DB::table('isp_cards')->where('id', $id)->update($data);
        return response()->json(['ok' => true]);
    }

    // DELETE /api/admin/isp-cards/:id
    public function destroy(int $id)
    {
        $this->requirePerm('accounts', 'delete');
        DB::table('isp_cards')->where('id', $id)->delete();
        return response()->json(['ok' => true]);
    }

    // --- Card templates ---

    public function templates()
    {
        $this->requirePerm('accounts', 'view');
        return response()->json(['rows' => DB::table('card_templates')->orderBy('name')->get()]);
    }

    public function storeTemplate(Request $request)
    {
        $this->requirePerm('accounts', 'add');
        $request->validate(['name' => 'required|string|max:60|unique:card_templates,name']);
        $charOpts = ['digits','lower','upper','mixed','any'];
        $id = DB::table('card_templates')->insertGetId([
            'name'       => $this->str($request->name, 60),
            'u_prefix'   => $this->str($request->u_prefix ?? '', 60),
            'u_suffix'   => $this->str($request->u_suffix ?? '', 60),
            'u_length'   => max(0, (int)($request->u_length ?? 0)),
            'u_chars'    => in_array($request->u_chars, $charOpts) ? $request->u_chars : 'any',
            'p_prefix'   => $this->str($request->p_prefix ?? '', 60),
            'p_suffix'   => $this->str($request->p_suffix ?? '', 60),
            'p_length'   => max(0, (int)($request->p_length ?? 0)),
            'p_chars'    => in_array($request->p_chars, $charOpts) ? $request->p_chars : 'any',
            'created_at' => D::now(),
        ]);
        return response()->json(['id' => $id]);
    }

    public function updateTemplate(Request $request, int $id)
    {
        $this->requirePerm('accounts', 'edit');
        $data = [];
        $charOpts = ['digits','lower','upper','mixed','any'];
        if ($request->has('name'))     $data['name']     = $this->str($request->name, 60);
        if ($request->has('u_prefix')) $data['u_prefix'] = $this->str($request->u_prefix ?? '', 60);
        if ($request->has('u_suffix')) $data['u_suffix'] = $this->str($request->u_suffix ?? '', 60);
        if ($request->has('u_length')) $data['u_length'] = max(0, (int)$request->u_length);
        if ($request->has('u_chars'))  $data['u_chars']  = in_array($request->u_chars, $charOpts) ? $request->u_chars : 'any';
        if ($request->has('p_prefix')) $data['p_prefix'] = $this->str($request->p_prefix ?? '', 60);
        if ($request->has('p_suffix')) $data['p_suffix'] = $this->str($request->p_suffix ?? '', 60);
        if ($request->has('p_length')) $data['p_length'] = max(0, (int)$request->p_length);
        if ($request->has('p_chars'))  $data['p_chars']  = in_array($request->p_chars, $charOpts) ? $request->p_chars : 'any';
        if ($data) DB::table('card_templates')->where('id', $id)->update($data);
        return response()->json(['ok' => true]);
    }

    public function destroyTemplate(int $id)
    {
        $this->requirePerm('accounts', 'delete');
        DB::table('card_templates')->where('id', $id)->delete();
        return response()->json(['ok' => true]);
    }
}
