<?php
/** Every user edits their own name, email and password. Email/password changes need the current password. */
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/auth.php';
require_once __DIR__ . '/_partials/layout.php';

$user = require_cap('read');
$errors = [];
$form = $user;

if (is_post()) {
    require_csrf();
    $input = [
        'email'        => trim(admin_input('email')),
        'first_name'   => admin_input('first_name'),
        'last_name'    => admin_input('last_name'),
        'display_name' => admin_input('display_name'),
    ];
    $new = admin_input('pass1');
    $changingSensitive = $new !== '' || strcasecmp($input['email'], $user['email']) !== 0;
    if ($changingSensitive && ($err = user_reauthenticate($user, admin_input('current_password'))) !== null) {
        $errors['current_password'] = $err . ' Your current password is required to change your email or password.';
    }
    if ($new !== '') {
        $input['password'] = $new;
        $input['password_confirm'] = admin_input('pass2');
    }
    if (!$errors) {
        $r = admin_try_save(static fn() => user_update($user['id'], $input), 'user');
        if ($r['user']) {
            flash('success', 'Profile updated.' . ($new !== '' ? ' Your password was changed and your other sessions were logged out.' : ''));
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
    <h2 class="a-box__title">Name</h2>
    <div class="a-field">
      <label for="username">Username</label>
      <input id="username" type="text" value="<?= e($user['username']) ?>" disabled>
      <p class="a-help">Usernames cannot be changed.</p>
    </div>
    <div class="a-field-row">
      <div class="a-field">
        <label for="first_name">First name</label>
        <input id="first_name" name="first_name" type="text" maxlength="60" autocomplete="given-name" value="<?= e($form['first_name']) ?>">
      </div>
      <div class="a-field">
        <label for="last_name">Last name</label>
        <input id="last_name" name="last_name" type="text" maxlength="60" autocomplete="family-name" value="<?= e($form['last_name']) ?>">
      </div>
    </div>
    <div class="a-field">
      <label for="display_name">Display name</label>
      <input id="display_name" name="display_name" type="text" maxlength="120" autocomplete="nickname" value="<?= e($form['display_name']) ?>">
      <p class="a-help">Shown as “Written by …” on your posts.</p>
    </div>

    <h2 class="a-box__title">Contact</h2>
    <div class="a-field">
      <label for="email">Email</label>
      <input id="email" name="email" type="email" required autocomplete="email" value="<?= e($form['email']) ?>"<?= admin_invalid($errors, 'email') ?>>
      <?= admin_field_error($errors, 'email') ?>
      <p class="a-help">Used for password-reset emails. You can also log in with it.</p>
    </div>

    <h2 class="a-box__title">Change password</h2>
    <div class="a-field">
      <label for="pass1">New password <span class="a-optional">(leave blank to keep the current one)</span></label>
      <div class="a-password" data-password>
        <input id="pass1" name="pass1" type="password" minlength="8" autocomplete="new-password" data-strength-input<?= admin_invalid($errors, 'password') ?>>
        <button type="button" class="a-btn a-btn--ghost a-btn--sm" data-password-toggle aria-label="Show password">Show</button>
        <button type="button" class="a-btn a-btn--secondary a-btn--sm" data-generate-password data-target="#pass1" data-confirm-target="#pass2">Generate</button>
      </div>
      <p class="a-strength" data-strength aria-live="polite"></p>
      <?= admin_field_error($errors, 'password') ?>
    </div>
    <div class="a-field">
      <label for="pass2">Confirm new password</label>
      <input id="pass2" name="pass2" type="password" minlength="8" autocomplete="new-password">
    </div>
    <div class="a-field">
      <label for="current_password">Current password</label>
      <input id="current_password" name="current_password" type="password" autocomplete="current-password"<?= admin_invalid($errors, 'current_password') ?>>
      <?= admin_field_error($errors, 'current_password') ?>
      <p class="a-help">Required only when changing your email or password.</p>
    </div>
    <div class="a-form__actions">
      <button type="submit" class="a-btn a-btn--primary">Update Profile</button>
    </div>
  </form>
</section>
<?php
admin_footer();
