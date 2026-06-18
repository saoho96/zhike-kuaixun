<?php
/**
 * 数据库配置
 * 智科快讯 - backend/config/database.php
 */
return [
    'host'     => getenv('DB_HOST')     ?: '127.0.0.1',
    'port'     => getenv('DB_PORT')     ?: 3306,
    'dbname'   => getenv('DB_NAME')     ?: 'zhike_kuaixun',
    'username' => getenv('DB_USER')     ?: 'root',
    'password' => getenv('DB_PASS')     ?: 'your_db_password',
    'charset'  => 'utf8mb4',
];
