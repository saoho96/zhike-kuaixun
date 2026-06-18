<?php
/**
 * SEO站点地图接口
 * backend/api/SeoApi.php
 */
require_once CORE_PATH . '/DB.php';

class SeoApi
{
    public function sitemap(array $vars = []): void
    {
        $file = ROOT_PATH . '/../frontend/pc/sitemap.xml';
        if (file_exists($file)) {
            header('Content-Type: application/xml; charset=utf-8');
            readfile($file);
            exit;
        }
        // 动态生成
        $config  = DB::fetchOne("SELECT `value` FROM sys_config WHERE `key`='site_url'");
        $siteUrl = $config['value'] ?? 'https://your-domain.com';

        header('Content-Type: application/xml; charset=utf-8');
        echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
        echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";

        $news = DB::fetchAll("SELECT slug, published_at FROM news WHERE is_published=1 ORDER BY published_at DESC LIMIT 2000");
        foreach ($news as $n) {
            echo "  <url><loc>{$siteUrl}/news/{$n['slug']}</loc><lastmod>" . date('Y-m-d', strtotime($n['published_at'])) . "</lastmod></url>\n";
        }
        echo '</urlset>';
        exit;
    }
}
