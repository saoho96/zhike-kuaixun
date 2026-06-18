<?php
/**
 * Redis缓存类
 * backend/core/Cache.php
 */
class Cache
{
    private static ?Redis $instance = null;

    public static function getInstance(): ?Redis
    {
        if (self::$instance === null) {
            $config = require __DIR__ . '/../config/app.php';
            $redis  = $config['redis'];
            try {
                self::$instance = new Redis();
                self::$instance->connect($redis['host'], (int)$redis['port'], 2.0);
                if (!empty($redis['auth'])) {
                    self::$instance->auth($redis['auth']);
                }
                self::$instance->select((int)$redis['db']);
            } catch (Exception $e) {
                // Redis不可用时降级，不阻断请求
                self::$instance = null;
                error_log('Redis connect failed: ' . $e->getMessage());
            }
        }
        return self::$instance;
    }

    public static function get(string $key): mixed
    {
        $r = self::getInstance();
        if (!$r) return null;
        $val = $r->get($key);
        if ($val === false) return null;
        return json_decode($val, true);
    }

    public static function set(string $key, mixed $value, int $ttl = 300): bool
    {
        $r = self::getInstance();
        if (!$r) return false;
        return $r->setex($key, $ttl, json_encode($value, JSON_UNESCAPED_UNICODE));
    }

    public static function del(string $key): void
    {
        $r = self::getInstance();
        if ($r) $r->del($key);
    }

    public static function flush(string $prefix = ''): void
    {
        $r = self::getInstance();
        if (!$r) return;
        if ($prefix) {
            $keys = $r->keys("zhike:{$prefix}:*");
            if ($keys) $r->del($keys);
        } else {
            $r->flushDb();
        }
    }

    public static function key(string ...$parts): string
    {
        return 'zhike:' . implode(':', $parts);
    }
}
