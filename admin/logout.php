<?php
/** Log out: POST with CSRF (sidebar button), or GET with ?_csrf=<token>. Anything else asks for confirmation. */
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/auth.php';
require_once __DIR__ . '/_partials/layout.php';

admin_bootstrap();
if (!is_logged_in()) {
    redirect('/admin/login/');
}
if (is_post()) {
    require_csrf();
}
if (is_post() || verify_csrf((string) ($_GET['_csrf'] ?? ''))) {
    auth_logout();
    flash('success', 'You are now logged out.');
    redirect('/admin/login/');
}

admin_auth_header('Log out?', 'Do you really want to log out?');
?>
<form method="post" action="/admin/logout/" class="a-form">
  <?= csrf_field() ?>
  <button type="submit" class="a-btn a-btn--primary a-btn--block">Log out</button>
</form>
<?php
admin_auth_footer('<a href="/admin/">Back to the dashboard</a> · ');
