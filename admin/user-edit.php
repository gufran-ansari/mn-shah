<?php
/**
 * Create User (/admin/user-edit/) and Edit User (/admin/user-edit/?id=…).
 * Create: Super Admin (any role) and Admin (Admin or Manager only; only a Super Admin can create a Super Admin).
 * Edit: Super Admin only (username, email, full name, role, password). Everyone edits themselves on Profile.
 */
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/auth.php';
require_once __DIR__ . '/_partials/layout.php';

$id = admin_input('id', '', $_GET);
$user = require_cap($id === '' ? 'create_users' : 'edit_users');

$target = null;
if ($id !== '') {
    $target = preg_match(AUTH_USER_ID_RE, $id) ? user_get($id) : null;
    if (!$target) {
        admin_not_found('This user does not exist. It may have been deleted.');
    }
    if ($target['id'] === $user['id']) {
        // Your own details (and password, which needs your current one) are changed on the Profile page.
        redirect('/admin/profile/');
    }
}
$isNew = $target === null;
$canChangeRole = user_can($user, 'promote_users'); // existing users: Super Admin only
$roleChoices = $isNew ? user_assignable_roles($user) : ($canChangeRole ? AUTH_ROLES : []);
$errors = [];
$form = $target ?? ['username' => '', 'email' => '', 'display_name' => '', 'role' => AUTH_DEFAULT_ROLE];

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
        'username'     => trim(admin_input('username')),
        'email'        => trim(admin_input('email')),
        'display_name' => admin_input('display_name'),
    ];
    if ($roleChoices) {
        $input['role'] = admin_input('role');
    }
    $roleError = $roleChoices && !isset($roleChoices[$input['role']])
        ? ($input['role'] === 'super_admin' ? 'Only a Super Admin can create a Super Admin.' : 'Please choose a role.')
        : null;
    $password = admin_input('password');
    $confirm = admin_input('password_confirm');

    if ($roleError !== null) {
        $r = ['user' => null, 'errors' => ['role' => $roleError]];
    } elseif ($isNew) {
        $r = admin_try_save(static fn() => user_create($input + ['password' => $password, 'password_confirm' => $confirm]), 'user');
        if ($r['user']) {
            flash('success', 'User “' . $r['user']['username'] . '” was created as ' . user_role_label($r['user']) . '. Share the password with them; they can change it on their Profile page.');
            redirect(user_can($user, 'edit_users') ? admin_url('/admin/user-edit/', ['id' => $r['user']['id']]) : '/admin/users/');
        }
    } else {
        if ($password !== '' || $confirm !== '') {
            $input['password'] = $password;
            $input['password_confirm'] = $confirm;
        }
        // Changing another account's login details needs the Super Admin's own password, so a
        // hijacked session can't quietly take over other accounts.
        $r = ['user' => null, 'errors' => []];
        $loginChanged = $password !== '' || strcasecmp($input['email'], $target['email']) !== 0
            || strcasecmp($input['username'], $target['username']) !== 0;
        if ($loginChanged && ($err = user_reauthenticate($user, admin_input('your_password'))) !== null) {
            $r['errors']['your_password'] = $err . ' It is required to change this user’s username, email or password.';
        } else {
            $r = admin_try_save(static fn() => user_update($target['id'], $input), 'user');
        }
        if ($r['user']) {
            flash('success', 'User updated.' . ($password !== '' ? ' Their other sessions were logged out.' : ''));
            redirect(admin_url('/admin/user-edit/', ['id' => $target['id']]));
        }
    }
    $errors = $r['errors'];
    $form = array_merge($form, $input);
}

$postCount = $target ? (post_counts_by_author()[$target['id']] ?? 0) : 0;
admin_header($isNew ? 'Create User' : 'Edit User', $user, 'users', [
    'subtitle' => $isNew ? 'Add a new person who can log in to the Insights CMS.' : $target['display_name'] . ' · ' . user_role_label($target),
    'actions'  => $isNew ? '' : '<a class="a-btn a-btn--secondary" href="/admin/user-edit/">' . admin_icon('add') . ' Create User</a>',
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
      <label for="username">Username <span class="a-required">(required)</span></label>
      <input id="username" name="username" type="text" required maxlength="60" autocomplete="off" autocapitalize="none" spellcheck="false"
             value="<?= e($form['username']) ?>"<?= admin_invalid($errors, 'username') ?>>
      <?= admin_field_error($errors, 'username') ?>
      <p class="a-help">3–60 characters: letters, numbers and . _ - @. Used to log in.</p>
    </div>
    <div class="a-field">
      <label for="email">Email <span class="a-required">(required)</span></label>
      <input id="email" name="email" type="email" required maxlength="190" autocomplete="off" value="<?= e($form['email']) ?>"<?= admin_invalid($errors, 'email') ?>>
      <?= admin_field_error($errors, 'email') ?>
      <p class="a-help">Can also be used to log in, and receives password-reset emails.</p>
    </div>
    <div class="a-field">
      <label for="display_name">Full name <span class="a-required">(required)</span></label>
      <input id="display_name" name="display_name" type="text" required maxlength="120" autocomplete="off" value="<?= e($form['display_name']) ?>"<?= admin_invalid($errors, 'display_name') ?>>
      <?= admin_field_error($errors, 'display_name') ?>
      <p class="a-help">Shown as “Written by …” on their posts.</p>
    </div>
    <div class="a-field">
      <label for="role">Role</label>
      <select id="role" name="role"<?= admin_invalid($errors, 'role') ?> aria-describedby="role-help">
<?php foreach ($roleChoices as $key => $label): ?>
        <option value="<?= e($key) ?>"<?= admin_selected($form['role'] === $key) ?>><?= e($label) ?></option>
<?php endforeach; ?>
      </select>
      <?= admin_field_error($errors, 'role') ?>
<?php if (!isset($roleChoices['super_admin'])): ?>
      <p class="a-help">Only a Super Admin can create a Super Admin.</p>
<?php endif; ?>
      <ul class="a-help a-roles" id="role-help">
        <li><strong>Super Admin</strong>: everything, including creating Super Admins and editing, deleting and changing the role of any user.</li>
        <li><strong>Admin</strong>: all blog posts and categories, and can create new Admins and Managers.</li>
        <li><strong>Manager</strong>: all blog posts and categories (write, upload, update, delete).</li>
      </ul>
    </div>

    <h2 class="a-box__title"><?= $isNew ? 'Password' : 'Set a new password' ?></h2>
    <div class="a-field">
      <label for="password"><?= $isNew ? 'Password <span class="a-required">(required)</span>' : 'New password <span class="a-optional">(leave blank to keep the current one)</span>' ?></label>
      <div class="a-password" data-password>
        <input id="password" name="password" type="password" minlength="8" autocomplete="new-password" data-strength-input<?= $isNew ? ' required' : '' ?><?= admin_invalid($errors, 'password') ?>>
        <button type="button" class="a-btn a-btn--ghost a-btn--sm" data-password-toggle aria-label="Show password">Show</button>
        <button type="button" class="a-btn a-btn--secondary a-btn--sm" data-generate-password data-target="#password" data-confirm-target="#password_confirm">Generate</button>
      </div>
      <p class="a-strength" data-strength aria-live="polite"></p>
      <?= admin_field_error($errors, 'password') ?>
    </div>
    <div class="a-field">
      <label for="password_confirm">Confirm password<?= $isNew ? ' <span class="a-required">(required)</span>' : '' ?></label>
      <input id="password_confirm" name="password_confirm" type="password" minlength="8" autocomplete="new-password"<?= $isNew ? ' required' : '' ?>>
      <p class="a-help">At least 8 characters.<?= $isNew ? ' Share it with the user securely; they can change it on their Profile page.' : ' Changing it logs the user out everywhere.' ?></p>
    </div>
<?php if (!$isNew): ?>
    <div class="a-field">
      <label for="your_password">Your password <span class="a-optional">(needed only to change the username, email or password)</span></label>
      <input id="your_password" name="your_password" type="password" autocomplete="current-password"<?= admin_invalid($errors, 'your_password') ?>>
      <?= admin_field_error($errors, 'your_password') ?>
      <p class="a-help">For security, confirm your own password before changing another user’s login details.</p>
    </div>
<?php endif; ?>
    <div class="a-form__actions">
      <button type="submit" class="a-btn a-btn--primary"><?= $isNew ? 'Create User' : 'Update User' ?></button>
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
    <?php if (user_can($user, 'delete_users')): ?>
    <p><a class="a-link a-link--danger" href="<?= e(admin_url('/admin/users/', ['delete' => $target['id']])) ?>">Delete this user…</a></p>
    <?php endif; ?>
  </section>
</aside>
<?php endif; ?>
</div>
<?php
admin_footer();
