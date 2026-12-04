<?php
/** /admin/reset-password?key=…&login=… — choose a new password with an emailed single-use link. */
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/auth.php';
require_once __DIR__ . '/_partials/layout.php';

admin_bootstrap();
$src = is_post() ? $_POST : $_GET;
$key = admin_input('key', '', $src);
$login = admin_input('login', '', $src);
$errors = [];

if (is_post()) {
    require_csrf();
    $r = password_reset_consume($login, $key, admin_input('pass1'), admin_input('pass2'));
    if ($r['ok']) {
        if (is_logged_in()) {
            auth_logout(); // the user's sessions were invalidated; start clean
        }
        flash('success', 'Your password has been reset. You can now log in with your new password.');
        redirect('/admin/login/');
    }
    $errors = $r['errors'];
}

$valid = !isset($errors['key']) && password_reset_check($login, $key) !== null;
if (!$valid) {
    http_response_code(isset($errors['key']) || $key !== '' ? 410 : 400);
    admin_auth_header('Link expired');
    ?>
<div class="a-notice a-notice--error" role="alert"><p>This password reset link is invalid or has expired. Please request a new one.</p></div>
<p><a class="a-btn a-btn--primary a-btn--block" href="/admin/lost-password/">Request a new link</a></p>
<?php
    admin_auth_footer('<a href="/admin/login/">Log in</a> · ');
    exit;
}

admin_auth_header('Choose a new password', 'Enter a new password for ' . $login . '. Use at least 8 characters.');
?>
<form method="post" action="/admin/reset-password/" class="a-form" novalidate>
  <?= csrf_field() ?>
  <input type="hidden" name="key" value="<?= e($key) ?>">
  <input type="hidden" name="login" value="<?= e($login) ?>">
  <input type="text" name="username" value="<?= e($login) ?>" autocomplete="username" hidden>
  <div class="a-field">
    <label for="pass1">New password</label>
    <div class="a-password" data-password>
      <input id="pass1" name="pass1" type="password" required minlength="8" autocomplete="new-password" data-strength-input<?= admin_invalid($errors, 'password') ?>>
      <button type="button" class="a-btn a-btn--ghost a-btn--sm" data-password-toggle aria-label="Show password">Show</button>
      <button type="button" class="a-btn a-btn--ghost a-btn--sm" data-generate-password data-target="#pass1" data-confirm-target="#pass2">Generate</button>
    </div>
    <p class="a-strength" data-strength aria-live="polite"></p>
    <?= admin_field_error($errors, 'password') ?>
  </div>
  <div class="a-field">
    <label for="pass2">Confirm new password</label>
    <input id="pass2" name="pass2" type="password" required minlength="8" autocomplete="new-password">
  </div>
  <button type="submit" class="a-btn a-btn--primary a-btn--block">Save password</button>
</form>
<?php
admin_auth_footer('<a href="/admin/login/">Log in</a> · ');
