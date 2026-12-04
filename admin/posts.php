<?php
/** Posts list: search, status / category filters, pagination; POST action=delete. Authors only see their own posts. */
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/auth.php';
require_once __DIR__ . '/_partials/layout.php';

$user = require_cap('edit_posts');

if (is_post()) {
    require_csrf();
    $back = safe_admin_redirect(admin_input('redirect_to'), '/admin/posts/');
    if (admin_input('action') === 'delete') {
        $post = post_get(admin_input('id'));
        if (!$post) {
            flash('error', 'That post no longer exists.');
            redirect($back);
        }
        if (!user_can($user, 'delete_post', $post)) {
            admin_forbidden('Sorry, you are not allowed to delete this post.');
        }
        if (post_delete($post['id'])) {
            flash('success', '“' . $post['title'] . '” was deleted.');
        } else {
            flash('error', 'The post could not be deleted. Please try again.');
        }
        // The edit screen of a deleted post no longer exists.
        redirect(str_starts_with($back, '/admin/post-edit/') ? '/admin/posts/' : $back);
    }
    redirect($back);
}

$scope = admin_post_scope($user);
$statuses = ['' => 'All', 'published' => 'Published', 'scheduled' => 'Scheduled', 'draft' => 'Drafts'];
$status = admin_input('status', '', $_GET);
$status = isset($statuses[$status]) ? $status : '';
$search = clean_line(admin_input('s', '', $_GET), 100);
$category = admin_input('category', '', $_GET);
$category = category_get($category) ? $category : '';
$page = max(1, (int) admin_input('page', '1', $_GET));
$author = admin_input('author', '', $_GET);
$author = !$scope && preg_match(AUTH_USER_ID_RE, $author) && user_get($author) ? $author : '';
if ($author !== '') {
    $scope = ['author_id' => $author];
}

$filters = ['status' => $status, 's' => $search, 'category' => $category, 'author' => $author];
$result = posts_query($scope + [
    'status'   => $status === '' ? 'any' : $status,
    'search'   => $search,
    'category' => $category,
    'page'     => $page,
    'per_page' => 20,
]);
if ($page > $result['pages']) {
    redirect(admin_url('/admin/posts/', $filters + ['page' => $result['pages'] > 1 ? $result['pages'] : null]));
}
$counts = post_counts($scope['author_id'] ?? null);
$here = admin_url('/admin/posts/', $filters + ['page' => $page > 1 ? $page : null]);

admin_header('Posts', $user, 'posts', [
    'subtitle' => user_can($user, 'edit_others_posts') ? '' : 'Your posts',
    'actions'  => '<a class="a-btn a-btn--primary" href="/admin/post-edit/">' . admin_icon('add') . ' Add New Post</a>',
]);
?>
<nav class="a-tabs" aria-label="Filter by status">
<?php foreach ($statuses as $key => $label):
    $n = $counts[$key === '' ? 'all' : $key]; ?>
  <a class="a-tabs__tab<?= $key === $status ? ' is-active' : '' ?>"<?= $key === $status ? ' aria-current="page"' : '' ?> href="<?= e(admin_url('/admin/posts/', ['status' => $key] + $filters)) ?>"><?= e($label) ?> <span class="a-tabs__count"><?= $n ?></span></a>
<?php endforeach; ?>
</nav>

<form method="get" action="/admin/posts/" class="a-toolbar" role="search">
  <?php if ($status !== ''): ?><input type="hidden" name="status" value="<?= e($status) ?>"><?php endif; ?>
  <?php if ($author !== ''): ?><input type="hidden" name="author" value="<?= e($author) ?>"><?php endif; ?>
  <div class="a-toolbar__group">
    <label class="a-sr" for="filter-category">Filter by category</label>
    <select id="filter-category" name="category">
      <option value="">All categories</option>
<?php foreach (categories_all() as $c): ?>
      <option value="<?= e($c['id']) ?>"<?= admin_selected($c['id'] === $category) ?>><?= e($c['name']) ?></option>
<?php endforeach; ?>
    </select>
    <button type="submit" class="a-btn a-btn--secondary">Filter</button>
  </div>
  <div class="a-toolbar__group">
    <label class="a-sr" for="post-search">Search posts</label>
    <input id="post-search" type="search" name="s" value="<?= e($search) ?>" placeholder="Search posts…">
    <button type="submit" class="a-btn a-btn--secondary">Search</button>
  </div>
</form>
<?php if ($search !== '' || $category !== '' || $author !== ''):
    $bits = [];
    if ($search !== '') { $bits[] = 'Search: “' . $search . '”'; }
    if ($category !== '') { $bits[] = 'Category: ' . category_get($category)['name']; }
    if ($author !== '') { $bits[] = 'Author: ' . user_get($author)['display_name']; } ?>
<p class="a-muted a-filters-note">
  <?= e(implode(' · ', $bits)) ?>
  · <a href="<?= e(admin_url('/admin/posts/', ['status' => $status])) ?>">Clear filters</a>
</p>
<?php endif; ?>

<div class="a-card a-card--flush">
<?php if (!$result['items']): ?>
  <div class="a-empty">
    <p><?= $search !== '' || $category !== '' || $status !== '' || $author !== '' ? 'No posts match these filters.' : 'No posts yet.' ?></p>
    <p><a class="a-btn a-btn--primary" href="/admin/post-edit/">Add New Post</a></p>
  </div>
<?php else: ?>
  <div class="a-table-wrap">
  <table class="a-table a-table--posts">
    <thead>
      <tr>
        <th scope="col" class="a-col-title">Title</th>
        <th scope="col">Author</th>
        <th scope="col">Category</th>
        <th scope="col">Status</th>
        <th scope="col">Date</th>
      </tr>
    </thead>
    <tbody>
<?php foreach ($result['items'] as $p):
    $canEdit = user_can($user, 'edit_post', $p);
    $canDelete = user_can($user, 'delete_post', $p);
    $editUrl = admin_url('/admin/post-edit/', ['id' => $p['id']]);
    $public = post_is_public($p); ?>
      <tr>
        <td class="a-col-title" data-label="Title">
          <?php if ($canEdit): ?><a class="a-row-title" href="<?= e($editUrl) ?>"><?= e($p['title']) ?></a><?php else: ?><span class="a-row-title"><?= e($p['title']) ?></span><?php endif; ?>
          <?php if ($p['featured_image'] === ''): ?><span class="a-tag" title="No featured image">no image</span><?php endif; ?>
          <div class="a-row-actions">
            <?php if ($canEdit): ?><a href="<?= e($editUrl) ?>">Edit</a><?php endif; ?>
            <?php if ($public): ?><a href="<?= e(post_url($p)) ?>" target="_blank" rel="noopener">View</a>
            <?php elseif (user_can($user, 'preview_post', $p)): ?><a href="<?= e(post_preview_url($p)) ?>" target="_blank" rel="noopener">Preview</a><?php endif; ?>
            <?php if ($canDelete): ?>
            <form method="post" action="/admin/posts/" class="a-inline-form" data-confirm="Delete “<?= e($p['title']) ?>” permanently? This cannot be undone.">
              <?= csrf_field() ?>
              <input type="hidden" name="action" value="delete">
              <input type="hidden" name="id" value="<?= e($p['id']) ?>">
              <input type="hidden" name="redirect_to" value="<?= e($here) ?>">
              <button type="submit" class="a-link a-link--danger">Delete</button>
            </form>
            <?php endif; ?>
          </div>
        </td>
        <td data-label="Author"><?php if (!$scope || $author !== ''): ?><?= $p['author_id'] ? '<a href="' . e(admin_url('/admin/posts/', ['author' => $p['author_id']] + $filters)) . '">' . e(post_author_name($p)) . '</a>' : e(post_author_name($p)) ?><?php else: ?><?= e(post_author_name($p)) ?><?php endif; ?></td>
        <td data-label="Category"><a href="<?= e(admin_url('/admin/posts/', ['category' => $p['category_id']] + $filters)) ?>"><?= e(post_category($p)['name']) ?></a></td>
        <td data-label="Status"><?= admin_status_badge($p) ?></td>
        <td data-label="Date" class="a-nowrap">
          <span class="a-muted"><?= e(['published' => 'Published', 'scheduled' => 'Scheduled for', 'draft' => 'Last modified'][post_status($p)]) ?></span><br>
          <?= e(admin_datetime(post_status($p) === 'draft' ? $p['updated_at'] : $p['publish_at'])) ?>
        </td>
      </tr>
<?php endforeach; ?>
    </tbody>
  </table>
  </div>
<?php endif; ?>
</div>
<?= admin_pagination('/admin/posts/', $filters, $result['page'], $result['pages'], $result['total'], $result['total'] === 1 ? 'post' : 'posts') ?>
<?php
admin_footer();
