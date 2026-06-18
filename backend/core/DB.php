<?php
/**
 * 数据库核心类 - PDO封装
 * backend/core/DB.php
 */
class DB
{
    private static ?PDO $instance = null;

    public static function getInstance(): PDO
    {
        if (self::$instance === null) {
            $config = require __DIR__ . '/../config/database.php';
            $dsn = sprintf(
                'mysql:host=%s;port=%d;dbname=%s;charset=%s',
                $config['host'], $config['port'], $config['dbname'], $config['charset']
            );
            self::$instance = new PDO($dsn, $config['username'], $config['password'], [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ]);
        }
        return self::$instance;
    }

    public static function query(string $sql, array $params = []): PDOStatement
    {
        $stmt = self::getInstance()->prepare($sql);
        $stmt->execute($params);
        return $stmt;
    }

    public static function fetchAll(string $sql, array $params = []): array
    {
        return self::query($sql, $params)->fetchAll();
    }

    public static function fetchOne(string $sql, array $params = []): ?array
    {
        $row = self::query($sql, $params)->fetch();
        return $row ?: null;
    }

    public static function execute(string $sql, array $params = []): int
    {
        return self::query($sql, $params)->rowCount();
    }

    public static function insert(string $table, array $data): string
    {
        $keys = array_keys($data);
        $cols = implode(',', array_map(fn($k) => "`$k`", $keys));
        $placeholders = implode(',', array_map(fn($k) => ":$k", $keys));
        $sql = "INSERT INTO `$table` ($cols) VALUES ($placeholders)";
        self::query($sql, $data);
        return self::getInstance()->lastInsertId();
    }

    public static function update(string $table, array $data, string $where, array $whereParams = []): int
    {
        $sets = implode(',', array_map(fn($k) => "`$k` = :$k", array_keys($data)));
        $sql  = "UPDATE `$table` SET $sets WHERE $where";
        return self::query($sql, array_merge($data, $whereParams))->rowCount();
    }

    public static function paginate(string $sql, array $params, int $page, int $pageSize): array
    {
        // 总数
        $countSql = "SELECT COUNT(*) as total FROM ({$sql}) as t";
        $total = (int)(self::fetchOne($countSql, $params)['total'] ?? 0);

        // 数据
        $offset = ($page - 1) * $pageSize;
        $dataSql = $sql . " LIMIT $pageSize OFFSET $offset";
        $items = self::fetchAll($dataSql, $params);

        return [
            'items'      => $items,
            'total'      => $total,
            'page'       => $page,
            'page_size'  => $pageSize,
            'total_pages'=> (int)ceil($total / $pageSize),
        ];
    }
}
