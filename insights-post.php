<?php
declare(strict_types=1);
/**
 * Single insight: /insights/<slug>. Unknown or unpublished posts are 404s, except that
 * ?preview=1 shows drafts/scheduled posts to a logged-in user allowed to preview them.
 * Markup follows the Webflow "Insights internal" page.
 */
require_once __DIR__ . '/includes/blog-card.php';

$slug = isset($_GET['slug']) && is_string($_GET['slug']) ? $_GET['slug'] : '';
$post = preg_match(BLOG_SLUG_RE, $slug) ? post_get_by_slug($slug) : null;
$isPreview = false;
if ($post && !post_is_public($post)) {
    $viewer = null;
    if (isset($_GET['preview'])) {
        // Only touches the session when the visitor already has an admin session cookie.
        require_once __DIR__ . '/includes/auth.php';
        $viewer = auth_peek_user();
    }
    if ($viewer && user_can($viewer, 'preview_post', $post)) {
        $isPreview = true;
        header('Cache-Control: no-store, private');
    } else {
        $post = null;
    }
}
if (!$post) {
    require __DIR__ . '/404.php';
    exit;
}

$cat = post_category($post);
$author = post_author_name($post);
$image = blog_post_image($post);
$imageAbs = preg_match('#^https?://#i', $image) ? $image : site_url($image);
$canonical = post_url($post, true);
$description = trim((string) $post['seo_description']);
if ($description === '') {
    $description = post_excerpt($post, 30);
}
$seoTitle = trim((string) $post['seo_title']) !== '' ? trim((string) $post['seo_title']) : $post['title'];
$published = date('c', (int) $post['publish_at']);
$modified = date('c', (int) max($post['updated_at'], $post['publish_at']));

$jsonLd = [
    '@context' => 'https://schema.org',
    '@type' => 'BlogPosting',
    'headline' => utf8_substr($post['title'], 110),
    'description' => $description,
    'image' => [$imageAbs],
    'datePublished' => $published,
    'dateModified' => $modified,
    'author' => $post['author_id'] ? ['@type' => 'Person', 'name' => $author] : ['@type' => 'Organization', 'name' => $author],
    'publisher' => [
        '@type' => 'Organization',
        'name' => 'M N Shah & Co.',
        'logo' => ['@type' => 'ImageObject', 'url' => site_url('/assets/images/69e758290cec446541c15978_logo-16-.png')],
    ],
    'mainEntityOfPage' => ['@type' => 'WebPage', '@id' => $canonical],
    'articleSection' => $cat['name'],
];
$faqs = $post['faqs'];
$faqLd = '';
if ($faqs) {
    $faqLd = '<script type="application/ld+json">'
        . json_encode([
            '@context'   => 'https://schema.org',
            '@type'      => 'FAQPage',
            'mainEntity' => array_map(static fn(array $f): array => [
                '@type'          => 'Question',
                'name'           => $f['q'],
                'acceptedAnswer' => ['@type' => 'Answer', 'text' => $f['a']],
            ], $faqs),
        ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_INVALID_UTF8_SUBSTITUTE)
        . '</script>' . "\n";
}
$headExtra = '<meta content="' . e($published) . '" property="article:published_time"/>' . "\n"
    . '<meta content="' . e($modified) . '" property="article:modified_time"/>' . "\n"
    . '<meta content="' . e($cat['name']) . '" property="article:section"/>' . "\n"
    . '<link rel="alternate" type="application/rss+xml" title="M N Shah &amp; Co. – Insights" href="/insights/feed/"/>' . "\n"
    . '<script type="application/ld+json">'
    . json_encode($jsonLd, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_INVALID_UTF8_SUBSTITUTE)
    . '</script>' . "\n"
    . $faqLd;

$toc = post_toc((string) $post['content']); /* content was sanitized by post_save() */
$tocItems = $toc['items'];
if ($faqs) {
    $tocItems[] = ['id' => 'faqs', 'text' => 'FAQs', 'level' => 1, 'flat' => true]; // always top level
}
$hasToc = count($tocItems) >= 2;
$latest = posts_latest(3, [$post['id']]);
$page = [
    'title'        => $seoTitle,
    'wf_page'      => '69b10224e053f8ce2d3f327c',
    'route'        => '/insights/',
    'nav_animated' => false,
    'description'  => $description,
    'canonical'    => $canonical,
    'robots'       => $isPreview ? 'noindex, nofollow' : '',
    'og_type'      => 'article',
    'og_image'     => $imageAbs,
    'stylesheets'  => ['/assets/css/blog.css'],
    'head_extra'   => $headExtra,
];
require __DIR__ . '/includes/head.php';
?>
</head>
<body><div class="page-wrapper"><div class="global-styles w-embed"><style>

/* Make text look crisper and more legible in all browsers */
body {
  -webkit-font-smoothing: antialiased;
  -moz-osx-font-smoothing: grayscale;
  font-smoothing: antialiased;
  text-rendering: optimizeLegibility;
}

/* Focus state style for keyboard navigation for the focusable elements */
*[tabindex]:focus-visible,
  input[type="file"]:focus-visible {
   outline: 0.125rem solid #4d65ff;
   outline-offset: 0.125rem;
}

/* Set color style to inherit */
.inherit-color * {
    color: inherit;
}

/* Get rid of top margin on first element in any rich text element */
.w-richtext > :not(div):first-child, .w-richtext > div:first-child > :first-child {
  margin-top: 0 !important;
}

/* Get rid of bottom margin on last element in any rich text element */
.w-richtext>:last-child, .w-richtext ol li:last-child, .w-richtext ul li:last-child {
	margin-bottom: 0 !important;
}


/* Make sure containers never lose their center alignment */
.container-medium,.container-small, .container-large {
	margin-right: auto !important;
  margin-left: auto !important;
}

/* 
Make the following elements inherit typography styles from the parent and not have hardcoded values. 
Important: You will not be able to style for example "All Links" in Designer with this CSS applied.
Uncomment this CSS to use it in the project. Leave this message for future hand-off.
*/
/*
a,
.w-input,
.w-select,
.w-tab-link,
.w-nav-link,
.w-dropdown-btn,
.w-dropdown-toggle,
.w-dropdown-link {
  color: inherit;
  text-decoration: inherit;
  font-size: inherit;
}
*/

/* Apply "..." after 3 lines of text */
.text-style-3lines {
	display: -webkit-box;
	overflow: hidden;
	-webkit-line-clamp: 3;
	-webkit-box-orient: vertical;
}

/* Apply "..." after 2 lines of text */
.text-style-2lines {
	display: -webkit-box;
	overflow: hidden;
	-webkit-line-clamp: 2;
	-webkit-box-orient: vertical;
}

/* These classes are never overwritten */
.hide {
  display: none !important;
}

@media screen and (max-width: 991px) {
    .hide, .hide-tablet {
        display: none !important;
    }
}
  @media screen and (max-width: 767px) {
    .hide-mobile-landscape{
      display: none !important;
    }
}
  @media screen and (max-width: 479px) {
    .hide-mobile{
      display: none !important;
    }
}
 
.margin-0 {
  margin: 0rem !important;
}
  
.padding-0 {
  padding: 0rem !important;
}

.spacing-clean {
padding: 0rem !important;
margin: 0rem !important;
}

.margin-top {
  margin-right: 0rem !important;
  margin-bottom: 0rem !important;
  margin-left: 0rem !important;
}

.padding-top {
  padding-right: 0rem !important;
  padding-bottom: 0rem !important;
  padding-left: 0rem !important;
}
  
.margin-right {
  margin-top: 0rem !important;
  margin-bottom: 0rem !important;
  margin-left: 0rem !important;
}

.padding-right {
  padding-top: 0rem !important;
  padding-bottom: 0rem !important;
  padding-left: 0rem !important;
}

.margin-bottom {
  margin-top: 0rem !important;
  margin-right: 0rem !important;
  margin-left: 0rem !important;
}

.padding-bottom {
  padding-top: 0rem !important;
  padding-right: 0rem !important;
  padding-left: 0rem !important;
}

.margin-left {
  margin-top: 0rem !important;
  margin-right: 0rem !important;
  margin-bottom: 0rem !important;
}
  
.padding-left {
  padding-top: 0rem !important;
  padding-right: 0rem !important;
  padding-bottom: 0rem !important;
}
  
.margin-horizontal {
  margin-top: 0rem !important;
  margin-bottom: 0rem !important;
}

.padding-horizontal {
  padding-top: 0rem !important;
  padding-bottom: 0rem !important;
}

.margin-vertical {
  margin-right: 0rem !important;
  margin-left: 0rem !important;
}
  
.padding-vertical {
  padding-right: 0rem !important;
  padding-left: 0rem !important;
}

</style></div><?php require __DIR__ . '/includes/nav.php'; ?><main class="main-wrapper"><section class="section"><div class="insights-hero-padding"><div class="padding-global"><div class="container-nav"><img class="banner-image blog-post_banner grow-in-15" <?= blog_image_attrs($post, '(max-width: 1400px) 100vw, 1320px') ?> alt="<?= e($post['featured_image_alt']) ?>" fetchpriority="high"/></div></div></div></section><section class="section"><div class="padding-global"><div class="padding-section-medium"><div class="container-nav"><article class="insights-wrap blog-post"><?php if ($isPreview): ?><div class="blog-preview-note" role="status"><strong>Preview</strong> – this <?= e(strtolower(post_status_label($post))) ?> post is not visible to the public<?= post_status($post) === 'scheduled' ? ' until ' . e(format_post_date((int) $post['publish_at'], 'j M Y, g:i a')) : '' ?>. <a href="/admin/post-edit/?id=<?= e($post['id']) ?>">Edit post</a></div><?php endif; ?><div class="insights-wrap-t"><a href="<?= e(category_url($cat)) ?>" class="blog-pill is-large slide-bottom-15"><?= e($cat['name']) ?></a><h1 class="heading-style-h2 slide-bottom-15"><?= e($post['title']) ?></h1><div class="insights-details slide-bottom-15"><div class="text-weight-bold"><div class="text-size-xmedium"><div class="text-color-2d3748_800">Written by <?= e($author) ?></div></div></div><div class="text-size-xmedium"><div class="text-color-718096_600"><time datetime="<?= e($published) ?>"><?= e(format_post_date((int) $post['publish_at'])) ?></time></div></div><div class="text-size-xmedium"><div class="text-color-718096_600"><?= post_reading_minutes($post) ?> min read</div></div></div></div><div class="blog-post_layout<?= $hasToc ? ' has-toc' : '' ?>"><?php if ($hasToc): ?><aside class="blog-toc"><div class="blog-toc_box" data-toc><div class="blog-toc_header"><div class="blog-toc_title" id="blog-toc-title">Table of Contents</div><button type="button" class="blog-toc_toggle" aria-expanded="true" aria-controls="blog-toc-body" aria-label="Hide table of contents" data-toc-toggle hidden><svg viewBox="0 0 16 16" width="16" height="16" aria-hidden="true" focusable="false"><path d="M3.5 10.5 8 6l4.5 4.5" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg></button></div><nav class="blog-toc_body" id="blog-toc-body" aria-labelledby="blog-toc-title"><?= blog_toc_list_html($tocItems) ?></nav></div></aside><?php endif; ?><div class="blog-post_content"><div class="blog-richtext"><?= $toc['html'] ?></div><?php if ($faqs): ?><section class="blog-faq" aria-labelledby="faqs"><h2 class="blog-faq_title" id="faqs">FAQs</h2><div class="blog-faq_list"><?php foreach ($faqs as $i => $f): ?><details class="blog-faq_item" id="faq-<?= $i + 1 ?>"<?= $i === 0 ? ' open' : '' ?>><summary class="blog-faq_q"><span class="blog-faq_q-text"><?= e($f['q']) ?></span><span class="blog-faq_icon" aria-hidden="true"></span></summary><div class="blog-faq_a"><?php foreach (preg_split("/\n{2,}/", $f['a']) as $para): ?><p><?= nl2br(e($para), false) ?></p><?php endforeach; ?></div></details><?php endforeach; ?></div></section><?php endif; ?></div></div><div class="blog-post_footer"><a href="<?= e(insights_url()) ?>" class="secondary-cta blog-pagination_step"><span class="blog-pagination_arrow is-prev" aria-hidden="true"></span>All insights</a><div class="blog-post_footer-cat"><span class="text-color-grey">Filed under</span> <a href="<?= e(category_url($cat)) ?>" class="blog-pill"><?= e($cat['name']) ?></a></div></div></article></div></div></div></section><?php if ($latest): ?><section class="section"><div class="padding-section-medium"><div class="padding-global"><div class="container-nav"><div class="articles-wrap"><div class="article-wrap-t"><div class="pill-wrap"><div class="text-color-color4 slide-bottom"><div class="text-size-small">LATEST ARTICLES</div></div><h2 class="text-color-343434 slide-bottom">Expert Insights on Tax &amp; Compliance</h2><p class="text-color-grey slide-bottom">We publish regular updates covering income tax amendments, GST notifications, compliance deadlines and advisory insights to support businesses across industries.</p></div></div><?= blog_cards_html($latest) ?></div></div></div></div></section><?php endif; ?><div class="z-index-1"><div class="z-index-2"><section class="section"><div class="padding-global"><div class="container-nav"><div class="cta-wrap"><div class="cta-content"><div class="pill-wrap"><div class="text-style-allcaps"><div class="text-size-small slide-bottom">STAY CONNECTED</div></div><h2 class="heading-style-h2 slide-bottom">Let’s Simplify Your Financial Compliance</h2></div><p class="slide-bottom">Subscribe to receive important tax notifications, compliance reminders and advisory insights directly in your inbox.</p></div><div class="hero-cta-wrp slide-bottom-15"><a data-wf--cta---primary--variant="primary" data-w-id="9a5c6834-cd42-371a-cce8-113c98054ef5" href="/contact/#form" class="primary-cta w-variant-ce01f768-df1a-cfe9-8831-f72e40f4c17f w-inline-block"><div>Schedule a Consultation</div><div class="cta-icon w-variant-ce01f768-df1a-cfe9-8831-f72e40f4c17f"><img src="/assets/images/69b0ebeb5d918e3f2a4d68a8_Arrow_Right_MD.png" loading="lazy" alt="" class="image-m"/><img src="/assets/images/69b0ebeb5d918e3f2a4d68a8_Arrow_Right_MD.png" loading="lazy" alt="" class="image-m is-abs"/></div></a></div></div></div></div></section></div><img loading="lazy" src="/assets/images/69b103cef4437cfd7b449aa9_Background-Image--1-.avif" alt="" sizes="(max-width: 2160px) 100vw, 2160px" srcset="/assets/images/69b103cef4437cfd7b449aa9_Background-Image--1--p-500.avif 500w, /assets/images/69b103cef4437cfd7b449aa9_Background-Image--1--p-800.avif 800w, /assets/images/69b103cef4437cfd7b449aa9_Background-Image--1--p-1080.avif 1080w, /assets/images/69b103cef4437cfd7b449aa9_Background-Image--1--p-1600.avif 1600w, /assets/images/69b103cef4437cfd7b449aa9_Background-Image--1--p-2000.avif 2000w, /assets/images/69b103cef4437cfd7b449aa9_Background-Image--1-.avif 2160w" class="background-image"/></div><?php require __DIR__ . '/includes/footer.php'; ?></main></div><script src="/assets/js/jquery-3.5.1.min.dc5e7f18c8.js" type="text/javascript"></script><script src="/assets/js/webflow.schunk.36b8fb49256177c8.js" type="text/javascript"></script><script src="/assets/js/webflow.schunk.5aaf8a1a22b05d61.js" type="text/javascript"></script><script src="/assets/js/webflow.schunk.b1f2403021edb137.js" type="text/javascript"></script><script src="/assets/js/webflow.aee9eee8.478fe2cfc216f26e.js" type="text/javascript"></script><script src="/assets/js/lenis.min.js"></script>
<?php if ($hasToc): ?><script src="/assets/js/blog-toc.js" defer></script><?php endif; ?>
<!-- [Attributes by Finsweet] Disable scrolling -->
<script defer src="/assets/js/scrolldisable.js"></script>

<script>
  const lenis = new Lenis({
    autoRaf: true,
  });
</script>
</body>
</html>
