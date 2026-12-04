<?php
/** Users list (Administrators only) + delete with post reassignment (?delete=<id> confirmation screen). */
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/auth.php';
require_once __DIR__ . '/_partials/layout.php';

$user = require_cap('manage_users');

if (is_post()) {
    require_csrf();
    if (admin_input('action') === 'delete') {
        $victim = user_get(admin_input('id'));
        if (!$victim) {
            flash('error', 'That user no longer exists.');
            redirect('/admin/users/');
        }
        $reassign = admin_input('reassign') === 'none' ? null : admin_input('reassign_user');
        $r = user_delete($victim['id'], $reassign, $user['id']);
        if ($r['ok']) {
            flash('success', 'User “' . $victim['username'] . '” was deleted.');
            redirect('/admin/users/');
        }
        flash('error', $r['error']);
        redirect(admin_url('/admin/users/', ['delete' => $victim['id']]));
    }
    redirect('/admin/users/');
}

$postCounts = post_counts_by_author();

// Delete confirmation screen (WordPress-style: choose what happens to the user's posts).
$deleteId = admin_input('delete', '', $_GET);
if ($deleteId !== '') {
    $victim = preg_match(AUTH_USER_ID_RE, $deleteId) ? user_get($deleteId) : null;
    if (!$victim) {
        admin_not_found('That user does not exist.');
    }
    $n = $postCounts[$victim['id']] ?? 0;
    $others = array_filter(users_all(), static fn($u) => $u['id'] !== $victim['id']);
    admin_header('Delete user', $user, 'users');
    if ($victim['id'] === $user['id']): ?>
<div class="a-card a-empty"><p>You cannot delete your own account.</p><p><a class="a-btn a-btn--secondary" href="/admin/users/">Back to users</a></p></div>
<?php else: ?>
<section class="a-card a-box a-narrow">
  <form method="post" action="/admin/users/" class="a-form">
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="delete">
    <input type="hidden" name="id" value="<?= e($victim['id']) ?>">
    <p>You are about to delete <strong><?= e($victim['display_name']) ?></strong> (<?= e($victim['username']) ?>, <?= e(user_role_label($victim)) ?>).</p>
<?php if ($n > 0): ?>
    <fieldset class="a-fieldset">
      <legend>This user has <?= $n ?> post<?= $n === 1 ? '' : 's' ?>. What should happen to them?</legend>
      <label class="a-check"><input type="radio" name="reassign" value="user" checked> Attribute all posts to:</label>
      <label class="a-sr" for="reassign_user">New author</label>
      <select id="reassign_user" name="reassign_user" class="a-indent">
<?php foreach ($others as $o): ?>
        <option value="<?= e($o['id']) ?>"<?= admin_selected($o['id'] === $user['id']) ?>><?= e($o['display_name']) ?> (<?= e($o['username']) ?>)</option>
<?php endforeach; ?>
      </select>
      <label class="a-check"><input type="radio" name="reassign" value="none"> Keep the posts, shown as written by “<?= e($victim['display_name']) ?>” (no account)</label>
    </fieldset>
<?php else: ?>
    <input type="hidden" name="reassign" value="none">
    <p class="a-muted">This user has no posts.</p>
<?php endif; ?>
    <div class="a-form__actions">
      <button type="submit" class="a-btn a-btn--danger">Confirm deletion</button>
      <a class="a-btn a-btn--ghost" href="/admin/users/">Cancel</a>
    </div>
  </form>
</section>
<?php endif;
    admin_footer();
    exit;
}

$roleFilter = admin_input('role', '', $_GET);
$roleFilter = isset(AUTH_ROLES[$roleFilter]) ? $roleFilter : '';
$all = users_all();
$roleCounts = array_count_values(array_column($all, 'role'));
$users = $roleFilter === '' ? $all : array_values(array_filter($all, static fn($u) => $u['role'] === $roleFilter));

admin_header('Users', $user, 'users', [
    'actions' => '<a class="a-btn a-btn--primary" href="/admin/user-edit/">' . admin_icon('add') . ' Add New User</a>',
]);
?>
<nav class="a-tabs" aria-label="Filter by role">
  <a class="a-tabs__tab<?= $roleFilter === '' ? ' is-active' : '' ?>" href="/admin/users/">All <span class="a-tabs__count"><?= count($all) ?></span></a>
<?php foreach (AUTH_ROLES as $key => $label): ?>
  <a class="a-tabs__tab<?= $roleFilter === $key ? ' is-active' : '' ?>" href="<?= e(admin_url('/admin/users/', ['role' => $key])) ?>"><?= e($label) ?>s <span class="a-tabs__count"><?= $roleCounts[$key] ?? 0 ?></span></a>
<?php endforeach; ?>
</nav>
<div class="a-card a-card--flush">
  <div class="a-table-wrap">
  <table class="a-table">
    <thead><tr><th scope="col">Username</th><th scope="col">Name</th><th scope="col">Email</th><th scope="col">Role</th><th scope="col" class="a-num">Posts</th><th scope="col">Last login</th></tr></thead>
    <tbody>
<?php foreach ($users as $u):
    $editUrl = $u['id'] === $user['id'] ? '/admin/profile/' : admin_url('/admin/user-edit/', ['id' => $u['id']]); ?>
      <tr>
        <td data-label="Username">
          <span class="a-usercell"><span class="a-avatar a-avatar--sm" aria-hidden="true"><?= e(strtoupper(utf8_substr($u['display_name'], 1))) ?></span>
          <span><a class="a-row-title" href="<?= e($editUrl) ?>"><?= e($u['username']) ?></a><?= $u['id'] === $user['id'] ? ' <span class="a-tag">you</span>' : '' ?>
          <span class="a-row-actions">
            <a href="<?= e($editUrl) ?>">Edit</a>
            <?php if ($u['id'] !== $user['id']): ?><a class="a-link--danger" href="<?= e(admin_url('/admin/users/', ['delete' => $u['id']])) ?>">Delete</a><?php endif; ?>
          </span></span></span>
        </td>
        <td data-label="Name"><?= e($u['display_name']) ?></td>
        <td data-label="Email"><a href="mailto:<?= e($u['email']) ?>"><?= e($u['email']) ?></a></td>
        <td data-label="Role"><span class="a-role a-role--<?= e($u['role']) ?>"><?= e(user_role_label($u)) ?></span></td>
        <td data-label="Posts" class="a-num"><?= $postCounts[$u['id']] ?? 0 ?></td>
        <td data-label="Last login" class="a-nowrap"><?= e($u['last_login_at'] ? admin_datetime((int) $u['last_login_at']) : 'Never') ?></td>
      </tr>
<?php endforeach; ?>
<?php if (!$users): ?>
      <tr><td colspan="6" class="a-empty">No users with this role.</td></tr>
<?php endif; ?>
    </tbody>
  </table>
  </div>
</div>
<?php
admin_footer();
