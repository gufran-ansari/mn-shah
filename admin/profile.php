<?php
/**
 * Every user edits their own full name, username (if it is free) and email, and changes their password.
 * Changing the password: the current password is checked first, then the new password must match its
 * confirmation. Changing the email also needs the current password. Nobody can change their own role here.
 */
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/auth.php';
require_once __DIR__ . '/_partials/layout.php';

$user = require_cap('read');
$errors = [];
$form = $user;

if (is_post()) {
    require_csrf();
    $input = [
        'display_name' => admin_input('display_name'),
        'username'     => trim(admin_input('username')),
        'email'        => trim(admin_input('email')),
    ];
    $current = admin_input('current_password');
    $new = admin_input('new_password');
    $confirm = admin_input('confirm_password');
    $changingPassword = $new !== '' || $confirm !== '';
    $changingEmail = strcasecmp($input['email'], $user['email']) !== 0;

    if ($changingPassword || $changingEmail) {
        // 1. The current password must be right before anything sensitive changes.
        if ($current === '') {
            $errors['current_password'] = 'Please enter your current password.';
        } elseif (($err = user_reauthenticate($user, $current)) !== null) {
            $errors['current_password'] = $err === 'Your password is incorrect.' ? 'Your current password is incorrect.' : $err;
        }
    }
    if ($changingPassword && !$errors) {
        // 2. Then the new password and its confirmation must match (and be long enough).
        if ($err = password_problem($new, $confirm)) {
            $errors['new_password'] = $err;
        } else {
            $input['password'] = $new;
            $input['password_confirm'] = $confirm;
        }
    }
    if (!$errors) {
        $r = admin_try_save(static fn() => user_update($user['id'], $input), 'user');
        if ($r['user']) {
            flash('success', 'Profile updated.' . ($changingPassword ? ' Your password was changed and your other sessions were logged out.' : ''));
            redirect('/admin/profile/');
        }
        $errors = $r['errors'];
    }
    $form = array_merge($form, $input);
}

admin_header('Profile', $user, 'profile', [
    'subtitle' => $user['username'] . ' · ' . user_role_label($user),
    'notices'  => $errors ? [['type' => 'error', 'message' => $errors['storage'] ?? 'Your profile was not saved. Please fix the problems marked below.']] : [],
]);
?>
<section class="a-card a-box a-narrow">
  <form method="post" action="/admin/profile/" class="a-form" data-unsaved-guard novalidate>
    <?= csrf_field() ?>
    <h2 class="a-box__title">Your details</h2>
    <div class="a-field">
      <label for="display_name">Full name</label>
      <input id="display_name" name="display_name" type="text" required maxlength="120" autocomplete="name" value="<?= e($form['display_name']) ?>"<?= admin_invalid($errors, 'display_name') ?>>
      <?= admin_field_error($errors, 'display_name') ?>
      <p class="a-help">Shown as “Written by …” on your posts.</p>
    </div>
    <div class="a-field">
      <label for="username">Username</label>
      <input id="username" name="username" type="text" required maxlength="60" autocomplete="username" autocapitalize="none" spellcheck="false" value="<?= e($form['username']) ?>"<?= admin_invalid($errors, 'username') ?>>
      <?= admin_field_error($errors, 'username') ?>
      <p class="a-help">You can change it if the new one isn’t taken. 3–60 characters: letters, numbers and . _ - @.</p>
    </div>
    <div class="a-field">
      <label for="email">Email</label>
      <input id="email" name="email" type="email" required maxlength="190" autocomplete="email" value="<?= e($form['email']) ?>"<?= admin_invalid($errors, 'email') ?>>
      <?= admin_field_error($errors, 'email') ?>
      <p class="a-help">Used for password-reset emails. You can also log in with it. Changing it needs your current password.</p>
    </div>
    <div class="a-field">
      <label for="role">Role</label>
      <input id="role" type="text" value="<?= e(user_role_label($user)) ?>" disabled>
      <p class="a-help">Only a Super Admin can change roles.</p>
    </div>

    <h2 class="a-box__title">Change password</h2>
    <p class="a-help a-faqs__intro">Leave these blank to keep your current password.</p>
    <div class="a-field">
      <label for="current_password">Current password</label>
      <div class="a-password" data-password>
        <input id="current_password" name="current_password" type="password" autocomplete="current-password"<?= admin_invalid($errors, 'current_password') ?>>
        <button type="button" class="a-btn a-btn--ghost a-btn--sm" data-password-toggle aria-label="Show password">Show</button>
      </div>
      <?= admin_field_error($errors, 'current_password') ?>
    </div>
    <div class="a-field">
      <label for="new_password">New password</label>
      <div class="a-password" data-password>
        <input id="new_password" name="new_password" type="password" minlength="8" autocomplete="new-password" data-strength-input<?= admin_invalid($errors, 'new_password') ?>>
        <button type="button" class="a-btn a-btn--ghost a-btn--sm" data-password-toggle aria-label="Show password">Show</button>
      </div>
      <p class="a-strength" data-strength aria-live="polite"></p>
      <?= admin_field_error($errors, 'new_password') ?>
      <?= admin_field_error($errors, 'password') ?>
    </div>
    <div class="a-field">
      <label for="confirm_password">Confirm new password</label>
      <input id="confirm_password" name="confirm_password" type="password" minlength="8" autocomplete="new-password">
      <p class="a-help">At least 8 characters. Changing it logs you out on your other devices.</p>
    </div>
    <div class="a-form__actions">
      <button type="submit" class="a-btn a-btn--primary">Update Profile</button>
    </div>
  </form>
</section>
<?php
admin_footer();
