<?php
/**
 * Login form, shown at /admin/ to visitors who are not logged in (included by admin/index.php).
 * There is no public registration: accounts are created by a Super Admin or Admin under Users,
 * and the very first Super Admin with tools/create-super-admin.php.
 */
declare(strict_types=1);

$redirectTo = safe_admin_redirect(admin_input('redirect_to', admin_input('redirect_to', '', $_GET)));
$error = '';
$login = '';
$remember = false;
if (is_post()) {
    require_csrf();
    $login = trim(admin_input('log'));
    $remember = admin_input('remember') === '1';
    $r = auth_attempt_login($login, admin_input('pwd'), $remember);
    if ($r['ok']) {
        redirect($redirectTo);
    }
    $error = $r['error'];
}

admin_auth_header('Log in');
if (auth_needs_setup()): ?>
<div class="a-notice a-notice--warning" role="status"><p>No accounts exist yet. The site owner creates the first Super Admin on the server with <code>php tools/create-super-admin.php</code>.</p></div>
<?php endif;
if ($error !== ''): ?>
<div class="a-notice a-notice--error" role="alert"><p><?= e($error) ?></p></div>
<?php endif; ?>
<form method="post" action="/admin/" class="a-form">
  <?= csrf_field() ?>
  <input type="hidden" name="redirect_to" value="<?= e($redirectTo) ?>">
  <div class="a-field">
    <label for="log">Username or email address</label>
    <input id="log" name="log" type="text" required autocomplete="username" autocapitalize="none" spellcheck="false" value="<?= e($login) ?>" autofocus>
  </div>
  <div class="a-field">
    <label for="pwd">Password</label>
    <div class="a-password" data-password>
      <input id="pwd" name="pwd" type="password" required autocomplete="current-password">
      <button type="button" class="a-btn a-btn--ghost a-btn--sm" data-password-toggle aria-label="Show password">Show</button>
    </div>
  </div>
  <div class="a-field a-field--inline">
    <label class="a-check"><input type="checkbox" name="remember" value="1"<?= admin_checked($remember) ?>> Remember me</label>
  </div>
  <button type="submit" class="a-btn a-btn--primary a-btn--block">Log in</button>
</form>
<?php
admin_auth_footer('<a href="/admin/lost-password/">Lost your password?</a> · ');
