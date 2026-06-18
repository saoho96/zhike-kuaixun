<?php
/**
 * 统一API响应类
 * backend/core/Response.php
 */
class Response
{
    public static function json(mixed $data = null, int $code = 0, string $msg = 'ok', int $httpCode = 200): void
    {
        http_response_code($httpCode);
        header('Content-Type: application/json; charset=utf-8');
        header('Access-Control-Allow-Origin: *');
        header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
        header('Access-Control-Allow-Headers: Authorization, Content-Type, X-Requested-With');

        if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
            exit(0);
        }

        echo json_encode([
            'code' => $code,
            'msg'  => $msg,
            'data' => $data,
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }

    public static function success(mixed $data = null, string $msg = '操作成功'): void
    {
        self::json($data, 0, $msg);
    }

    public static function error(string $msg = '操作失败', int $code = -1, int $httpCode = 200): void
    {
        self::json(null, $code, $msg, $httpCode);
    }

    public static function notFound(string $msg = '资源不存在'): void
    {
        self::error($msg, 404, 404);
    }

    public static function unauthorized(string $msg = '请先登录'): void
    {
        self::error($msg, 401, 401);
    }

    public static function forbidden(string $msg = '权限不足'): void
    {
        self::error($msg, 403, 403);
    }
}
