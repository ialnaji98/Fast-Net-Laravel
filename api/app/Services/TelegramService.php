<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;

class TelegramService
{
    private const BASE = 'https://api.telegram.org/bot';

    public function verifyToken(string $token): array
    {
        try {
            $r = Http::timeout(8)->get(self::BASE . $token . '/getMe');
            if ($r->ok() && $r->json('ok')) {
                $bot = $r->json('result');
                return [
                    'ok'   => true,
                    'name' => '@' . ($bot['username'] ?? '?'),
                ];
            }
            return ['ok' => false, 'error' => 'توكن غير صالح'];
        } catch (\Throwable) {
            return ['ok' => false, 'error' => 'تعذّر الاتصال بتيليجرام'];
        }
    }

    public function detectChatId(string $token): array
    {
        try {
            $r = Http::timeout(8)->get(self::BASE . $token . '/getUpdates', [
                'limit'  => 10,
                'offset' => -10,
            ]);
            if ($r->ok() && $r->json('ok')) {
                $results = array_reverse($r->json('result') ?? []);
                foreach ($results as $upd) {
                    $chatId = $upd['message']['chat']['id']
                           ?? $upd['channel_post']['chat']['id']
                           ?? $upd['my_chat_member']['chat']['id']
                           ?? null;
                    if ($chatId !== null) {
                        $chatName = $upd['message']['chat']['first_name']
                                 ?? $upd['message']['chat']['title']
                                 ?? $upd['channel_post']['chat']['title']
                                 ?? '';
                        return ['ok' => true, 'chat_id' => (string)$chatId, 'chat_name' => $chatName];
                    }
                }
                return ['ok' => false, 'error' => 'لم يتم العثور على رسائل — أرسل رسالة للبوت أولاً ثم أعد المحاولة'];
            }
            return ['ok' => false, 'error' => 'خطأ في استرجاع الرسائل'];
        } catch (\Throwable) {
            return ['ok' => false, 'error' => 'تعذّر الاتصال بتيليجرام'];
        }
    }

    public function send(string $token, string $chatId, string $text): bool
    {
        try {
            $r = Http::timeout(8)->post(self::BASE . $token . '/sendMessage', [
                'chat_id' => $chatId,
                'text'    => $text,
            ]);
            return $r->ok() && (bool) $r->json('ok');
        } catch (\Throwable) {
            return false;
        }
    }
}
