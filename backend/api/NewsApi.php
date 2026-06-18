<?php
/**
 * 新闻资讯接口
 * backend/api/NewsApi.php
 */
require_once CORE_PATH . '/DB.php';
require_once CORE_PATH . '/Cache.php';
require_once CORE_PATH . '/Response.php';

class NewsApi
{
    private array $appConfig;

    public function __construct()
    {
        $this->appConfig = require ROOT_PATH . '/config/app.php';
    }

    /** 新闻列表 */
    public function list(array $vars = []): void
    {
        $page       = max(1, (int)($_GET['page'] ?? 1));
        $pageSize   = min(50, max(5, (int)($_GET['page_size'] ?? $this->appConfig['page_size'])));
        $categoryId = (int)($_GET['category_id'] ?? 0);
        $keyword    = trim($_GET['keyword'] ?? '');
        $startDate  = $_GET['start_date'] ?? '';
        $endDate    = $_GET['end_date'] ?? '';

        $cacheKey = Cache::key('news', 'list', md5(json_encode(compact('page','pageSize','categoryId','keyword','startDate','endDate'))));
        $cached   = Cache::get($cacheKey);
        if ($cached) {
            Response::success($cached);
        }

        $where  = ['n.is_published = 1'];
        $params = [];

        if ($categoryId > 0) {
            $where[]  = 'n.category_id = :cat_id';
            $params[':cat_id'] = $categoryId;
        }
        if ($keyword) {
            $where[]  = 'MATCH(n.title, n.summary, n.keywords) AGAINST(:kw IN BOOLEAN MODE)';
            $params[':kw'] = $keyword . '*';
        }
        if ($startDate) {
            $where[]  = 'n.published_at >= :start_date';
            $params[':start_date'] = $startDate . ' 00:00:00';
        }
        if ($endDate) {
            $where[]  = 'n.published_at <= :end_date';
            $params[':end_date'] = $endDate . ' 23:59:59';
        }

        $whereStr = implode(' AND ', $where);
        $sql = "SELECT n.id, n.title, n.slug, n.summary, n.cover_image, n.source_name,
                       n.source_url, n.keywords, n.is_top, n.is_breaking,
                       n.view_count, n.like_count, n.published_at,
                       c.name AS category_name, c.slug AS category_slug
                FROM news n
                LEFT JOIN categories c ON c.id = n.category_id
                WHERE $whereStr
                ORDER BY n.is_top DESC, n.published_at DESC";

        $result = DB::paginate($sql, $params, $page, $pageSize);
        Cache::set($cacheKey, $result, $this->appConfig['cache']['news_list']);
        Response::success($result);
    }

    /** 置顶新闻 */
    public function top(array $vars = []): void
    {
        $cacheKey = Cache::key('news', 'top');
        $cached   = Cache::get($cacheKey);
        if ($cached) {
            Response::success($cached);
        }

        $items = DB::fetchAll(
            "SELECT id, title, slug, summary, cover_image, source_name, published_at, is_breaking
             FROM news WHERE is_published = 1 AND is_top = 1
             ORDER BY published_at DESC LIMIT 5"
        );
        Cache::set($cacheKey, $items, 600);
        Response::success($items);
    }

    /** 重大动态 */
    public function breaking(array $vars = []): void
    {
        $cacheKey = Cache::key('news', 'breaking');
        $cached   = Cache::get($cacheKey);
        if ($cached) {
            Response::success($cached);
        }

        $items = DB::fetchAll(
            "SELECT id, title, slug, summary, source_name, published_at
             FROM news WHERE is_published = 1 AND is_breaking = 1
             ORDER BY published_at DESC LIMIT 10"
        );
        Cache::set($cacheKey, $items, 300);
        Response::success($items);
    }

    /** 新闻详情 */
    public function detail(array $vars = []): void
    {
        $id = (int)($vars['id'] ?? 0);
        if (!$id) Response::notFound();

        $cacheKey = Cache::key('news', 'detail', $id);
        $cached   = Cache::get($cacheKey);
        if ($cached) {
            // 异步更新浏览量（通过记录而非实时更新）
            Response::success($cached);
        }

        $news = DB::fetchOne(
            "SELECT n.*, c.name AS category_name, c.slug AS category_slug
             FROM news n
             LEFT JOIN categories c ON c.id = n.category_id
             WHERE n.id = ? AND n.is_published = 1",
            [$id]
        );

        if (!$news) Response::notFound('新闻不存在');

        // 相关推荐
        $related = DB::fetchAll(
            "SELECT id, title, slug, cover_image, published_at, source_name
             FROM news WHERE category_id = ? AND id != ? AND is_published = 1
             ORDER BY published_at DESC LIMIT 6",
            [$news['category_id'], $id]
        );
        $news['related'] = $related;

        // 更新浏览量（非缓存请求时）
        DB::execute("UPDATE news SET view_count = view_count + 1 WHERE id = ?", [$id]);
        $news['view_count']++;

        Cache::set($cacheKey, $news, $this->appConfig['cache']['news_detail']);
        Response::success($news);
    }

    /** 分类列表 */
    public function categories(array $vars = []): void
    {
        $cacheKey = Cache::key('categories');
        $cached   = Cache::get($cacheKey);
        if ($cached) {
            Response::success($cached);
        }

        $news    = DB::fetchAll("SELECT * FROM categories WHERE type='news' ORDER BY sort_order ASC");
        $columns = DB::fetchAll("SELECT * FROM categories WHERE type='column' ORDER BY sort_order ASC");
        $data    = ['news' => $news, 'columns' => $columns];

        Cache::set($cacheKey, $data, $this->appConfig['cache']['categories']);
        Response::success($data);
    }
}
