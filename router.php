<?php
/**
 * Router for PHP's built-in server (local testing only; Apache uses .htaccess):
 *   php -S localhost:8000 router.php
 *
 * Mirrors the .htaccess rules (every page URL ends with "/"; slash-less GETs are 301-redirected):
 *   /insights/                    -> insights.php            (?page=N)
 *   /insights/category/<slug>     -> insights.php            ($_GET['category'])
 *   /insights/feed                -> insights-feed.php
 *   /insights/<slug>              -> insights-post.php       ($_GET['slug'])
 *   /insights-internal            -> 301 /insights/
 *   /sitemap.xml                  -> sitemap.php
 *   /admin                        -> admin/index.php
 *   /admin/<page>                 -> admin/<page>.php
 *   /uploads/...                  -> static images only, never PHP
 */
if (PHP_SAPI !== 'cli-server') {
    // On Apache/Nginx this file must never run (it would include itself via the clean-URL fallback).
    http_response_code(404);
    exit;
}
// Decode, then collapse repeated slashes so "/%2fstorage/x" can't slip past the checks below.
$path = rawurldecode(explode('?', (string) $_SERVER['REQUEST_URI'], 2)[0]); // not parse_url(): it reads "//x/..." as a host
$path = '/' . ltrim((string) preg_replace('#/+#', '/', str_replace('\\', '/', $path)), '/');
$root = __DIR__;

$run = static function (string $file, array $get = []) use ($root): bool {
    if (!is_file($root . $file)) {
        require $root . '/404.php';
        return true;
    }
    foreach ($get as $k => $v) {
        $_GET[$k] = $_REQUEST[$k] = $v;
    }
    $_SERVER['SCRIPT_NAME'] = $_SERVER['PHP_SELF'] = $file;
    $_SERVER['SCRIPT_FILENAME'] = $root . $file;
    require $root . $file;
    return true;
};

if (strpos($path, "\0") !== false || strpos($path, '..') !== false
    || preg_match('#^/(includes|lib|storage|tools)(/|$)|^/admin/_|/\.|^/(README\.md|router(\.php)?)$|\.sample\.php$#i', $path)) {
    http_response_code(403);
    exit('Forbidden');
}

// Uploads: serve image files only; anything else (e.g. a .php that slipped in) is refused.
if (preg_match('#^/uploads(/|$)#', $path)) {
    $types = ['jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png', 'gif' => 'image/gif', 'webp' => 'image/webp', 'avif' => 'image/avif'];
    $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));
    if (!isset($types[$ext]) || !is_file($root . $path)) {
        http_response_code(isset($types[$ext]) ? 404 : 403);
        exit(isset($types[$ext]) ? 'Not Found' : 'Forbidden');
    }
    header('Content-Type: ' . $types[$ext]);
    header('X-Content-Type-Options: nosniff');
    header('Content-Length: ' . filesize($root . $path));
    readfile($root . $path);
    return true;
}

// Canonical URLs end with "/" (like WordPress). Old forms are 301-redirected for GET/HEAD only,
// so a form posted to a slash-less URL still works:
//   /index.php -> /,  /admin/index.php -> /admin/,  /about-us.php -> /about-us/,  /about-us -> /about-us/
if (rtrim($path, '/') === '/insights-internal') {
    header('Location: /insights/', true, 301);
    return true;
}
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
if (($method === 'GET' || $method === 'HEAD') && !str_starts_with($path, '/forms/')) {
    $qs = isset($_SERVER['QUERY_STRING']) && $_SERVER['QUERY_STRING'] !== '' ? '?' . $_SERVER['QUERY_STRING'] : '';
    $target = null;
    if (preg_match('#^(.*/)index\.php$#', $path, $m)) {
        $target = $m[1];
    } elseif (preg_match('#^(/.+)\.php$#', $path, $m) && is_file($root . $path)) {
        $target = $m[1] . '/';
    } elseif ($path !== '/' && substr($path, -1) !== '/' && !is_file($root . $path)
        && !preg_match('#\.[a-z0-9]{2,5}$#i', $path)) {
        $target = $path . '/';
    }
    if ($target !== null) {
        header('Location: ' . $target . $qs, true, 301);
        return true;
    }
}

$clean = rtrim($path, '/');
if ($clean === '/sitemap.xml') {
    return $run('/sitemap.php');
}
if ($clean === '/insights/feed') {
    return $run('/insights-feed.php');
}
if (preg_match('#^/insights/category/([a-z0-9-]+)$#', $clean, $m)) {
    return $run('/insights.php', ['category' => $m[1]]);
}
if (preg_match('#^/insights/([a-z0-9-]+)$#', $clean, $m)) {
    return $run('/insights-post.php', ['slug' => $m[1]]);
}
if ($clean === '/admin') {
    return $run('/admin/index.php');
}

if ($path !== '/' && is_file($root . $path)) {
    if (str_ends_with($path, '.php')) {
        require $root . $path;
        return true;
    }
    if (str_ends_with($path, '.avif')) {
        header('Content-Type: image/avif');
        readfile($root . $path);
        return true;
    }
    return false; // let the built-in server send static files
}
$file = $path === '/' ? '/index' : rtrim($path, '/');
if (is_file($root . $file . '.php')) {
    require $root . $file . '.php';
    return true;
}
require $root . '/404.php';
return true;
