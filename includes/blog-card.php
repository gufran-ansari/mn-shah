<?php
/**
 * Public blog partials shared by insights.php and insights-post.php:
 * article cards, the category filter bar and pagination.
 * Requires includes/blog.php. Cards deliberately carry no data-w-id / slide-* classes,
 * so they never depend on Webflow interactions to become visible.
 */
declare(strict_types=1);

require_once __DIR__ . '/blog.php';

const BLOG_DEFAULT_IMAGE = '/assets/images/69b0debefd0bbd24f62efe15_Image.png';
const BLOG_CARD_ARROW = '/assets/images/69b0e4c8a3a83b7229c421a3_Blog-Post-Arrow.png';

/** Featured image URL for a post, falling back to the site's default insights banner. */
function blog_post_image(array $post): string
{
    $url = blog_image_url((string) ($post['featured_image'] ?? ''));
    return $url !== '' ? $url : BLOG_DEFAULT_IMAGE;
}

/** <img> attributes (src, srcset, sizes, width/height) for a post's featured image. */
function blog_image_attrs(array $post, string $sizes): string
{
    $src = blog_post_image($post);
    $attrs = 'src="' . e($src) . '"';
    $srcset = blog_image_srcset($src);
    if ($srcset !== '') {
        $attrs .= ' srcset="' . e($srcset) . '" sizes="' . e($sizes) . '"';
    }
    if ($src === blog_image_url((string) $post['featured_image'])
        && !empty($post['featured_image_width']) && !empty($post['featured_image_height'])) {
        $attrs .= ' width="' . (int) $post['featured_image_width'] . '" height="' . (int) $post['featured_image_height'] . '"';
    }
    return $attrs;
}

/** One archive card: featured image, category pill, title, 20-word excerpt, author + date, arrow. */
function blog_card_html(array $post): string
{
    $url = post_url($post);
    $cat = post_category($post);
    $alt = trim((string) ($post['featured_image_alt'] ?? ''));
    $date = format_post_date((int) $post['publish_at']);
    $iso = date('c', (int) $post['publish_at']);

    return '<article class="article-card blog-card">'
        . '<div class="blog-card_media"><img ' . blog_image_attrs($post, '(max-width: 767px) 92vw, (max-width: 991px) 46vw, 400px')
        . ' loading="lazy" alt="' . e($alt) . '" class="blog-card_image"/></div>'
        . '<div class="article-card-t">'
        . '<div class="blog-card_meta"><a href="' . e(category_url($cat)) . '" class="blog-pill">' . e($cat['name']) . '</a></div>'
        . '<div class="is-font-plus-jakarta"><div class="text-weight-medium"><div class="text-size-large">'
        . '<h3 class="blog-card_title"><a href="' . e($url) . '" class="blog-card_link text-color-0d0d0d">' . e($post['title']) . '</a></h3>'
        . '</div></div></div>'
        . '<p class="blog-card_excerpt text-color-grey">' . e(excerpt_20_words($post)) . '</p>'
        . '</div>'
        . '<div class="article-card-b"><div class="article-flex blog-card_byline">'
        . '<div class="text-color-grey">' . e(post_author_name($post)) . '</div>'
        . '<div class="text-color-grey" aria-hidden="true"> <strong>•</strong> </div>'
        . '<div class="text-color-grey"><time datetime="' . e($iso) . '">' . e($date) . '</time></div>'
        . '</div><div class="article-icon"><img loading="lazy" src="' . BLOG_CARD_ARROW . '" alt="" class="image-main"/></div></div>'
        . '</article>';
}

/** Grid of cards (uses the Webflow .article-wrap-b 3/2/1-column grid). */
function blog_cards_html(array $posts): string
{
    $html = '';
    foreach ($posts as $post) {
        $html .= blog_card_html($post);
    }
    return '<div class="article-wrap-b blog-grid">' . $html . '</div>';
}

/**
 * Category filter bar: "All" plus every category that has public posts.
 * $activeId is the current category id (null on the main archive).
 */
function blog_filter_bar_html(?string $activeId, string $fragment = '#articles'): string
{
    $counts = category_post_counts(true);
    $links = '<a href="' . e(insights_url() . $fragment) . '" class="blog-filter_link' . ($activeId === null ? ' is-active" aria-current="page' : '') . '">All</a>';
    foreach (categories_all() as $cat) {
        $n = (int) ($counts[$cat['id']] ?? 0);
        if ($n === 0 && $cat['id'] !== $activeId) {
            continue;
        }
        $active = $cat['id'] === $activeId;
        $links .= '<a href="' . e(category_url($cat) . $fragment) . '" class="blog-filter_link' . ($active ? ' is-active" aria-current="page' : '') . '">'
            . e($cat['name']) . '<span class="blog-filter_count">' . $n . '</span></a>';
    }
    return '<nav class="blog-filter" aria-label="Filter articles by category">' . $links . '</nav>';
}

/** Previous / numbered / next links. Returns '' when there is only one page. */
function blog_pagination_html(int $page, int $pages, ?string $categorySlug, string $fragment = '#articles'): string
{
    if ($pages <= 1) {
        return '';
    }
    $url = static fn(int $n): string => e(insights_url($n, $categorySlug) . $fragment);
    $html = '<nav class="blog-pagination" aria-label="Pagination">';
    $html .= $page > 1
        ? '<a href="' . $url($page - 1) . '" rel="prev" class="secondary-cta blog-pagination_step"><span class="blog-pagination_arrow is-prev" aria-hidden="true"></span>Previous</a>'
        : '<span class="secondary-cta blog-pagination_step is-disabled" aria-disabled="true"><span class="blog-pagination_arrow is-prev" aria-hidden="true"></span>Previous</span>';
    $html .= '<div class="blog-pagination_pages">';
    $last = 0;
    for ($n = 1; $n <= $pages; $n++) {
        // First, last and the pages around the current one; gaps become an ellipsis.
        if ($n !== 1 && $n !== $pages && abs($n - $page) > 1) {
            continue;
        }
        if ($last && $n - $last > 1) {
            $html .= '<span class="blog-pagination_gap" aria-hidden="true">…</span>';
        }
        $html .= $n === $page
            ? '<span class="blog-pagination_num is-current" aria-current="page">' . $n . '</span>'
            : '<a href="' . $url($n) . '" class="blog-pagination_num" aria-label="Page ' . $n . '">' . $n . '</a>';
        $last = $n;
    }
    $html .= '</div>';
    $html .= $page < $pages
        ? '<a href="' . $url($page + 1) . '" rel="next" class="primary-cta blog-pagination_step">Next<span class="blog-pagination_arrow" aria-hidden="true"></span></a>'
        : '<span class="primary-cta blog-pagination_step is-disabled" aria-disabled="true">Next<span class="blog-pagination_arrow" aria-hidden="true"></span></span>';
    return $html . '</nav>';
}

/**
 * Numbered table-of-contents list for a single post. Items are [['id', 'text', 'level' => 1|2], ...]
 * from post_toc(); when the post uses H1s, the H2s after each H1 are nested under it.
 */
function blog_toc_list_html(array $items): string
{
    $link = static fn(array $it): string => '<a class="blog-toc_link" href="#' . e($it['id']) . '">' . e($it['text']) . '</a>';
    $hasH1 = (bool) array_filter($items, static fn($it) => (int) $it['level'] === 1 && empty($it['flat']));
    $html = '<ol class="blog-toc_list">';
    $open = false;   // a top-level <li> is open
    $openH1 = false; // ...and it is an H1, so following H2s nest under it
    $sub = false;
    foreach ($items as $it) {
        if ($hasH1 && (int) $it['level'] === 2 && empty($it['flat']) && $openH1) {
            if (!$sub) {
                $html .= '<ol class="blog-toc_list is-sub">';
                $sub = true;
            }
            $html .= '<li class="blog-toc_item">' . $link($it) . '</li>';
            continue;
        }
        if ($sub) {
            $html .= '</ol>';
            $sub = false;
        }
        if ($open) {
            $html .= '</li>';
        }
        $html .= '<li class="blog-toc_item">' . $link($it);
        $open = true;
        $openH1 = (int) $it['level'] === 1;
    }
    if ($sub) {
        $html .= '</ol>';
    }
    if ($open) {
        $html .= '</li>';
    }
    return $html . '</ol>';
}
