<?php
/** Add New User (/admin/user-edit) and Edit User (/admin/user-edit?id=…). Administrators only. */
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/auth.php';
require_once __DIR__ . '/_partials/layout.php';

$user = require_cap('manage_users');

$id = admin_input('id', '', $_GET);
$target = null;
if ($id !== '') {
    $target = preg_match(AUTH_USER_ID_RE, $id) ? user_get($id) : null;
    if (!$target) {
        admin_not_found('This user does not exist. It may have been deleted.');
    }
    if ($target['id'] === $user['id']) {
        // Your own email/password changes need your current password: that lives on the Profile page.
        redirect('/admin/profile/');
    }
}
$isNew = $target === null;
$errors = [];
$form = $target ?? ['username' => '', 'email' => '', 'first_name' => '', 'last_name' => '', 'display_name' => '', 'role' => 'author'];
$sendEmail = true;

if (is_post()) {
    require_csrf();
    $action = admin_input('action', 'save');

    if ($action === 'send_reset' && $target) {
        if (send_password_reset_for($target)) {
            flash('success', 'A password reset link was emailed to ' . $target['email'] . '.');
        } else {
            flash('warning', 'The password reset email could not be sent. Please check the SMTP settings and site_url in includes/config.php.');
        }
        redirect(admin_url('/admin/user-edit/', ['id' => $target['id']]));
    }

    $input = [
        'email'        => trim(admin_input('email')),
        'first_name'   => admin_input('first_name'),
        'last_name'    => admin_input('last_name'),
        'display_name' => admin_input('display_name'),
        'role'         => admin_input('role'),
    ];
    $password = admin_input('password');

    if ($isNew) {
        $sendEmail = admin_input('send_user_notification') === '1';
        if ($password === '' && $sendEmail) {
            $password = generate_password(24); // the user chooses their own via the emailed link
        }
        $input['username'] = trim(admin_input('username'));
        $r = admin_try_save(static fn() => user_create($input + ['password' => $password, 'password_confirm' => $password]), 'user');
        if ($r['user']) {
            $msg = 'User “' . $r['user']['username'] . '” created.';
            if ($sendEmail) {
                if (send_new_user_notification($r['user'])) {
                    flash('success', $msg . ' A welcome email with a link to set their password was sent to ' . $r['user']['email'] . '.');
                } else {
                    flash('success', $msg);
                    flash('warning', 'The welcome email could not be sent (check the SMTP settings and site_url in includes/config.php). Use “Send password reset link” once email works, or share the password yourself.');
                }
            } else {
                flash('success', $msg);
            }
            redirect(admin_url('/admin/user-edit/', ['id' => $r['user']['id']]));
        }
    } else {
        if ($password !== '') {
            $input['password'] = $password;
            $input['password_confirm'] = $password;
        }
        // Changing another account's login details needs the acting admin's own password, so a
        // hijacked admin session can't quietly take over other accounts.
        $r = ['user' => null, 'errors' => []];
        if (($password !== '' || strcasecmp($input['email'], $target['email']) !== 0)
            && ($err = user_reauthenticate($user, admin_input('your_password'))) !== null) {
            $r['errors']['your_password'] = $err . ' It is required to change this user’s email or password.';
        } else {
            $r = admin_try_save(static fn() => user_update($target['id'], $input), 'user');
        }
        if ($r['user']) {
            flash('success', 'User updated.' . ($password !== '' ? ' Their other sessions were logged out.' : ''));
            redirect(admin_url('/admin/user-edit/', ['id' => $target['id']]));
        }
    }
    $errors = $r['errors'];
    $form = array_merge($form, $input, $isNew ? ['username' => $input['username']] : []);
}

$postCount = $target ? (post_counts_by_author()[$target['id']] ?? 0) : 0;
admin_header($isNew ? 'Add New User' : 'Edit User', $user, 'users', [
    'subtitle' => $isNew ? 'Create a new user and add them to this site.' : $target['display_name'] . ' · ' . user_role_label($target),
    'actions'  => $isNew ? '' : '<a class="a-btn a-btn--secondary" href="/admin/user-edit/">' . admin_icon('add') . ' Add New User</a>',
    'notices'  => $errors ? [['type' => 'error', 'message' => $errors['storage'] ?? 'The user was not saved. Please fix the problems marked below.']] : [],
]);
?>
<div class="a-grid a-grid--form">
<section class="a-card a-box">
  <form method="post" action="<?= e(admin_url('/admin/user-edit/', ['id' => $target['id'] ?? null])) ?>" class="a-form" data-unsaved-guard novalidate>
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="save">
    <h2 class="a-box__title">Account</h2>
    <div class="a-field">
      <label for="username">Username <?= $isNew ? '<span class="a-required">(required)</span>' : '' ?></label>
<?php if ($isNew): ?>
      <input id="username" name="username" type="text" required autocomplete="off" autocapitalize="none" spellcheck="false"
             value="<?= e($form['username']) ?>"<?= admin_invalid($errors, 'username') ?>>
      <?= admin_field_error($errors, 'username') ?>
      <p class="a-help">3–60 characters: letters, numbers and . _ - @. Usernames cannot be changed.</p>
<?php else: ?>
      <input id="username" type="text" value="<?= e($target['username']) ?>" disabled>
      <p class="a-help">Usernames cannot be changed.</p>
<?php endif; ?>
    </div>
    <div class="a-field">
      <label for="email">Email <span class="a-required">(required)</span></label>
      <input id="email" name="email" type="email" required autocomplete="off" value="<?= e($form['email']) ?>"<?= admin_invalid($errors, 'email') ?>>
      <?= admin_field_error($errors, 'email') ?>
    </div>
    <div class="a-field-row">
      <div class="a-field">
        <label for="first_name">First name</label>
        <input id="first_name" name="first_name" type="text" maxlength="60" autocomplete="off" value="<?= e($form['first_name']) ?>">
      </div>
      <div class="a-field">
        <label for="last_name">Last name</label>
        <input id="last_name" name="last_name" type="text" maxlength="60" autocomplete="off" value="<?= e($form['last_name']) ?>">
      </div>
    </div>
    <div class="a-field">
      <label for="display_name">Display name</label>
      <input id="display_name" name="display_name" type="text" maxlength="120" autocomplete="off" value="<?= e($form['display_name']) ?>">
      <p class="a-help">Shown as “Written by …” on posts. Leave blank to use the first and last name (or the username).</p>
    </div>
    <div class="a-field">
      <label for="role">Role</label>
      <select id="role" name="role"<?= admin_invalid($errors, 'role') ?> aria-describedby="role-help">
<?php foreach (AUTH_ROLES as $key => $label): ?>
        <option value="<?= e($key) ?>"<?= admin_selected($form['role'] === $key) ?>><?= e($label) ?></option>
<?php endforeach; ?>
      </select>
      <?= admin_field_error($errors, 'role') ?>
      <ul class="a-help a-roles" id="role-help">
        <li><strong>Administrator</strong> — everything, including users.</li>
        <li><strong>Editor</strong> — all posts and categories.</li>
        <li><strong>Author</strong> — writes, publishes and deletes their own posts only.</li>
      </ul>
    </div>

    <h2 class="a-box__title"><?= $isNew ? 'Password' : 'New password' ?></h2>
    <div class="a-field">
      <label for="password"><?= $isNew ? 'Password' : 'Set a new password' ?> <span class="a-optional"><?= $isNew ? '' : '(leave blank to keep the current one)' ?></span></label>
      <div class="a-password" data-password>
        <input id="password" name="password" type="password" minlength="8" autocomplete="new-password" data-strength-input<?= admin_invalid($errors, 'password') ?>>
        <button type="button" class="a-btn a-btn--ghost a-btn--sm" data-password-toggle aria-label="Show password">Show</button>
        <button type="button" class="a-btn a-btn--secondary a-btn--sm" data-generate-password data-target="#password">Generate password</button>
      </div>
      <p class="a-strength" data-strength aria-live="polite"></p>
      <?= admin_field_error($errors, 'password') ?>
      <p class="a-help">At least 8 characters. <?= $isNew ? 'You may leave it blank when sending the welcome email: the user then chooses their own password.' : 'Changing it logs the user out everywhere.' ?></p>
    </div>
<?php if (!$isNew): ?>
    <div class="a-field">
      <label for="your_password">Your password <span class="a-optional">(needed only to change the email or password)</span></label>
      <input id="your_password" name="your_password" type="password" autocomplete="current-password"<?= admin_invalid($errors, 'your_password') ?>>
      <?= admin_field_error($errors, 'your_password') ?>
      <p class="a-help">For security, confirm your own password before changing another user’s login details.</p>
    </div>
<?php endif; ?>
<?php if ($isNew): ?>
    <div class="a-field">
      <label class="a-check"><input type="checkbox" name="send_user_notification" value="1"<?= admin_checked($sendEmail) ?>>
        Send the new user an email about their account</label>
      <p class="a-help">The email contains the login address and a link to set their password (valid 24 hours). Passwords are never emailed.</p>
    </div>
<?php endif; ?>
    <div class="a-form__actions">
      <button type="submit" class="a-btn a-btn--primary"><?= $isNew ? 'Add New User' : 'Update User' ?></button>
      <a class="a-btn a-btn--ghost" href="/admin/users/">Cancel</a>
    </div>
  </form>
</section>

<?php if (!$isNew): ?>
<aside class="a-stack">
  <section class="a-card a-box">
    <h2 class="a-box__title">Password reset</h2>
    <p class="a-help">Email <?= e($target['display_name']) ?> a link to choose a new password (valid <?= (int) admin_setting('reset_link_minutes', 60) ?> minutes).</p>
    <form method="post" action="<?= e(admin_url('/admin/user-edit/', ['id' => $target['id']])) ?>">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="send_reset">
      <button type="submit" class="a-btn a-btn--secondary">Send password reset link</button>
    </form>
  </section>
  <section class="a-card a-box">
    <h2 class="a-box__title">About</h2>
    <dl class="a-dl">
      <div><dt>Posts</dt><dd><a href="<?= e(admin_url('/admin/posts/', ['author' => $target['id']])) ?>"><?= $postCount ?></a></dd></div>
      <div><dt>Created</dt><dd><?= e(admin_datetime($target['created_at'])) ?></dd></div>
      <div><dt>Last login</dt><dd><?= e($target['last_login_at'] ? admin_datetime((int) $target['last_login_at']) : 'Never') ?></dd></div>
    </dl>
    <?php if ($target['id'] !== $user['id']): ?>
    <p><a class="a-link a-link--danger" href="<?= e(admin_url('/admin/users/', ['delete' => $target['id']])) ?>">Delete this user…</a></p>
    <?php endif; ?>
  </section>
</aside>
<?php endif; ?>
</div>
<?php
admin_footer();
