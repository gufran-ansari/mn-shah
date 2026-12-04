<?php
/** Add New Post (/admin/post-edit) and Edit Post (/admin/post-edit?id=…). */
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/auth.php';
require_once dirname(__DIR__) . '/includes/upload.php';
require_once __DIR__ . '/_partials/layout.php';

$user = require_cap('edit_posts');

$id = admin_input('id', '', $_GET);
$post = null;
if ($id !== '') {
    $post = post_get($id);
    if (!$post) {
        admin_not_found('This post does not exist. It may have been deleted.');
    }
    if (!user_can($user, 'edit_post', $post)) {
        admin_forbidden('Sorry, you are not allowed to edit this post.');
    }
}
$canOthers = user_can($user, 'edit_others_posts');
$errors = [];

// Values shown in the form: the saved post, or what was just submitted when it had errors.
$form = $post ?? post_normalize(['id' => '', 'status' => 'draft', 'publish_at' => time(), 'category_id' => BLOG_UNCATEGORIZED, 'author_id' => $user['id']]);
// A draft's past date is just when it was first saved, not a chosen publish date: show "now" so
// publishing it later dates it at publish time (like WordPress' "Publish immediately").
// Published posts and drafts with a future (scheduled) date keep their date.
$keepDate = $post && ($post['status'] === 'published' || $post['publish_at'] > time());
$form['publish_at_input'] = format_datetime_local($keepDate ? $post['publish_at'] : null);

if (is_post()) {
    require_csrf();
    $action = admin_input('action');
    $status = $action === 'publish' ? 'published'
        : ($action === 'update' ? (admin_input('status') === 'published' ? 'published' : 'draft') : 'draft');
    if ($status === 'published' && !user_can($user, 'publish_posts')) {
        $status = 'draft';
    }

    $input = [
        'id'                 => $post['id'] ?? '',
        'title'              => admin_input('title'),
        'slug'               => admin_input('slug'),
        'category_id'        => admin_input('category_id'),
        'status'             => $status,
        'publish_at'         => admin_input('publish_at'),
        'excerpt'            => admin_input('excerpt'),
        'content'            => admin_input('content'),
        'featured_image'     => admin_input('featured_image'),
        'featured_image_alt' => admin_input('featured_image_alt'),
        'featured_image_width'  => (int) admin_input('featured_image_width'),
        'featured_image_height' => (int) admin_input('featured_image_height'),
        'seo_title'          => admin_input('seo_title'),
        'seo_description'    => admin_input('seo_description'),
        'faqs'               => admin_faqs_input(),
    ];
    // Publishing a draft with the date the form showed on load (untouched) and now in the past:
    // publish "now". A date the user typed themselves (e.g. to backdate) is kept.
    $wasPublished = $post && $post['status'] === 'published';
    $loaded = admin_input('publish_at_loaded');
    if ($input['publish_at'] === '' && (!$post || ($status === 'published' && !$wasPublished))) {
        $input['publish_at'] = time();
    } elseif ($status === 'published' && !$wasPublished && $input['publish_at'] === $loaded
        && ($ts = parse_datetime_local($input['publish_at'])) !== null && $ts <= time()) {
        $input['publish_at'] = time();
    }

    // Without JavaScript the featured image arrives as a normal file field.
    $file = $_FILES['featured_image_file'] ?? null;
    if (is_array($file) && ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
        require_once dirname(__DIR__) . '/includes/upload.php';
        $up = handle_image_upload($file);
        if ($up['ok']) {
            $input['featured_image'] = $up['url'];
            $input['featured_image_width'] = (int) ($up['width'] ?? 0);
            $input['featured_image_height'] = (int) ($up['height'] ?? 0);
        } else {
            $errors['featured_image'] = $up['error'];
        }
    }

    // Only Administrators/Editors may change the author, and only to an existing user.
    if ($canOthers) {
        $aid = admin_input('author_id');
        if ($aid !== '' && $aid !== (string) ($post['author_id'] ?? '') && preg_match(AUTH_USER_ID_RE, $aid) && user_get($aid)) {
            $input['author_id'] = $aid;
        }
    }

    if (!$errors) {
        $r = admin_try_save(static fn() => post_save($input, $user), 'post');
        if ($r['post']) {
            $saved = $r['post'];
            $st = post_status($saved);
            if ($st === 'scheduled') {
                $msg = 'Post scheduled for ' . admin_datetime($saved['publish_at']) . '.';
            } elseif ($st === 'published') {
                $msg = $post && post_status($post) === 'published' ? 'Post updated.' : 'Post published.';
            } else {
                $msg = 'Draft saved.';
            }
            flash('success', $msg);
            $droppedFaqs = count($input['faqs']) - count($saved['faqs']);
            if ($droppedFaqs > 0) {
                flash('warning', $droppedFaqs === 1
                    ? 'One FAQ was not saved because it was missing a question or an answer.'
                    : $droppedFaqs . ' FAQs were not saved because they were missing a question or an answer.');
            }
            $wanted = slugify($input['slug'] !== '' ? $input['slug'] : $input['title']);
            if (slug_is_unreadable(post_slug_source($input['slug'], $input['title']))) {
                flash('warning', 'A readable web address could not be made from the title on this server, so “' . $saved['slug'] . '” was used. Please type a short English slug in the Permalink field and update the post.');
            } elseif ($input['slug'] !== '' && $wanted !== $saved['slug']) {
                flash('info', 'The slug “' . $wanted . '” was already in use or reserved, so “' . $saved['slug'] . '” was used instead.');
            }
            redirect(admin_url('/admin/post-edit/', ['id' => $saved['id']]));
        }
        $errors = $r['errors'];
    }

    // Re-show what was submitted (content is sanitized for display; it is sanitized again on save).
    $form = array_merge($form, $input, [
        'content'        => sanitize_html($input['content']),
        'status'         => $status,
        'author_id'      => $input['author_id'] ?? $form['author_id'],
    ]);
    $form['publish_at_input'] = $input['publish_at'] === '' || is_int($input['publish_at']) ? format_datetime_local($post['publish_at'] ?? time()) : $input['publish_at'];
    if (blog_image_url($form['featured_image']) === '') {
        $form['featured_image'] = '';
    }
}

$isNew = $post === null;
// FAQ rows to show: the saved/submitted ones plus one empty row to type into.
$faqRows = array_values(array_filter((array) ($form['faqs'] ?? []), 'is_array'));
$faqRows[] = ['q' => '', 'a' => ''];
$isPublished = $post && $post['status'] === 'published';
$currentStatus = $post ? post_status($post) : 'draft';
$categories = categories_all();
$authors = $canOthers ? users_all() : [];
$nowLocal = format_datetime_local(time());
$featured = blog_image_url($form['featured_image']);

$actions = '';
if (!$isNew) {
    $actions = '<a class="a-btn a-btn--secondary" href="/admin/post-edit/">' . admin_icon('add') . ' Add New</a>';
}
admin_header($isNew ? 'Add New Post' : 'Edit Post', $user, $isNew ? 'post-new' : 'posts', [
    'scripts' => ['editor'],
    'actions' => $actions,
    'notices' => isset($errors['storage']) ? [['type' => 'error', 'message' => $errors['storage'] . ' Your text is still in the form below.']]
        : ($errors ? [['type' => 'error', 'message' => 'The post was not saved. Please fix the problems marked below.']] : []),
]);
?>
<form method="post" action="<?= e(admin_url('/admin/post-edit/', ['id' => $post['id'] ?? null])) ?>" enctype="multipart/form-data"
      class="a-editor-form" id="post-form" data-unsaved-guard novalidate>
  <?= csrf_field() ?>
  <div class="a-editor-layout">
    <div class="a-editor-main">
      <div class="a-field">
        <label for="title" class="a-sr">Title</label>
        <input id="title" name="title" type="text" class="a-input--title" required maxlength="200" placeholder="Add title"
               value="<?= e($form['title']) ?>"<?= admin_invalid($errors, 'title') ?>>
        <?= admin_field_error($errors, 'title') ?>
      </div>
      <div class="a-field a-slug">
        <label for="slug">Permalink</label>
        <div class="a-slug__row">
          <span class="a-slug__base"><?= e(site_url('/insights/')) ?></span>
          <input id="slug" name="slug" type="text" maxlength="80" pattern="[a-z0-9-]*" spellcheck="false" autocapitalize="none"
                 value="<?= e($form['slug']) ?>" data-slug-input data-slug-source="#title"<?= $isNew && $form['slug'] === '' ? ' data-slug-auto' : '' ?>
                 aria-describedby="slug-help">
        </div>
        <p class="a-help" id="slug-help">Lowercase letters, numbers and hyphens. Filled in from the title; made unique automatically when saved.</p>
      </div>

      <div class="a-field">
        <label for="content" class="a-label-lg">Content</label>
        <textarea id="content" name="content" rows="18" data-editor data-upload-url="/admin/upload/"><?= e($form['content']) ?></textarea>
      </div>

      <section class="a-card a-box" data-faqs>
        <h2 class="a-box__title">FAQs <span class="a-optional">(optional)</span></h2>
        <p class="a-help a-faqs__intro">Shown as an “FAQs” section at the end of the post and in its table of contents, and added to the page as FAQPage schema for Google. Rows without both a question and an answer are ignored.</p>
        <ol class="a-faqs" data-faq-list>
<?php foreach ($faqRows as $i => $f): ?>
          <li class="a-faq" data-faq-row>
            <div class="a-faq__head">
              <span class="a-faq__num" aria-hidden="true"></span>
              <button type="button" class="a-link a-link--danger a-faq__remove" data-faq-remove>Remove</button>
            </div>
            <div class="a-field">
              <label for="faq_q_<?= $i ?>">Question</label>
              <input id="faq_q_<?= $i ?>" name="faq_q[]" type="text" maxlength="300" value="<?= e((string) ($f['q'] ?? '')) ?>">
            </div>
            <div class="a-field">
              <label for="faq_a_<?= $i ?>">Answer</label>
              <textarea id="faq_a_<?= $i ?>" name="faq_a[]" rows="3" maxlength="3000"><?= e((string) ($f['a'] ?? '')) ?></textarea>
            </div>
          </li>
<?php endforeach; ?>
        </ol>
        <button type="button" class="a-btn a-btn--secondary a-btn--sm" data-faq-add hidden><?= admin_icon('add') ?> Add question</button>
        <p class="a-help">Plain text. Leave an empty line in an answer to start a new paragraph. Up to <?= BLOG_FAQ_MAX ?> questions.</p>
      </section>

      <section class="a-card a-box">
        <h2 class="a-box__title"><label for="excerpt">Excerpt</label></h2>
        <textarea id="excerpt" name="excerpt" rows="3" maxlength="1000" data-word-count="#excerpt-count" aria-describedby="excerpt-help"><?= e($form['excerpt']) ?></textarea>
        <p class="a-help" id="excerpt-help">Optional. Auto-generated from the content if left blank; the first 20 words are shown on the Insights page.
          <span class="a-counter" id="excerpt-count" aria-live="polite"></span></p>
      </section>

      <section class="a-card a-box">
        <h2 class="a-box__title">Search engine (SEO)</h2>
        <div class="a-field">
          <label for="seo_title">SEO title <span class="a-optional">(optional)</span></label>
          <input id="seo_title" name="seo_title" type="text" maxlength="200" value="<?= e($form['seo_title']) ?>" placeholder="Defaults to the post title" data-char-count="#seo-title-count">
          <p class="a-help">Shown in the browser tab and search results. <span class="a-counter" id="seo-title-count"></span></p>
        </div>
        <div class="a-field">
          <label for="seo_description">Meta description <span class="a-optional">(optional)</span></label>
          <textarea id="seo_description" name="seo_description" rows="2" maxlength="400" placeholder="Defaults to the excerpt" data-char-count="#seo-desc-count"><?= e($form['seo_description']) ?></textarea>
          <p class="a-help">Aim for 120–160 characters. <span class="a-counter" id="seo-desc-count"></span></p>
        </div>
      </section>
    </div>

    <aside class="a-editor-side">
      <section class="a-card a-box a-publish">
        <h2 class="a-box__title">Publish</h2>
        <dl class="a-publish__meta">
          <div><dt>Current status</dt><dd><?= $post ? admin_status_badge($post) : '<span class="a-badge a-badge--draft">Not saved</span>' ?></dd></div>
          <?php if ($post && post_is_public($post)): ?><div><dt>Live at</dt><dd><a href="<?= e(post_url($post)) ?>" target="_blank" rel="noopener">View post ↗</a></dd></div><?php endif; ?>
        </dl>
        <?php if (!$isNew): ?>
        <div class="a-field">
          <label for="status">Status</label>
          <select id="status" name="status">
            <option value="draft"<?= admin_selected($form['status'] !== 'published') ?>>Draft</option>
            <option value="published"<?= admin_selected($form['status'] === 'published') ?>>Published</option>
          </select>
        </div>
        <?php endif; ?>
        <div class="a-field">
          <label for="publish_at">Publish date</label>
          <input id="publish_at" name="publish_at" type="datetime-local" value="<?= e($form['publish_at_input'] ?: $nowLocal) ?>"
                 data-publish-date data-now="<?= e($nowLocal) ?>"<?= admin_invalid($errors, 'publish_at') ?>>
          <input type="hidden" name="publish_at_loaded" value="<?= e($form['publish_at_input'] ?: $nowLocal) ?>">
          <?= admin_field_error($errors, 'publish_at') ?>
          <p class="a-help">India time (IST). A future date schedules the post; it stays hidden until then.</p>
        </div>
        <div class="a-publish__actions">
          <?php if (!$isPublished): ?>
            <button type="submit" name="action" value="draft" class="a-btn a-btn--secondary">Save Draft</button>
            <button type="submit" name="action" value="publish" class="a-btn a-btn--primary" data-publish-button data-label-now="Publish" data-label-future="Schedule">Publish</button>
          <?php else: ?>
            <button type="submit" name="action" value="update" class="a-btn a-btn--primary">Update</button>
          <?php endif; ?>
        </div>
        <div class="a-publish__links">
          <?php if ($post): ?>
            <a href="<?= e(post_preview_url($post)) ?>" target="_blank" rel="noopener" class="a-btn a-btn--ghost a-btn--sm">Preview ↗</a>
          <?php else: ?>
            <span class="a-muted a-small">Save a draft to preview it.</span>
          <?php endif; ?>
          <?php if ($post && user_can($user, 'delete_post', $post)): ?>
            <button type="submit" form="delete-form" class="a-link a-link--danger">Delete</button>
          <?php endif; ?>
        </div>
        <?php if ($post): ?>
        <p class="a-small a-muted a-publish__edited">
          Last edited by <?= e($post['last_edited_by'] ? (blog_user_display_name($post['last_edited_by']) ?? $post['last_edited_by_name']) : ($post['last_edited_by_name'] ?: post_author_name($post))) ?>
          on <?= e(admin_datetime($post['updated_at'])) ?>
        </p>
        <?php endif; ?>
      </section>

      <section class="a-card a-box">
        <h2 class="a-box__title"><label for="category_id">Category</label></h2>
        <select id="category_id" name="category_id">
<?php foreach ($categories as $c): ?>
          <option value="<?= e($c['id']) ?>"<?= admin_selected($c['id'] === $form['category_id']) ?>><?= e($c['name']) ?></option>
<?php endforeach; ?>
        </select>
        <?php if (user_can($user, 'manage_categories')): ?><p class="a-help"><a href="/admin/categories/" target="_blank" rel="noopener">Manage categories ↗</a></p><?php endif; ?>
      </section>

      <section class="a-card a-box" data-featured>
        <h2 class="a-box__title">Featured image</h2>
        <input type="hidden" name="featured_image" value="<?= e($featured) ?>" data-featured-url>
        <input type="hidden" name="featured_image_width" value="<?= e((string) ($form['featured_image_width'] ?? '')) ?>" data-featured-width>
        <input type="hidden" name="featured_image_height" value="<?= e((string) ($form['featured_image_height'] ?? '')) ?>" data-featured-height>
        <div class="a-featured__preview"<?= $featured === '' ? ' hidden' : '' ?> data-featured-preview>
          <img src="<?= e($featured) ?>" alt="" data-featured-img>
        </div>
        <div class="a-field">
          <label for="featured_image_file" class="a-btn a-btn--secondary a-btn--sm a-file-btn">
            <span data-featured-choose-label><?= $featured === '' ? 'Set featured image' : 'Replace image' ?></span>
          </label>
          <input id="featured_image_file" name="featured_image_file" type="file" class="a-file-input"
                 accept="image/jpeg,image/png,image/gif,image/webp,image/avif" data-featured-file data-upload-url="/admin/upload/">
          <button type="button" class="a-link a-link--danger" data-featured-remove<?= $featured === '' ? ' hidden' : '' ?>>Remove image</button>
          <p class="a-help" data-featured-status aria-live="polite">JPG, PNG, GIF, WebP or AVIF, up to <?= e(format_megabytes(upload_effective_max_bytes())) ?>. Wide images (about 2160×600) work best.</p>
          <?= admin_field_error($errors, 'featured_image') ?>
        </div>
        <div class="a-field" data-featured-alt-wrap<?= $featured === '' ? ' hidden' : '' ?>>
          <label for="featured_image_alt">Alt text</label>
          <input id="featured_image_alt" name="featured_image_alt" type="text" maxlength="300" value="<?= e($form['featured_image_alt']) ?>">
          <p class="a-help">Describe the image for screen readers and search engines.</p>
        </div>
      </section>

      <?php if ($canOthers): ?>
      <section class="a-card a-box">
        <h2 class="a-box__title"><label for="author_id">Author</label></h2>
        <select id="author_id" name="author_id">
          <?php if ($form['author_id'] === null || !user_get((string) $form['author_id'])): ?>
          <option value="" selected><?= e(post_author_name($form)) ?> (no account)</option>
          <?php endif; ?>
<?php foreach ($authors as $a): ?>
          <option value="<?= e($a['id']) ?>"<?= admin_selected($a['id'] === $form['author_id']) ?>><?= e($a['display_name']) ?> (<?= e($a['username']) ?>)</option>
<?php endforeach; ?>
        </select>
      </section>
      <?php endif; ?>
    </aside>
  </div>
</form>
<?php if ($post && user_can($user, 'delete_post', $post)): ?>
<form method="post" action="/admin/posts/" id="delete-form" data-confirm="Delete “<?= e($post['title']) ?>” permanently? This cannot be undone." hidden>
  <?= csrf_field() ?>
  <input type="hidden" name="action" value="delete">
  <input type="hidden" name="id" value="<?= e($post['id']) ?>">
</form>
<?php endif; ?>
<?php
admin_footer();
