<?php

namespace App\Services;

use App\Helpers\SettingsHelper;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;

class JawwalService
{
    private const API = 'https://esales.jawwal.ps/PaltelJawwalSalesAPIProxy';

    // ── Authentication ────────────────────────────────────────────────────────

    /**
     * Returns a valid JWT token for the Jawwal portal.
     * Caches the token in settings; re-authenticates when expired.
     */
    public function getToken(): string
    {
        $cached  = DB::table('settings')->where('key', 'jawwal_jwt')->value('value');
        $expires = (int) DB::table('settings')->where('key', 'jawwal_jwt_exp')->value('value');

        if ($cached && $expires > time() + 60) {
            return $cached;
        }

        return $this->authenticate();
    }

    /**
     * Full login flow:
     *  1. handShakingApi  → extract encryption key
     *  2. POST authenticate with AES-encrypted credentials
     *  3. POST refreshtoken (extends expiry to ~12 h)
     *  4. Cache token + expiry in settings
     */
    public function authenticate(): string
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
            throw new \RuntimeException('بيانات دخول جوال غير مكتملة. يرجى ضبطها في الإعدادات.');
        }

        // 1. Handshake → get encryption key
        $hs = Http::timeout(10)->get(self::API . '/handShakingApi');
        if (!$hs->ok()) {
            throw new \RuntimeException('فشل الاتصال بخادم جوال (handshake).');
        }
        $hsData = $hs->json('data', '');
        $key    = $this->deriveKeyFromHandshake($hsData);

        // 2. Encrypt credentials using CryptoJS-compatible AES
        $usernameEnc = $this->cryptoJsEncrypt($username, $key);
        $passwordEnc = $this->cryptoJsEncrypt($password, $key);
        $loginKey    = DB::table('settings')->where('key', 'jawwal_unique_login_key')->value('value') ?? '';
        $loginKeyEnc = $this->cryptoJsEncrypt($loginKey, $key);

        // 3. Authenticate
        $auth = Http::timeout(15)->post(self::API . '/authenticate', [
            'username'      => $usernameEnc,
            'password'      => $passwordEnc,
            'usercode'      => base64_encode($usercode ?: $username),
            'uniqeLoginKey' => $loginKeyEnc,
        ]);

        if (!$auth->ok() || ($auth->json('data.token') === null)) {
            $msg = $auth->json('msg') ?? $auth->json('statusCode') ?? 'خطأ في تسجيل الدخول';
            throw new \RuntimeException('فشل تسجيل الدخول في جوال: ' . $msg);
        }

        $token          = $auth->json('data.token');
        $uniqueLoginKey = $auth->json('data.userSetup.uniqueUserKey', $loginKey);

        // 4. Refresh token (longer expiry: ~12 h)
        $refresh = Http::timeout(10)
            ->withToken($token)
            ->post(self::API . '/refreshtoken?isRefreshToken=true', ['value' => 'value']);

        if ($refresh->ok() && $refresh->json('token')) {
            $token = $refresh->json('token');
        }

        // 5. Cache token (expire in 11 h to be safe)
        SettingsHelper::set('jawwal_jwt',             $token);
        SettingsHelper::set('jawwal_jwt_exp',          (string)(time() + 39600));
        SettingsHelper::set('jawwal_unique_login_key', $uniqueLoginKey);

        return $token;
    }

    // ── Orders ─────────────────────────────────────────────────────────────────

    /**
     * GET /getUserOrders?from=YYYY-MM-DD&to=YYYY-MM-DD&status=STATUS
     * Returns the raw data array from Jawwal.
     */
    public function getOrders(string $from, string $to, string $status = ''): array
    {
        $token = $this->getToken();

        $resp = Http::timeout(20)
            ->withToken($token)
            ->get(self::API . '/getUserOrders', array_filter([
                'from'   => $from,
                'to'     => $to,
                'status' => $status,
            ]));

        if ($resp->status() === 401) {
            // Token expired; force re-auth once
            SettingsHelper::set('jawwal_jwt_exp', '0');
            $token = $this->getToken();
            $resp  = Http::timeout(20)
                ->withToken($token)
                ->get(self::API . '/getUserOrders', array_filter([
                    'from'   => $from,
                    'to'     => $to,
                    'status' => $status,
                ]));
        }

        if (!$resp->ok()) {
            throw new \RuntimeException('فشل جلب الطلبات من جوال: HTTP ' . $resp->status());
        }

        return $resp->json() ?? [];
    }

    // ── Crypto helpers ─────────────────────────────────────────────────────────

    /**
     * Handshake response format: "prefix_BASE64_suffix"
     * Extract the middle part (between first and last underscore),
     * then derive key with double base64-decode, matching the Angular app.
     */
    private function deriveKeyFromHandshake(string $data): string
    {
        $first = strpos($data, '_');
        $last  = strrpos($data, '_');

        if ($first === false || $last === $first) {
            throw new \RuntimeException('استجابة handshake غير متوقعة من جوال.');
        }

        $encryptoCode = substr($data, $first + 1, $last - $first - 1);
        return base64_decode(base64_decode($encryptoCode));
    }

    /**
     * Replicates CryptoJS.AES.encrypt(value, passphrase).toString()
     * Uses EVP_BytesToKey (MD5) for key derivation with a random 8-byte salt.
     * Output: Base64("Salted__" + salt(8) + ciphertext)
     */
    private function cryptoJsEncrypt(string $value, string $passphrase): string
    {
        $salt    = random_bytes(8);
        $salted  = '';
        $dx      = '';
        while (strlen($salted) < 48) {
            $dx     = md5($dx . $passphrase . $salt, true);
            $salted .= $dx;
        }
        $aesKey    = substr($salted, 0, 32);
        $iv        = substr($salted, 32, 16);
        $encrypted = openssl_encrypt($value, 'aes-256-cbc', $aesKey, OPENSSL_RAW_DATA, $iv);
        return base64_encode('Salted__' . $salt . $encrypted);
    }

    // ── Credential management ─────────────────────────────────────────────────

    /** Force a fresh login and return the new token (useful for "Test connection"). */
    public function forceAuthenticate(): array
    {
        SettingsHelper::set('jawwal_jwt_exp', '0');
        try {
            $token = $this->authenticate();
            return ['ok' => true, 'token_prefix' => substr($token, 0, 20) . '...'];
        } catch (\Throwable $e) {
            return ['ok' => false, 'error' => $e->getMessage()];
        }
    }
}
