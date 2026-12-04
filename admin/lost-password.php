<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/auth.php';
require_once __DIR__ . '/_partials/layout.php';

admin_bootstrap();
if (auth_needs_setup()) {
    redirect('/admin/setup/');
}

if (is_post()) {
    require_csrf();
    $login = admin_input('user_login');
    flash('info', 'If an account with that username or email exists, we have emailed a link to reset the password. Please check your inbox (and spam folder).');
    // Reply first, then do the lookup + (slow) SMTP work, so response time can't reveal whether the
    // account exists. Throttling, token creation, emailing and error logging happen inside.
    header('Location: /admin/login', true, 303);
    finish_response_early();
    request_password_reset($login);
    exit;
}

admin_auth_header('Lost your password?', 'Enter your username or email address. If an account exists, you will receive an email with a link to choose a new password.');
?>
<form method="post" action="/admin/lost-password/" class="a-form">
  <?= csrf_field() ?>
  <div class="a-field">
    <label for="user_login">Username or email address</label>
    <input id="user_login" name="user_login" type="text" required autocomplete="username" autocapitalize="none" spellcheck="false" autofocus>
  </div>
  <button type="submit" class="a-btn a-btn--primary a-btn--block">Get new password</button>
</form>
<?php
admin_auth_footer('<a href="/admin/login/">Log in</a> · ');
