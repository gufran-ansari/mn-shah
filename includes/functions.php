<?php
/**
 * Shared helpers for the M N Shah & Co. site.
 */

if (!function_exists('e')) {
    /** HTML-escape a value for output. */
    function e($value): string
    {
        return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}

/**
 * UTF-8 safe length/truncate that work even when PHP's mbstring extension is not installed.
 */
function utf8_strlen(string $s): int
{
    if (function_exists('mb_strlen')) {
        return mb_strlen($s, 'UTF-8');
    }
    return preg_match_all('/./us', $s) ?: strlen($s);
}

function utf8_substr(string $s, int $max): string
{
    if (function_exists('mb_substr')) {
        return mb_substr($s, 0, $max, 'UTF-8');
    }
    return preg_match('/^.{0,' . $max . '}/us', $s, $m) ? $m[0] : substr($s, 0, $max);
}

/** Load the site config once (SMTP settings, secrets, recipients). */
function site_config(): array
{
    static $config = null;
    if ($config === null) {
        $file = __DIR__ . '/config.php';
        if (!is_file($file)) {
            $file = __DIR__ . '/config.sample.php';
        }
        $config = require $file;
        date_default_timezone_set($config['timezone'] ?? 'Asia/Kolkata');
    }
    return $config;
}

/**
 * Mark links that point at the current page the same way Webflow does:
 * adds aria-current="page" and the "w--current" class.
 * Section links (e.g. /insights) also get "is-section-current" on the section's sub-pages and on
 * the section page itself; Webflow's JS strips w--current from links whose href isn't the exact
 * URL, so the stylesheet uses this class to keep the highlight.
 */
function mark_current(string $html, string $route, array $sections = ['/insights/']): string
{
    $here = rtrim($route, '/');
    $path = rtrim((string) parse_url((string) ($_SERVER['REQUEST_URI'] ?? $route), PHP_URL_PATH), '/');
    return preg_replace_callback('/<a\s+href="([^"#?]*)"([^>]*?)class="([^"]*)"/', function ($m) use ($here, $path, $sections) {
        $href = $m[1] === '' ? null : rtrim($m[1], '/');
        if ($href === null || strpos($m[0], 'aria-current') !== false) {
            return $m[0];
        }
        $inSection = in_array($href, array_map(static fn($s) => rtrim($s, '/'), $sections), true)
            && ($here === $href || $path === $href || str_starts_with($path, $href . '/'));
        if ($href !== $here && !$inSection) {
            return $m[0];
        }
        $class = $m[3] . ($href === $here ? ' w--current' : '') . ($inSection ? ' is-section-current' : '');
        return '<a href="' . $m[1] . '" aria-current="page"' . $m[2] . 'class="' . $class . '"';
    }, $html);
}

/**
 * Spam-protection fields for forms: a honeypot plus a signed timestamp
 * (stateless, so no PHP sessions or cookies are needed).
 */
function form_token(?int $time = null): string
{
    $time = $time ?? time();
    $sig = hash_hmac('sha256', (string) $time, site_config()['secret']);
    return $time . '.' . $sig;
}

function verify_form_token(string $token, int $minSeconds = 3, int $maxSeconds = 7200): bool
{
    if (!preg_match('/^(\d{9,11})\.([a-f0-9]{64})$/', $token, $m)) {
        return false;
    }
    $time = (int) $m[1];
    $expected = hash_hmac('sha256', (string) $time, site_config()['secret']);
    $age = time() - $time;
    return hash_equals($expected, $m[2]) && $age >= $minSeconds && $age <= $maxSeconds;
}

function form_hidden_fields(): string
{
    return '<input type="hidden" name="_token" value="' . e(form_token()) . '"/>'
        . '<div class="form-hp" style="position:absolute;left:-10000px;top:auto;width:1px;height:1px;overflow:hidden" aria-hidden="true">'
        . '<label for="website-url">Leave this field empty</label>'
        . '<input type="text" name="website_url" id="website-url" tabindex="-1" autocomplete="off" value=""/></div>';
}

/**
 * Absolute URL for a site path, e.g. site_url('/insights/') => https://www.example.com/insights/.
 * Uses config 'site_url' when set (recommended in production: password-reset emails rely on it);
 * otherwise falls back to the request's scheme + Host header.
 */
function site_url(string $path = ''): string
{
    $base = rtrim((string) (site_config()['site_url'] ?? ''), '/');
    if ($base === '') {
        $https = request_is_https();
        $host = strtolower((string) ($_SERVER['HTTP_HOST'] ?? 'localhost'));
        if (!preg_match('/^[a-z0-9.\-]+(:\d{1,5})?$/', $host)) {
            $host = 'localhost';
        }
        $base = ($https ? 'https' : 'http') . '://' . $host;
    }
    if ($path === '') {
        return $base;
    }
    return $base . '/' . ltrim($path, '/');
}

/**
 * Absolute URL for links that carry secrets (password-reset / welcome emails). Uses ONLY config
 * 'site_url' — never the request's Host header, which an attacker can set to their own domain.
 * Returns null while 'site_url' is not configured.
 */
function site_url_trusted(string $path = ''): ?string
{
    $base = rtrim(trim((string) (site_config()['site_url'] ?? '')), '/');
    if (!preg_match('~^https?://[^/\s?#]+$~i', $base)) {
        return null;
    }
    return $path === '' ? $base : $base . '/' . ltrim($path, '/');
}

/** php.ini size value ("8M", "2G", "512K", "0") in bytes; 0 = no limit. */
function ini_bytes(string $key): int
{
    if (!preg_match('/^\s*(\d+)\s*([kmg]?)/i', (string) ini_get($key), $m)) {
        return 0;
    }
    return (int) $m[1] * (1024 ** (int) strpos(' kmg', strtolower($m[2] ?: ' ')));
}

/** Human-readable size: 5242880 => "5 MB", 2621440 => "2.5 MB". */
function format_megabytes(int $bytes): string
{
    return rtrim(rtrim(number_format($bytes / 1048576, 1), '0'), '.') . ' MB';
}

/** True when the current request arrived over HTTPS (directly or via a proxy header). */
function request_is_https(): bool
{
    return (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (int) ($_SERVER['SERVER_PORT'] ?? 0) === 443
        || strtolower((string) ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')) === 'https';
}
