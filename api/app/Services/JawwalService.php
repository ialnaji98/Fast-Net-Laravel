<?php

namespace App\Services;

use App\Helpers\SettingsHelper;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;

class JawwalService
{
    private const API = 'https://esales.jawwal.ps/PaltelJawwalSalesAPIProxy';

    // Headers required by the Jawwal server (checks Referer + User-Agent)
    private const HEADERS = [
        'Referer'    => 'https://esales.jawwal.ps/jawwalPaltelSales/',
        'User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36',
        'Accept'     => 'application/json, text/plain, */*',
    ];

    // ── Token cache ───────────────────────────────────────────────────────────

    public function getCachedToken(): ?string
    {
        $token   = DB::table('settings')->where('key', 'jawwal_jwt')->value('value');
        $expires = (int) DB::table('settings')->where('key', 'jawwal_jwt_exp')->value('value');
        return ($token && $expires > time() + 60) ? $token : null;
    }

    public function getToken(): string
    {
        $cached = $this->getCachedToken();
        if ($cached) return $cached;
        throw new \RuntimeException('لم يتم تسجيل الدخول في جوال. يرجى المصادقة أولاً.');
    }

    // ── Stage 1: Handshake + Authenticate ────────────────────────────────────

    /**
     * Returns:
     *   ['step' => 'done']                    — JWT obtained, cached
     *   ['step' => 'otp']                      — OTP sent to phone; use verifyOtp() next
     *   ['step' => 'credentials_missing']
     */
    public function startAuth(): array
    {
        $settings = DB::table('settings')->whereIn('key', [
            'jawwal_portal_username',
            'jawwal_portal_password',
            'jawwal_portal_usercode',
        ])->pluck('value', 'key')->toArray();

        $username = $settings['jawwal_portal_username'] ?? '';
        $password = $settings['jawwal_portal_password'] ?? '';
        $usercode = $settings['jawwal_portal_usercode'] ?? '';

        if (!$username || !$password) {
            return ['step' => 'credentials_missing', 'error' => 'بيانات دخول جوال غير مكتملة. يرجى ضبطها في الإعدادات.'];
        }

        // 1. Handshake → extract encryptoCode
        $hs = Http::timeout(10)->withHeaders(self::HEADERS)->get(self::API . '/handShakingApi');
        if (!$hs->ok()) {
            return ['step' => 'error', 'error' => 'فشل الاتصال بخادم جوال (handshake). HTTP ' . $hs->status()];
        }

        $hsData       = $hs->json('data', '');
        $encryptoCode = $this->extractEncryptoCode($hsData);
        $key          = base64_decode(base64_decode($encryptoCode));

        // 2. Encrypt credentials
        $usernameEnc = $this->cryptoJsEncrypt($username, $key);
        $passwordEnc = $this->cryptoJsEncrypt($password, $key);
        $loginKey    = DB::table('settings')->where('key', 'jawwal_unique_login_key')->value('value') ?? '';
        $loginKeyEnc = $this->cryptoJsEncrypt($loginKey, $key);

        // 3. Authenticate
        $auth = Http::timeout(15)
            ->withHeaders(array_merge(self::HEADERS, ['Content-Type' => 'application/json']))
            ->post(self::API . '/authenticate', [
                'username'      => $usernameEnc,
                'password'      => $passwordEnc,
                'usercode'      => base64_encode($usercode ?: $username),
                'uniqeLoginKey' => $loginKeyEnc,
            ]);

        if (!$auth->ok()) {
            return ['step' => 'error', 'error' => 'خطأ في التواصل مع خادم جوال: HTTP ' . $auth->status()];
        }

        $token          = $auth->json('data.token');
        $userId         = $auth->json('data.userSetup.userId');
        $uniqueLoginKey = $auth->json('data.userSetup.uniqueUserKey', $loginKey);

        // Direct login: token returned immediately
        if ($token && $userId) {
            $this->storeToken($token, $uniqueLoginKey);
            return ['step' => 'done'];
        }

        // OTP flow: store session state so verifyOtp() can use it
        // Keep encryptoCode so sendOtpSms() can encrypt again
        SettingsHelper::set('jawwal_auth_code',    $encryptoCode);
        SettingsHelper::set('jawwal_auth_exp',      (string)(time() + 300)); // 5 min

        return ['step' => 'otp', 'message' => 'سيُرسل رمز التحقق على هاتفك المرتبط بحساب جوال.'];
    }

    // ── Stage 2a: Send OTP SMS ─────────────────────────────────────────────────

    /**
     * Triggers Jawwal to send an SMS with the OTP code.
     * Returns ['ok' => true] or ['ok' => false, 'error' => '...']
     */
    public function sendOtpSms(): array
    {
        $encryptoCode = DB::table('settings')->where('key', 'jawwal_auth_code')->value('value') ?? '';
        $exp          = (int) DB::table('settings')->where('key', 'jawwal_auth_exp')->value('value');

        if (!$encryptoCode || $exp < time()) {
            return ['ok' => false, 'error' => 'انتهت جلسة المصادقة. يرجى البدء من جديد.'];
        }

        $settings = DB::table('settings')->whereIn('key', [
            'jawwal_portal_username', 'jawwal_portal_password',
        ])->pluck('value', 'key')->toArray();

        $key         = base64_decode(base64_decode($encryptoCode));
        $usernameEnc = $this->cryptoJsEncrypt($settings['jawwal_portal_username'] ?? '', $key);
        $passwordEnc = $this->cryptoJsEncrypt($settings['jawwal_portal_password'] ?? '', $key);

        $resp = Http::timeout(15)
            ->withHeaders(array_merge(self::HEADERS, ['Content-Type' => 'application/json']))
            ->post(self::API . '/sendSms', [
                'username' => $usernameEnc,
                'password' => $passwordEnc,
            ]);

        if (!$resp->ok()) {
            return ['ok' => false, 'error' => 'فشل إرسال SMS: HTTP ' . $resp->status()];
        }

        $statusCode = $resp->json('statusCode') ?? $resp->json('status');
        if ($statusCode !== 'Success') {
            $data = $resp->json('data') ?? '';
            if ($data === 'too many SMS sent') {
                return ['ok' => false, 'error' => 'تجاوزت الحد المسموح به من المحاولات. يرجى الانتظار.'];
            }
            return ['ok' => false, 'error' => 'فشل إرسال SMS: ' . ($data ?: $statusCode)];
        }

        // Store the userId returned (Jawwal may return it in data field)
        $userId = $resp->json('data');
        if ($userId) {
            SettingsHelper::set('jawwal_auth_userid', (string) $userId);
        }

        // Extend expiry to 10 minutes for OTP entry
        SettingsHelper::set('jawwal_auth_exp', (string)(time() + 600));

        return ['ok' => true];
    }

    // ── Stage 2b: Verify OTP ──────────────────────────────────────────────────

    /**
     * Submits the OTP code to complete authentication.
     * Returns ['ok' => true] or ['ok' => false, 'error' => '...']
     */
    public function verifyOtp(string $code): array
    {
        $encryptoCode = DB::table('settings')->where('key', 'jawwal_auth_code')->value('value') ?? '';
        $exp          = (int) DB::table('settings')->where('key', 'jawwal_auth_exp')->value('value');
        $userId       = DB::table('settings')->where('key', 'jawwal_auth_userid')->value('value')
            ?? DB::table('settings')->where('key', 'jawwal_portal_username')->value('value')
            ?? '';

        if (!$encryptoCode || $exp < time()) {
            return ['ok' => false, 'error' => 'انتهت جلسة المصادقة. يرجى البدء من جديد.'];
        }

        $resp = Http::timeout(15)
            ->withHeaders(array_merge(self::HEADERS, ['Content-Type' => 'application/json; charset=UTF-8']))
            ->post(self::API . '/authenticateViaSms?' . http_build_query([
                'userId' => $userId,
                'code'   => $code,
            ]), ['value' => 'value']);

        if (!$resp->ok()) {
            return ['ok' => false, 'error' => 'فشل التحقق: HTTP ' . $resp->status()];
        }

        $statusCode = $resp->json('statusCode') ?? $resp->json('data.statusCode');
        $token      = $resp->json('data.token') ?? $resp->json('token');

        if ($statusCode !== 'Success' || !$token) {
            $msg = $resp->json('msg') ?? $resp->json('data.msg') ?? 'رمز التحقق غير صحيح.';
            return ['ok' => false, 'error' => $msg];
        }

        $uniqueLoginKey = $resp->json('data.userSetup.uniqueUserKey', '');
        $this->storeToken($token, $uniqueLoginKey);

        // Clean up session state
        SettingsHelper::set('jawwal_auth_code',   '');
        SettingsHelper::set('jawwal_auth_userid',  '');

        return ['ok' => true];
    }

    // ── Orders ─────────────────────────────────────────────────────────────────

    public function getOrders(string $from, string $to, string $status = ''): array
    {
        $token = $this->getToken();

        // Jawwal expects DD/MM/YYYY format
        $toDate = fn(string $d) => preg_match('/^\d{4}-\d{2}-\d{2}$/', $d)
            ? date('d/m/Y', strtotime($d))
            : $d;

        $params = array_filter(['from' => $toDate($from), 'to' => $toDate($to), 'status' => $status]);

        $resp = Http::timeout(20)
            ->withHeaders(self::HEADERS)
            ->withToken($token)
            ->get(self::API . '/getUserOrders', $params);

        if ($resp->status() === 401) {
            // Token expired — clear it and throw so the frontend can re-auth
            SettingsHelper::set('jawwal_jwt_exp', '0');
            throw new \RuntimeException('انتهت صلاحية الجلسة. يرجى تسجيل الدخول مجدداً.');
        }

        if (!$resp->ok()) {
            throw new \RuntimeException('فشل جلب الطلبات من جوال: HTTP ' . $resp->status());
        }

        return $resp->json() ?? [];
    }

    // ── Logout ────────────────────────────────────────────────────────────────

    public function logout(): void
    {
        SettingsHelper::set('jawwal_jwt',         '');
        SettingsHelper::set('jawwal_jwt_exp',      '0');
        SettingsHelper::set('jawwal_auth_code',    '');
        SettingsHelper::set('jawwal_auth_userid',  '');
        SettingsHelper::set('jawwal_unique_login_key', '');
    }

    // ── Helpers ───────────────────────────────────────────────────────────────

    private function extractEncryptoCode(string $data): string
    {
        $first = strpos($data, '_');
        $last  = strrpos($data, '_');

        if ($first === false || $last === $first) {
            throw new \RuntimeException('استجابة handshake غير متوقعة: ' . substr($data, 0, 50));
        }

        return substr($data, $first + 1, $last - $first - 1);
    }

    private function storeToken(string $token, string $uniqueLoginKey = ''): void
    {
        // Extend via refreshtoken (12-hour expiry)
        $refresh = Http::timeout(10)
            ->withHeaders(array_merge(self::HEADERS, ['isRefreshToken' => 'true']))
            ->withToken($token)
            ->post(self::API . '/refreshtoken?isRefreshToken=true', ['value' => 'value']);

        if ($refresh->ok() && $refresh->json('token')) {
            $token = $refresh->json('token');
        }

        SettingsHelper::set('jawwal_jwt',             $token);
        SettingsHelper::set('jawwal_jwt_exp',          (string)(time() + 39600)); // 11 h
        if ($uniqueLoginKey) {
            SettingsHelper::set('jawwal_unique_login_key', $uniqueLoginKey);
        }
    }

    /**
     * Replicates CryptoJS.AES.encrypt(value, passphrase).toString()
     * EVP_BytesToKey (MD5) + AES-256-CBC, random 8-byte salt.
     */
    private function cryptoJsEncrypt(string $value, string $passphrase): string
    {
        $salt   = random_bytes(8);
        $salted = '';
        $dx     = '';
        while (strlen($salted) < 48) {
            $dx     = md5($dx . $passphrase . $salt, true);
            $salted .= $dx;
        }
        $aesKey    = substr($salted, 0, 32);
        $iv        = substr($salted, 32, 16);
        $encrypted = openssl_encrypt($value, 'aes-256-cbc', $aesKey, OPENSSL_RAW_DATA, $iv);
        return base64_encode('Salted__' . $salt . $encrypted);
    }
}
