<?php
/**
 * 专栏文章接口
 * backend/api/ColumnApi.php
 */
require_once CORE_PATH . '/DB.php';
require_once CORE_PATH . '/Cache.php';
require_once CORE_PATH . '/Response.php';
require_once CORE_PATH . '/JWT.php';

class ColumnApi
{
    private array $appConfig;

    public function __construct()
    {
        $this->appConfig = require ROOT_PATH . '/config/app.php';
    }

    /** 专栏列表 */
    public function list(array $vars = []): void
    {
        $page       = max(1, (int)($_GET['page'] ?? 1));
        $pageSize   = min(50, max(5, (int)($_GET['page_size'] ?? $this->appConfig['page_size'])));
        $categoryId = (int)($_GET['category_id'] ?? 0);
        $keyword    = trim($_GET['keyword'] ?? '');
        $isVip      = isset($_GET['is_vip']) ? (int)$_GET['is_vip'] : null;

        $cacheKey = Cache::key('column', 'list', md5(json_encode(compact('page','pageSize','categoryId','keyword','isVip'))));
        $cached   = Cache::get($cacheKey);
        if ($cached) {
            Response::success($cached);
        }

        $where  = ['c.is_published = 1'];
        $params = [];

        if ($categoryId > 0) {
            $where[]  = 'c.category_id = :cat_id';
            $params[':cat_id'] = $categoryId;
        }
        if ($keyword) {
            $where[]  = 'MATCH(c.title, c.summary, c.keywords) AGAINST(:kw IN BOOLEAN MODE)';
            $params[':kw'] = $keyword . '*';
        }
        if ($isVip !== null) {
            $where[]  = 'c.is_vip = :is_vip';
            $params[':is_vip'] = $isVip;
        }

        $whereStr = implode(' AND ', $where);
        $sql = "SELECT c.id, c.title, c.slug, c.summary, c.cover_image,
                       c.author, c.keywords, c.is_vip, c.is_top,
                       c.view_count, c.like_count, c.collect_count, c.published_at,
                       cat.name AS category_name, cat.slug AS category_slug
                FROM `columns` c
                LEFT JOIN categories cat ON cat.id = c.category_id
                WHERE $whereStr
                ORDER BY c.is_top DESC, c.published_at DESC";

        $result = DB::paginate($sql, $params, $page, $pageSize);
        Cache::set($cacheKey, $result, $this->appConfig['cache']['column_list']);
        Response::success($result);
    }

    /** 专栏详情 */
    public function detail(array $vars = []): void
    {
        $id = (int)($vars['id'] ?? 0);
        if (!$id) Response::notFound();

        $column = DB::fetchOne(
            "SELECT col.*, cat.name AS category_name, cat.slug AS category_slug
             FROM `columns` col
             LEFT JOIN categories cat ON cat.id = col.category_id
             WHERE col.id = ? AND col.is_published = 1",
            [$id]
        );
        if (!$column) Response::notFound('专栏文章不存在');

        // 会员内容检查
        if ($column['is_vip']) {
            $user = JWT::getCurrentUser();
            if (!$user) {
                // 返回摘要，不含正文
                $column['content']   = null;
                $column['is_locked'] = true;
            } else {
                $userRow = DB::fetchOne("SELECT is_member, member_expire_at FROM users WHERE id = ?", [$user['uid']]);
                $isMember = $userRow && $userRow['is_member'] && strtotime($userRow['member_expire_at']) > time();
                if (!$isMember) {
                    $column['content']   = null;
                    $column['is_locked'] = true;
                } else {
                    $column['is_locked'] = false;
                }
            }
        } else {
            $column['is_locked'] = false;
        }

        // 附件
        $column['attachments'] = DB::fetchAll(
            "SELECT id, file_name, file_url, file_size, file_type FROM attachments WHERE column_id = ?",
            [$id]
        );

        // 相关推荐
        $column['related'] = DB::fetchAll(
            "SELECT id, title, slug, cover_image, published_at
             FROM `columns` WHERE category_id = ? AND id != ? AND is_published = 1
             ORDER BY published_at DESC LIMIT 4",
            [$column['category_id'], $id]
        );

        // 更新浏览量
        DB::execute("UPDATE `columns` SET view_count = view_count + 1 WHERE id = ?", [$id]);
        $column['view_count']++;

        Response::success($column);
    }
}
