<?php
/** Categories: add, rename / change slug, delete (posts move to the default "Uncategorized" category). Admins and Editors. */
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/auth.php';
require_once __DIR__ . '/_partials/layout.php';

$user = require_cap('manage_categories');

$errors = [];
$addForm = ['name' => '', 'slug' => ''];
$editId = admin_input('edit', '', $_GET);
$editing = $editId !== '' ? category_get($editId) : null;
if ($editId !== '' && !$editing) {
    flash('error', 'That category no longer exists.');
    redirect('/admin/categories/');
}
$editForm = $editing ?? ['id' => '', 'name' => '', 'slug' => ''];

if (is_post()) {
    require_csrf();
    $action = admin_input('action');
    if ($action === 'add') {
        $addForm = ['name' => admin_input('name'), 'slug' => admin_input('slug')];
        $r = admin_try_save(static fn() => category_create($addForm['name'], $addForm['slug']), 'category');
        if ($r['category']) {
            flash('success', 'Category “' . $r['category']['name'] . '” added.');
            redirect('/admin/categories/');
        }
        $errors = $r['errors'];
    } elseif ($action === 'update') {
        $id = admin_input('id');
        $editForm = ['id' => $id, 'name' => admin_input('name'), 'slug' => admin_input('slug')];
        $r = admin_try_save(static fn() => category_update($id, $editForm['name'], $editForm['slug']), 'category');
        if ($r['category']) {
            flash('success', 'Category “' . $r['category']['name'] . '” updated.');
            redirect('/admin/categories/');
        }
        if (isset($r['errors']['id'])) {
            flash('error', $r['errors']['id']);
            redirect('/admin/categories/');
        }
        $errors = $r['errors'];
        $editing = category_get($id);
    } elseif ($action === 'delete') {
        $cat = category_get(admin_input('id'));
        if ($cat && $cat['id'] !== BLOG_UNCATEGORIZED && category_delete($cat['id'])) {
            flash('success', 'Category “' . $cat['name'] . '” deleted. Its posts were moved to “' . category_default_name() . '”.');
        } else {
            flash('error', 'This category cannot be deleted.');
        }
        redirect('/admin/categories/');
    } else {
        redirect('/admin/categories/');
    }
}

$categories = categories_all();
$counts = category_post_counts();
$defaultName = category_default_name();

admin_header('Categories', $user, 'categories', [
    'subtitle' => 'Group Insights posts by topic. Visitors can filter the Insights page by category.',
    'notices'  => isset($errors['storage']) ? [['type' => 'error', 'message' => $errors['storage']]] : [],
]);
?>
<div class="a-grid a-grid--split">
  <section class="a-card a-box">
<?php if ($editing): ?>
    <h2 class="a-box__title">Edit category</h2>
    <form method="post" action="<?= e(admin_url('/admin/categories/', ['edit' => $editing['id']])) ?>" class="a-form" data-unsaved-guard novalidate>
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="update">
      <input type="hidden" name="id" value="<?= e($editing['id']) ?>">
<?php else: ?>
    <h2 class="a-box__title">Add new category</h2>
    <form method="post" action="/admin/categories/" class="a-form" novalidate>
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="add">
<?php endif;
    $f = $editing ? $editForm : $addForm; ?>
      <div class="a-field">
        <label for="cat-name">Name</label>
        <input id="cat-name" name="name" type="text" required maxlength="80" value="<?= e($f['name']) ?>"<?= admin_invalid($errors, 'name') ?>>
        <?= admin_field_error($errors, 'name') ?>
        <p class="a-help">The name as it appears on the site.</p>
      </div>
      <div class="a-field">
        <label for="cat-slug">Slug</label>
        <input id="cat-slug" name="slug" type="text" maxlength="60" pattern="[a-z0-9-]*" spellcheck="false" autocapitalize="none"
               value="<?= e($f['slug']) ?>" data-slug-input data-slug-source="#cat-name"<?= $editing ? '' : ' data-slug-auto' ?><?= admin_invalid($errors, 'slug') ?>>
        <?= admin_field_error($errors, 'slug') ?>
        <p class="a-help">Used in the address: <code>/insights/category/<strong>slug</strong></code>. Leave blank to create it from the name.</p>
      </div>
      <div class="a-form__actions">
        <button type="submit" class="a-btn a-btn--primary"><?= $editing ? 'Update category' : 'Add category' ?></button>
        <?php if ($editing): ?><a class="a-btn a-btn--ghost" href="/admin/categories/">Cancel</a><?php endif; ?>
      </div>
    </form>
  </section>

  <section class="a-card a-card--flush">
    <div class="a-table-wrap">
    <table class="a-table">
      <thead><tr><th scope="col">Name</th><th scope="col">Slug</th><th scope="col" class="a-num">Posts</th><th scope="col"><span class="a-sr">Actions</span></th></tr></thead>
      <tbody>
<?php foreach ($categories as $c):
    $n = $counts[$c['id']] ?? 0; ?>
        <tr<?= $editing && $editing['id'] === $c['id'] ? ' class="is-current"' : '' ?>>
          <td data-label="Name"><a class="a-row-title" href="<?= e(admin_url('/admin/categories/', ['edit' => $c['id']])) ?>"><?= e($c['name']) ?></a>
            <?php if ($c['id'] === BLOG_UNCATEGORIZED): ?><span class="a-tag">default</span><?php endif; ?></td>
          <td data-label="Slug"><code><?= e($c['slug']) ?></code></td>
          <td data-label="Posts" class="a-num"><a href="<?= e(admin_url('/admin/posts/', ['category' => $c['id']])) ?>"><?= $n ?></a></td>
          <td class="a-actions">
            <a href="<?= e(admin_url('/admin/categories/', ['edit' => $c['id']])) ?>">Edit</a>
            <a href="<?= e(category_url($c)) ?>" target="_blank" rel="noopener">View</a>
            <?php if ($c['id'] !== BLOG_UNCATEGORIZED): ?>
            <form method="post" action="/admin/categories/" class="a-inline-form"
                  data-confirm="Delete the category “<?= e($c['name']) ?>”?<?= $n ? e(' Its ' . $n . ' post(s) will be moved to “' . $defaultName . '”.') : '' ?>">
              <?= csrf_field() ?>
              <input type="hidden" name="action" value="delete">
              <input type="hidden" name="id" value="<?= e($c['id']) ?>">
              <button type="submit" class="a-link a-link--danger">Delete</button>
            </form>
            <?php endif; ?>
          </td>
        </tr>
<?php endforeach; ?>
      </tbody>
    </table>
    </div>
  </section>
</div>
<p class="a-muted a-small">“<?= e($defaultName) ?>” is the default category: it always exists and cannot be deleted; posts from deleted categories are moved there. You can rename it.</p>
<?php
admin_footer();
