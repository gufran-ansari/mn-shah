<?php
declare(strict_types=1);
/**
 * Insights archive: /insights, /insights?page=N, /insights/category/<slug> (or ?category=<slug>).
 * Lists published posts newest first; markup follows the Webflow "Insights" page.
 */
require_once __DIR__ . '/includes/blog-card.php';

$catParam = isset($_GET['category']) && is_string($_GET['category']) ? strtolower(trim($_GET['category'])) : '';
$category = null;
if ($catParam !== '') {
    $category = preg_match('/^[a-z0-9-]{1,100}$/', $catParam) ? category_get_by_slug($catParam) : null;
    if (!$category) {
        require __DIR__ . '/404.php';
        exit;
    }
}
$pageParam = isset($_GET['page']) && is_string($_GET['page']) ? $_GET['page'] : '1';
$pageNum = preg_match('/^[1-9][0-9]{0,5}$/', $pageParam) ? (int) $pageParam : 1;

$result = posts_query(['status' => 'public', 'category' => $category['id'] ?? null, 'page' => $pageNum]);
$outOfRange = $pageNum > 1 && $pageNum > $result['pages'];
if ($outOfRange) {
    http_response_code(404);
}
$catSlug = $category['slug'] ?? null;

$title = $category ? $category['name'] . ' – Insights' : 'Insights';
if ($pageNum > 1) {
    $title .= ' – Page ' . $pageNum;
}
$bannerAbs = site_url(BLOG_DEFAULT_IMAGE);
$page = [
    'title'        => $title,
    'wf_page'      => '69ae7d5ce8bca9e3e3bbec62',
    'route'        => '/insights/',
    'nav_animated' => false,
    'description'  => $category
        ? 'Articles, updates and practical guidance on ' . $category['name'] . ' from M N Shah & Co., Chartered Accountants, Ahmedabad.'
        : 'Timely updates on taxation, regulatory changes and compliance requirements from M N Shah & Co., Chartered Accountants, Ahmedabad.',
    'canonical'    => site_url(insights_url($outOfRange ? 1 : $pageNum, $catSlug)),
    'robots'       => $outOfRange ? 'noindex' : '',
    'og_type'      => 'website',
    'og_image'     => $bannerAbs,
    'stylesheets'  => ['/assets/css/blog.css'],
    'head_extra'   => '<link rel="alternate" type="application/rss+xml" title="M N Shah &amp; Co. – Insights" href="/insights/feed/"/>' . "\n",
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

</style></div><?php require __DIR__ . '/includes/nav.php'; ?><main class="main-wrapper"><div data-wf--section-hero--variant="base" class="hero-section"><section class="section"><div class="padding-global"><div class="container-large"><div class="hero-wrp"><div class="hero_content"><div class="pill-wrap"><div data-w-id="f5026a43-66e3-7145-5009-10e8543ca114" class="text-color-color4"><div class="text-size-small">INSIGHTS &amp; RESOURCES</div></div><h1 data-w-id="f5026a43-66e3-7145-5009-10e8543ca117" class="heading-style-h2">Stay Informed. Stay Compliant.</h1></div><div data-w-id="1ef46c8c-9d15-46f4-5249-04ba03f898cb" class="hero_content-summary"><p>Access timely updates on taxation, regulatory changes and compliance requirements. Our insights are designed to help businesses make informed financial decisions and stay aligned with evolving regulations.</p></div></div><div data-w-id="f5026a43-66e3-7145-5009-10e8543ca11b" class="hero-cta-wrp"><a data-wf--cta---primary--variant="primary" data-w-id="9a5c6834-cd42-371a-cce8-113c98054ef5" href="/contact/#form" class="primary-cta w-variant-ce01f768-df1a-cfe9-8831-f72e40f4c17f w-inline-block"><div>Subscribe to Updates</div><div class="cta-icon w-variant-ce01f768-df1a-cfe9-8831-f72e40f4c17f"><img src="/assets/images/69b0ebeb5d918e3f2a4d68a8_Arrow_Right_MD.png" loading="lazy" alt="" class="image-m"/><img src="/assets/images/69b0ebeb5d918e3f2a4d68a8_Arrow_Right_MD.png" loading="lazy" alt="" class="image-m is-abs"/></div></a></div></div></div></div></section><section class="section"><div class="padding-section-medium padding-bottom"><img loading="lazy" src="/assets/images/69b0debefd0bbd24f62efe15_Image.png" alt="" sizes="(max-width: 2160px) 100vw, 2160px" srcset="/assets/images/69b0debefd0bbd24f62efe15_Image-p-500.png 500w, /assets/images/69b0debefd0bbd24f62efe15_Image-p-800.png 800w, /assets/images/69b0debefd0bbd24f62efe15_Image-p-1080.png 1080w, /assets/images/69b0debefd0bbd24f62efe15_Image-p-1600.png 1600w, /assets/images/69b0debefd0bbd24f62efe15_Image-p-2000.png 2000w, /assets/images/69b0debefd0bbd24f62efe15_Image.png 2160w" class="banner-image grow-in-15"/></div></section></div><div class="sticky-wrap"><section id="articles" class="section blog-archive"><div class="padding-section-medium"><div class="padding-global"><div class="container-large"><div class="articles-wrap"><div class="article-wrap-t"><div class="pill-wrap"><?php if ($category): ?><div class="text-color-color4 slide-bottom"><div class="text-size-small">CATEGORY</div></div><h2 class="text-color-343434 slide-bottom"><?= e($category['name']) ?></h2><p class="text-color-grey slide-bottom">Articles and updates filed under <?= e($category['name']) ?>. <a href="<?= e(insights_url()) ?>#articles" class="blog-inline-link">View all insights</a></p><?php else: ?><div class="text-color-color4 slide-bottom"><div class="text-size-small">LATEST ARTICLES</div></div><h2 class="text-color-343434 slide-bottom">Expert Insights on Tax &amp; Compliance</h2><p class="text-color-grey slide-bottom">We publish regular updates covering income tax amendments, GST notifications, compliance deadlines and advisory insights to support businesses across industries.</p><?php endif; ?></div></div><?= blog_filter_bar_html($category['id'] ?? null) ?>
<div class="blog-results" data-blog-results aria-live="polite"><?php if ($result['items']): ?><?= blog_cards_html($result['items']) ?>
<?= blog_pagination_html($result['page'], $result['pages'], $catSlug) ?>
<?php else: ?><div class="blog-empty"><div class="is-font-plus-jakarta"><div class="text-weight-medium"><div class="text-size-large"><div class="text-color-0d0d0d"><?php if ($outOfRange): ?>There are no articles on this page<?php elseif ($category): ?>No articles in <?= e($category['name']) ?> yet<?php else: ?>New insights are on the way<?php endif; ?></div></div></div></div><p class="text-color-grey"><?php if ($outOfRange || $category): ?>Browse our latest articles instead, or get in touch if you have a specific question.<?php else: ?>We are preparing updates on taxation, GST and compliance. In the meantime, our team is happy to answer your questions directly.<?php endif; ?></p><div class="blog-empty_actions"><?php if ($outOfRange || $category): ?><a href="<?= e(insights_url()) ?>#articles" class="secondary-cta">View all insights</a><?php endif; ?><a href="/contact/#form" class="primary-cta w-variant-ce01f768-df1a-cfe9-8831-f72e40f4c17f w-inline-block">Contact Us</a></div></div>
<?php endif; ?></div></div></div></div></div></section><div class="section_insight-competencies"><div class="padding-global"><div class="container-large"><div class="padding-section-large"><div><div class="values-wrap-t"><div class="pill-wrap"><div class="text-color-color4"><div class="text-size-small text-style-allcaps slide-bottom-15">Our Core Competencies</div></div><h2 class="text-color-0d0d0d slide-bottom-15">Comprehensive Financial &amp; Compliance Solutions</h2></div><div class="text-color-grey slide-bottom-15">Through flawless processes and innovative technology, we deliver specialized services across:</div></div><div class="insight-competencies_list slide-bottom-15"><div class="insight-competencies_item"><div class="insight-competencies_item-content"><h3 class="heading-style-h5 text-weight-medium">Advance Tax – Third Instalment</h3><p class="text-size-regular text-align-right">Payment of the third instalment of advance tax for applicable taxpayers under the Income Tax Act.</p></div><div id="w-node-df2a3544-4ca0-6001-85e3-5f70e516c2ee-e3bbec62" class="insight-competencies_middle"><div class="insight-competencies_middle-circle"></div></div><div class="insight-competencies_item-tag"><div class="text-block">January</div></div></div><div class="insight-competencies_item"><div class="insight-competencies_item-tag"><div class="text-block is-left">January</div></div><div class="insight-competencies_middle"><div class="insight-competencies_middle-circle"></div></div><div class="insight-competencies_item-content is-right"><h3 class="heading-style-h5 text-weight-medium">TDS/TCS Return Filing</h3><p class="text-size-regular">Quarterly filing of tax deducted or collected at source as per prescribed regulations.</p></div></div><div class="insight-competencies_item"><div class="insight-competencies_item-content"><h3 class="heading-style-h5 text-weight-medium">Advance Tax – Final Instalment</h3><p class="text-size-regular text-align-right">Final advance tax payment for the financial year to avoid interest liabilities under Sections 234B and 234C.</p></div><div id="w-node-_71e5b3ae-a91c-80d7-d8b4-47688466760b-e3bbec62" class="insight-competencies_middle"><div class="insight-competencies_middle-circle"></div></div><div class="insight-competencies_item-tag"><div class="text-block">March</div></div></div><div class="insight-competencies_item"><div class="insight-competencies_item-tag"><div class="text-block is-left">April</div></div><div class="insight-competencies_middle"><div class="insight-competencies_middle-circle"></div></div><div class="insight-competencies_item-content is-right"><h3 class="heading-style-h5 text-weight-medium">GST Annual Return (If Applicable)</h3><p class="text-size-regular">Filing of annual GST return for eligible registered businesses as per compliance requirements.</p></div></div><div class="insight-competencies_item"><div class="insight-competencies_item-content"><h3 class="heading-style-h5 text-weight-medium">GSTR-3B Filing</h3><p class="text-size-regular text-align-right">Monthly summary return for GST-registered businesses detailing outward and inward supplies.</p></div><div id="w-node-ebddbe42-1408-7cd7-5c36-285dbfb51b55-e3bbec62" class="insight-competencies_middle"><div class="insight-competencies_middle-circle"></div></div><div class="insight-competencies_item-tag"><div class="text-block">May</div></div></div><div class="insight-competencies_item"><div class="insight-competencies_item-tag"><div class="text-block is-left">June</div></div><div class="insight-competencies_middle"><div class="insight-competencies_middle-circle"></div></div><div class="insight-competencies_item-content is-right"><h3 class="heading-style-h5 text-weight-medium">Income Tax Return Preparation Period Begins</h3><p class="text-size-regular">Businesses and individuals should begin compiling financial documents for timely income tax filing.</p></div></div><div class="div-block-17"></div></div></div></div></div></div></div><section class="section"><div class="padding-section-medium"><div class="padding-global"><div class="container-large"><div class="compliance-wrap"><div class="compliance-left"><div class="pill-wrap"><div class="text-color-color4"><div class="text-size-small slide-bottom-15">GUIDES &amp; DOWNLOADS</div></div><h2 class="text-color-343434 slide-bottom-15">Compliance Tools &amp; Regulatory Guides</h2></div><p class="text-color-grey slide-bottom-15">We publish regular updates covering income tax amendments, GST notifications, compliance deadlines and advisory insights to support businesses across industries.</p></div><div class="compliance-right"><div class="compliance-card slide-bottom-15"><div class="compliance-card-t"><div class="text-size-large"><div class="text-color-grey">01</div></div><div class="text-weight-medium"><div class="text-size-large"><div class="text-color-0d0d0d">GST Compliance Checklist for Businesses</div></div></div></div><a data-wf--cta---primary--variant="secondary" data-w-id="9a5c6834-cd42-371a-cce8-113c98054ef5" href="#" class="primary-cta w-variant-392d3ab3-cca0-708c-7c53-d2be08d3efca w-inline-block"><div>Download</div><div class="cta-icon w-variant-392d3ab3-cca0-708c-7c53-d2be08d3efca"><img src="/assets/images/69b0ebeb5d918e3f2a4d68a8_Arrow_Right_MD.png" loading="lazy" alt="" class="image-m"/><img src="/assets/images/69b0ebeb5d918e3f2a4d68a8_Arrow_Right_MD.png" loading="lazy" alt="" class="image-m is-abs"/></div></a></div><div class="compliance-card slide-bottom-15"><div class="compliance-card-t"><div class="text-size-large"><div class="text-color-grey">02</div></div><div class="text-weight-medium"><div class="text-size-large"><div class="text-color-0d0d0d">Income Tax Filing Guide (FY 2024–25)</div></div></div></div><a data-wf--cta---primary--variant="secondary" data-w-id="9a5c6834-cd42-371a-cce8-113c98054ef5" href="#" class="primary-cta w-variant-392d3ab3-cca0-708c-7c53-d2be08d3efca w-inline-block"><div>Download</div><div class="cta-icon w-variant-392d3ab3-cca0-708c-7c53-d2be08d3efca"><img src="/assets/images/69b0ebeb5d918e3f2a4d68a8_Arrow_Right_MD.png" loading="lazy" alt="" class="image-m"/><img src="/assets/images/69b0ebeb5d918e3f2a4d68a8_Arrow_Right_MD.png" loading="lazy" alt="" class="image-m is-abs"/></div></a></div><div class="compliance-card slide-bottom-15"><div class="compliance-card-t"><div class="text-size-large"><div class="text-color-grey">03</div></div><div class="text-weight-medium"><div class="text-size-large"><div class="text-color-0d0d0d">ROC Filing Preparation Checklist</div></div></div></div><a data-wf--cta---primary--variant="secondary" data-w-id="9a5c6834-cd42-371a-cce8-113c98054ef5" href="#" class="primary-cta w-variant-392d3ab3-cca0-708c-7c53-d2be08d3efca w-inline-block"><div>Download</div><div class="cta-icon w-variant-392d3ab3-cca0-708c-7c53-d2be08d3efca"><img src="/assets/images/69b0ebeb5d918e3f2a4d68a8_Arrow_Right_MD.png" loading="lazy" alt="" class="image-m"/><img src="/assets/images/69b0ebeb5d918e3f2a4d68a8_Arrow_Right_MD.png" loading="lazy" alt="" class="image-m is-abs"/></div></a></div></div></div></div></div></div></section><section class="section"><div class="padding-section-medium padding-bottom"><div class="padding-global"><div class="container-large"><div class="testimonial-wrap"><div class="pill-wrap"><div class="text-color-color4"><div class="text-size-small slide-bottom-15">TESTIMONIAL</div></div><h2 class="text-color-343434 slide-bottom-15">What Our Client Say</h2></div><div class="testimonial-grid"><div class="testimonial-item slide-bottom-15"><div class="text-color-grey">“Their proactive approach to compliance has significantly reduced our financial risks.”</div><div class="testimonial-author"><img src="/assets/images/69b0f10d5aa83ec55917eb64_Author-Image.avif" loading="lazy" alt="" class="testimonial-img"/><div class="author-desc"><div class="is-font-plus-jakarta"><div class="text-weight-medium"><div class="text-color-0d0d0d">Dan Oster</div></div></div><div class="is-font-plus-jakarta"><div class="text-size-small"><div class="text-color-color4">Director, Manufacturing Company</div></div></div></div></div></div><div class="testimonial-item slide-bottom-15"><div class="text-color-grey">“Reliable, knowledgeable and always accessible when we need guidance.”</div><div class="testimonial-author"><img src="/assets/images/69b0f3585d7fb1180df5d20c_test-2.avif" loading="lazy" alt="" class="testimonial-img"/><div class="author-desc"><div class="is-font-plus-jakarta"><div class="text-weight-medium"><div class="text-color-0d0d0d">Doreen Oster</div></div></div><div class="is-font-plus-jakarta"><div class="text-size-small"><div class="text-color-color4">Founder, E-commerce Business</div></div></div></div></div></div></div></div></div></div></div></section><section class="section"><div class="padding-section-medium"><div class="padding-global"><div class="container-large"><div class="challenges-wrap"><div class="pill-wrap"><div class="text-color-color4"><div class="text-size-small slide-bottom-15">CLIENT SUCCESS</div></div><h2 class="text-color-343434 slide-bottom-15">Delivering Measurable Results</h2></div><div class="challenges-wrap-b"><div class="challenges-card slide-bottom-15"><div class="challenges-icon-wrap"><img loading="lazy" src="/assets/images/69b0f5994bd11c3d37ca7b31_solar_user-bold.png" alt="" class="challenges-icon"/><div class="text-weight-medium"><div class="text-size-large"><div class="text-color-0d0d0d">Client Background</div></div></div></div><div class="text-color-grey">Mid-sized manufacturing company facing compliance delays.</div></div><div class="challenges-card slide-bottom-15"><div class="challenges-icon-wrap"><img loading="lazy" src="/assets/images/69b0f59914feac623fbbd3ec_ic_round-report-problem.png" alt="" class="challenges-icon"/><div class="text-weight-medium"><div class="text-size-large"><div class="text-color-0d0d0d">Challenge</div></div></div></div><div class="text-color-grey">Recurring discrepancies in financial reporting and delayed audit completion.</div></div><div class="challenges-card slide-bottom-15"><div class="challenges-icon-wrap"><img loading="lazy" src="/assets/images/69b0f59981a3d90830faaeb0_tabler_bulb-filled.png" alt="" class="challenges-icon"/><div class="text-weight-medium"><div class="text-size-large"><div class="text-color-0d0d0d">Solution</div></div></div></div><div class="text-color-grey">Implemented structured audit processes and compliance monitoring system.</div></div><div class="challenges-card slide-bottom-15"><div class="challenges-icon-wrap"><img loading="lazy" src="/assets/images/69b0f5993a0a20795116a642_lets-icons_check-fill.png" alt="" class="challenges-icon"/><div class="text-weight-medium"><div class="text-size-large"><div class="text-color-0d0d0d">Results</div></div></div></div><div class="text-color-grey">Improved reporting accuracy and timely regulatory filings within one financial cycle.</div></div></div></div></div></div></div></section><div class="z-index-1"><div class="z-index-2"><section class="section"><div class="padding-global"><div class="container-large"><div class="cta-wrap"><div class="cta-content"><div class="pill-wrap"><div class="text-style-allcaps"><div class="text-size-small slide-bottom">STAY CONNECTED</div></div><h2 class="heading-style-h2 slide-bottom">Let’s Simplify Your Financial Compliance</h2></div><p class="slide-bottom">Subscribe to receive important tax notifications, compliance reminders and advisory insights directly in your inbox.</p></div><div class="hero-cta-wrp slide-bottom-15"><a data-wf--cta---primary--variant="primary" data-w-id="9a5c6834-cd42-371a-cce8-113c98054ef5" href="/contact/#form" class="primary-cta w-variant-ce01f768-df1a-cfe9-8831-f72e40f4c17f w-inline-block"><div>Schedule a Consultation</div><div class="cta-icon w-variant-ce01f768-df1a-cfe9-8831-f72e40f4c17f"><img src="/assets/images/69b0ebeb5d918e3f2a4d68a8_Arrow_Right_MD.png" loading="lazy" alt="" class="image-m"/><img src="/assets/images/69b0ebeb5d918e3f2a4d68a8_Arrow_Right_MD.png" loading="lazy" alt="" class="image-m is-abs"/></div></a></div></div></div></div></section></div><img loading="lazy" src="/assets/images/69b0f92aa25bd69060c83e27_Background-Image.avif" alt="" sizes="(max-width: 2160px) 100vw, 2160px" srcset="/assets/images/69b0f92aa25bd69060c83e27_Background-Image-p-500.avif 500w, /assets/images/69b0f92aa25bd69060c83e27_Background-Image-p-800.avif 800w, /assets/images/69b0f92aa25bd69060c83e27_Background-Image-p-1080.avif 1080w, /assets/images/69b0f92aa25bd69060c83e27_Background-Image-p-1600.avif 1600w, /assets/images/69b0f92aa25bd69060c83e27_Background-Image-p-2000.avif 2000w, /assets/images/69b0f92aa25bd69060c83e27_Background-Image.avif 2160w" class="background-image"/></div><?php require __DIR__ . '/includes/footer.php'; ?></div></main></div><script src="/assets/js/jquery-3.5.1.min.dc5e7f18c8.js" type="text/javascript"></script><script src="/assets/js/webflow.schunk.36b8fb49256177c8.js" type="text/javascript"></script><script src="/assets/js/webflow.schunk.5aaf8a1a22b05d61.js" type="text/javascript"></script><script src="/assets/js/webflow.schunk.b1f2403021edb137.js" type="text/javascript"></script><script src="/assets/js/webflow.aee9eee8.478fe2cfc216f26e.js" type="text/javascript"></script><script src="/assets/js/lenis.min.js"></script>
<!-- [Attributes by Finsweet] Disable scrolling -->
<script defer src="/assets/js/scrolldisable.js"></script>
<script defer src="/assets/js/blog-filter.js"></script>

<script>
  const lenis = new Lenis({
    autoRaf: true,
  });
</script>
</body>
</html>
