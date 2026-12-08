<?php
declare(strict_types=1);
/** Dynamic XML sitemap: /sitemap.xml — static pages, category archives and published insights. */
require_once __DIR__ . '/includes/blog.php';

$urls = [];
foreach (sitemap_static_pages() as $p) {
    $urls[] = ['loc' => site_url($p['path']), 'lastmod' => $p['lastmod']];
}

$posts = posts_query(['status' => 'public', 'per_page' => 0])['items'];
$catLatest = [];
foreach ($posts as $post) {
    $mod = max((int) $post['updated_at'], (int) $post['publish_at']);
    $urls[] = ['loc' => post_url($post, true), 'lastmod' => $mod];
    $cid = post_category($post)['id'];
    $catLatest[$cid] = max($catLatest[$cid] ?? 0, $mod);
}
foreach (categories_all() as $cat) {
    if (isset($catLatest[$cat['id']])) {
        $urls[] = ['loc' => category_url($cat, true), 'lastmod' => $catLatest[$cat['id']]];
    }
}

header('Content-Type: application/xml; charset=utf-8');
header('X-Content-Type-Options: nosniff');
if (site_config()['noindex'] ?? true) {
    header('X-Robots-Tag: noindex, nofollow');
}
echo '<?xml version="1.0" encoding="UTF-8"?>', "\n";
echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">', "\n";
foreach ($urls as $u) {
    echo '  <url><loc>', htmlspecialchars($u['loc'], ENT_XML1 | ENT_QUOTES, 'UTF-8'), '</loc>';
    if (!empty($u['lastmod'])) {
        echo '<lastmod>', date('c', (int) $u['lastmod']), '</lastmod>';
    }
    echo "</url>\n";
}
echo "</urlset>\n";
