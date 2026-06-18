<?php
/**
 * 后台管理接口
 * backend/api/AdminApi.php
 */
require_once CORE_PATH . '/DB.php';
require_once CORE_PATH . '/Cache.php';
require_once CORE_PATH . '/Response.php';
require_once CORE_PATH . '/JWT.php';

class AdminApi
{
    /** 验证管理员身份 */
    private function requireAdmin(): array
    {
        $token   = JWT::getTokenFromRequest();
        if (!$token) Response::unauthorized('请先登录后台');
        $payload = JWT::decode($token);
        if (!$payload || empty($payload['admin_id'])) Response::unauthorized('管理员Token无效');
        return $payload;
    }

    /** 管理员登录 */
    public function login(array $vars = []): void
    {
        $input    = json_decode(file_get_contents('php://input'), true) ?? [];
        $username = trim($input['username'] ?? '');
        $password = $input['password'] ?? '';
        if (!$username || !$password) Response::error('用户名和密码不能为空');

        $admin = DB::fetchOne("SELECT * FROM admins WHERE username = ? AND status = 1", [$username]);
        if (!$admin || !password_verify($password, $admin['password'])) {
            Response::error('用户名或密码错误');
        }

        DB::execute("UPDATE admins SET last_login_at=NOW(), last_login_ip=? WHERE id=?",
            [$_SERVER['REMOTE_ADDR'] ?? '', $admin['id']]);

        $config = require ROOT_PATH . '/config/app.php';
        $token  = JWT::encode([
            'admin_id' => $admin['id'],
            'username' => $admin['username'],
            'role'     => $admin['role'],
        ]);

        Response::success([
            'token'    => $token,
            'admin_id' => $admin['id'],
            'username' => $admin['username'],
            'role'     => $admin['role'],
        ]);
    }

    /** 新闻列表（后台） */
    public function newsList(array $vars = []): void
    {
        $this->requireAdmin();
        $page    = max(1, (int)($_GET['page'] ?? 1));
        $status  = $_GET['status'] ?? 'all';
        $keyword = trim($_GET['keyword'] ?? '');

        $where  = ['1=1'];
        $params = [];
        if ($status === 'published')   { $where[] = 'is_published=1'; }
        if ($status === 'unpublished') { $where[] = 'is_published=0'; }
        if ($keyword) {
            $where[] = '(title LIKE :kw OR source_name LIKE :kw2)';
            $params[':kw']  = "%$keyword%";
            $params[':kw2'] = "%$keyword%";
        }

        $whereStr = implode(' AND ', $where);
        $sql = "SELECT n.*, c.name AS category_name FROM news n
                LEFT JOIN categories c ON c.id=n.category_id
                WHERE $whereStr ORDER BY n.created_at DESC";
        $result = DB::paginate($sql, $params, $page, 20);
        Response::success($result);
    }

    /** 创建/更新新闻 */
    public function createNews(array $vars = []): void
    {
        $this->requireAdmin();
        $input = json_decode(file_get_contents('php://input'), true) ?? [];
        $this->validateNewsInput($input);
        $data  = $this->prepareNewsData($input);
        $id    = DB::insert('news', $data);
        Cache::flush('news');
        Response::success(['id' => $id], '新闻创建成功');
    }

    public function updateNews(array $vars = []): void
    {
        $admin = $this->requireAdmin();
        $id    = (int)($vars['id'] ?? 0);
        $news  = DB::fetchOne("SELECT id FROM news WHERE id=?", [$id]);
        if (!$news) Response::notFound('新闻不存在');

        $input = json_decode(file_get_contents('php://input'), true) ?? [];
        $data  = $this->prepareNewsData($input, true);
        DB::update('news', $data, 'id=:id', [':id' => $id]);
        Cache::del(Cache::key('news', 'detail', $id));
        Cache::flush('news');
        Response::success(null, '更新成功');
    }

    public function deleteNews(array $vars = []): void
    {
        $this->requireAdmin();
        $id = (int)($vars['id'] ?? 0);
        DB::execute("DELETE FROM news WHERE id=?", [$id]);
        Cache::del(Cache::key('news', 'detail', $id));
        Cache::flush('news');
        Response::success(null, '删除成功');
    }

    /** 置顶新闻 */
    public function topNews(array $vars = []): void
    {
        $this->requireAdmin();
        $id   = (int)($vars['id'] ?? 0);
        $news = DB::fetchOne("SELECT id, is_top FROM news WHERE id=?", [$id]);
        if (!$news) Response::notFound();
        $newTop = $news['is_top'] ? 0 : 1;
        DB::execute("UPDATE news SET is_top=? WHERE id=?", [$newTop, $id]);
        Cache::flush('news');
        Response::success(['is_top' => (bool)$newTop]);
    }

    /** 标记重大动态（触发即时推送） */
    public function breakingNews(array $vars = []): void
    {
        $this->requireAdmin();
        $id   = (int)($vars['id'] ?? 0);
        $news = DB::fetchOne("SELECT * FROM news WHERE id=?", [$id]);
        if (!$news) Response::notFound();

        DB::execute("UPDATE news SET is_breaking=1, is_top=1 WHERE id=?", [$id]);
        Cache::flush('news');

        // 记录推送任务（Python脚本会拉取处理）
        DB::insert('push_logs', [
            'type'       => 'breaking',
            'title'      => $news['title'],
            'content'    => $news['summary'],
            'related_id' => $id,
            'status'     => 'pending',
        ]);

        Response::success(null, '已标记为重大动态，即时推送任务已创建');
    }

    /** 专栏管理 */
    public function columnList(array $vars = []): void
    {
        $this->requireAdmin();
        $page    = max(1, (int)($_GET['page'] ?? 1));
        $keyword = trim($_GET['keyword'] ?? '');
        $where   = ['1=1'];
        $params  = [];
        if ($keyword) {
            $where[]  = 'title LIKE :kw';
            $params[':kw'] = "%$keyword%";
        }
        $whereStr = implode(' AND ', $where);
        $sql = "SELECT c.*, cat.name AS category_name FROM `columns` c
                LEFT JOIN categories cat ON cat.id=c.category_id
                WHERE $whereStr ORDER BY c.created_at DESC";
        Response::success(DB::paginate($sql, $params, $page, 20));
    }

    public function createColumn(array $vars = []): void
    {
        $this->requireAdmin();
        $input = json_decode(file_get_contents('php://input'), true) ?? [];
        if (empty($input['title'])) Response::error('标题不能为空');
        $slug = $this->generateSlug($input['title']);
        $data = [
            'category_id'  => (int)($input['category_id'] ?? 0),
            'title'        => $input['title'],
            'slug'         => $slug,
            'summary'      => $input['summary'] ?? '',
            'content'      => $input['content'] ?? '',
            'cover_image'  => $input['cover_image'] ?? '',
            'author'       => $input['author'] ?? '智科快讯编辑部',
            'keywords'     => $input['keywords'] ?? '',
            'is_vip'       => (int)($input['is_vip'] ?? 0),
            'is_published' => (int)($input['is_published'] ?? 0),
            'published_at' => $input['is_published'] ? date('Y-m-d H:i:s') : null,
        ];
        $id = DB::insert('columns', $data);
        Cache::flush('column');
        Response::success(['id' => $id], '专栏文章创建成功');
    }

    public function updateColumn(array $vars = []): void
    {
        $this->requireAdmin();
        $id     = (int)($vars['id'] ?? 0);
        $input  = json_decode(file_get_contents('php://input'), true) ?? [];
        $col    = DB::fetchOne("SELECT id FROM `columns` WHERE id=?", [$id]);
        if (!$col) Response::notFound();
        $data   = array_intersect_key($input, array_flip(['category_id','title','summary','content','cover_image','author','keywords','is_vip','is_published','is_top']));
        if (isset($data['is_published']) && $data['is_published']) {
            $data['published_at'] = date('Y-m-d H:i:s');
        }
        DB::update('columns', $data, 'id=:id', [':id' => $id]);
        Cache::flush('column');
        Response::success(null, '更新成功');
    }

    public function deleteColumn(array $vars = []): void
    {
        $this->requireAdmin();
        $id = (int)($vars['id'] ?? 0);
        DB::execute("DELETE FROM `columns` WHERE id=?", [$id]);
        Cache::flush('column');
        Response::success(null, '删除成功');
    }

    /** 数据源管理 */
    public function sourceList(array $vars = []): void
    {
        $this->requireAdmin();
        $items = DB::fetchAll("SELECT s.*, c.name AS category_name FROM data_sources s LEFT JOIN categories c ON c.id=s.category_id ORDER BY s.id ASC");
        Response::success($items);
    }

    public function createSource(array $vars = []): void
    {
        $this->requireAdmin();
        $input = json_decode(file_get_contents('php://input'), true) ?? [];
        if (empty($input['name']) || empty($input['url'])) Response::error('名称和URL不能为空');
        $id = DB::insert('data_sources', [
            'name'        => $input['name'],
            'type'        => $input['type'] ?? 'rss',
            'url'         => $input['url'],
            'category_id' => (int)($input['category_id'] ?? 0),
            'is_active'   => 1,
        ]);
        Response::success(['id' => $id], '数据源添加成功');
    }

    public function updateSource(array $vars = []): void
    {
        $this->requireAdmin();
        $id    = (int)($vars['id'] ?? 0);
        $input = json_decode(file_get_contents('php://input'), true) ?? [];
        $data  = array_intersect_key($input, array_flip(['name','type','url','category_id','is_active']));
        DB::update('data_sources', $data, 'id=:id', [':id' => $id]);
        Response::success(null, '数据源已更新');
    }

    /** 手动触发采集 */
    public function triggerFetch(array $vars = []): void
    {
        $this->requireAdmin();
        $input    = json_decode(file_get_contents('php://input'), true) ?? [];
        $sourceId = (int)($input['source_id'] ?? 0);

        // 写入触发文件，Python脚本监听
        $triggerFile = ROOT_PATH . '/../scripts/cron/.trigger_fetch';
        file_put_contents($triggerFile, json_encode([
            'time'      => time(),
            'source_id' => $sourceId,
        ]));

        Response::success(null, '采集任务已触发，请稍后查看日志');
    }

    /** 采集日志 */
    public function fetchLogs(array $vars = []): void
    {
        $this->requireAdmin();
        $page = max(1, (int)($_GET['page'] ?? 1));
        $sql  = "SELECT f.*, s.name AS source_name_cfg FROM fetch_logs f
                 LEFT JOIN data_sources s ON s.id=f.source_id
                 ORDER BY f.created_at DESC";
        Response::success(DB::paginate($sql, [], $page, 30));
    }

    /** 推送日志 */
    public function pushLogs(array $vars = []): void
    {
        $this->requireAdmin();
        $page = max(1, (int)($_GET['page'] ?? 1));
        Response::success(DB::paginate("SELECT * FROM push_logs ORDER BY created_at DESC", [], $page, 20));
    }

    /** 手动即时推送 */
    public function sendPush(array $vars = []): void
    {
        $this->requireAdmin();
        $input = json_decode(file_get_contents('php://input'), true) ?? [];
        if (empty($input['title'])) Response::error('推送标题不能为空');

        DB::insert('push_logs', [
            'type'    => $input['type'] ?? 'breaking',
            'title'   => $input['title'],
            'content' => $input['content'] ?? '',
            'status'  => 'pending',
        ]);

        Response::success(null, '推送任务已创建，将在30秒内发出');
    }

    /** 用户列表 */
    public function userList(array $vars = []): void
    {
        $this->requireAdmin();
        $page    = max(1, (int)($_GET['page'] ?? 1));
        $keyword = trim($_GET['keyword'] ?? '');
        $where   = ['1=1'];
        $params  = [];
        if ($keyword) {
            $where[]  = '(nickname LIKE :kw OR email LIKE :kw2)';
            $params[':kw']  = "%$keyword%";
            $params[':kw2'] = "%$keyword%";
        }
        $sql = "SELECT id, nickname, email, avatar, is_member, member_expire_at, status, login_at, created_at
                FROM users WHERE " . implode(' AND ', $where) . " ORDER BY created_at DESC";
        Response::success(DB::paginate($sql, $params, $page, 20));
    }

    /** 统计数据 */
    public function stats(array $vars = []): void
    {
        $this->requireAdmin();
        $data = [
            'total_news'    => (int)(DB::fetchOne("SELECT COUNT(*) c FROM news")['c'] ?? 0),
            'total_columns' => (int)(DB::fetchOne("SELECT COUNT(*) c FROM `columns`")['c'] ?? 0),
            'total_users'   => (int)(DB::fetchOne("SELECT COUNT(*) c FROM users")['c'] ?? 0),
            'total_members' => (int)(DB::fetchOne("SELECT COUNT(*) c FROM users WHERE is_member=1")['c'] ?? 0),
            'today_news'    => (int)(DB::fetchOne("SELECT COUNT(*) c FROM news WHERE DATE(created_at)=CURDATE()")['c'] ?? 0),
            'today_users'   => (int)(DB::fetchOne("SELECT COUNT(*) c FROM users WHERE DATE(created_at)=CURDATE()")['c'] ?? 0),
            'push_logs_7d'  => DB::fetchAll("SELECT DATE(pushed_at) d, COUNT(*) c FROM push_logs WHERE pushed_at > DATE_SUB(NOW(),INTERVAL 7 DAY) GROUP BY DATE(pushed_at) ORDER BY d ASC"),
        ];
        Response::success($data);
    }

    /** 获取系统配置 */
    public function getConfig(array $vars = []): void
    {
        $this->requireAdmin();
        $rows   = DB::fetchAll("SELECT `key`, `value`, `description` FROM sys_config ORDER BY `key` ASC");
        $config = [];
        foreach ($rows as $r) $config[$r['key']] = ['value' => $r['value'], 'description' => $r['description']];
        Response::success($config);
    }

    /** 保存系统配置 */
    public function setConfig(array $vars = []): void
    {
        $this->requireAdmin();
        $input = json_decode(file_get_contents('php://input'), true) ?? [];
        foreach ($input as $key => $value) {
            DB::execute(
                "INSERT INTO sys_config (`key`, `value`) VALUES (?,?) ON DUPLICATE KEY UPDATE `value`=?",
                [$key, $value, $value]
            );
        }
        Response::success(null, '配置已保存');
    }

    /** 生成站点地图 */
    public function generateSitemap(array $vars = []): void
    {
        $this->requireAdmin();
        $config  = DB::fetchOne("SELECT `value` FROM sys_config WHERE `key`='site_url'");
        $siteUrl = $config['value'] ?? 'https://your-domain.com';

        $xml  = '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
        $xml .= '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";

        // 固定页面
        foreach (['', '/ai-column', '/category/ai-tech', '/about', '/privacy'] as $path) {
            $xml .= "  <url><loc>{$siteUrl}{$path}</loc><changefreq>daily</changefreq><priority>0.8</priority></url>\n";
        }

        // 新闻页
        $news = DB::fetchAll("SELECT slug, published_at FROM news WHERE is_published=1 ORDER BY published_at DESC LIMIT 5000");
        foreach ($news as $n) {
            $xml .= "  <url><loc>{$siteUrl}/news/{$n['slug']}</loc><lastmod>" . date('Y-m-d', strtotime($n['published_at'])) . "</lastmod><changefreq>weekly</changefreq><priority>0.6</priority></url>\n";
        }

        // 专栏页
        $columns = DB::fetchAll("SELECT slug, published_at FROM `columns` WHERE is_published=1 ORDER BY published_at DESC LIMIT 1000");
        foreach ($columns as $c) {
            $xml .= "  <url><loc>{$siteUrl}/column/{$c['slug']}</loc><lastmod>" . date('Y-m-d', strtotime($c['published_at'])) . "</lastmod><changefreq>monthly</changefreq><priority>0.7</priority></url>\n";
        }

        $xml .= '</urlset>';

        $sitemapPath = ROOT_PATH . '/../frontend/pc/sitemap.xml';
        file_put_contents($sitemapPath, $xml);
        Response::success(['path' => '/sitemap.xml'], '站点地图已生成');
    }

    /** SEO接口 */
    private function validateNewsInput(array $input): void
    {
        if (empty($input['title']))      Response::error('标题不能为空');
        if (empty($input['source_url'])) Response::error('原文链接不能为空');
        if (empty($input['source_name'])) Response::error('来源名称不能为空');
    }

    private function prepareNewsData(array $input, bool $update = false): array
    {
        $data = [
            'title'        => $input['title'] ?? '',
            'summary'      => $input['summary'] ?? '',
            'cover_image'  => $input['cover_image'] ?? '',
            'source_name'  => $input['source_name'] ?? '',
            'source_url'   => $input['source_url'] ?? '',
            'keywords'     => $input['keywords'] ?? '',
            'category_id'  => (int)($input['category_id'] ?? 0),
            'is_published' => (int)($input['is_published'] ?? 1),
            'is_top'       => (int)($input['is_top'] ?? 0),
            'is_breaking'  => (int)($input['is_breaking'] ?? 0),
        ];
        if (!$update) {
            $data['slug']         = $this->generateSlug($data['title']);
            $data['published_at'] = date('Y-m-d H:i:s');
        }
        return $data;
    }

    private function generateSlug(string $title): string
    {
        // 生成唯一slug
        $base  = 'news-' . date('YmdHis') . '-' . substr(md5($title), 0, 6);
        return $base;
    }
}
