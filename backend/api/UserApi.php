<?php
/**
 * 用户接口
 * backend/api/UserApi.php
 */
require_once CORE_PATH . '/DB.php';
require_once CORE_PATH . '/Cache.php';
require_once CORE_PATH . '/Response.php';
require_once CORE_PATH . '/JWT.php';

class UserApi
{
    /** 微信小程序登录 */
    public function wxLogin(array $vars = []): void
    {
        $input  = json_decode(file_get_contents('php://input'), true) ?? [];
        $code   = trim($input['code'] ?? '');
        if (!$code) Response::error('code不能为空');

        $config = require ROOT_PATH . '/config/app.php';
        $wx     = $config['wechat'];

        // 获取openid
        $url = "https://api.weixin.qq.com/sns/jscode2session?appid={$wx['appid']}&secret={$wx['secret']}&js_code={$code}&grant_type=authorization_code";
        $res = json_decode(@file_get_contents($url), true);
        if (empty($res['openid'])) {
            Response::error('微信登录失败：' . ($res['errmsg'] ?? 'unknown'));
        }

        $openid  = $res['openid'];
        $unionid = $res['unionid'] ?? null;

        // 查找或创建用户
        $user = DB::fetchOne("SELECT * FROM users WHERE openid = ?", [$openid]);
        if (!$user) {
            $nickname = $input['nickname'] ?? '用户' . substr($openid, -6);
            $avatar   = $input['avatar']   ?? '';
            $userId   = DB::insert('users', [
                'openid'   => $openid,
                'unionid'  => $unionid,
                'nickname' => $nickname,
                'avatar'   => $avatar,
                'login_ip' => $_SERVER['REMOTE_ADDR'] ?? '',
                'login_at' => date('Y-m-d H:i:s'),
            ]);
            $user = DB::fetchOne("SELECT * FROM users WHERE id = ?", [$userId]);
        } else {
            DB::execute(
                "UPDATE users SET login_ip=?, login_at=NOW() WHERE id=?",
                [$_SERVER['REMOTE_ADDR'] ?? '', $user['id']]
            );
        }

        $token = JWT::encode([
            'uid'     => $user['id'],
            'openid'  => $openid,
            'is_member' => (bool)$user['is_member'],
        ]);

        Response::success([
            'token'  => $token,
            'user'   => $this->formatUser($user),
        ]);
    }

    /** PC端登录 */
    public function login(array $vars = []): void
    {
        $input    = json_decode(file_get_contents('php://input'), true) ?? [];
        $email    = trim($input['email'] ?? '');
        $password = $input['password'] ?? '';

        if (!$email || !$password) Response::error('邮箱和密码不能为空');

        $user = DB::fetchOne("SELECT * FROM users WHERE email = ?", [$email]);
        if (!$user || !password_verify($password, $user['password'])) {
            Response::error('邮箱或密码错误');
        }
        if ($user['status'] == 0) Response::error('账号已被禁用');

        DB::execute("UPDATE users SET login_ip=?, login_at=NOW() WHERE id=?",
            [$_SERVER['REMOTE_ADDR'] ?? '', $user['id']]);

        $token = JWT::encode([
            'uid'       => $user['id'],
            'email'     => $email,
            'is_member' => (bool)$user['is_member'],
        ]);

        Response::success(['token' => $token, 'user' => $this->formatUser($user)]);
    }

    /** PC端注册 */
    public function register(array $vars = []): void
    {
        $input    = json_decode(file_get_contents('php://input'), true) ?? [];
        $email    = trim($input['email'] ?? '');
        $password = $input['password'] ?? '';
        $nickname = trim($input['nickname'] ?? '');

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) Response::error('邮箱格式不正确');
        if (strlen($password) < 6) Response::error('密码至少6位');
        if (!$nickname) $nickname = '用户' . rand(10000, 99999);

        $exists = DB::fetchOne("SELECT id FROM users WHERE email = ?", [$email]);
        if ($exists) Response::error('邮箱已被注册');

        $userId = DB::insert('users', [
            'email'    => $email,
            'password' => password_hash($password, PASSWORD_BCRYPT),
            'nickname' => $nickname,
            'login_ip' => $_SERVER['REMOTE_ADDR'] ?? '',
            'login_at' => date('Y-m-d H:i:s'),
        ]);

        $user  = DB::fetchOne("SELECT * FROM users WHERE id = ?", [$userId]);
        $token = JWT::encode(['uid' => $userId, 'email' => $email, 'is_member' => false]);

        Response::success(['token' => $token, 'user' => $this->formatUser($user)], '注册成功');
    }

    /** 获取用户信息 */
    public function info(array $vars = []): void
    {
        $payload = JWT::getCurrentUser();
        if (!$payload) Response::unauthorized();

        $user = DB::fetchOne("SELECT * FROM users WHERE id = ?", [$payload['uid']]);
        if (!$user) Response::unauthorized();

        Response::success($this->formatUser($user));
    }

    /** 收藏 */
    public function favorite(array $vars = []): void
    {
        $payload = JWT::getCurrentUser();
        if (!$payload) Response::unauthorized();

        $input       = json_decode(file_get_contents('php://input'), true) ?? [];
        $contentType = $input['content_type'] ?? '';
        $contentId   = (int)($input['content_id'] ?? 0);

        if (!in_array($contentType, ['news', 'column']) || !$contentId) {
            Response::error('参数错误');
        }

        $exists = DB::fetchOne(
            "SELECT id FROM user_favorites WHERE user_id=? AND content_type=? AND content_id=?",
            [$payload['uid'], $contentType, $contentId]
        );
        if ($exists) Response::error('已收藏');

        DB::insert('user_favorites', [
            'user_id'      => $payload['uid'],
            'content_type' => $contentType,
            'content_id'   => $contentId,
        ]);

        // 更新收藏计数
        if ($contentType === 'column') {
            DB::execute("UPDATE `columns` SET collect_count=collect_count+1 WHERE id=?", [$contentId]);
        }

        Response::success(null, '收藏成功');
    }

    /** 取消收藏 */
    public function unfavorite(array $vars = []): void
    {
        $payload = JWT::getCurrentUser();
        if (!$payload) Response::unauthorized();

        $id = (int)($vars['id'] ?? 0);
        $fav = DB::fetchOne("SELECT * FROM user_favorites WHERE id=? AND user_id=?", [$id, $payload['uid']]);
        if (!$fav) Response::notFound('收藏不存在');

        DB::execute("DELETE FROM user_favorites WHERE id=?", [$id]);
        if ($fav['content_type'] === 'column') {
            DB::execute("UPDATE `columns` SET collect_count=GREATEST(0,collect_count-1) WHERE id=?", [$fav['content_id']]);
        }

        Response::success(null, '已取消收藏');
    }

    /** 收藏列表 */
    public function favorites(array $vars = []): void
    {
        $payload = JWT::getCurrentUser();
        if (!$payload) Response::unauthorized();

        $page     = max(1, (int)($_GET['page'] ?? 1));
        $pageSize = 20;
        $offset   = ($page - 1) * $pageSize;

        $items = DB::fetchAll(
            "SELECT f.id, f.content_type, f.content_id, f.created_at
             FROM user_favorites f WHERE f.user_id=? ORDER BY f.created_at DESC LIMIT ? OFFSET ?",
            [$payload['uid'], $pageSize, $offset]
        );

        // 批量获取内容详情
        $news    = [];
        $columns = [];
        foreach ($items as &$item) {
            if ($item['content_type'] === 'news') {
                $news[] = $item['content_id'];
            } else {
                $columns[] = $item['content_id'];
            }
        }

        $newsMap    = [];
        $columnMap  = [];
        if ($news) {
            $ids = implode(',', array_map('intval', $news));
            $rows = DB::fetchAll("SELECT id,title,slug,cover_image,source_name,published_at FROM news WHERE id IN ($ids)");
            foreach ($rows as $r) $newsMap[$r['id']] = $r;
        }
        if ($columns) {
            $ids = implode(',', array_map('intval', $columns));
            $rows = DB::fetchAll("SELECT id,title,slug,cover_image,author,published_at FROM `columns` WHERE id IN ($ids)");
            foreach ($rows as $r) $columnMap[$r['id']] = $r;
        }

        foreach ($items as &$item) {
            $item['detail'] = $item['content_type'] === 'news'
                ? ($newsMap[$item['content_id']] ?? null)
                : ($columnMap[$item['content_id']] ?? null);
        }

        Response::success(['items' => $items]);
    }

    /** 浏览记录 */
    public function history(array $vars = []): void
    {
        $payload = JWT::getCurrentUser();
        if (!$payload) Response::unauthorized();

        $page   = max(1, (int)($_GET['page'] ?? 1));
        $offset = ($page - 1) * 20;

        $items = DB::fetchAll(
            "SELECT id, content_type, content_id, viewed_at FROM user_histories
             WHERE user_id=? ORDER BY viewed_at DESC LIMIT 20 OFFSET ?",
            [$payload['uid'], $offset]
        );
        Response::success(['items' => $items]);
    }

    /** 点赞 */
    public function like(array $vars = []): void
    {
        $payload = JWT::getCurrentUser();
        if (!$payload) Response::unauthorized();

        $input       = json_decode(file_get_contents('php://input'), true) ?? [];
        $contentType = $input['content_type'] ?? '';
        $contentId   = (int)($input['content_id'] ?? 0);

        if (!in_array($contentType, ['news', 'column']) || !$contentId) {
            Response::error('参数错误');
        }

        $exists = DB::fetchOne(
            "SELECT id FROM user_likes WHERE user_id=? AND content_type=? AND content_id=?",
            [$payload['uid'], $contentType, $contentId]
        );

        if ($exists) {
            // 取消点赞
            DB::execute("DELETE FROM user_likes WHERE user_id=? AND content_type=? AND content_id=?",
                [$payload['uid'], $contentType, $contentId]);
            $table = $contentType === 'news' ? 'news' : '`columns`';
            DB::execute("UPDATE $table SET like_count=GREATEST(0,like_count-1) WHERE id=?", [$contentId]);
            Response::success(['liked' => false], '已取消点赞');
        } else {
            DB::insert('user_likes', [
                'user_id'      => $payload['uid'],
                'content_type' => $contentType,
                'content_id'   => $contentId,
            ]);
            $table = $contentType === 'news' ? 'news' : '`columns`';
            DB::execute("UPDATE $table SET like_count=like_count+1 WHERE id=?", [$contentId]);
            Response::success(['liked' => true], '点赞成功');
        }
    }

    private function formatUser(array $user): array
    {
        $isMember = $user['is_member'] && $user['member_expire_at'] && strtotime($user['member_expire_at']) > time();
        return [
            'id'             => $user['id'],
            'nickname'       => $user['nickname'],
            'avatar'         => $user['avatar'],
            'email'          => $user['email'],
            'is_member'      => $isMember,
            'member_expire_at' => $user['member_expire_at'],
            'push_morning'   => (bool)$user['push_morning'],
            'push_evening'   => (bool)$user['push_evening'],
            'push_breaking'  => (bool)$user['push_breaking'],
        ];
    }
}
