<?php
declare(strict_types=1);
/** RSS 2.0 feed of the 20 latest published insights: /insights/feed */
require_once __DIR__ . '/includes/blog.php';

/** Escape text for XML and drop characters XML 1.0 does not allow. */
function feed_x(string $s): string
{
    $s = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/', '', $s) ?? '';
    return htmlspecialchars($s, ENT_XML1 | ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** Post HTML for feed readers: root-relative links/images made absolute, safe inside CDATA. */
function feed_content(string $html): string
{
    $html = preg_replace_callback('/\b(href|src)="\/(?!\/)([^"]*)"/', static fn($m) => $m[1] . '="' . site_url('/' . $m[2]) . '"', $html) ?? '';
    $html = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/', '', $html) ?? '';
    return '<![CDATA[' . str_replace(']]>', ']]]]><![CDATA[>', $html) . ']]>';
}

$posts = posts_latest(20);
$updated = $posts ? max(array_map(static fn($p) => max((int) $p['updated_at'], (int) $p['publish_at']), $posts)) : time();

header('Content-Type: application/rss+xml; charset=utf-8');
header('X-Content-Type-Options: nosniff');
if (site_config()['noindex'] ?? true) {
    header('X-Robots-Tag: noindex, nofollow');
}
echo '<?xml version="1.0" encoding="UTF-8"?>', "\n";
?>
<rss version="2.0" xmlns:atom="http://www.w3.org/2005/Atom" xmlns:content="http://purl.org/rss/1.0/modules/content/" xmlns:dc="http://purl.org/dc/elements/1.1/">
<channel>
  <title>M N Shah &amp; Co. – Insights</title>
  <link><?= feed_x(site_url('/insights/')) ?></link>
  <atom:link href="<?= feed_x(site_url('/insights/feed/')) ?>" rel="self" type="application/rss+xml"/>
  <description>Updates on taxation, GST, regulatory changes and compliance from M N Shah &amp; Co., Chartered Accountants, Ahmedabad.</description>
  <language>en-in</language>
  <lastBuildDate><?= feed_x(date(DATE_RSS, $updated)) ?></lastBuildDate>
<?php foreach ($posts as $post):
    $url = post_url($post, true);
    $image = blog_image_url($post['featured_image']); ?>
  <item>
    <title><?= feed_x($post['title']) ?></title>
    <link><?= feed_x($url) ?></link>
    <guid isPermaLink="true"><?= feed_x($url) ?></guid>
    <pubDate><?= feed_x(date(DATE_RSS, (int) $post['publish_at'])) ?></pubDate>
    <dc:creator><?= feed_x(post_author_name($post)) ?></dc:creator>
    <category><?= feed_x(post_category($post)['name']) ?></category>
    <description><?= feed_x(post_excerpt($post, 40)) ?></description>
    <content:encoded><?= feed_content(($image !== '' ? '<p><img src="' . e($image) . '" alt="' . e($post['featured_image_alt']) . '"/></p>' : '') . $post['content']) ?></content:encoded>
  </item>
<?php endforeach; ?>
</channel>
</rss>
