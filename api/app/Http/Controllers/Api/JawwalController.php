<?php

namespace App\Http\Controllers\Api;

use App\Services\JawwalService;
use Illuminate\Http\Request;

class JawwalController extends BaseApiController
{
    public function __construct(private JawwalService $jawwal) {}

    // GET /api/admin/jawwal/orders?from=YYYY-MM-DD&to=YYYY-MM-DD&status=
    public function orders(Request $request)
    {
        $this->requireAdmin();

        $from   = $request->query('from', date('Y-m-01'));
        $to     = $request->query('to',   date('Y-m-d'));
        $status = $request->query('status', '');

        try {
            $data = $this->jawwal->getOrders($from, $to, $status);
            return response()->json($data);
        } catch (\Throwable $e) {
            return response()->json(['error' => $e->getMessage()], 502);
        }
    }

    // POST /api/admin/jawwal/test  — verify credentials are working
    public function test()
    {
        $this->requireAdmin();

        $result = $this->jawwal->forceAuthenticate();
        return response()->json($result, $result['ok'] ? 200 : 502);
    }
}
