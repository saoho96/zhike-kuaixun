<?php
/**
 * 搜索接口
 * backend/api/SearchApi.php
 */
require_once CORE_PATH . '/DB.php';
require_once CORE_PATH . '/Response.php';

class SearchApi
{
    public function search(array $vars = []): void
    {
        $keyword = trim($_GET['keyword'] ?? '');
        $type    = $_GET['type'] ?? 'all'; // news / column / all
        $page    = max(1, (int)($_GET['page'] ?? 1));
        $offset  = ($page - 1) * 15;

        if (!$keyword) Response::error('请输入搜索关键词');
        if (mb_strlen($keyword) < 2) Response::error('关键词至少2个字符');

        $result  = [];
        $kw      = '%' . $keyword . '%';

        if ($type === 'all' || $type === 'news') {
            $result['news'] = DB::fetchAll(
                "SELECT id, title, slug, summary, cover_image, source_name, published_at,
                        MATCH(title,summary,keywords) AGAINST(? IN BOOLEAN MODE) AS score
                 FROM news WHERE is_published=1 AND (title LIKE ? OR summary LIKE ? OR keywords LIKE ?)
                 ORDER BY score DESC, published_at DESC LIMIT 10 OFFSET ?",
                [$keyword . '*', $kw, $kw, $kw, $offset]
            );
        }

        if ($type === 'all' || $type === 'column') {
            $result['columns'] = DB::fetchAll(
                "SELECT id, title, slug, summary, cover_image, author, published_at
                 FROM `columns` WHERE is_published=1 AND (title LIKE ? OR summary LIKE ? OR keywords LIKE ?)
                 ORDER BY published_at DESC LIMIT 10 OFFSET ?",
                [$kw, $kw, $kw, $offset]
            );
        }

        Response::success($result);
    }
}
