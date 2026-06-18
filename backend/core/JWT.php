<?php
/**
 * JWT Token工具类
 * backend/core/JWT.php
 */
class JWT
{
    private static function base64UrlEncode(string $data): string
    {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }

    private static function base64UrlDecode(string $data): string
    {
        return base64_decode(str_pad(strtr($data, '-_', '+/'), strlen($data) % 4, '=', STR_PAD_RIGHT));
    }

    public static function encode(array $payload): string
    {
        $config  = require __DIR__ . '/../config/app.php';
        $secret  = $config['jwt_secret'];
        $expire  = $config['jwt_expire'];

        $header  = self::base64UrlEncode(json_encode(['typ' => 'JWT', 'alg' => 'HS256']));
        $payload['iat'] = time();
        $payload['exp'] = time() + $expire;
        $body    = self::base64UrlEncode(json_encode($payload, JSON_UNESCAPED_UNICODE));
        $sig     = self::base64UrlEncode(hash_hmac('sha256', "$header.$body", $secret, true));
        return "$header.$body.$sig";
    }

    public static function decode(string $token): ?array
    {
        $config = require __DIR__ . '/../config/app.php';
        $secret = $config['jwt_secret'];
        $parts  = explode('.', $token);
        if (count($parts) !== 3) return null;

        [$header, $body, $sig] = $parts;
        $expectedSig = self::base64UrlEncode(hash_hmac('sha256', "$header.$body", $secret, true));
        if (!hash_equals($expectedSig, $sig)) return null;

        $payload = json_decode(self::base64UrlDecode($body), true);
        if (!$payload || $payload['exp'] < time()) return null;

        return $payload;
    }

    public static function getTokenFromRequest(): ?string
    {
        $auth = $_SERVER['HTTP_AUTHORIZATION'] ?? $_SERVER['HTTP_X_TOKEN'] ?? '';
        if (str_starts_with($auth, 'Bearer ')) {
            return substr($auth, 7);
        }
        return $_GET['token'] ?? $_POST['token'] ?? null;
    }

    public static function getCurrentUser(): ?array
    {
        $token = self::getTokenFromRequest();
        if (!$token) return null;
        return self::decode($token);
    }
}
