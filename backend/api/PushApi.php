<?php
/**
 * 推送接口
 * backend/api/PushApi.php
 */
require_once CORE_PATH . '/DB.php';
require_once CORE_PATH . '/Response.php';
require_once CORE_PATH . '/JWT.php';

class PushApi
{
    /** 获取推送状态 */
    public function status(array $vars = []): void
    {
        $payload = JWT::getCurrentUser();
        if (!$payload) Response::unauthorized();

        $user = DB::fetchOne(
            "SELECT push_morning, push_evening, push_breaking FROM users WHERE id = ?",
            [$payload['uid']]
        );
        if (!$user) Response::unauthorized();

        Response::success([
            'push_morning'  => (bool)$user['push_morning'],
            'push_evening'  => (bool)$user['push_evening'],
            'push_breaking' => (bool)$user['push_breaking'],
        ]);
    }

    /** 设置推送开关 */
    public function settings(array $vars = []): void
    {
        $payload = JWT::getCurrentUser();
        if (!$payload) Response::unauthorized();

        $input = json_decode(file_get_contents('php://input'), true) ?? [];
        $data  = [];
        if (isset($input['push_morning']))  $data['push_morning']  = $input['push_morning']  ? 1 : 0;
        if (isset($input['push_evening']))  $data['push_evening']  = $input['push_evening']  ? 1 : 0;
        if (isset($input['push_breaking'])) $data['push_breaking'] = $input['push_breaking'] ? 1 : 0;
        if (isset($input['push_token']))    $data['push_token']    = $input['push_token'];

        if (!$data) Response::error('没有需要更新的设置');

        DB::update('users', $data, 'id = :uid', [':uid' => $payload['uid']]);
        Response::success(null, '推送设置已更新');
    }
}
