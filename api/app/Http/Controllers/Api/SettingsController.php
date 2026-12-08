<?php

namespace App\Http\Controllers\Api;

use App\Helpers\SettingsHelper;
use App\Services\TelegramService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SettingsController extends BaseApiController
{
    public function index()
    {
        $this->requireAdmin();
        $all = DB::table('settings')->pluck('value', 'key')->toArray();
        return response()->json($all);
    }

    public function update(Request $request)
    {
        $this->requireAdmin();
        $allowed = [
            'network_name','shift_hours','overtime_rate','jawwal_discount',
            'provider_share_pct',
            'sheet_cards','sheet_card_price','sheet_price',
            'card_qr_prefix','card_per_row',
            'sms_username','sms_password','sms_sender',
            'telegram_bot_token','telegram_chat_id','telegram_tasks_chat_id','telegram_finance_chat_id','telegram_store_chat_id',
            'tg_attendance_enabled','tg_tasks_enabled','tg_finance_enabled',
            'palpay_theme',
            'jawwal_portal_username','jawwal_portal_password','jawwal_portal_usercode',
        ];

        $credentialsChanged = false;
        foreach ($allowed as $key) {
            if ($request->has($key)) {
                SettingsHelper::set($key, (string)$request->$key);
                if (in_array($key, ['jawwal_portal_username', 'jawwal_portal_password', 'jawwal_portal_usercode'])) {
                    $credentialsChanged = true;
                }
            }
        }

        if ($credentialsChanged) {
            SettingsHelper::set('jawwal_jwt_exp', '0');
        }

        return response()->json(['ok' => true]);
    }

    // POST /api/admin/settings/telegram/verify
    public function telegramVerify(Request $request, TelegramService $tg)
    {
        $this->requireAdmin();
        $token = trim($request->input('token', ''));
        if (!$token) return response()->json(['ok' => false, 'error' => 'أدخل التوكن أولاً'], 422);
        return response()->json($tg->verifyToken($token));
    }

    // POST /api/admin/settings/telegram/chat-id
    public function telegramChatId(Request $request, TelegramService $tg)
    {
        $this->requireAdmin();
        $token = trim($request->input('token', ''));
        if (!$token) return response()->json(['ok' => false, 'error' => 'أدخل التوكن أولاً'], 422);
        return response()->json($tg->detectChatId($token));
    }

    // POST /api/admin/settings/telegram/test
    public function telegramTest(Request $request, TelegramService $tg)
    {
        $this->requireAdmin();
        $token  = trim($request->input('token', ''));
        $chatId = trim($request->input('chat_id', ''));
        if (!$token || !$chatId) return response()->json(['ok' => false, 'error' => 'بيانات ناقصة'], 422);

        $ok = $tg->send($token, $chatId, "✅ اختبار ناجح — تم ربط بوت تيليجرام بنجاح مع النظام");
        return response()->json($ok ? ['ok' => true] : ['ok' => false, 'error' => 'فشل الإرسال — تحقق من التوكن وChat ID']);
    }
}
