<?php
/** /admin/: the dashboard when logged in, the login form otherwise. */
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/auth.php';
require_once __DIR__ . '/_partials/layout.php';

// /admin/ is also the login page: visitors who are not logged in get the login form here.
admin_bootstrap();
if (!is_logged_in()) {
    require __DIR__ . '/_partials/login.php';
    exit;
}
if (is_post()) {
    redirect('/admin/'); // e.g. the login form submitted again from another tab
}
$user = require_cap('read');
$scope = admin_post_scope($user);
$counts = post_counts($scope['author_id'] ?? null);
$recent = posts_query($scope + ['orderby' => 'modified', 'per_page' => 6])['items'];
$upcoming = posts_query($scope + ['status' => 'scheduled', 'order' => 'asc', 'per_page' => 5])['items'];
$own = user_can($user, 'edit_others_posts') ? '' : ' (yours)';

$notices = [];
if (user_can($user, 'edit_users') && site_url_trusted() === null) {
    $notices[] = ['type' => 'warning', 'message' => 'Set site_url in includes/config.php (e.g. https://www.mnshahca.com). Until then password-reset and new-user emails are not sent, because their links are never built from the browser-supplied Host header.'];
}
if (user_can($user, 'edit_users') && !admin_smtp_configured()) {
    $notices[] = ['type' => 'warning', 'message' => 'Email is not configured yet (SMTP settings in includes/config.php are placeholders). Password-reset and new-user emails cannot be sent until they are filled in.'];
}

admin_header('Dashboard', $user, 'dashboard', [
    'subtitle' => 'Welcome back, ' . $user['display_name'] . '.',
    'actions'  => '<a class="a-btn a-btn--primary" href="/admin/post-edit/">' . admin_icon('add') . ' Add New Post</a>',
    'notices'  => $notices,
]);
?>
<section class="a-stats" aria-label="At a glance">
  <a class="a-stat" href="/admin/posts/?status=published"><span class="a-stat__num"><?= $counts['published'] ?></span><span class="a-stat__label">Published<?= e($own) ?></span></a>
  <a class="a-stat" href="/admin/posts/?status=scheduled"><span class="a-stat__num"><?= $counts['scheduled'] ?></span><span class="a-stat__label">Scheduled<?= e($own) ?></span></a>
  <a class="a-stat" href="/admin/posts/?status=draft"><span class="a-stat__num"><?= $counts['draft'] ?></span><span class="a-stat__label">Drafts<?= e($own) ?></span></a>
<?php if (user_can($user, 'manage_categories')): ?>
  <a class="a-stat" href="/admin/categories/"><span class="a-stat__num"><?= count(categories_all()) ?></span><span class="a-stat__label">Categories</span></a>
<?php endif; ?>
<?php if (user_can($user, 'list_users')): ?>
  <a class="a-stat" href="/admin/users/"><span class="a-stat__num"><?= users_count() ?></span><span class="a-stat__label">Users</span></a>
<?php endif; ?>
</section>

<div class="a-grid a-grid--dash">
  <section class="a-card">
    <div class="a-card__head"><h2>Recently edited</h2><a href="/admin/posts/">All posts →</a></div>
<?php if (!$recent): ?>
    <div class="a-empty"><p>No posts yet.</p><p><a class="a-btn a-btn--primary" href="/admin/post-edit/">Write your first post</a></p></div>
<?php else: ?>
    <ul class="a-list">
<?php foreach ($recent as $p): ?>
      <li class="a-list__item">
        <div>
          <?php if (user_can($user, 'edit_post', $p)): ?><a class="a-list__title" href="<?= e(admin_url('/admin/post-edit/', ['id' => $p['id']])) ?>"><?= e($p['title']) ?></a>
          <?php else: ?><span class="a-list__title"><?= e($p['title']) ?></span><?php endif; ?>
          <span class="a-list__meta"><?= e(post_category($p)['name']) ?> · edited <?= e(admin_datetime($p['updated_at'])) ?></span>
        </div>
        <?= admin_status_badge($p) ?>
      </li>
<?php endforeach; ?>
    </ul>
<?php endif; ?>
  </section>

  <div class="a-stack">
    <section class="a-card">
      <div class="a-card__head"><h2>Quick links</h2></div>
      <ul class="a-quick">
        <li><a href="/admin/post-edit/"><?= admin_icon('add') ?> Write a new post</a></li>
        <li><a href="/admin/posts/?status=draft"><?= admin_icon('posts') ?> Continue a draft</a></li>
<?php if (user_can($user, 'manage_categories')): ?>
        <li><a href="/admin/categories/"><?= admin_icon('category') ?> Manage categories</a></li>
<?php endif; ?>
<?php if (user_can($user, 'create_users')): ?>
        <li><a href="/admin/user-edit/"><?= admin_icon('users') ?> Add a user</a></li>
<?php endif; ?>
        <li><a href="/admin/profile/"><?= admin_icon('profile') ?> Edit your profile</a></li>
        <li><a href="/insights/" target="_blank" rel="noopener"><?= admin_icon('site') ?> View Insights on the site</a></li>
      </ul>
    </section>
    <section class="a-card">
      <div class="a-card__head"><h2>Scheduled</h2></div>
<?php if (!$upcoming): ?>
      <p class="a-muted">Nothing scheduled. Set a future publish date on a post to schedule it.</p>
<?php else: ?>
      <ul class="a-list a-list--compact">
<?php foreach ($upcoming as $p): ?>
        <li class="a-list__item"><a class="a-list__title" href="<?= e(admin_url('/admin/post-edit/', ['id' => $p['id']])) ?>"><?= e($p['title']) ?></a><span class="a-list__meta"><?= e(admin_datetime($p['publish_at'])) ?></span></li>
<?php endforeach; ?>
      </ul>
<?php endif; ?>
    </section>
  </div>
</div>
<?php
admin_footer();
