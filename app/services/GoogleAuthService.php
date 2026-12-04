<?php
/**
 * PolyMee - GoogleAuthService
 * Xác minh Google ID Token (JWT RS256) theo chuẩn Google Identity Services:
 * - Ưu tiên thư viện chính thức Google\Client nếu đã cài qua Composer (vendor/autoload.php)
 * - Fallback chuẩn xác bằng xác minh chữ ký RS256 qua OpenSSL + Google JWKS (https://www.googleapis.com/oauth2/v3/certs)
 * - Kiểm tra đầy đủ: signature, alg, iss, aud, exp, iat, sub, email, email_verified
 */

declare(strict_types=1);

class GoogleAuthService
{
    private const GOOGLE_CERTS_URL = 'https://www.googleapis.com/oauth2/v3/certs';
    private const VALID_ISSUERS = ['https://accounts.google.com', 'accounts.google.com'];

    /**
     * Xác minh Google ID Token và trả về payload chuẩn hóa, hoặc throw InvalidArgumentException nếu không hợp lệ
     *
     * @param string $idToken JWT ID Token từ Google Identity Services
     * @param string|null $expectedClientId Override Client ID (dùng cho test)
     * @param array|null $overrideJwks Override JWKS keys (dùng cho unit test offline)
     */
    public function verifyIdToken(string $idToken, ?string $expectedClientId = null, ?array $overrideJwks = null): array
    {
        $clientId = trim((string)($expectedClientId ?? (defined('GOOGLE_CLIENT_ID') ? GOOGLE_CLIENT_ID : '')));
        if ($clientId === '') {
            throw new RuntimeException('Hệ thống chưa cấu hình GOOGLE_CLIENT_ID.');
        }

        $idToken = trim($idToken);
        if ($idToken === '') {
            throw new InvalidArgumentException('Thiếu Google ID Token.');
        }

        // Nếu dự án có cài google/apiclient qua Composer và không dùng JWKS test offline
        $autoloadPath = dirname(__DIR__, 2) . '/vendor/autoload.php';
        if ($overrideJwks === null && file_exists($autoloadPath)) {
            require_once $autoloadPath;
            if (class_exists('Google\\Client')) {
                $client = new \Google\Client(['client_id' => $clientId]);
                $payload = $client->verifyIdToken($idToken);
                if (!is_array($payload)) {
                    throw new InvalidArgumentException('Google ID Token không hợp lệ hoặc đã hết hạn.');
                }
                return $this->validateClaims($payload, $clientId);
            }
        }

        // Xác minh JWT RS256 trực tiếp bằng OpenSSL + Google JWKS
        $parts = explode('.', $idToken);
        if (count($parts) !== 3) {
            throw new InvalidArgumentException('Định dạng Google ID Token không hợp lệ.');
        }

        [$headerB64, $payloadB64, $sigB64] = $parts;
        $header = json_decode($this->base64UrlDecode($headerB64), true);
        $payload = json_decode($this->base64UrlDecode($payloadB64), true);
        $signature = $this->base64UrlDecode($sigB64);

        if (!is_array($header) || !is_array($payload) || $signature === '') {
            throw new InvalidArgumentException('Không thể giải mã nội dung Google ID Token.');
        }

        if (($header['alg'] ?? '') !== 'RS256') {
            throw new InvalidArgumentException('Thuật toán chữ ký Google Token không hợp lệ.');
        }

        $kid = (string)($header['kid'] ?? '');
        if ($kid === '') {
            throw new InvalidArgumentException('Thiếu định danh khóa (kid) trong Google Token.');
        }

        $jwks = $overrideJwks ?? $this->fetchGoogleJwks(false);
        $jwk = $this->findKeyByKid($jwks, $kid);
        if ($jwk === null && $overrideJwks === null) {
            // Làm mới cache JWKS nếu Google vừa xoay vòng khóa
            $jwks = $this->fetchGoogleJwks(true);
            $jwk = $this->findKeyByKid($jwks, $kid);
        }

        if ($jwk === null) {
            throw new InvalidArgumentException('Không tìm thấy khóa công khai Google phù hợp để xác minh.');
        }

        $pem = $this->jwkToPem($jwk);
        $pubKey = openssl_pkey_get_public($pem);
        if ($pubKey === false) {
            throw new RuntimeException('Không thể nạp khóa công khai Google.');
        }

        $signingInput = $headerB64 . '.' . $payloadB64;
        $verified = openssl_verify($signingInput, $signature, $pubKey, OPENSSL_ALGO_SHA256);
        if ($verified !== 1) {
            throw new InvalidArgumentException('Chữ ký Google ID Token không hợp lệ.');
        }

        return $this->validateClaims($payload, $clientId);
    }

    /**
     * Kiểm tra đầy đủ claims: iss, aud, exp, iat, sub, email, email_verified, allowed domains
     */
    private function validateClaims(array $payload, string $clientId): array
    {
        $iss = (string)($payload['iss'] ?? '');
        if (!in_array($iss, self::VALID_ISSUERS, true)) {
            throw new InvalidArgumentException('Issuer của Google Token không hợp lệ.');
        }

        $aud = (string)($payload['aud'] ?? '');
        if (!hash_equals($clientId, $aud)) {
            throw new InvalidArgumentException('Audience (Client ID) của Google Token không khớp.');
        }

        $now = time();
        $exp = (int)($payload['exp'] ?? 0);
        if ($exp <= ($now - 30)) {
            throw new InvalidArgumentException('Google ID Token đã hết hạn.');
        }

        $iat = (int)($payload['iat'] ?? 0);
        if ($iat > ($now + 60)) {
            throw new InvalidArgumentException('Thời gian phát hành Google Token không hợp lệ.');
        }

        $sub = trim((string)($payload['sub'] ?? ''));
        if ($sub === '') {
            throw new InvalidArgumentException('Thiếu mã định danh Google (sub).');
        }

        $email = strtolower(trim((string)($payload['email'] ?? '')));
        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new InvalidArgumentException('Email trong Google Token không hợp lệ.');
        }

        $emailVerified = $payload['email_verified'] ?? false;
        if ($emailVerified !== true && $emailVerified !== 'true' && $emailVerified !== 1) {
            throw new InvalidArgumentException('Tài khoản Google chưa xác minh email.');
        }

        if (defined('GOOGLE_ALLOWED_DOMAINS') && trim((string)GOOGLE_ALLOWED_DOMAINS) !== '') {
            $allowed = array_filter(array_map('strtolower', array_map('trim', explode(',', (string)GOOGLE_ALLOWED_DOMAINS))));
            $domain = substr(strrchr($email, '@') ?: '', 1);
            if (!empty($allowed) && !in_array($domain, $allowed, true)) {
                throw new InvalidArgumentException('Email Google không thuộc tên miền được phép truy cập hệ thống.');
            }
        }

        return [
            'sub' => $sub,
            'email' => $email,
            'name' => trim((string)($payload['name'] ?? '')),
            'picture' => trim((string)($payload['picture'] ?? '')),
            'hd' => trim((string)($payload['hd'] ?? '')),
            'email_verified' => true,
        ];
    }

    private function fetchGoogleJwks(bool $forceRefresh): array
    {
        $cacheFile = sys_get_temp_dir() . '/polymee_google_jwks.json';
        if (!$forceRefresh && file_exists($cacheFile) && (time() - (int)filemtime($cacheFile)) < 3600) {
            $cached = json_decode((string)file_get_contents($cacheFile), true);
            if (is_array($cached) && !empty($cached['keys'])) {
                return $cached;
            }
        }

        $ch = curl_init(self::GOOGLE_CERTS_URL);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 8,
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
        ]);
        $raw = curl_exec($ch);
        $httpCode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($raw === false || $httpCode !== 200) {
            throw new RuntimeException('Không thể kết nối máy chủ khóa công khai Google.');
        }

        $decoded = json_decode($raw, true);
        if (!is_array($decoded) || empty($decoded['keys'])) {
            throw new RuntimeException('Dữ liệu JWKS từ Google không hợp lệ.');
        }

        @file_put_contents($cacheFile, $raw);
        return $decoded;
    }

    private function findKeyByKid(array $jwks, string $kid): ?array
    {
        foreach (($jwks['keys'] ?? []) as $key) {
            if (is_array($key) && ($key['kid'] ?? '') === $kid && ($key['kty'] ?? 'RSA') === 'RSA') {
                return $key;
            }
        }
        return null;
    }

    /**
     * Chuyển đổi JWK RSA (n, e) sang PEM SubjectPublicKeyInfo
     */
    private function jwkToPem(array $jwk): string
    {
        $n = $this->base64UrlDecode((string)($jwk['n'] ?? ''));
        $e = $this->base64UrlDecode((string)($jwk['e'] ?? ''));
        if ($n === '' || $e === '') {
            throw new InvalidArgumentException('Khóa JWK Google thiếu tham số RSA.');
        }

        $modulus = $this->asn1Integer($n);
        $exponent = $this->asn1Integer($e);
        $rsaPublicKey = $this->asn1Sequence($modulus . $exponent);

        // OID rsaEncryption (1.2.840.113549.1.1.1) + NULL
        $algorithmIdentifier = $this->asn1Sequence("\x06\x09\x2a\x86\x48\x86\xf7\x0d\x01\x01\x01\x05\x00");
        $bitString = "\x03" . $this->asn1Length(strlen($rsaPublicKey) + 1) . "\x00" . $rsaPublicKey;
        $der = $this->asn1Sequence($algorithmIdentifier . $bitString);

        return "-----BEGIN PUBLIC KEY-----\n"
            . chunk_split(base64_encode($der), 64, "\n")
            . "-----END PUBLIC KEY-----\n";
    }

    private function asn1Sequence(string $data): string
    {
        return "\x30" . $this->asn1Length(strlen($data)) . $data;
    }

    private function asn1Integer(string $data): string
    {
        if (ord($data[0]) > 0x7f) {
            $data = "\x00" . $data;
        }
        return "\x02" . $this->asn1Length(strlen($data)) . $data;
    }

    private function asn1Length(int $length): string
    {
        if ($length <= 0x7f) {
            return chr($length);
        }
        $temp = ltrim(pack('N', $length), "\x00");
        return chr(0x80 | strlen($temp)) . $temp;
    }

    private function base64UrlDecode(string $input): string
    {
        $remainder = strlen($input) % 4;
        if ($remainder > 0) {
            $input .= str_repeat('=', 4 - $remainder);
        }
        $decoded = base64_decode(strtr($input, '-_', '+/'), true);
        return $decoded === false ? '' : $decoded;
    }
}
