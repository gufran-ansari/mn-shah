<?php
/**
 * Admin layout + small view helpers. Included by every admin page right after includes/auth.php.
 * (admin/_* is blocked by .htaccess / router.php / Nginx; the guard below covers misconfigured servers.)
 */
declare(strict_types=1);

if (!function_exists('require_login')) {
    http_response_code(404);
    exit;
}

const ADMIN_LOGO = '/assets/images/69e758290cec446541c15978_logo-16-.png';

/** Asset URL with a cache-busting version (file mtime). */
function admin_asset(string $path): string
{
    $file = dirname(__DIR__, 2) . $path;
    return $path . (is_file($file) ? '?v=' . filemtime($file) : '');
}

/** Build an admin URL with a query string, dropping empty values. */
function admin_url(string $path, array $query = []): string
{
    $query = array_filter($query, static fn($v) => $v !== null && $v !== '' && $v !== false);
    return $path . ($query ? '?' . http_build_query($query) : '');
}

/** Small inline SVG icon set (stroke icons, 20px). */
function admin_icon(string $name): string
{
    $paths = [
        'dashboard' => '<rect x="3" y="3" width="7" height="9" rx="1.5"/><rect x="14" y="3" width="7" height="5" rx="1.5"/><rect x="14" y="12" width="7" height="9" rx="1.5"/><rect x="3" y="16" width="7" height="5" rx="1.5"/>',
        'posts'     => '<path d="M14 3H6a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V9z"/><path d="M14 3v6h6M8 13h8M8 17h5"/>',
        'add'       => '<circle cx="12" cy="12" r="9"/><path d="M12 8v8M8 12h8"/>',
        'category'  => '<path d="M20.6 13.4 13.4 20.6a2 2 0 0 1-2.8 0L3 13V3h10l7.6 7.6a2 2 0 0 1 0 2.8z"/><circle cx="7.5" cy="7.5" r="1.5"/>',
        'users'     => '<path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.9M16 3.1a4 4 0 0 1 0 7.8"/>',
        'profile'   => '<circle cx="12" cy="8" r="4"/><path d="M4 21v-1a7 7 0 0 1 16 0v1"/>',
        'site'      => '<path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6M15 3h6v6M10 14 21 3"/>',
        'logout'    => '<path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4M16 17l5-5-5-5M21 12H9"/>',
        'menu'      => '<path d="M3 6h18M3 12h18M3 18h18"/>',
        'close'     => '<path d="M18 6 6 18M6 6l12 12"/>',
    ];
    return '<svg class="a-icon" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">'
        . ($paths[$name] ?? '') . '</svg>';
}

/** <!DOCTYPE> … <body>. */
function admin_document_start(string $title, string $bodyClass, array $scripts = []): void
{
    $favicon = '/assets/images/69e762ae5bea6e53e34030a7_favicon-32-x-32-ca.png';
    ?><!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex,nofollow">
<meta name="csrf-token" content="<?= e(csrf_token()) ?>">
<title><?= e($title) ?> ‹ M N Shah &amp; Co. Admin</title>
<link rel="shortcut icon" href="<?= e($favicon) ?>" type="image/png">
<link rel="apple-touch-icon" href="/assets/images/69e76161c3b735a55c803507_favicon-3-.png">
<link rel="stylesheet" href="<?= e(admin_asset('/assets/css/fonts.css')) ?>">
<link rel="stylesheet" href="<?= e(admin_asset('/assets/css/admin.css')) ?>">
<script src="<?= e(admin_asset('/assets/js/admin.js')) ?>" defer></script>
<?php foreach ($scripts as $s): ?>
<script src="<?= e(admin_asset('/assets/js/' . $s . '.js')) ?>" defer></script>
<?php endforeach; ?>
</head>
<body class="<?= e($bodyClass) ?>">
<?php
}

/** Flash messages queued before the last redirect (plus any passed in for this request). */
function admin_flashes(array $extra = []): void
{
    $all = array_merge(flash_take(), $extra);
    foreach ($all as $f) {
        $type = in_array($f['type'] ?? '', ['success', 'error', 'info', 'warning'], true) ? $f['type'] : 'info';
        $role = $type === 'error' ? 'alert' : 'status';
        echo '<div class="a-notice a-notice--' . e($type) . '" role="' . $role . '"><p>' . e((string) ($f['message'] ?? '')) . '</p>'
            . '<button type="button" class="a-notice__close" data-dismiss aria-label="Dismiss">×</button></div>';
    }
}

/** Sidebar entries: [key, label, url, icon, capability]. */
function admin_menu(): array
{
    return [
        ['dashboard', 'Dashboard', '/admin/', 'dashboard', 'read'],
        ['posts', 'Posts', '/admin/posts/', 'posts', 'edit_posts'],
        ['post-new', 'Add New Post', '/admin/post-edit/', 'add', 'edit_posts'],
        ['categories', 'Categories', '/admin/categories/', 'category', 'manage_categories'],
        ['users', 'Users', '/admin/users/', 'users', 'manage_users'],
        ['profile', 'Profile', '/admin/profile/', 'profile', 'read'],
    ];
}

/**
 * Page header for logged-in admin pages.
 * $opts: 'scripts' => ['editor'], 'actions' => trusted HTML for the title bar, 'subtitle' => plain text.
 */
function admin_header(string $title, array $user, string $active = '', array $opts = []): void
{
    admin_document_start($title, 'a-body', $opts['scripts'] ?? []);
    $initial = strtoupper(utf8_substr($user['display_name'] !== '' ? $user['display_name'] : $user['username'], 1));
    ?>
<a class="a-skip" href="#a-main">Skip to content</a>
<header class="a-mobilebar">
  <button type="button" class="a-mobilebar__toggle" data-sidebar-toggle aria-controls="a-sidebar" aria-expanded="false">
    <?= admin_icon('menu') ?><span class="a-sr">Open menu</span>
  </button>
  <a class="a-mobilebar__brand" href="/admin/"><img src="<?= e(ADMIN_LOGO) ?>" alt="M N Shah &amp; Co." width="160" height="24"></a>
</header>
<div class="a-shell">
  <aside class="a-sidebar" id="a-sidebar" aria-label="Admin menu">
    <div class="a-sidebar__top">
      <a class="a-sidebar__brand" href="/admin/"><img src="<?= e(ADMIN_LOGO) ?>" alt="M N Shah &amp; Co." width="190" height="29"></a>
      <button type="button" class="a-sidebar__close" data-sidebar-toggle aria-controls="a-sidebar"><?= admin_icon('close') ?><span class="a-sr">Close menu</span></button>
    </div>
    <p class="a-sidebar__label">Insights CMS</p>
    <nav class="a-nav">
      <ul>
<?php foreach (admin_menu() as [$key, $label, $url, $icon, $cap]):
    if (!user_can($user, $cap)) {
        continue;
    } ?>
        <li><a href="<?= e($url) ?>" class="a-nav__link<?= $key === $active ? ' is-active' : '' ?>"<?= $key === $active ? ' aria-current="page"' : '' ?>><?= admin_icon($icon) ?><span><?= e($label) ?></span></a></li>
<?php endforeach; ?>
      </ul>
      <ul class="a-nav__secondary">
        <li><a href="/insights/" class="a-nav__link" target="_blank" rel="noopener"><?= admin_icon('site') ?><span>View site</span></a></li>
        <li>
          <form method="post" action="/admin/logout/" class="a-nav__form">
            <?= csrf_field() ?>
            <button type="submit" class="a-nav__link"><?= admin_icon('logout') ?><span>Log out</span></button>
          </form>
        </li>
      </ul>
    </nav>
    <div class="a-sidebar__user">
      <span class="a-avatar" aria-hidden="true"><?= e($initial) ?></span>
      <span class="a-sidebar__who"><strong><?= e($user['display_name']) ?></strong><small><?= e(user_role_label($user)) ?></small></span>
    </div>
  </aside>
  <div class="a-overlay" data-sidebar-toggle hidden></div>
  <main class="a-main" id="a-main" tabindex="-1">
    <div class="a-titlebar">
      <div>
        <h1 class="a-title"><?= e($title) ?></h1>
        <?php if (!empty($opts['subtitle'])): ?><p class="a-subtitle"><?= e($opts['subtitle']) ?></p><?php endif; ?>
      </div>
      <?php if (!empty($opts['actions'])): ?><div class="a-titlebar__actions"><?= $opts['actions'] ?></div><?php endif; ?>
    </div>
    <div class="a-notices"><?php admin_flashes($opts['notices'] ?? []); ?></div>
<?php
}

function admin_footer(): void
{
    ?>
    <footer class="a-footer">M N Shah &amp; Co. · Insights CMS</footer>
  </main>
</div>
</body>
</html>
<?php
}

/** Centered card layout for login / setup / password pages. */
function admin_auth_header(string $title, string $intro = ''): void
{
    admin_document_start($title, 'a-auth');
    ?>
<main class="a-auth__wrap">
  <div class="a-auth__card">
    <a class="a-auth__logo" href="/"><img src="<?= e(ADMIN_LOGO) ?>" alt="M N Shah &amp; Co. – Chartered Accountants" width="260" height="39"></a>
    <h1 class="a-auth__title"><?= e($title) ?></h1>
    <?php if ($intro !== ''): ?><p class="a-auth__intro"><?= e($intro) ?></p><?php endif; ?>
    <?php admin_flashes(); ?>
<?php
}

function admin_auth_footer(string $linksHtml = ''): void
{
    ?>
  </div>
  <p class="a-auth__links"><?= $linksHtml ?><a href="/">← Back to M N Shah &amp; Co.</a></p>
</main>
</body>
</html>
<?php
}

/** Full-page message inside the admin chrome (or the auth card when logged out). */
function admin_message_page(string $title, string $message, int $status): void
{
    http_response_code($status);
    $user = session_status() === PHP_SESSION_ACTIVE ? current_user() : null;
    if ($user) {
        admin_header($title, $user);
        echo '<div class="a-card a-empty"><p>' . e($message) . '</p><p><a class="a-btn a-btn--primary" href="/admin/">Back to the dashboard</a></p></div>';
        admin_footer();
    } else {
        admin_auth_header($title);
        echo '<p>' . e($message) . '</p><p><a class="a-btn a-btn--primary a-btn--block" href="/admin/login/">Go to the login page</a></p>';
        admin_auth_footer();
    }
}

/** Hook used by admin_forbidden() / require_csrf() in includes/auth.php. */
function admin_render_forbidden(string $message): void
{
    $status = (int) http_response_code() ?: 403;
    $titles = [400 => 'Session expired', 413 => 'Too much data'];
    admin_message_page($titles[$status] ?? 'Not allowed', $message, $status);
}

function admin_not_found(string $message = 'The item you were looking for does not exist or was deleted.'): void
{
    admin_message_page('Not found', $message, 404);
    exit;
}

/** Inline error for a form field (plain text). */
function admin_field_error(array $errors, string $key): string
{
    return isset($errors[$key]) ? '<p class="a-field__error" id="err-' . e($key) . '">' . e($errors[$key]) . '</p>' : '';
}

/** aria attributes for a field that may have an error. */
function admin_invalid(array $errors, string $key): string
{
    return isset($errors[$key]) ? ' aria-invalid="true" aria-describedby="err-' . e($key) . '"' : '';
}

/** Pagination links; $query holds the current filters (page is added). */
function admin_pagination(string $path, array $query, int $page, int $pages, int $total, string $noun = 'items'): string
{
    $out = '<div class="a-pager"><span class="a-pager__count">' . e(number_format($total) . ' ' . $noun) . '</span>';
    if ($pages > 1) {
        $out .= '<nav class="a-pager__links" aria-label="Pagination">';
        $link = static function (int $p, string $label, string $aria) use ($path, $query): string {
            return '<a class="a-pager__btn" href="' . e(admin_url($path, ['page' => $p > 1 ? $p : null] + $query)) . '" aria-label="' . e($aria) . '">' . $label . '</a>';
        };
        $out .= $page > 1 ? $link(1, '«', 'First page') . $link($page - 1, '‹', 'Previous page') : '<span class="a-pager__btn is-disabled">«</span><span class="a-pager__btn is-disabled">‹</span>';
        $out .= '<span class="a-pager__current">Page ' . $page . ' of ' . $pages . '</span>';
        $out .= $page < $pages ? $link($page + 1, '›', 'Next page') . $link($pages, '»', 'Last page') : '<span class="a-pager__btn is-disabled">›</span><span class="a-pager__btn is-disabled">»</span>';
        $out .= '</nav>';
    }
    return $out . '</div>';
}

/** Status pill for a post. */
function admin_status_badge(array $post): string
{
    $status = post_status($post);
    return '<span class="a-badge a-badge--' . e($status) . '">' . e(post_status_label($post)) . '</span>';
}

/** Date + time for admin tables, e.g. "20 Nov 2026, 10:00". */
function admin_datetime(?int $ts): string
{
    return $ts ? format_post_date($ts, 'j M Y, H:i') : '—';
}

/** Selected / checked attribute helpers. */
function admin_selected(bool $on): string
{
    return $on ? ' selected' : '';
}

function admin_checked(bool $on): string
{
    return $on ? ' checked' : '';
}

/** Raw string from $_POST / $_GET (never arrays). */
function admin_input(string $key, string $default = '', ?array $source = null): string
{
    $v = ($source ?? $_POST)[$key] ?? $default;
    return is_string($v) ? $v : $default;
}

/** FAQ rows from the post editor's faq_q[] / faq_a[] fields, paired by position. */
function admin_faqs_input(): array
{
    $qs = isset($_POST['faq_q']) && is_array($_POST['faq_q']) ? array_values($_POST['faq_q']) : [];
    $as = isset($_POST['faq_a']) && is_array($_POST['faq_a']) ? array_values($_POST['faq_a']) : [];
    $rows = [];
    $n = min(max(count($qs), count($as)), 200);
    for ($i = 0; $i < $n; $i++) {
        $q = is_string($qs[$i] ?? null) ? $qs[$i] : '';
        $a = is_string($as[$i] ?? null) ? $as[$i] : '';
        if (trim($q) !== '' || trim($a) !== '') {
            $rows[] = ['q' => $q, 'a' => $a];
        }
    }
    return $rows;
}

/**
 * Run a save callback that returns ['…' => item|null, 'errors' => [...]]; if storage can't be
 * written (RuntimeException), log it and return errors['storage'] so the form is shown again with
 * the user's input instead of a blank 500 page.
 */
function admin_try_save(callable $fn, string $itemKey): array
{
    try {
        return $fn();
    } catch (RuntimeException $e) {
        error_log('[admin] save failed: ' . $e->getMessage());
        return [$itemKey => null, 'errors' => ['storage' => 'Nothing was saved: ' . $e->getMessage()]];
    }
}

/** False while the SMTP settings are still the placeholders from config.sample.php. */
function admin_smtp_configured(): bool
{
    $smtp = site_config()['smtp'] ?? [];
    $host = strtolower((string) ($smtp['host'] ?? ''));
    return $host !== '' && !str_contains($host, 'example.com') && (string) ($smtp['password'] ?? '') !== 'your-smtp-password';
}

/** Posts the user may see in admin lists: everyone's for Admin/Editor, their own for Authors. */
function admin_post_scope(array $user): array
{
    return user_can($user, 'edit_others_posts') ? [] : ['author_id' => $user['id']];
}
