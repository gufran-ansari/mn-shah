<?php
/**
 * Admin authentication: users store, roles/capabilities, sessions, CSRF, flash messages,
 * login throttling and password-reset tokens.
 *
 *   storage/users.json             list of users (password hashes only)
 *   storage/auth/resets.json       password-reset tokens (sha256 hashes only), one per user
 *   storage/auth/throttle.json     failed-login and request counters
 *   storage/sessions/              PHP session files for the admin
 */
declare(strict_types=1);

require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/blog.php';

const AUTH_SESSION_NAME = 'MNSADMIN';
const AUTH_USERNAME_RE = '/^[A-Za-z0-9._@-]{3,60}$/';
const AUTH_USER_ID_RE = '/^[a-f0-9]{16}$/';
const AUTH_ROLES = ['administrator' => 'Administrator', 'editor' => 'Editor', 'author' => 'Author'];

/** Capabilities per role. Meta capabilities that need a post are resolved in current_user_can(). */
const AUTH_CAPS = [
    'administrator' => ['read', 'edit_posts', 'publish_posts', 'delete_posts', 'edit_others_posts', 'delete_others_posts', 'upload_files', 'manage_categories', 'manage_users'],
    'editor'        => ['read', 'edit_posts', 'publish_posts', 'delete_posts', 'edit_others_posts', 'delete_others_posts', 'upload_files', 'manage_categories'],
    'author'        => ['read', 'edit_posts', 'publish_posts', 'delete_posts', 'upload_files'],
];

function admin_setting(string $key, int $default): int
{
    return (int) (site_config()['admin'][$key] ?? $default);
}

// ---------------------------------------------------------------------------
// Users store
// ---------------------------------------------------------------------------

function users_path(): string
{
    return storage_path('users.json');
}

function user_normalize(array $u): array
{
    $u += [
        'id' => '', 'username' => '', 'email' => '', 'first_name' => '', 'last_name' => '', 'display_name' => '',
        'role' => 'author', 'password_hash' => '', 'session_version' => 1,
        'created_at' => 0, 'updated_at' => 0, 'last_login_at' => null,
    ];
    if (!isset(AUTH_ROLES[$u['role']])) {
        $u['role'] = 'author';
    }
    if (trim((string) $u['display_name']) === '') {
        $full = trim($u['first_name'] . ' ' . $u['last_name']);
        $u['display_name'] = $full !== '' ? $full : $u['username'];
    }
    $u['session_version'] = (int) $u['session_version'];
    return $u;
}

/**
 * All users including password_hash (internal). Keyed by id.
 * Throws StorageException if users.json exists but can't be read or decoded — it is never
 * treated as "no users", which would reopen /admin/setup to anyone.
 */
function users_load(): array
{
    $out = [];
    foreach ((array) json_read_strict(users_path(), []) as $u) {
        if (is_array($u) && isset($u['id'])) {
            $out[(string) $u['id']] = user_normalize($u);
        }
    }
    return $out;
}

/** User without the password hash — safe to pass to templates. */
function user_public(array $u): array
{
    unset($u['password_hash']);
    return $u;
}

/** All users (public fields), sorted by username. */
function users_all(): array
{
    $list = array_map('user_public', array_values(users_load()));
    usort($list, static fn($a, $b) => strcasecmp($a['username'], $b['username']));
    return $list;
}

function users_count(): int
{
    return count(users_load());
}

/**
 * True when no account exists yet (first-run /admin/setup is allowed): users.json does not exist,
 * or is a valid, empty list. A damaged/unreadable users.json throws instead (see users_load()).
 */
function auth_needs_setup(): bool
{
    return !file_exists(users_path()) || users_count() === 0;
}

function user_get(string $id): ?array
{
    $u = users_load()[$id] ?? null;
    return $u ? user_public($u) : null;
}

/** Find by username (case-insensitive) or email. */
function user_get_by_login(string $login): ?array
{
    $login = trim($login);
    if ($login === '') {
        return null;
    }
    foreach (users_load() as $u) {
        if (strcasecmp($u['username'], $login) === 0 || strcasecmp($u['email'], $login) === 0) {
            return user_public($u);
        }
    }
    return null;
}

function user_role_label(array $user): string
{
    return AUTH_ROLES[$user['role']] ?? 'Author';
}

/** Validation shared by create/update. Mutates $u with cleaned values; returns errors. */
function user_validate(array &$u, array $input, array $all, bool $creating): array
{
    $errors = [];
    if ($creating) {
        $username = trim((string) ($input['username'] ?? ''));
        if (!preg_match(AUTH_USERNAME_RE, $username)) {
            $errors['username'] = 'Usernames are 3–60 characters: letters, numbers, and . _ - @ only.';
        } else {
            foreach ($all as $o) {
                if (strcasecmp($o['username'], $username) === 0 || strcasecmp($o['email'], $username) === 0) {
                    $errors['username'] = 'This username is already taken.';
                }
            }
        }
        $u['username'] = $username;
    }
    if ($creating || array_key_exists('email', $input)) {
        $email = trim((string) ($input['email'] ?? ''));
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 190) {
            $errors['email'] = 'Please enter a valid email address.';
        } else {
            foreach ($all as $o) {
                if ($o['id'] !== $u['id'] && (strcasecmp($o['email'], $email) === 0 || strcasecmp($o['username'], $email) === 0)) {
                    $errors['email'] = 'This email address is already used by another account.';
                }
            }
        }
        $u['email'] = $email;
    }
    foreach (['first_name' => 60, 'last_name' => 60, 'display_name' => 120] as $k => $max) {
        if (array_key_exists($k, $input)) {
            $u[$k] = clean_line((string) $input[$k], $max);
        }
    }
    if ($creating || array_key_exists('role', $input)) {
        $role = (string) ($input['role'] ?? '');
        if (!isset(AUTH_ROLES[$role])) {
            $errors['role'] = 'Please choose a role.';
        }
        $u['role'] = $role;
    }
    $password = (string) ($input['password'] ?? '');
    if ($creating || $password !== '') {
        if ($err = password_problem($password, (string) ($input['password_confirm'] ?? $password))) {
            $errors['password'] = $err;
        }
    }
    return $errors;
}

/** Returns an error message, or null when the password is acceptable. */
function password_problem(string $password, string $confirm): ?string
{
    if (strlen($password) < 8) {
        return 'Passwords must be at least 8 characters.';
    }
    if (strlen($password) > 4096) {
        return 'That password is too long.';
    }
    if (!hash_equals($password, $confirm)) {
        return 'The two passwords do not match.';
    }
    return null;
}

/**
 * Create a user. $input: username, email, first_name, last_name, display_name, role, password,
 * password_confirm (optional; defaults to password). With $onlyIfNoUsers the call fails unless the
 * store is empty (used by first-run setup, race-free).
 * Returns ['user' => public user|null, 'errors' => [field => message]].
 */
function user_create(array $input, bool $onlyIfNoUsers = false): array
{
    return json_update(users_path(), static function (&$data) use ($input, $onlyIfNoUsers) {
        $all = [];
        foreach ((array) $data as $o) {
            if (is_array($o) && isset($o['id'])) {
                $all[] = user_normalize($o);
            }
        }
        if ($onlyIfNoUsers && $all) {
            return ['user' => null, 'errors' => ['setup' => 'Setup has already been completed.']];
        }
        $ids = array_column($all, 'id');
        do {
            $id = bin2hex(random_bytes(8));
        } while (in_array($id, $ids, true));
        $u = user_normalize(['id' => $id]);
        $errors = user_validate($u, $input, $all, true);
        if ($errors) {
            return ['user' => null, 'errors' => $errors];
        }
        $now = time();
        $u['password_hash'] = password_hash((string) $input['password'], PASSWORD_DEFAULT);
        $u['created_at'] = $u['updated_at'] = $now;
        $u = user_normalize($u);
        $all[] = $u;
        $data = $all;
        return ['user' => user_public($u), 'errors' => []];
    }, []);
}

/**
 * Update a user. $input may contain: email, first_name, last_name, display_name, role,
 * password (+ password_confirm; '' = keep current). Username never changes.
 * Changing the password signs the user out everywhere (session_version++), except the
 * current session when the user changes their own password. Changing the password or the
 * email cancels any pending reset / welcome link.
 * Refuses to demote the last administrator.
 * Returns ['user' => public user|null, 'errors' => [field => message]].
 */
function user_update(string $id, array $input): array
{
    $res = json_update(users_path(), static function (&$data) use ($id, $input) {
        $all = [];
        foreach ((array) $data as $o) {
            if (is_array($o) && isset($o['id'])) {
                $all[] = user_normalize($o);
            }
        }
        $i = array_search($id, array_column($all, 'id'), true);
        if ($i === false) {
            return ['user' => null, 'errors' => ['id' => 'User not found.']];
        }
        $u = $all[$i];
        $errors = user_validate($u, $input, $all, false);
        if (!$errors && $all[$i]['role'] === 'administrator' && $u['role'] !== 'administrator'
            && count(array_filter($all, static fn($o) => $o['role'] === 'administrator')) <= 1) {
            $errors['role'] = 'There must be at least one Administrator.';
        }
        if ($errors) {
            return ['user' => null, 'errors' => $errors];
        }
        if ((string) ($input['password'] ?? '') !== '') {
            $u['password_hash'] = password_hash((string) $input['password'], PASSWORD_DEFAULT);
            $u['session_version']++;
        }
        $u['updated_at'] = time();
        $u = user_normalize($u);
        $emailChanged = strcasecmp($u['email'], $all[$i]['email']) !== 0;
        $all[$i] = $u;
        $data = $all;
        return ['user' => user_public($u), 'errors' => [], 'pw' => (string) ($input['password'] ?? '') !== '', 'email' => $emailChanged];
    }, []);
    if (!empty($res['pw']) || !empty($res['email'])) {
        // Links already emailed (reset / welcome) went to the old address or predate the new password.
        password_resets_clear($id);
    }
    if (!empty($res['pw'])) {
        auth_sync_session_version($id);
    }
    unset($res['pw'], $res['email']);
    return $res;
}

/** Internal: write a field set directly (no validation). */
function user_patch(string $id, callable $fn): ?array
{
    return json_update(users_path(), static function (&$data) use ($id, $fn) {
        foreach ((array) $data as $k => $o) {
            if (is_array($o) && ($o['id'] ?? null) === $id) {
                $u = user_normalize($o);
                $fn($u);
                $data[$k] = $u;
                return user_public($u);
            }
        }
        return null;
    }, []);
}

/** Replace the password (e.g. from a reset link) and sign the user out everywhere. */
function user_set_password(string $id, string $password): bool
{
    $u = user_patch($id, static function (array &$u) use ($password) {
        $u['password_hash'] = password_hash($password, PASSWORD_DEFAULT);
        $u['session_version']++;
        $u['updated_at'] = time();
    });
    if ($u) {
        password_resets_clear($id);
        auth_sync_session_version($id);
    }
    return $u !== null;
}

/** Check a user's current password (e.g. on the profile page). */
function user_check_password(string $id, string $password): bool
{
    $u = users_load()[$id] ?? null;
    return $u !== null && password_verify($password, $u['password_hash']);
}

/**
 * Re-check the logged-in user's own password before a sensitive change (their email/password, or
 * another user's). Throttled (5 wrong tries per 15 minutes per user) so a stolen session can't be
 * used to guess it. Returns an error message, or null when the password is correct.
 */
function user_reauthenticate(array $user, string $password): ?string
{
    $key = 'reauth:' . $user['id'];
    $now = time();
    if (throttle_reserve([[$key, 5, 900]], $now) > 0) {
        return 'Too many wrong passwords. Please try again in 15 minutes.';
    }
    if ($password !== '' && user_check_password($user['id'], $password)) {
        throttle_release($key, $now);
        return null;
    }
    return 'Your password is incorrect.';
}

/** Sign a user out of every session (bump session_version). */
function user_invalidate_sessions(string $id): void
{
    user_patch($id, static function (array &$u) {
        $u['session_version']++;
    });
}

/**
 * Delete a user. Their posts go to $reassignTo (a user id) or, if null, keep the stored
 * author name with no linked account. Refuses to delete $actorId itself or the last Administrator.
 * Returns ['ok' => bool, 'error' => string].
 */
function user_delete(string $id, ?string $reassignTo, string $actorId): array
{
    if ($id === $actorId) {
        return ['ok' => false, 'error' => 'You cannot delete your own account.'];
    }
    $target = $reassignTo !== null && $reassignTo !== '' ? user_get($reassignTo) : null;
    if ($reassignTo !== null && $reassignTo !== '' && (!$target || $reassignTo === $id)) {
        return ['ok' => false, 'error' => 'Please choose another user to receive the posts.'];
    }
    $victim = user_get($id);
    $res = json_update(users_path(), static function (&$data) use ($id) {
        $all = array_values(array_filter((array) $data, 'is_array'));
        $user = null;
        foreach ($all as $o) {
            if (($o['id'] ?? null) === $id) {
                $user = user_normalize($o);
            }
        }
        if (!$user) {
            return ['ok' => false, 'error' => 'User not found.'];
        }
        if ($user['role'] === 'administrator'
            && count(array_filter($all, static fn($o) => ($o['role'] ?? '') === 'administrator')) <= 1) {
            return ['ok' => false, 'error' => 'You cannot delete the last Administrator.'];
        }
        $data = array_values(array_filter($all, static fn($o) => ($o['id'] ?? null) !== $id));
        return ['ok' => true, 'error' => ''];
    }, []);
    if ($res['ok']) {
        posts_reassign_author($id, $target ? $target['id'] : null, $target ? $target['display_name'] : (string) ($victim['display_name'] ?? ''));
        password_resets_clear($id);
    }
    return $res;
}

/** Random password for the "Generate password" button (also available client-side). */
function generate_password(int $length = 20): string
{
    $chars = 'ABCDEFGHJKLMNPQRSTUVWXYZabcdefghijkmnopqrstuvwxyz23456789!@#$%^&*()-_=+';
    $out = '';
    for ($i = 0; $i < $length; $i++) {
        $out .= $chars[random_int(0, strlen($chars) - 1)];
    }
    return $out;
}

// ---------------------------------------------------------------------------
// Capabilities
// ---------------------------------------------------------------------------

/**
 * Whether a user may do something. Primitive caps: see AUTH_CAPS.
 * Meta caps that take a post: 'edit_post', 'delete_post', 'publish_post', 'preview_post'
 * (own post => the primitive cap, someone else's => the *_others_* cap).
 */
function user_can(?array $user, string $cap, ?array $post = null): bool
{
    if (!$user) {
        return false;
    }
    $caps = AUTH_CAPS[$user['role']] ?? [];
    if (in_array($cap, ['edit_post', 'delete_post', 'publish_post', 'preview_post'], true)) {
        if (!$post) {
            return false;
        }
        $own = (string) ($post['author_id'] ?? '') === (string) $user['id'];
        switch ($cap) {
            case 'delete_post':
                return in_array($own ? 'delete_posts' : 'delete_others_posts', $caps, true);
            case 'publish_post':
                return in_array('publish_posts', $caps, true) && in_array($own ? 'edit_posts' : 'edit_others_posts', $caps, true);
            default:
                return in_array($own ? 'edit_posts' : 'edit_others_posts', $caps, true);
        }
    }
    return in_array($cap, $caps, true);
}

function current_user_can(string $cap, ?array $post = null): bool
{
    return user_can(current_user(), $cap, $post);
}

// ---------------------------------------------------------------------------
// Sessions
// ---------------------------------------------------------------------------

function auth_cookie_options(int $expires = 0): array
{
    return ['expires' => $expires, 'path' => '/', 'secure' => request_is_https(), 'httponly' => true, 'samesite' => 'Lax'];
}

/** Start the admin session with hardened settings (idempotent). */
function auth_session_start(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }
    $dir = storage_path('sessions');
    ensure_dir($dir);
    $remember = admin_setting('remember_days', 14) * 86400;
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    ini_set('session.use_trans_sid', '0');
    ini_set('session.cache_limiter', ''); // admin_send_headers() sets no-store itself
    ini_set('session.cookie_httponly', '1');
    ini_set('session.gc_maxlifetime', (string) $remember);
    ini_set('session.gc_probability', '1');
    ini_set('session.gc_divisor', '100');
    session_save_path($dir);
    session_name(AUTH_SESSION_NAME);
    $opts = auth_cookie_options();
    unset($opts['expires']);
    session_set_cookie_params(['lifetime' => 0] + $opts);
    session_start();
}

/** Re-send the session cookie with the right lifetime (persistent for "Remember me"). */
function auth_send_session_cookie(): void
{
    $expires = !empty($_SESSION['remember']) ? (int) $_SESSION['login_at'] + admin_setting('remember_days', 14) * 86400 : 0;
    setcookie(session_name(), session_id(), auth_cookie_options($expires));
}

/**
 * The logged-in user (public fields) or null. Starts the session if needed, enforces the idle
 * timeout / remember-me lifetime and session_version, and refreshes the session id every 30 minutes.
 */
function current_user(): ?array
{
    static $cached = null;
    if ($cached !== null && session_status() === PHP_SESSION_ACTIVE && ($_SESSION['uid'] ?? null) === $cached['id']) {
        return $cached;
    }
    auth_session_start();
    $uid = $_SESSION['uid'] ?? null;
    if (!is_string($uid)) {
        return $cached = null;
    }
    $user = users_load()[$uid] ?? null;
    $now = time();
    $expired = !empty($_SESSION['remember'])
        ? $now - (int) ($_SESSION['login_at'] ?? 0) > admin_setting('remember_days', 14) * 86400
        : $now - (int) ($_SESSION['last_seen'] ?? 0) > admin_setting('session_idle_minutes', 120) * 60;
    if (!$user || $expired || (int) ($_SESSION['sv'] ?? -1) !== $user['session_version']) {
        auth_clear_session();
        return $cached = null;
    }
    $_SESSION['last_seen'] = $now;
    if ($now - (int) ($_SESSION['rotated_at'] ?? 0) > 1800) {
        session_regenerate_id(true);
        $_SESSION['rotated_at'] = $now;
        auth_send_session_cookie();
    }
    return $cached = user_public($user);
}

/** Like current_user() but never creates a session for visitors without a session cookie (public pages, e.g. ?preview=1). */
function auth_peek_user(): ?array
{
    if (session_status() !== PHP_SESSION_ACTIVE && empty($_COOKIE[AUTH_SESSION_NAME])) {
        return null;
    }
    return current_user();
}

function is_logged_in(): bool
{
    return current_user() !== null;
}

/** Forget the login but keep the session (so flash messages survive). */
function auth_clear_session(): void
{
    foreach (['uid', 'sv', 'login_at', 'last_seen', 'remember', 'rotated_at'] as $k) {
        unset($_SESSION[$k]);
    }
}

/** Keep the current session valid after the current user's own password change. */
function auth_sync_session_version(string $userId): void
{
    if (session_status() === PHP_SESSION_ACTIVE && ($_SESSION['uid'] ?? null) === $userId) {
        $u = users_load()[$userId] ?? null;
        if ($u) {
            $_SESSION['sv'] = $u['session_version'];
        }
    }
}

/** Log a user in after their credentials were checked. */
function auth_login_user(array $user, bool $remember): void
{
    auth_session_start();
    session_regenerate_id(true);
    $now = time();
    $_SESSION['uid'] = $user['id'];
    $_SESSION['sv'] = (int) (users_load()[$user['id']]['session_version'] ?? 1);
    $_SESSION['login_at'] = $_SESSION['last_seen'] = $_SESSION['rotated_at'] = $now;
    $_SESSION['remember'] = $remember;
    $_SESSION['csrf'] = bin2hex(random_bytes(32));
    auth_send_session_cookie();
    user_patch($user['id'], static function (array &$u) use ($now) {
        $u['last_login_at'] = $now;
    });
}

/**
 * Check credentials (username or email + password) with throttling, and log in on success.
 * Returns ['ok' => bool, 'error' => string, 'user' => public user|null]. Error messages never reveal
 * whether the account exists.
 *
 * Every attempt is counted BEFORE the password is checked, in one locked step (throttle_reserve),
 * so parallel requests can't get more than the allowed number of guesses. The per-IP counter is
 * keyed on the resolved account, so trying the username and then the email shares one budget.
 */
function auth_attempt_login(string $login, string $password, bool $remember): array
{
    $login = trim($login);
    if ($login === '' || $password === '') {
        return ['ok' => false, 'user' => null, 'error' => 'Please enter your username or email and your password.'];
    }
    $ip = client_ip();
    $max = admin_setting('login_max_attempts', 5);
    $window = admin_setting('login_lockout_minutes', 15) * 60;
    $found = null;
    foreach (users_load() as $u) {
        if (strcasecmp($u['username'], $login) === 0 || strcasecmp($u['email'], $login) === 0) {
            $found = $u;
            break;
        }
    }
    $account = $found ? 'id:' . $found['id'] : 'login:' . strtolower($login);
    $pairKey = 'login:' . hash('sha256', $ip . '|' . $account);
    $ipKey = 'login-ip:' . hash('sha256', $ip);
    $now = time();

    $wait = throttle_reserve([[$pairKey, $max, $window], [$ipKey, $max * 6, $window]], $now);
    if ($wait > 0) {
        return ['ok' => false, 'user' => null, 'error' => 'Too many failed login attempts. Please try again in ' . (int) ceil($wait / 60) . ' minute(s).'];
    }
    // Across all IPs an account is slowed down (not locked, so its owner can still get in).
    $accountKey = 'login-account:' . hash('sha256', $account);
    if (throttle_count($accountKey, $window) >= $max * 2) {
        usleep(1500000);
    }

    // Verify against a dummy hash when the user doesn't exist so timing doesn't reveal it.
    $hash = $found['password_hash'] ?? '$2y$10$sJn8jV/UgND.YPzDmu2ngOqKvD1V4mrrVO6yuCNg7YJLJTly7Rwpm';
    $ok = password_verify($password, $hash) && $found !== null;
    if (!$ok) {
        throttle_hit($accountKey, $window); // the reserved pair/IP hits stay recorded as failures
        return ['ok' => false, 'user' => null, 'error' => 'The username/email or password you entered is incorrect.'];
    }
    throttle_clear($pairKey);
    throttle_release($ipKey, $now);
    if (password_needs_rehash($found['password_hash'], PASSWORD_DEFAULT)) {
        user_patch($found['id'], static function (array &$u) use ($password) {
            $u['password_hash'] = password_hash($password, PASSWORD_DEFAULT);
        });
    }
    auth_login_user($found, $remember);
    return ['ok' => true, 'user' => user_public($found), 'error' => ''];
}

/** Log out: drop the login, rotate the session id and expire a persistent cookie. Keeps flash messages. */
function auth_logout(): void
{
    auth_session_start();
    $flash = $_SESSION['flash'] ?? [];
    $_SESSION = ['flash' => $flash];
    session_regenerate_id(true);
    setcookie(session_name(), session_id(), auth_cookie_options(0));
}

/** Visitor IP (REMOTE_ADDR only — proxy headers are spoofable). */
function client_ip(): string
{
    return (string) ($_SERVER['REMOTE_ADDR'] ?? 'unknown');
}

// ---------------------------------------------------------------------------
// Guards, headers, redirects
// ---------------------------------------------------------------------------

/** Security headers for every admin response. Call before any output. */
function admin_send_headers(): void
{
    if (headers_sent()) {
        return;
    }
    header('X-Frame-Options: DENY');
    header('X-Content-Type-Options: nosniff');
    header('Referrer-Policy: same-origin');
    header('Cache-Control: no-store, no-cache, must-revalidate, private');
    header('Pragma: no-cache');
    header('X-Robots-Tag: noindex, nofollow');
    header("Content-Security-Policy: frame-ancestors 'none'; base-uri 'self'; object-src 'none'; form-action 'self'");
}

/** Standard start for every admin page: error page handler, headers, storage check, session. */
function admin_bootstrap(): void
{
    set_exception_handler('admin_handle_exception');
    admin_send_headers();
    if (($problem = admin_storage_problem()) !== null) {
        admin_render_fatal('Storage is not writable', $problem, 500);
    }
    auth_session_start();
}

/**
 * A message when a storage folder the admin needs is not writable (or can't be created), else null.
 * Checks only; creates nothing.
 */
function admin_storage_problem(): ?string
{
    foreach (['', 'sessions', 'auth', 'blog', 'blog/posts'] as $rel) {
        $dir = storage_path($rel);
        $check = $dir;
        while (!file_exists($check) && dirname($check) !== $check) {
            $check = dirname($check); // missing folder: its nearest existing parent must be writable
        }
        if (!is_dir($check) || !is_writable($check)) {
            return 'PHP cannot write to ' . storage_relpath($check) . '/. The admin stores users, sessions and posts there. '
                . 'Make storage/ and every folder inside it writable by the web server (for example chmod 755 for folders '
                . 'and 644 for files when PHP runs as your account, or ask your host), then reload this page.';
        }
    }
    return null;
}

/** Uncaught exceptions on admin pages: log the details, show a readable error page (HTTP 500). */
function admin_handle_exception(Throwable $e): void
{
    error_log('[admin] ' . get_class($e) . ': ' . $e->getMessage() . ' in ' . $e->getFile() . ':' . $e->getLine());
    // Storage errors carry a safe, actionable message (relative paths only); anything else stays generic.
    $message = $e instanceof RuntimeException
        ? $e->getMessage()
        : 'An unexpected error occurred. The details were written to the server error log.';
    if (is_ajax_request()) {
        if (!headers_sent()) {
            http_response_code(500);
            header('Content-Type: application/json; charset=utf-8');
        }
        echo json_encode(['ok' => false, 'error' => $message], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        return;
    }
    admin_render_fatal('Something went wrong', $message, 500);
}

/**
 * Stand-alone error page (needs no session, layout or storage) and exit.
 * If part of a page was already sent, the message is appended to it.
 */
function admin_render_fatal(string $title, string $message, int $status): void
{
    if (!headers_sent()) {
        http_response_code($status);
        header('Content-Type: text/html; charset=utf-8');
        echo '<!DOCTYPE html><html lang="en"><head><meta charset="utf-8"><meta name="robots" content="noindex,nofollow">'
            . '<meta name="viewport" content="width=device-width, initial-scale=1"><title>' . e($title) . '</title>'
            . '<link rel="stylesheet" href="/assets/css/fonts.css"><link rel="stylesheet" href="/assets/css/admin.css"></head>'
            . '<body class="a-auth"><main class="a-auth__wrap"><div class="a-auth__card">';
    }
    echo '<h1 class="a-auth__title">' . e($title) . '</h1><div class="a-notice a-notice--error" role="alert"><p>' . e($message) . '</p></div>'
        . '<p><a href="/admin/">Try again</a> · <a href="/">Back to the website</a></p>';
    echo '</div></main></body></html>';
    exit;
}

/**
 * When a POST body is larger than PHP's post_max_size, PHP silently empties $_POST and $_FILES
 * (so the CSRF token looks missing). Returns a message for that case, else null.
 */
function request_too_large_message(): ?string
{
    if (!is_post() || $_POST || $_FILES) {
        return null;
    }
    $length = (int) ($_SERVER['CONTENT_LENGTH'] ?? 0);
    $limit = ini_bytes('post_max_size');
    if ($length <= 0 || $limit <= 0 || $length <= $limit) {
        return null;
    }
    return 'What you sent (' . format_megabytes($length) . ') is larger than this server accepts (post_max_size = '
        . format_megabytes($limit) . '), so it could not be saved. Go back and make it smaller — for example upload images '
        . 'with the image button instead of pasting them — or ask your host to raise post_max_size.';
}

/**
 * Send the response that is already prepared (e.g. a redirect) to the browser now and keep running,
 * so slow work afterwards (sending email) doesn't delay it or reveal anything through timing.
 */
function finish_response_early(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        session_write_close();
    }
    ignore_user_abort(true);
    if (function_exists('fastcgi_finish_request')) {
        fastcgi_finish_request();
        return;
    }
    if (function_exists('litespeed_finish_request')) {
        litespeed_finish_request();
        return;
    }
    $body = '';
    while (ob_get_level() > 0) {
        $body = (string) ob_get_clean() . $body;
    }
    if (!headers_sent()) {
        header('Connection: close');
        header('Content-Length: ' . strlen($body));
    }
    echo $body;
    flush();
}

/** Redirect (303 by default, so a POST becomes a GET) and stop. */
function redirect(string $url, int $status = 303): void
{
    header('Location: ' . $url, true, $status);
    exit;
}

/** Only allow local admin paths as post-login targets. */
function safe_admin_redirect(?string $target, string $fallback = '/admin/'): string
{
    $target = (string) $target;
    if ($target === '' || !preg_match('~^/admin(?:[/?#]|$)~', $target) || preg_match('~[\\\\\s]|//~', $target)) {
        return $fallback;
    }
    return $target;
}

/** Require a logged-in user or redirect to /admin/login?redirect_to=<this page>. Returns the user. */
function require_login(): array
{
    admin_bootstrap();
    $user = current_user();
    if (!$user) {
        if (auth_needs_setup()) {
            redirect('/admin/setup/');
        }
        $here = (string) ($_SERVER['REQUEST_URI'] ?? '/admin/');
        if (is_ajax_request()) {
            json_response(['ok' => false, 'error' => 'Your session has expired. Please log in again.'], 401);
        }
        redirect('/admin/login/?redirect_to=' . rawurlencode(safe_admin_redirect($here)));
    }
    return $user;
}

/** Require a capability (see user_can()); responds 403 otherwise. Returns the user. */
function require_cap(string $cap, ?array $post = null): array
{
    $user = require_login();
    if (!user_can($user, $cap, $post)) {
        admin_forbidden();
    }
    return $user;
}

/**
 * 403 response. If the admin layout defines admin_render_forbidden(), that renders the page;
 * otherwise a minimal page is shown.
 */
function admin_forbidden(string $message = 'Sorry, you are not allowed to access this page.'): void
{
    http_response_code(403);
    if (is_ajax_request()) {
        json_response(['ok' => false, 'error' => $message], 403);
    }
    if (function_exists('admin_render_forbidden')) {
        admin_render_forbidden($message);
        exit;
    }
    echo '<!DOCTYPE html><html lang="en"><head><meta charset="utf-8"><meta name="robots" content="noindex,nofollow">'
        . '<meta name="viewport" content="width=device-width, initial-scale=1"><title>Not allowed</title>'
        . '<link rel="stylesheet" href="/assets/css/fonts.css"><link rel="stylesheet" href="/assets/css/admin.css"></head>'
        . '<body class="admin-message"><main style="max-width:560px;margin:15vh auto;padding:24px;font-family:\'Plus Jakarta Sans\',Arial,sans-serif">'
        . '<h1 style="color:#152d53">Not allowed</h1><p>' . e($message) . '</p><p><a href="/admin/">Back to the dashboard</a></p></main></body></html>';
    exit;
}

function is_ajax_request(): bool
{
    return strtolower((string) ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '')) === 'xmlhttprequest'
        || str_contains((string) ($_SERVER['HTTP_ACCEPT'] ?? ''), 'application/json');
}

function json_response(array $data, int $status = 200): void
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    exit;
}

function is_post(): bool
{
    return ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
}

// ---------------------------------------------------------------------------
// CSRF + flash messages
// ---------------------------------------------------------------------------

function csrf_token(): string
{
    auth_session_start();
    if (empty($_SESSION['csrf']) || !is_string($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

/** Hidden input for forms: <input type="hidden" name="_csrf" value="..."> */
function csrf_field(): string
{
    return '<input type="hidden" name="_csrf" value="' . e(csrf_token()) . '"/>';
}

/** Check a token from $_POST['_csrf'], the X-CSRF-Token header, or $_GET['_csrf'] (in that order) unless given. */
function verify_csrf(?string $token = null): bool
{
    $token = $token ?? (string) ($_POST['_csrf'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? $_GET['_csrf'] ?? '');
    auth_session_start();
    $expected = $_SESSION['csrf'] ?? '';
    return is_string($expected) && $expected !== '' && $token !== '' && hash_equals($expected, $token);
}

/** Stop with 400 unless the CSRF token is valid. */
function require_csrf(): void
{
    if (!verify_csrf()) {
        if (($tooLarge = request_too_large_message()) !== null) {
            http_response_code(413);
            if (is_ajax_request()) {
                json_response(['ok' => false, 'error' => $tooLarge], 413);
            }
            if (function_exists('admin_render_forbidden')) {
                admin_render_forbidden($tooLarge);
                exit;
            }
            exit($tooLarge);
        }
        http_response_code(400);
        if (is_ajax_request()) {
            json_response(['ok' => false, 'error' => 'Your session expired. Please reload the page and try again.'], 400);
        }
        if (function_exists('admin_render_forbidden')) {
            admin_render_forbidden('Your session expired or the link is no longer valid. Please go back, reload the page and try again.');
            exit;
        }
        exit('Your session expired. Please go back, reload the page and try again.');
    }
}

/** Queue a message for the next page. $type: 'success' | 'error' | 'info' | 'warning'. */
function flash(string $type, string $message): void
{
    auth_session_start();
    $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
}

/** Take (and clear) queued messages: list of ['type' => ..., 'message' => ...] (message is plain text). */
function flash_take(): array
{
    auth_session_start();
    $all = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return is_array($all) ? $all : [];
}

// ---------------------------------------------------------------------------
// Throttling (failed logins, reset requests)
// ---------------------------------------------------------------------------

function throttle_path(): string
{
    return storage_path('auth/throttle.json');
}

/** Drop events older than a day (the longest window used). */
function throttle_prune(&$data, int $now): void
{
    $data = (array) $data;
    foreach ($data as $k => $times) {
        $data[$k] = array_values(array_filter((array) $times, static fn($t) => (int) $t > $now - 86400));
        if (!$data[$k]) {
            unset($data[$k]);
        }
    }
}

/** Record one event for $key; events older than $window seconds are forgotten. */
function throttle_hit(string $key, int $window): void
{
    json_update(throttle_path(), static function (&$data) use ($key) {
        $now = time();
        throttle_prune($data, $now);
        $data[$key][] = $now;
    }, [], true);
}

/**
 * Atomically check several limits and, if none is reached, record one event for each key.
 * $limits: list of [key, max, window]. Returns 0 when recorded, else the seconds to wait.
 */
function throttle_reserve(array $limits, ?int $now = null): int
{
    $now = $now ?? time();
    return (int) json_update(throttle_path(), static function (&$data) use ($limits, $now) {
        throttle_prune($data, $now);
        $wait = 0;
        foreach ($limits as [$key, $max, $window]) {
            $times = array_filter((array) ($data[$key] ?? []), static fn($t) => (int) $t > $now - $window);
            if (count($times) >= $max) {
                $wait = max($wait, (int) max($times) + $window - $now, 1);
            }
        }
        if ($wait === 0) {
            foreach ($limits as [$key]) {
                $data[$key][] = $now;
            }
        }
        return $wait;
    }, [], true);
}

/** Remove one event recorded at $time for $key (undo a reservation that turned out fine). */
function throttle_release(string $key, int $time): void
{
    json_update(throttle_path(), static function (&$data) use ($key, $time) {
        $times = (array) ($data[$key] ?? []);
        $i = array_search($time, $times, true);
        if ($i !== false) {
            unset($times[$i]);
            $data[$key] = array_values($times);
            if (!$data[$key]) {
                unset($data[$key]);
            }
        }
    }, [], true);
}

function throttle_count(string $key, int $window): int
{
    $times = (array) (json_read(throttle_path(), [])[$key] ?? []);
    $now = time();
    return count(array_filter($times, static fn($t) => (int) $t > $now - $window));
}

/** Seconds until $key may try again (0 = not locked): locked once $max events fall within $window. */
function throttle_lock_remaining(string $key, int $max, int $window): int
{
    $now = time();
    $times = array_values(array_filter((array) (json_read(throttle_path(), [])[$key] ?? []), static fn($t) => (int) $t > $now - $window));
    if (count($times) < $max) {
        return 0;
    }
    rsort($times);
    return max(0, (int) $times[0] + $window - $now);
}

function throttle_clear(string $key): void
{
    json_update(throttle_path(), static function (&$data) use ($key) {
        unset($data[$key]);
    }, [], true);
}

/** Generic rate limit: records the attempt and returns false when $max per $window is exceeded (atomic). */
function rate_limit(string $key, int $max, int $window): bool
{
    return throttle_reserve([[$key, $max, $window]]) === 0;
}

// ---------------------------------------------------------------------------
// Password reset tokens
// ---------------------------------------------------------------------------

function password_resets_path(): string
{
    return storage_path('auth/resets.json');
}

/**
 * Create a single-use reset token for a user (replacing any earlier one) and return the raw key
 * (64 hex chars) to put in the link. Only its sha256 hash is stored. $ttl in seconds
 * (default: config admin.reset_link_minutes).
 */
function password_reset_create(string $userId, ?int $ttl = null): string
{
    $key = bin2hex(random_bytes(32));
    $ttl = $ttl ?? admin_setting('reset_link_minutes', 60) * 60;
    json_update(password_resets_path(), static function (&$data) use ($userId, $key, $ttl) {
        $now = time();
        foreach ((array) $data as $uid => $t) {
            if ((int) ($t['expires'] ?? 0) < $now) {
                unset($data[$uid]);
            }
        }
        $data[$userId] = ['hash' => hash('sha256', $key), 'created' => $now, 'expires' => $now + $ttl];
    }, [], true);
    return $key;
}

/** The user (public fields) a valid, unexpired key belongs to, or null. $login is the username from the link. */
function password_reset_check(string $login, string $key): ?array
{
    if (!preg_match('/^[a-f0-9]{64}$/', $key)) {
        return null;
    }
    $user = null;
    foreach (users_load() as $u) {
        if (strcasecmp($u['username'], $login) === 0) {
            $user = $u;
        }
    }
    if (!$user) {
        return null;
    }
    $t = json_read(password_resets_path(), [])[$user['id']] ?? null;
    if (!is_array($t) || (int) ($t['expires'] ?? 0) < time() || !hash_equals((string) ($t['hash'] ?? ''), hash('sha256', $key))) {
        return null;
    }
    return user_public($user);
}

/**
 * Set a new password using a reset key. Invalidates the key and every session of the user.
 * Returns ['ok' => bool, 'errors' => [field => message]] — 'key' error when the link is invalid/expired.
 */
function password_reset_consume(string $login, string $key, string $password, string $confirm): array
{
    $user = password_reset_check($login, $key);
    if (!$user) {
        return ['ok' => false, 'errors' => ['key' => 'This password reset link is invalid or has expired. Please request a new one.']];
    }
    if ($err = password_problem($password, $confirm)) {
        return ['ok' => false, 'errors' => ['password' => $err]];
    }
    // Consume first so the same key can't be used twice concurrently.
    $taken = json_update(password_resets_path(), static function (&$data) use ($user, $key) {
        $t = $data[$user['id']] ?? null;
        if (!is_array($t) || !hash_equals((string) $t['hash'], hash('sha256', $key))) {
            return false;
        }
        unset($data[$user['id']]);
        return true;
    }, [], true);
    if (!$taken) {
        return ['ok' => false, 'errors' => ['key' => 'This password reset link is invalid or has expired. Please request a new one.']];
    }
    user_set_password($user['id'], $password);
    return ['ok' => true, 'errors' => []];
}

function password_resets_clear(string $userId): void
{
    json_update(password_resets_path(), static function (&$data) use ($userId) {
        unset($data[$userId]);
    }, [], true);
}

/**
 * Handle a "Lost your password?" submission. Always behaves the same from the outside: callers
 * show "If an account exists, a link was sent". Throttled per IP (5/hour) and per account (3/hour).
 * Mail failures are logged. Call it after finish_response_early() so the (slow) SMTP connection
 * doesn't make existing accounts measurably slower to answer than unknown ones.
 */
function request_password_reset(string $login): void
{
    $login = trim($login);
    if ($login === '' || !rate_limit('reset-ip:' . hash('sha256', client_ip()), 5, 3600)) {
        return;
    }
    $user = user_get_by_login($login);
    if (!$user || !rate_limit('reset-user:' . $user['id'], 3, 3600)) {
        return;
    }
    if (!account_emails_possible($user, 'Password reset email')) {
        return;
    }
    $key = password_reset_create($user['id']);
    if (!send_password_reset_email($user, $key)) {
        error_log('[admin] Password reset email could not be sent for user ' . $user['username']);
    }
}

/** Account emails need config 'site_url' (links are never built from the Host header). Logs when missing. */
function account_emails_possible(array $user, string $what): bool
{
    require_once __DIR__ . '/mailer.php';
    if (site_url_trusted() === null) {
        mail_log_missing_site_url($what, $user);
        return false;
    }
    return true;
}

/** Email a new user their login URL + a set-password link (valid 24 hours). Returns mail success. */
function send_new_user_notification(array $user): bool
{
    if (!account_emails_possible($user, 'Welcome email')) {
        return false;
    }
    $key = password_reset_create($user['id'], 86400);
    return send_new_user_email($user, $key);
}

/** Admin "Send password reset link" button for another user. Returns mail success. */
function send_password_reset_for(array $user): bool
{
    if (!account_emails_possible($user, 'Password reset email')) {
        return false;
    }
    $key = password_reset_create($user['id']);
    return send_password_reset_email($user, $key);
}

// ---------------------------------------------------------------------------
// First-run setup key
// ---------------------------------------------------------------------------

function setup_key_path(): string
{
    return storage_path('auth/setup-key.txt');
}

/**
 * The key /admin/setup asks for, so a stranger who finds the site before the owner can't create
 * the first Administrator: config admin.setup_key if set, otherwise a random key written once to
 * storage/auth/setup-key.txt (not web-readable; the owner reads it via FTP / File Manager).
 */
function setup_key(): string
{
    $configured = trim((string) (site_config()['admin']['setup_key'] ?? ''));
    if ($configured !== '') {
        return $configured;
    }
    $file = setup_key_path();
    ensure_dir(dirname($file));
    $fh = @fopen($file, 'x'); // atomic create: concurrent first visits agree on one key
    if ($fh) {
        fwrite($fh, bin2hex(random_bytes(12)) . "\n");
        fclose($fh);
    }
    $key = trim((string) @file_get_contents($file));
    if (!preg_match('/^[a-f0-9]{24}$/', $key)) {
        throw new RuntimeException('Could not create or read ' . storage_relpath($file) . ' — check that storage/ is writable by PHP.');
    }
    return $key;
}

function setup_key_uses_file(): bool
{
    return trim((string) (site_config()['admin']['setup_key'] ?? '')) === '';
}

function setup_key_verify(string $given): bool
{
    $given = trim($given);
    return $given !== '' && hash_equals(setup_key(), $given);
}

/** Remove the generated key once the first Administrator exists. */
function setup_key_forget(): void
{
    if (is_file(setup_key_path())) {
        @unlink(setup_key_path());
    }
}
