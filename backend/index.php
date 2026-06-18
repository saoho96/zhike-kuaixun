<?php
/**
 * 后端入口文件 - 路由分发
 * backend/index.php
 */
define('ROOT_PATH', __DIR__);
define('CORE_PATH', ROOT_PATH . '/core');
define('API_PATH',  ROOT_PATH . '/api');

// 自动加载
spl_autoload_register(function ($class) {
    $paths = [CORE_PATH, API_PATH, ROOT_PATH . '/models', ROOT_PATH . '/middleware'];
    foreach ($paths as $path) {
        $file = $path . '/' . $class . '.php';
        if (file_exists($file)) {
            require_once $file;
            return;
        }
    }
});

// 应用配置
$appConfig = require ROOT_PATH . '/config/app.php';
date_default_timezone_set($appConfig['timezone']);

// 错误处理
if ($appConfig['debug']) {
    error_reporting(E_ALL);
    ini_set('display_errors', 1);
} else {
    error_reporting(0);
    ini_set('display_errors', 0);
}

// 解析URI
$uri    = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$method = $_SERVER['REQUEST_METHOD'];

// 去掉 /api 前缀
$uri = preg_replace('#^/api#', '', $uri);
$uri = rtrim($uri, '/') ?: '/';

// 路由表
$routes = [
    // 内容接口
    'GET /news'                    => ['NewsApi',    'list'],
    'GET /news/top'                => ['NewsApi',    'top'],
    'GET /news/breaking'           => ['NewsApi',    'breaking'],
    'GET /news/{id}'               => ['NewsApi',    'detail'],
    'GET /categories'              => ['NewsApi',    'categories'],

    // 专栏接口
    'GET /columns'                 => ['ColumnApi',  'list'],
    'GET /columns/{id}'            => ['ColumnApi',  'detail'],

    // 搜索
    'GET /search'                  => ['SearchApi',  'search'],

    // 用户接口
    'POST /user/login'             => ['UserApi',    'login'],
    'POST /user/wx-login'          => ['UserApi',    'wxLogin'],
    'POST /user/register'          => ['UserApi',    'register'],
    'GET /user/info'               => ['UserApi',    'info'],
    'POST /user/favorite'          => ['UserApi',    'favorite'],
    'DELETE /user/favorite/{id}'   => ['UserApi',    'unfavorite'],
    'GET /user/favorites'          => ['UserApi',    'favorites'],
    'GET /user/history'            => ['UserApi',    'history'],
    'POST /user/like'              => ['UserApi',    'like'],

    // 推送接口
    'GET /push/status'             => ['PushApi',    'status'],
    'POST /push/settings'          => ['PushApi',    'settings'],

    // 后台接口（需admin权限）
    'POST /admin/login'            => ['AdminApi',   'login'],
    'GET /admin/news'              => ['AdminApi',   'newsList'],
    'POST /admin/news'             => ['AdminApi',   'createNews'],
    'PUT /admin/news/{id}'         => ['AdminApi',   'updateNews'],
    'DELETE /admin/news/{id}'      => ['AdminApi',   'deleteNews'],
    'POST /admin/news/{id}/top'    => ['AdminApi',   'topNews'],
    'POST /admin/news/{id}/breaking'=> ['AdminApi',  'breakingNews'],
    'GET /admin/columns'           => ['AdminApi',   'columnList'],
    'POST /admin/columns'          => ['AdminApi',   'createColumn'],
    'PUT /admin/columns/{id}'      => ['AdminApi',   'updateColumn'],
    'DELETE /admin/columns/{id}'   => ['AdminApi',   'deleteColumn'],
    'GET /admin/sources'           => ['AdminApi',   'sourceList'],
    'POST /admin/sources'          => ['AdminApi',   'createSource'],
    'PUT /admin/sources/{id}'      => ['AdminApi',   'updateSource'],
    'POST /admin/fetch/trigger'    => ['AdminApi',   'triggerFetch'],
    'GET /admin/fetch/logs'        => ['AdminApi',   'fetchLogs'],
    'GET /admin/push/logs'         => ['AdminApi',   'pushLogs'],
    'POST /admin/push/send'        => ['AdminApi',   'sendPush'],
    'GET /admin/users'             => ['AdminApi',   'userList'],
    'GET /admin/stats'             => ['AdminApi',   'stats'],
    'GET /admin/config'            => ['AdminApi',   'getConfig'],
    'POST /admin/config'           => ['AdminApi',   'setConfig'],
    'GET /admin/sitemap'           => ['AdminApi',   'generateSitemap'],

    // SEO站点地图
    'GET /sitemap.xml'             => ['SeoApi',     'sitemap'],
];

// 匹配路由
$matched   = false;
$routeVars = [];

foreach ($routes as $pattern => $handler) {
    [$routeMethod, $routePath] = explode(' ', $pattern, 2);
    if ($routeMethod !== $method && $method !== 'OPTIONS') continue;

    // 转正则
    $regex = '#^' . preg_replace('#\{(\w+)\}#', '(?P<$1>[^/]+)', $routePath) . '$#';
    if (preg_match($regex, $uri, $matches)) {
        $routeVars = array_filter($matches, 'is_string', ARRAY_FILTER_USE_KEY);
        [$className, $methodName] = $handler;

        require_once API_PATH . '/' . $className . '.php';
        $instance = new $className();
        $instance->$methodName($routeVars);
        $matched = true;
        break;
    }
}

if (!$matched) {
    require_once CORE_PATH . '/Response.php';
    Response::notFound('接口不存在');
}
