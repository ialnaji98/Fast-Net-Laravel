<?php

namespace App\Http\Controllers\Api;

use App\Services\JawwalService;
use Illuminate\Http\Request;

class JawwalController extends BaseApiController
{
    public function __construct(private JawwalService $jawwal) {}

    // POST /api/admin/jawwal/auth/start
    public function authStart()
    {
        $this->requireAdmin();
        try {
            return response()->json($this->jawwal->startAuth());
        } catch (\Throwable $e) {
            return response()->json(['step' => 'error', 'error' => $e->getMessage()], 502);
        }
    }

    // POST /api/admin/jawwal/auth/send-sms
    public function authSendSms()
    {
        $this->requireAdmin();
        try {
            return response()->json($this->jawwal->sendOtpSms());
        } catch (\Throwable $e) {
            return response()->json(['ok' => false, 'error' => $e->getMessage()], 502);
        }
    }

    // POST /api/admin/jawwal/auth/verify  { code: "123456" }
    public function authVerify(Request $request)
    {
        $this->requireAdmin();
        $code = trim($request->input('code', ''));
        if (!$code) {
            return response()->json(['ok' => false, 'error' => 'أدخل رمز التحقق.'], 422);
        }
        try {
            return response()->json($this->jawwal->verifyOtp($code));
        } catch (\Throwable $e) {
            return response()->json(['ok' => false, 'error' => $e->getMessage()], 502);
        }
    }

    // POST /api/admin/jawwal/auth/logout
    public function authLogout()
    {
        $this->requireAdmin();
        $this->jawwal->logout();
        return response()->json(['ok' => true]);
    }

    // GET /api/admin/jawwal/status  — is a token cached?
    public function authStatus()
    {
        $this->requireAdmin();
        $token = $this->jawwal->getCachedToken();
        return response()->json(['logged_in' => (bool) $token]);
    }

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
            $msg = $e->getMessage();
            $needsLogin = str_contains($msg, 'جلسة') || str_contains($msg, 'تسجيل الدخول');
            return response()->json([
                'error'       => $msg,
                'needs_login' => $needsLogin,
            ], $needsLogin ? 401 : 502);
        }
    }
}
