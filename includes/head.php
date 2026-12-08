<?php
/** Shared <head>. Set $page['title'], $page['wf_page'] (Webflow page id, needed for interactions) before including. */
require_once __DIR__ . '/functions.php';
$__t = e($page['title'] ?? 'M N Shah & Co.');
if (site_config()['noindex'] ?? true) {
    // Site not live yet: keep every page out of search results (see 'noindex' in includes/config.php).
    $page['robots'] = 'noindex, nofollow';
    if (!headers_sent()) {
        header('X-Robots-Tag: noindex, nofollow');
    }
}
?><!DOCTYPE html>
<html data-wf-page="<?= e($page['wf_page'] ?? '') ?>" data-wf-site="69ae7d5ce8bca9e3e3bbec66" lang="en">
<head>
<meta charset="utf-8"/>
<title><?= $__t ?></title>
<meta content="<?= $__t ?>" property="og:title"/>
<meta content="<?= $__t ?>" name="twitter:title"/>
<?php if (!empty($page['description'])): ?><meta content="<?= e($page['description']) ?>" name="description"/>
<meta content="<?= e($page['description']) ?>" property="og:description"/>
<?php endif; ?>
<link href="/assets/css/fonts.css" rel="stylesheet" type="text/css"/>
<meta content="width=device-width, initial-scale=1" name="viewport"/>
<link href="/assets/css/mnshahca.webflow.shared.fdf559133.css" rel="stylesheet" type="text/css"/>
<link href="/assets/css/site.css" rel="stylesheet" type="text/css"/>
<script type="text/javascript">!function(o,c){var n=c.documentElement,t=" w-mod-";n.className+=t+"js",("ontouchstart"in o||o.DocumentTouch&&c instanceof DocumentTouch)&&(n.className+=t+"touch")}(window,document);</script>
<link href="/assets/images/69e762ae5bea6e53e34030a7_favicon-32-x-32-ca.png" rel="shortcut icon" type="image/x-icon"/>
<link href="/assets/images/69e76161c3b735a55c803507_favicon-3-.png" rel="apple-touch-icon"/>
<style>
  .nav_menu_wrp {
    scrollbar-width: none; /* Firefox */
    -ms-overflow-style: none; /* IE & Edge */
  }

  .nav_menu_wrp::-webkit-scrollbar {
    display: none; /* Chrome, Safari */
  }
</style>
<style>
  html.lenis {
    height: auto !important;
  }

  .lenis.lenis-smooth {
    scroll-behavior: auto;
  }

  .lenis.lenis-smooth [data-lenis-prevent] {
    overscroll-behavior: contain;
  }

  .lenis.lenis-stopped {
    overflow: hidden;
  }
</style>
<?php
/*
 * Optional per-page extras (all keys may be omitted):
 *   $page['canonical']   absolute URL          $page['robots']      e.g. "noindex"
 *   $page['og_image']    absolute image URL    $page['og_type']     e.g. "article"
 *   $page['stylesheets'] list of local CSS paths
 *   $page['head_extra']  raw, already-escaped HTML (meta tags, JSON-LD) built by the page
 */
if (!empty($page['robots'])): ?><meta content="<?= e($page['robots']) ?>" name="robots"/>
<?php endif;
if (!empty($page['canonical'])): ?><link href="<?= e($page['canonical']) ?>" rel="canonical"/>
<meta content="<?= e($page['canonical']) ?>" property="og:url"/>
<?php endif;
if (!empty($page['og_type'])): ?><meta content="<?= e($page['og_type']) ?>" property="og:type"/>
<?php endif;
if (!empty($page['og_image'])): ?><meta content="<?= e($page['og_image']) ?>" property="og:image"/>
<meta content="<?= e($page['og_image']) ?>" name="twitter:image"/>
<meta content="summary_large_image" name="twitter:card"/>
<?php endif;
foreach ((array) ($page['stylesheets'] ?? []) as $__css): ?><link href="<?= e($__css) ?>" rel="stylesheet" type="text/css"/>
<?php endforeach;
echo $page['head_extra'] ?? '';
