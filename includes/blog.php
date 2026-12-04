<?php
/**
 * Blog ("Insights") data layer: flat-file JSON storage for posts and categories.
 *
 *   storage/blog/posts/<id>.json   one file per post
 *   storage/blog/categories.json   list of categories
 *
 * Writes are atomic (temp file + rename) and serialised with flock() on a sidecar .lock file.
 * Timestamps are Unix seconds; they are shown in the timezone from config ('timezone').
 */
declare(strict_types=1);

require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/sanitize.php';

site_config(); // sets the default timezone

const BLOG_UNCATEGORIZED = 'uncategorized';
const BLOG_RESERVED_SLUGS = ['feed', 'category', 'page', 'admin', 'index'];
const BLOG_ID_RE = '/^[a-f0-9]{12}$/';
const BLOG_SLUG_RE = '/^[a-z0-9]+(?:-[a-z0-9]+)*$/';
const BLOG_CATEGORY_ID_RE = '/^[a-z0-9][a-z0-9-]{0,39}$/';
/** Accent fallback for slugify() when neither intl nor iconv is installed. */
const BLOG_ACCENT_MAP = [
    'À' => 'A', 'Á' => 'A', 'Â' => 'A', 'Ã' => 'A', 'Ä' => 'A', 'Å' => 'A', 'Æ' => 'AE', 'Ç' => 'C',
    'È' => 'E', 'É' => 'E', 'Ê' => 'E', 'Ë' => 'E', 'Ì' => 'I', 'Í' => 'I', 'Î' => 'I', 'Ï' => 'I',
    'Ð' => 'D', 'Ñ' => 'N', 'Ò' => 'O', 'Ó' => 'O', 'Ô' => 'O', 'Õ' => 'O', 'Ö' => 'O', 'Ø' => 'O',
    'Ù' => 'U', 'Ú' => 'U', 'Û' => 'U', 'Ü' => 'U', 'Ý' => 'Y', 'Þ' => 'TH', 'ß' => 'ss',
    'à' => 'a', 'á' => 'a', 'â' => 'a', 'ã' => 'a', 'ä' => 'a', 'å' => 'a', 'æ' => 'ae', 'ç' => 'c',
    'è' => 'e', 'é' => 'e', 'ê' => 'e', 'ë' => 'e', 'ì' => 'i', 'í' => 'i', 'î' => 'i', 'ï' => 'i',
    'ð' => 'd', 'ñ' => 'n', 'ò' => 'o', 'ó' => 'o', 'ô' => 'o', 'õ' => 'o', 'ö' => 'o', 'ø' => 'o',
    'ù' => 'u', 'ú' => 'u', 'û' => 'u', 'ü' => 'u', 'ý' => 'y', 'þ' => 'th', 'ÿ' => 'y',
    'Œ' => 'OE', 'œ' => 'oe', 'Š' => 'S', 'š' => 's', 'Ž' => 'Z', 'ž' => 'z', 'Ÿ' => 'Y',
    '–' => '-', '—' => '-', '’' => '', '‘' => '', '“' => '', '”' => '', '₹' => 'rs',
];

// ---------------------------------------------------------------------------
// JSON store
// ---------------------------------------------------------------------------

/** Absolute path inside storage/, e.g. storage_path('blog/categories.json'). */
function storage_path(string $rel = ''): string
{
    $base = dirname(__DIR__) . '/storage';
    return $rel === '' ? $base : $base . '/' . ltrim($rel, '/');
}

function ensure_dir(string $dir): void
{
    if (!is_dir($dir) && !@mkdir($dir, 0755, true) && !is_dir($dir)) {
        throw new RuntimeException('Cannot create the folder ' . storage_relpath($dir) . ' — check that storage/ is writable by PHP.');
    }
}

/** Storage file that exists but cannot be read or decoded (never silently treated as empty). */
class StorageException extends RuntimeException
{
}

/**
 * Read a JSON file (shared lock). A missing file => $default.
 * A file that exists but can't be opened or isn't valid JSON throws StorageException.
 */
function json_read_strict(string $path, $default = [])
{
    if (!file_exists($path)) {
        return $default;
    }
    $fh = is_file($path) ? @fopen($path, 'rb') : false;
    if (!$fh) {
        throw new StorageException('Cannot read ' . storage_relpath($path) . ' — check its file permissions.');
    }
    flock($fh, LOCK_SH);
    $raw = stream_get_contents($fh);
    flock($fh, LOCK_UN);
    fclose($fh);
    if ($raw === false) {
        throw new StorageException('Cannot read ' . storage_relpath($path) . ' — check its file permissions.');
    }
    $data = json_decode($raw, true);
    if ($data === null && trim($raw) !== 'null') {
        throw new StorageException(storage_relpath($path) . ' is damaged (not valid JSON). Restore it from a backup.');
    }
    return $data;
}

/** Lenient read for display-only callers: missing, unreadable or invalid file => $default. */
function json_read(string $path, $default = [])
{
    try {
        return json_read_strict($path, $default);
    } catch (StorageException $e) {
        error_log('[storage] ' . $e->getMessage());
        return $default;
    }
}

/** Path relative to the site root, for messages (never leaks the absolute server path). */
function storage_relpath(string $path): string
{
    $root = dirname(__DIR__) . '/';
    return str_starts_with($path, $root) ? substr($path, strlen($root)) : basename($path);
}

/** Atomically replace a JSON file (write temp file in the same folder, then rename). */
function json_write(string $path, $data): void
{
    ensure_dir(dirname($path));
    $json = json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
    if ($json === false) {
        throw new RuntimeException('Could not encode JSON for ' . basename($path));
    }
    $tmp = $path . '.tmp-' . bin2hex(random_bytes(6));
    if (@file_put_contents($tmp, $json . "\n", LOCK_EX) === false) {
        throw new RuntimeException('Could not write ' . storage_relpath($path) . ' — check that storage/ and its folders are writable by PHP.');
    }
    if (!@rename($tmp, $path)) {
        @unlink($tmp);
        throw new RuntimeException('Could not replace ' . storage_relpath($path) . ' — check that storage/ and its folders are writable by PHP.');
    }
}

/**
 * Run $fn while holding an exclusive lock named $lockPath (a sidecar file).
 * Used to make read-modify-write sequences safe against concurrent requests.
 */
function with_lock(string $lockPath, callable $fn)
{
    ensure_dir(dirname($lockPath));
    $fh = @fopen($lockPath, 'c');
    if (!$fh) {
        throw new RuntimeException('Could not open the lock file ' . storage_relpath($lockPath) . ' — check that storage/ is writable by PHP.');
    }
    flock($fh, LOCK_EX);
    try {
        return $fn();
    } finally {
        flock($fh, LOCK_UN);
        fclose($fh);
    }
}

/**
 * Locked read-modify-write of one JSON file. $fn receives the data by reference and may return
 * any value, which json_update() returns. The file is rewritten only if the data changed.
 * A damaged/unreadable file is never overwritten: StorageException, unless $resetIfDamaged
 * (for disposable data such as throttle counters), which moves it aside and starts from $default.
 */
function json_update(string $path, callable $fn, $default = [], bool $resetIfDamaged = false)
{
    return with_lock($path . '.lock', static function () use ($path, $fn, $default, $resetIfDamaged) {
        try {
            $data = json_read_strict($path, $default);
        } catch (StorageException $e) {
            if (!$resetIfDamaged || !@rename($path, $path . '.damaged-' . date('YmdHis'))) {
                throw $e;
            }
            error_log('[storage] ' . $e->getMessage() . ' Moved aside and started fresh.');
            $data = $default;
        }
        $before = $data;
        $result = $fn($data);
        if ($data !== $before) {
            json_write($path, $data);
        }
        return $result;
    });
}

// ---------------------------------------------------------------------------
// Text helpers
// ---------------------------------------------------------------------------

/** ASCII URL slug: "GST & Compliance — 2026" => "gst-and-compliance-2026". May return ''. */
function slugify(string $text, int $max = 80): string
{
    $text = str_replace('&', ' and ', html_decode_entities($text));
    if (function_exists('transliterator_transliterate')) {
        $t = transliterator_transliterate('Any-Latin; Latin-ASCII', $text);
        $text = is_string($t) ? $t : $text;
    } elseif (function_exists('iconv')) {
        $old = setlocale(LC_CTYPE, '0');
        setlocale(LC_CTYPE, 'C.UTF-8', 'en_US.UTF-8', 'en_US.utf8');
        $t = @iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $text);
        if ($old !== false) {
            setlocale(LC_CTYPE, $old);
        }
        $text = is_string($t) ? $t : $text;
    } else {
        $text = strtr($text, BLOG_ACCENT_MAP);
    }
    $slug = trim((string) preg_replace('/[^a-z0-9]+/', '-', strtolower($text)), '-');
    if (strlen($slug) > $max) {
        $slug = substr($slug, 0, $max);
        $cut = strrpos($slug, '-');
        $slug = rtrim($cut !== false && $cut > $max / 2 ? substr($slug, 0, $cut) : $slug, '-');
    }
    return $slug;
}

/**
 * True when slugify($source) would not give a readable slug: nothing at all, or only digits left
 * after non-Latin text (e.g. Hindi/Gujarati without the intl extension) was dropped.
 */
function slug_is_unreadable(string $source, ?string $slug = null): bool
{
    $slug = $slug ?? slugify($source);
    return $slug === '' || (!preg_match('/[a-z]/', $slug) && preg_match('/[\x80-\xFF]/', $source));
}

/**
 * What a post slug is generated from: the title when the slug field is empty or was filled in
 * automatically from the title (same result), else the typed slug.
 */
function post_slug_source(string $slugIn, string $title): string
{
    return $slugIn === '' || slugify($slugIn) === slugify($title) ? $title : $slugIn;
}

/**
 * First $words words of plain text, with "…" appended when it was cut.
 * Trailing punctuation before the ellipsis is removed ("taxes, …" => "taxes…").
 */
function excerpt_words(string $text, int $words = 20): string
{
    $text = trim(preg_replace('/\s+/u', ' ', str_replace("\xC2\xA0", ' ', $text)) ?? '');
    if ($text === '') {
        return '';
    }
    $parts = explode(' ', $text);
    if (count($parts) <= $words) {
        return $text;
    }
    return preg_replace('/[\s,;:.\-–—]+$/u', '', implode(' ', array_slice($parts, 0, $words))) . '…';
}

/** The 20-word excerpt shown on archive cards (typed excerpt, else generated from content). */
function excerpt_20_words(array $post): string
{
    return post_excerpt($post, 20);
}

function post_excerpt(array $post, int $words = 20): string
{
    $src = trim((string) ($post['excerpt'] ?? ''));
    if ($src === '') {
        $src = html_paragraph_text((string) ($post['content'] ?? ''));
    }
    return excerpt_words($src, $words);
}

/** Site-style date: "23 Jun 2023". */
function format_post_date(?int $ts, string $format = 'j M Y'): string
{
    return $ts ? date($format, $ts) : '';
}

/** Value for <input type="datetime-local">: "2026-12-03T14:30". */
function format_datetime_local(?int $ts): string
{
    return $ts ? date('Y-m-d\TH:i', $ts) : '';
}

/** Parse "2026-12-03T14:30", "2026-12-03 14:30[:ss]" or "2026-12-03" in the site timezone. Null if invalid. */
function parse_datetime_local(string $value): ?int
{
    $value = trim($value);
    foreach (['Y-m-d\TH:i', 'Y-m-d\TH:i:s', 'Y-m-d H:i', 'Y-m-d H:i:s', '!Y-m-d'] as $fmt) {
        $d = DateTime::createFromFormat($fmt, $value);
        if ($d && $d->format(ltrim($fmt, '!')) === $value) {
            return $d->getTimestamp();
        }
    }
    return null;
}

/** Estimated reading time in minutes (200 wpm, at least 1). */
function post_reading_minutes(array $post): int
{
    $words = preg_match_all('/\S+/u', html_to_text((string) ($post['content'] ?? '')));
    return max(1, (int) ceil($words / 200));
}

/**
 * Table of contents for a post. Gives every <h1>/<h2> in the (already sanitized) post content an id
 * and returns ['html' => content with ids, 'items' => [['id', 'text', 'level' => 1|2], ...]].
 * Only the post body is passed in, so related-article and other page headings are never included.
 * Ids are derived from the heading text ("toc-<slug>"), de-duplicated, and fall back to
 * "toc-section-N" when the text has no Latin letters/digits.
 */
function post_toc(string $html): array
{
    $items = [];
    $used = [];
    $html = (string) preg_replace_callback(
        '#<h([12])\b([^>]*)>(.*?)</h\1\s*>#is',
        static function (array $m) use (&$items, &$used): string {
            $text = trim((string) preg_replace('/\s+/u', ' ', html_to_text($m[3])));
            if ($text === '') {
                return $m[0];
            }
            $base = slugify($text, 60);
            $base = 'toc-' . ($base !== '' ? $base : 'section-' . (count($items) + 1));
            $id = $base;
            for ($n = 2; isset($used[$id]); $n++) {
                $id = $base . '-' . $n;
            }
            $used[$id] = true;
            $items[] = ['id' => $id, 'text' => $text, 'level' => (int) $m[1]];
            $attrs = (string) preg_replace('/\sid\s*=\s*("[^"]*"|\'[^\']*\'|[^\s>]+)/i', '', $m[2]);
            return '<h' . $m[1] . $attrs . ' id="' . $id . '">' . $m[3] . '</h' . $m[1] . '>';
        },
        $html
    );
    return ['html' => $html, 'items' => $items];
}

// ---------------------------------------------------------------------------
// URL helpers
// ---------------------------------------------------------------------------

/** "/insights/<slug>/" (relative). Pass true for an absolute URL. */
function post_url(array $post, bool $absolute = false): string
{
    $path = '/insights/' . rawurlencode((string) $post['slug']) . '/';
    return $absolute ? site_url($path) : $path;
}

/** Link that shows a draft/scheduled post to logged-in users who may edit it. */
function post_preview_url(array $post): string
{
    return post_url($post) . '?preview=1';
}

/** "/insights/category/<slug>/"; accepts a category array or a category id. */
function category_url($category, bool $absolute = false): string
{
    $cat = is_array($category) ? $category : category_get((string) $category);
    $path = $cat ? '/insights/category/' . rawurlencode((string) $cat['slug']) . '/' : '/insights/';
    return $absolute ? site_url($path) : $path;
}

/** Archive URL with optional category slug and page number (page 1 has no ?page). */
function insights_url(int $page = 1, ?string $categorySlug = null): string
{
    $path = $categorySlug ? '/insights/category/' . rawurlencode($categorySlug) . '/' : '/insights/';
    return $page > 1 ? $path . '?page=' . $page : $path;
}

/**
 * Safe image URL for output in src="": local paths under /uploads/ or /assets/ and http(s) URLs.
 * Returns '' for anything else.
 */
function blog_image_url(?string $url): string
{
    $url = trim((string) $url);
    if ($url === '') {
        return '';
    }
    if (preg_match('#^/(uploads|assets)/[A-Za-z0-9._\-/]+$#', $url) && strpos($url, '..') === false) {
        return $url;
    }
    return preg_match('#^https?://#i', $url) && sanitize_url($url, ['http', 'https']) !== null ? $url : '';
}

/**
 * srcset for Webflow-exported images in /assets/images that have -p-500/-p-800/... variants.
 * Returns '' when there are no variants (e.g. uploaded images).
 */
function blog_image_srcset(?string $url): string
{
    $url = blog_image_url($url);
    if (!preg_match('#^/assets/images/(.+)\.(png|jpe?g|webp|avif)$#i', $url, $m)) {
        return '';
    }
    $dir = dirname(__DIR__) . '/assets/images/';
    $set = [];
    foreach ([500, 800, 1080, 1600, 2000] as $w) {
        $file = $m[1] . '-p-' . $w . '.' . $m[2];
        if (is_file($dir . $file)) {
            $set[] = '/assets/images/' . $file . ' ' . $w . 'w';
        }
    }
    if (!$set) {
        return '';
    }
    $size = @getimagesize($dir . $m[1] . '.' . $m[2]);
    if ($size) {
        $set[] = $url . ' ' . $size[0] . 'w';
    }
    return implode(', ', $set);
}

// ---------------------------------------------------------------------------
// Categories
// ---------------------------------------------------------------------------

function categories_path(): string
{
    return storage_path('blog/categories.json');
}

function categories_normalize(array $list): array
{
    $out = [];
    foreach ($list as $c) {
        if (is_array($c) && isset($c['id'], $c['name'], $c['slug'])) {
            $out[] = ['id' => (string) $c['id'], 'name' => (string) $c['name'], 'slug' => (string) $c['slug']];
        }
    }
    if (!array_filter($out, static fn($c) => $c['id'] === BLOG_UNCATEGORIZED)) {
        $out[] = ['id' => BLOG_UNCATEGORIZED, 'name' => 'Uncategorized', 'slug' => 'uncategorized'];
    }
    return $out;
}

/** All categories sorted by name (Uncategorized always present). */
function categories_all(): array
{
    $list = categories_normalize((array) json_read(categories_path(), []));
    usort($list, static fn($a, $b) => strcasecmp($a['name'], $b['name']));
    return $list;
}

function category_get(string $id): ?array
{
    foreach (categories_all() as $c) {
        if ($c['id'] === $id) {
            return $c;
        }
    }
    return null;
}

function category_get_by_slug(string $slug): ?array
{
    foreach (categories_all() as $c) {
        if ($c['slug'] === $slug) {
            return $c;
        }
    }
    return null;
}

/** Validate name/slug for create/update. Returns [name, slug, errors]. */
function category_validate(array $list, string $name, string $slug, ?string $exceptId): array
{
    $errors = [];
    $name = trim(preg_replace('/\s+/u', ' ', utf8_clean($name)) ?? '');
    if ($name === '') {
        $errors['name'] = 'Please enter a category name.';
    } elseif (utf8_strlen($name) > 80) {
        $errors['name'] = 'The name must be 80 characters or fewer.';
    }
    $source = $slug !== '' ? $slug : $name;
    $slug = slugify($source, 60);
    if ($name !== '' && slug_is_unreadable($source, $slug)) {
        // e.g. a Gujarati name on a server without intl: use a stable placeholder the admin can edit.
        $slug = 'category-' . hash('crc32b', $name);
    }
    if ($slug === '') {
        $errors['slug'] = 'Please enter a slug using letters or numbers.';
    }
    foreach ($list as $c) {
        if ($c['id'] === $exceptId) {
            continue;
        }
        if ($name !== '' && strcasecmp($c['name'], $name) === 0) {
            $errors['name'] = 'A category with this name already exists.';
        }
        if ($slug !== '' && $c['slug'] === $slug) {
            $errors['slug'] = 'Another category already uses this slug.';
        }
    }
    return [$name, $slug, $errors];
}

/** Create a category. Returns ['category' => array|null, 'errors' => [field => message]]. */
function category_create(string $name, string $slug = ''): array
{
    return json_update(categories_path(), static function (&$data) use ($name, $slug) {
        $list = categories_normalize((array) $data);
        [$name, $slug, $errors] = category_validate($list, $name, $slug, null);
        if ($errors) {
            return ['category' => null, 'errors' => $errors];
        }
        do {
            $id = bin2hex(random_bytes(4));
        } while (array_filter($list, static fn($c) => $c['id'] === $id));
        $cat = ['id' => $id, 'name' => $name, 'slug' => $slug];
        $list[] = $cat;
        $data = $list;
        return ['category' => $cat, 'errors' => []];
    }, []);
}

/** Rename / re-slug a category. Uncategorized can be renamed but keeps its id. Same return shape as create. */
function category_update(string $id, string $name, string $slug = ''): array
{
    return json_update(categories_path(), static function (&$data) use ($id, $name, $slug) {
        $list = categories_normalize((array) $data);
        $i = array_search($id, array_column($list, 'id'), true);
        if ($i === false) {
            return ['category' => null, 'errors' => ['id' => 'Category not found.']];
        }
        [$name, $slug, $errors] = category_validate($list, $name, $slug, $id);
        if ($errors) {
            return ['category' => null, 'errors' => $errors];
        }
        $list[$i] = ['id' => $id, 'name' => $name, 'slug' => $slug];
        $data = $list;
        return ['category' => $list[$i], 'errors' => []];
    }, []);
}

/** Current name of the default category (it can be renamed, e.g. to "General"). */
function category_default_name(): string
{
    return category_get(BLOG_UNCATEGORIZED)['name'] ?? 'Uncategorized';
}

/** Delete a category and move its posts to Uncategorized. Returns false for Uncategorized/unknown ids. */
function category_delete(string $id): bool
{
    if ($id === BLOG_UNCATEGORIZED) {
        return false;
    }
    $deleted = json_update(categories_path(), static function (&$data) use ($id) {
        $list = categories_normalize((array) $data);
        $kept = array_values(array_filter($list, static fn($c) => $c['id'] !== $id));
        if (count($kept) === count($list)) {
            return false;
        }
        $data = $kept;
        return true;
    }, []);
    if ($deleted) {
        posts_bulk_update(static fn(array $p) => ($p['category_id'] ?? '') === $id, ['category_id' => BLOG_UNCATEGORIZED]);
    }
    return $deleted;
}

/** Post counts per category id. $publicOnly counts only posts visible on the site now. */
function category_post_counts(bool $publicOnly = false): array
{
    $counts = [];
    foreach (posts_all() as $p) {
        if ($publicOnly && !post_is_public($p)) {
            continue;
        }
        $cid = $p['category_id'];
        $counts[$cid] = ($counts[$cid] ?? 0) + 1;
    }
    return $counts;
}

// ---------------------------------------------------------------------------
// Posts
// ---------------------------------------------------------------------------

function posts_dir(): string
{
    return storage_path('blog/posts');
}

function posts_lock_path(): string
{
    return storage_path('blog/posts.lock');
}

function post_path(string $id): string
{
    if (!preg_match(BLOG_ID_RE, $id)) {
        throw new InvalidArgumentException('Invalid post id');
    }
    return posts_dir() . '/' . $id . '.json';
}

/** Fill defaults so templates can rely on every key existing. */
function post_normalize(array $p): array
{
    $defaults = [
        'id' => '', 'title' => '', 'slug' => '', 'status' => 'draft', 'publish_at' => 0,
        'category_id' => BLOG_UNCATEGORIZED, 'author_id' => null, 'author_name' => '',
        'excerpt' => '', 'content' => '',
        'featured_image' => '', 'featured_image_alt' => '', 'featured_image_width' => null, 'featured_image_height' => null,
        'seo_title' => '', 'seo_description' => '', 'faqs' => [],
        'created_at' => 0, 'updated_at' => 0, 'last_edited_by' => null, 'last_edited_by_name' => '',
    ];
    $p = array_merge($defaults, array_intersect_key($p, $defaults));
    foreach (['publish_at', 'created_at', 'updated_at'] as $k) {
        $p[$k] = (int) $p[$k];
    }
    foreach (['featured_image_width', 'featured_image_height'] as $k) {
        $p[$k] = $p[$k] === null ? null : (int) $p[$k];
    }
    $p['status'] = $p['status'] === 'published' ? 'published' : 'draft';
    $p['faqs'] = post_faqs_clean(is_array($p['faqs']) ? $p['faqs'] : []);
    return $p;
}

/** Maximum number of FAQ entries per post. */
const BLOG_FAQ_MAX = 30;

/**
 * Normalise a list of FAQs to [['q' => string, 'a' => string], ...]: plain text only
 * (answers keep their line breaks), trimmed, rows with no question or no answer dropped.
 */
function post_faqs_clean(array $faqs): array
{
    $out = [];
    foreach ($faqs as $f) {
        if (!is_array($f)) {
            continue;
        }
        $q = clean_line((string) ($f['q'] ?? ''), 300);
        $a = str_replace(["\r\n", "\r"], "\n", (string) ($f['a'] ?? ''));
        $a = implode("\n", array_map(static fn($l) => clean_line($l, 2000), explode("\n", $a)));
        $a = trim((string) preg_replace("/\n{3,}/", "\n\n", $a));
        $a = utf8_substr($a, 3000);
        if ($q !== '' && $a !== '') {
            $out[] = ['q' => $q, 'a' => $a];
        }
        if (count($out) >= BLOG_FAQ_MAX) {
            break;
        }
    }
    return $out;
}

/** All posts (any status), newest publish date first. Cached per request; reset by writes. */
function posts_all(bool $refresh = false): array
{
    static $cache = null;
    if ($refresh) {
        $cache = null;
        return [];
    }
    if ($cache !== null) {
        return $cache;
    }
    $cache = [];
    foreach (glob(posts_dir() . '/*.json') ?: [] as $file) {
        $id = basename($file, '.json');
        if (!preg_match(BLOG_ID_RE, $id)) {
            continue;
        }
        $data = json_read($file, null);
        if (is_array($data)) {
            $data['id'] = $id;
            $cache[] = post_normalize($data);
        }
    }
    usort($cache, static fn($a, $b) => [$b['publish_at'], $b['created_at'], $b['id']] <=> [$a['publish_at'], $a['created_at'], $a['id']]);
    return $cache;
}

function posts_cache_reset(): void
{
    posts_all(true);
}

function post_get(string $id): ?array
{
    if (!preg_match(BLOG_ID_RE, $id)) {
        return null;
    }
    foreach (posts_all() as $p) {
        if ($p['id'] === $id) {
            return $p;
        }
    }
    return null;
}

/** Find a post by slug, any status (check post_is_public() before showing it). */
function post_get_by_slug(string $slug): ?array
{
    $slug = strtolower(trim($slug));
    if (!preg_match(BLOG_SLUG_RE, $slug)) {
        return null;
    }
    foreach (posts_all() as $p) {
        if ($p['slug'] === $slug) {
            return $p;
        }
    }
    return null;
}

/** 'published' | 'scheduled' (published with a future date) | 'draft'. */
function post_status(array $post, ?int $now = null): string
{
    if (($post['status'] ?? '') !== 'published') {
        return 'draft';
    }
    return (int) $post['publish_at'] > ($now ?? time()) ? 'scheduled' : 'published';
}

/** Visible to the public: published and publish date reached. */
function post_is_public(array $post, ?int $now = null): bool
{
    return post_status($post, $now) === 'published';
}

function post_status_label(array $post): string
{
    return ['published' => 'Published', 'scheduled' => 'Scheduled', 'draft' => 'Draft'][post_status($post)];
}

/** Category array for a post (falls back to Uncategorized). */
function post_category(array $post): array
{
    return category_get((string) ($post['category_id'] ?? '')) ?? category_get(BLOG_UNCATEGORIZED);
}

/** Display name of a user id, read straight from storage/users.json (works without auth.php). */
function blog_user_display_name(?string $userId): ?string
{
    static $names = null, $stamp = null;
    if ($userId === null || $userId === '') {
        return null;
    }
    $path = storage_path('users.json');
    clearstatcache(true, $path);
    $now = is_file($path) ? filemtime($path) . ':' . filesize($path) . ':' . fileinode($path) : '';
    if ($names === null || $stamp !== $now) {
        $stamp = $now;
        $names = [];
        foreach ((array) json_read($path, []) as $u) {
            if (is_array($u) && isset($u['id'])) {
                $full = trim(($u['first_name'] ?? '') . ' ' . ($u['last_name'] ?? ''));
                $dn = trim((string) ($u['display_name'] ?? ''));
                $names[(string) $u['id']] = $dn !== '' ? $dn : ($full !== '' ? $full : (string) ($u['username'] ?? ''));
            }
        }
    }
    return $names[$userId] ?? null;
}

/** Author display name: the user's current display name, else the name stored on the post. */
function post_author_name(array $post): string
{
    $name = blog_user_display_name(isset($post['author_id']) ? (string) $post['author_id'] : null);
    if ($name !== null && $name !== '') {
        return $name;
    }
    $name = trim((string) ($post['author_name'] ?? ''));
    return $name !== '' ? $name : 'M N Shah & Co.';
}

/**
 * Query posts.
 *
 * $args:
 *   status     'any' (default) | 'public' (published & date reached) | 'published' | 'scheduled' | 'draft'
 *   category   category id or slug (string) | null
 *   author_id  user id | null
 *   search     text matched case-insensitively against title, excerpt and content text
 *   exclude    list of post ids to leave out
 *   orderby    'date' (publish_at, default) | 'modified' (updated_at) | 'title'
 *   order      'desc' (default) | 'asc'
 *   page       1-based page number (default 1; out-of-range pages return no items)
 *   per_page   items per page (default config posts_per_page, 9); 0 = no paging
 *
 * Returns ['items' => post[], 'total' => int, 'page' => int, 'per_page' => int, 'pages' => int].
 */
function posts_query(array $args = []): array
{
    $status = (string) ($args['status'] ?? 'any');
    $category = isset($args['category']) && $args['category'] !== '' ? (string) $args['category'] : null;
    if ($category !== null && !category_get($category)) {
        $c = category_get_by_slug($category);
        $category = $c ? $c['id'] : '__none__';
    }
    $author = isset($args['author_id']) && $args['author_id'] !== '' ? (string) $args['author_id'] : null;
    $search = trim((string) ($args['search'] ?? ''));
    $exclude = array_map('strval', (array) ($args['exclude'] ?? []));
    $now = time();

    $items = [];
    foreach (posts_all() as $p) {
        $st = post_status($p, $now);
        if ($status === 'public' ? $st !== 'published' : ($status !== 'any' && $st !== $status)) {
            continue;
        }
        if (($category !== null && $p['category_id'] !== $category)
            || ($author !== null && (string) $p['author_id'] !== $author)
            || in_array($p['id'], $exclude, true)) {
            continue;
        }
        if ($search !== '') {
            $hay = $p['title'] . ' ' . $p['excerpt'] . ' ' . html_to_text($p['content']);
            if (!preg_match('/' . preg_quote($search, '/') . '/iu', $hay)) {
                continue;
            }
        }
        $items[] = $p;
    }

    $orderby = (string) ($args['orderby'] ?? 'date');
    $asc = strtolower((string) ($args['order'] ?? 'desc')) === 'asc';
    if ($orderby === 'title') {
        usort($items, static fn($a, $b) => $asc ? strcasecmp($a['title'], $b['title']) : strcasecmp($b['title'], $a['title']));
    } else {
        $key = $orderby === 'modified' ? 'updated_at' : 'publish_at';
        usort($items, static fn($a, $b) => $asc ? $a[$key] <=> $b[$key] : $b[$key] <=> $a[$key]);
    }

    $total = count($items);
    $perPage = array_key_exists('per_page', $args) ? max(0, (int) $args['per_page']) : (int) (site_config()['posts_per_page'] ?? 9);
    $page = max(1, (int) ($args['page'] ?? 1));
    if ($perPage === 0) {
        return ['items' => $items, 'total' => $total, 'page' => 1, 'per_page' => 0, 'pages' => 1];
    }
    $pages = max(1, (int) ceil($total / $perPage));
    return [
        'items' => array_slice($items, ($page - 1) * $perPage, $perPage),
        'total' => $total,
        'page' => $page,
        'per_page' => $perPage,
        'pages' => $pages,
    ];
}

/** Latest public posts (for "Latest articles", feed). */
function posts_latest(int $limit = 3, array $excludeIds = []): array
{
    return posts_query(['status' => 'public', 'exclude' => $excludeIds, 'per_page' => $limit])['items'];
}

/** Counts by status: ['all' => n, 'published' => n, 'scheduled' => n, 'draft' => n]. Optionally for one author. */
function post_counts(?string $authorId = null): array
{
    $counts = ['all' => 0, 'published' => 0, 'scheduled' => 0, 'draft' => 0];
    $now = time();
    foreach (posts_all() as $p) {
        if ($authorId !== null && (string) $p['author_id'] !== $authorId) {
            continue;
        }
        $counts['all']++;
        $counts[post_status($p, $now)]++;
    }
    return $counts;
}

/** Number of posts per author id (all statuses). */
function post_counts_by_author(): array
{
    $counts = [];
    foreach (posts_all() as $p) {
        if ($p['author_id'] !== null && $p['author_id'] !== '') {
            $counts[(string) $p['author_id']] = ($counts[(string) $p['author_id']] ?? 0) + 1;
        }
    }
    return $counts;
}

/** A slug not used by any other post (appends -2, -3, ...). Reserved words get "-post". */
function unique_post_slug(string $slug, ?string $exceptId = null): string
{
    $slug = slugify($slug) ?: 'post';
    if (in_array($slug, BLOG_RESERVED_SLUGS, true)) {
        $slug .= '-post';
    }
    $taken = [];
    foreach (posts_all() as $p) {
        if ($p['id'] !== $exceptId) {
            $taken[$p['slug']] = true;
        }
    }
    $candidate = $slug;
    for ($n = 2; isset($taken[$candidate]); $n++) {
        $candidate = $slug . '-' . $n;
    }
    return $candidate;
}

function new_post_id(): string
{
    do {
        $id = bin2hex(random_bytes(6));
    } while (is_file(posts_dir() . '/' . $id . '.json'));
    return $id;
}

/** Strip control characters, collapse whitespace, limit length. */
function clean_line(string $s, int $max): string
{
    $s = preg_replace('/[\x00-\x1F\x7F]+/u', ' ', utf8_clean($s)) ?? '';
    return utf8_substr(trim(preg_replace('/\s+/u', ' ', $s) ?? ''), $max);
}

/**
 * Create or update a post from raw form input. Authorisation is the caller's job.
 *
 * $input keys (all optional except title):
 *   id                    existing post id to update; omit/'' to create
 *   title                 required, max 200 chars
 *   slug                  '' => from title; always made unique and URL-safe
 *   category_id           unknown => Uncategorized
 *   status                'draft' | 'published'
 *   publish_at            int timestamp or "Y-m-d\TH:i" string; '' => now (create) / unchanged (update)
 *   excerpt               plain text, tags stripped, max 1000 chars
 *   content               HTML, run through sanitize_html()
 *   featured_image        URL ('' removes it); must pass blog_image_url()
 *   featured_image_alt, featured_image_width, featured_image_height
 *   seo_title (max 200), seo_description (max 400)
 *   faqs                  list of ['q' => question, 'a' => answer], plain text (see post_faqs_clean())
 *   author_id, author_name   set the author (create defaults to $actor)
 * $actor: the logged-in user array (sets author on create and "last edited by").
 *
 * Returns ['post' => saved post|null, 'errors' => [field => message]].
 */
function post_save(array $input, ?array $actor = null): array
{
    return with_lock(posts_lock_path(), static function () use ($input, $actor) {
        posts_cache_reset();
        $id = (string) ($input['id'] ?? '');
        $existing = $id !== '' ? post_get($id) : null;
        if ($id !== '' && !$existing) {
            return ['post' => null, 'errors' => ['id' => 'This post no longer exists.']];
        }
        $now = time();
        $post = $existing ?? post_normalize(['id' => new_post_id(), 'created_at' => $now, 'publish_at' => $now]);
        $errors = [];

        $title = clean_line((string) ($input['title'] ?? $post['title']), 200);
        if ($title === '') {
            $errors['title'] = 'Please enter a title.';
        }
        $post['title'] = $title;

        $slugIn = array_key_exists('slug', $input) ? trim((string) $input['slug']) : $post['slug'];
        $slugSource = post_slug_source($slugIn, $title);
        if ($title !== '' && slug_is_unreadable($slugSource)) {
            // Non-Latin title and no transliteration available: readable placeholder instead of "2026" or "post".
            $slugSource = 'post-' . date('Y-m-d', (int) $post['created_at']);
        }
        $post['slug'] = unique_post_slug($slugSource, $post['id']);

        if (array_key_exists('category_id', $input)) {
            $cid = (string) $input['category_id'];
            $post['category_id'] = category_get($cid) ? $cid : BLOG_UNCATEGORIZED;
        }
        if (array_key_exists('status', $input)) {
            $post['status'] = $input['status'] === 'published' ? 'published' : 'draft';
        }
        if (array_key_exists('publish_at', $input) && $input['publish_at'] !== '' && $input['publish_at'] !== null) {
            $ts = is_int($input['publish_at']) ? $input['publish_at'] : parse_datetime_local((string) $input['publish_at']);
            if ($ts === null) {
                $errors['publish_at'] = 'Please enter a valid date and time.';
            } else {
                $post['publish_at'] = $ts;
            }
        }
        if (array_key_exists('excerpt', $input)) {
            $post['excerpt'] = utf8_substr(html_to_text((string) $input['excerpt']), 1000);
        }
        if (array_key_exists('content', $input)) {
            $post['content'] = sanitize_html((string) $input['content']);
        }
        if (array_key_exists('featured_image', $input)) {
            $img = trim((string) $input['featured_image']);
            if ($img !== '' && blog_image_url($img) === '') {
                $errors['featured_image'] = 'The featured image address is not valid.';
            } else {
                $post['featured_image'] = $img;
                if ($img === '') {
                    $post['featured_image_alt'] = '';
                    $post['featured_image_width'] = $post['featured_image_height'] = null;
                }
            }
        }
        if (array_key_exists('featured_image_alt', $input) && $post['featured_image'] !== '') {
            $post['featured_image_alt'] = clean_line((string) $input['featured_image_alt'], 300);
        }
        foreach (['featured_image_width', 'featured_image_height'] as $k) {
            if (array_key_exists($k, $input)) {
                $v = (int) $input[$k];
                $post[$k] = $v > 0 && $v < 100000 && $post['featured_image'] !== '' ? $v : null;
            }
        }
        if (array_key_exists('faqs', $input)) {
            $post['faqs'] = post_faqs_clean(is_array($input['faqs']) ? $input['faqs'] : []);
        }
        if (array_key_exists('seo_title', $input)) {
            $post['seo_title'] = clean_line((string) $input['seo_title'], 200);
        }
        if (array_key_exists('seo_description', $input)) {
            $post['seo_description'] = clean_line((string) $input['seo_description'], 400);
        }
        if (array_key_exists('author_id', $input)) {
            $post['author_id'] = $input['author_id'] === null || $input['author_id'] === '' ? null : (string) $input['author_id'];
        } elseif (!$existing && $actor) {
            $post['author_id'] = (string) $actor['id'];
        }
        if (array_key_exists('author_name', $input)) {
            $post['author_name'] = clean_line((string) $input['author_name'], 120);
        } elseif ($post['author_id'] !== null && ($n = blog_user_display_name($post['author_id'])) !== null) {
            $post['author_name'] = $n; // snapshot, used if the user is deleted
        }

        if ($errors) {
            return ['post' => null, 'errors' => $errors];
        }
        $post['updated_at'] = $now;
        if ($actor) {
            $post['last_edited_by'] = (string) $actor['id'];
            $post['last_edited_by_name'] = (string) ($actor['display_name'] ?? $actor['username'] ?? '');
        }
        $post = post_normalize($post);
        $data = $post;
        unset($data['id']);
        json_write(post_path($post['id']), ['id' => $post['id']] + $data);
        posts_cache_reset();
        return ['post' => $post, 'errors' => []];
    });
}

function post_delete(string $id): bool
{
    if (!preg_match(BLOG_ID_RE, $id)) {
        return false;
    }
    return with_lock(posts_lock_path(), static function () use ($id) {
        $ok = is_file(post_path($id)) && @unlink(post_path($id));
        posts_cache_reset();
        return $ok;
    });
}

/** Apply $changes to every post where $match(post) is true. Returns the number updated. */
function posts_bulk_update(callable $match, array $changes): int
{
    return with_lock(posts_lock_path(), static function () use ($match, $changes) {
        posts_cache_reset();
        $n = 0;
        foreach (posts_all() as $p) {
            if ($match($p)) {
                $p = post_normalize(array_merge($p, $changes));
                json_write(post_path($p['id']), $p);
                $n++;
            }
        }
        posts_cache_reset();
        return $n;
    });
}

/**
 * Give all posts of $fromUserId to another user. With $toUserId null the posts keep no linked
 * account and show $toName (if given) or their stored author name.
 */
function posts_reassign_author(string $fromUserId, ?string $toUserId, string $toName = ''): int
{
    $changes = ['author_id' => $toUserId];
    if ($toName !== '') {
        $changes['author_name'] = $toName;
    }
    return posts_bulk_update(static fn(array $p) => (string) $p['author_id'] === $fromUserId, $changes);
}

// ---------------------------------------------------------------------------
// Sitemap
// ---------------------------------------------------------------------------

/**
 * Static pages for the sitemap: [['path' => '/about-us/', 'lastmod' => unix], ...].
 * Built from the .php files in the web root and services/.
 */
function sitemap_static_pages(): array
{
    $root = dirname(__DIR__);
    $skip = ['404', 'router', 'insights-post', 'insights-feed', 'sitemap'];
    $pages = [];
    foreach (array_merge(glob($root . '/*.php') ?: [], glob($root . '/services/*.php') ?: []) as $file) {
        $name = basename($file, '.php');
        if (in_array($name, $skip, true)) {
            continue;
        }
        $rel = substr($file, strlen($root), -4);
        $pages[] = ['path' => $rel === '/index' ? '/' : $rel . '/', 'lastmod' => (int) filemtime($file)];
    }
    usort($pages, static fn($a, $b) => strcmp($a['path'], $b['path']));
    return $pages;
}
