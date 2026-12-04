<?php
/**
 * First-run setup: create the first Administrator. Disappears once any user exists.
 * Requires the setup key (config admin.setup_key, or storage/auth/setup-key.txt) so a stranger
 * can't claim a freshly uploaded site.
 */
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/auth.php';
require_once __DIR__ . '/_partials/layout.php';

admin_bootstrap();
if (!auth_needs_setup()) {
    redirect(is_logged_in() ? '/admin/' : '/admin/login/');
}

$errors = [];
$form = ['username' => '', 'email' => '', 'display_name' => ''];
$setupKeyFile = setup_key_uses_file() ? storage_relpath(setup_key_path()) : null;
setup_key(); // creates the key file on the first visit
if (is_post()) {
    require_csrf();
    foreach ($form as $k => $_) {
        $form[$k] = trim(admin_input($k));
    }
    if (!rate_limit('setup-ip:' . hash('sha256', client_ip()), 10, 3600)) {
        $errors['setup_key'] = 'Too many attempts. Please try again in an hour.';
    } elseif (!setup_key_verify(admin_input('setup_key'))) {
        $errors['setup_key'] = 'The setup key is not correct.';
    }
}
if (is_post() && !$errors) {
    $r = user_create($form + [
        'role'             => 'administrator',
        'password'         => admin_input('password'),
        'password_confirm' => admin_input('password_confirm'),
    ], true);
    if ($r['user']) {
        setup_key_forget();
        auth_login_user($r['user'], false);
        flash('success', 'Welcome! Your Administrator account is ready. Start by writing your first post.');
        redirect('/admin/');
    }
    if (isset($r['errors']['setup'])) {
        flash('info', $r['errors']['setup']);
        redirect('/admin/login/');
    }
    $errors = $r['errors'];
}

admin_auth_header('Welcome', 'Create the first Administrator account for the Insights CMS. You can add more users later.');
?>
<form method="post" action="/admin/setup/" class="a-form" novalidate>
  <?= csrf_field() ?>
  <div class="a-field">
    <label for="setup_key">Setup key</label>
    <input id="setup_key" name="setup_key" type="text" required autocomplete="off" autocapitalize="none" spellcheck="false"<?= admin_invalid($errors, 'setup_key') ?>>
    <?= admin_field_error($errors, 'setup_key') ?>
    <p class="a-help"><?php if ($setupKeyFile !== null): ?>Open the file <code><?= e($setupKeyFile) ?></code> on the server (FTP or your host’s File Manager) and paste the key it contains. The file is deleted once setup is complete.<?php else: ?>The <code>setup_key</code> value from <code>includes/config.php</code>.<?php endif; ?></p>
  </div>
  <div class="a-field">
    <label for="username">Username</label>
    <input id="username" name="username" type="text" required autocomplete="username" autocapitalize="none" spellcheck="false"
           value="<?= e($form['username']) ?>"<?= admin_invalid($errors, 'username') ?>>
    <?= admin_field_error($errors, 'username') ?>
    <p class="a-help">3–60 characters: letters, numbers and . _ - @. It cannot be changed later.</p>
  </div>
  <div class="a-field">
    <label for="email">Email</label>
    <input id="email" name="email" type="email" required autocomplete="email" value="<?= e($form['email']) ?>"<?= admin_invalid($errors, 'email') ?>>
    <?= admin_field_error($errors, 'email') ?>
  </div>
  <div class="a-field">
    <label for="display_name">Display name <span class="a-optional">(optional)</span></label>
    <input id="display_name" name="display_name" type="text" autocomplete="name" value="<?= e($form['display_name']) ?>">
    <p class="a-help">Shown as “Written by …” on posts.</p>
  </div>
  <div class="a-field">
    <label for="password">Password</label>
    <div class="a-password" data-password>
      <input id="password" name="password" type="password" required minlength="8" autocomplete="new-password" data-strength-input<?= admin_invalid($errors, 'password') ?>>
      <button type="button" class="a-btn a-btn--ghost a-btn--sm" data-password-toggle aria-label="Show password">Show</button>
    </div>
    <p class="a-strength" data-strength aria-live="polite"></p>
    <?= admin_field_error($errors, 'password') ?>
  </div>
  <div class="a-field">
    <label for="password_confirm">Confirm password</label>
    <input id="password_confirm" name="password_confirm" type="password" required minlength="8" autocomplete="new-password">
  </div>
  <button type="submit" class="a-btn a-btn--primary a-btn--block">Create account &amp; log in</button>
</form>
<?php
admin_auth_footer();
