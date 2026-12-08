<?php
/**
 * Create a Super Admin account from the command line (there is no registration page on the website).
 *
 *   php tools/create-super-admin.php
 *       Asks for the username, email, full name and password (the password is not shown while typing).
 *
 *   php tools/create-super-admin.php --username=jane --email=jane@example.com --name="Jane Shah"
 *       Same, with the details given up front; it still asks for the password.
 *
 *   php tools/create-super-admin.php --reset-password=jane
 *       Set a new password for an existing account (e.g. every Super Admin forgot theirs and email
 *       is not working). Signs that account out everywhere.
 *
 * Run it from the site folder on the server (SSH, or cPanel → Terminal). It only works on the command line.
 */
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require_once dirname(__DIR__) . '/includes/auth.php';

$opts = getopt('', ['username:', 'email:', 'name:', 'reset-password:', 'help']);
if (isset($opts['help'])) {
    fwrite(STDOUT, "Usage:\n  php tools/create-super-admin.php [--username=NAME] [--email=EMAIL] [--name=\"FULL NAME\"]\n  php tools/create-super-admin.php --reset-password=USERNAME_OR_EMAIL\n");
    exit(0);
}

function ask(string $label, string $given = ''): string
{
    if ($given !== '') {
        return trim($given);
    }
    fwrite(STDOUT, $label . ': ');
    $line = fgets(STDIN);
    return $line === false ? '' : trim($line);
}

function ask_secret(string $label): string
{
    fwrite(STDOUT, $label . ': ');
    $tty = function_exists('posix_isatty') ? @posix_isatty(STDIN) : true;
    if ($tty && DIRECTORY_SEPARATOR === '/') {
        @shell_exec('stty -echo 2>/dev/null');
    }
    $line = fgets(STDIN);
    if ($tty && DIRECTORY_SEPARATOR === '/') {
        @shell_exec('stty echo 2>/dev/null');
    }
    fwrite(STDOUT, "\n");
    return $line === false ? '' : rtrim($line, "\r\n");
}

function ask_new_password(): string
{
    for ($try = 0; $try < 3; $try++) {
        $p1 = ask_secret('Password (at least 8 characters)');
        $p2 = ask_secret('Confirm password');
        $problem = password_problem($p1, $p2);
        if ($problem === null) {
            return $p1;
        }
        fwrite(STDERR, $problem . "\n");
    }
    fwrite(STDERR, "Giving up.\n");
    exit(1);
}

try {
    if (isset($opts['reset-password'])) {
        $u = user_get_by_login((string) $opts['reset-password']);
        if (!$u) {
            fwrite(STDERR, "No account with that username or email.\n");
            exit(1);
        }
        fwrite(STDOUT, 'New password for ' . $u['username'] . ' (' . user_role_label($u) . ")\n");
        user_set_password($u['id'], ask_new_password());
        fwrite(STDOUT, "Password changed. Log in at /admin/\n");
        exit(0);
    }

    fwrite(STDOUT, "Create a Super Admin for the Insights CMS\n");
    $input = [
        'username'     => ask('Username', (string) ($opts['username'] ?? '')),
        'email'        => ask('Email', (string) ($opts['email'] ?? '')),
        'display_name' => ask('Full name', (string) ($opts['name'] ?? '')),
        'role'         => 'super_admin',
    ];
    $password = ask_new_password();
    $r = user_create($input + ['password' => $password, 'password_confirm' => $password]);
    if (!$r['user']) {
        foreach ($r['errors'] as $field => $message) {
            fwrite(STDERR, ucfirst(str_replace('_', ' ', $field)) . ': ' . $message . "\n");
        }
        exit(1);
    }
    fwrite(STDOUT, 'Super Admin "' . $r['user']['username'] . "\" created. Log in at /admin/\n");
    if (function_exists('posix_getuid') && posix_getuid() === 0) {
        fwrite(STDOUT, "Note: you ran this as root. Make sure storage/users.json is owned by the web server user so PHP can update it.\n");
    }
    exit(0);
} catch (Throwable $e) {
    fwrite(STDERR, 'Error: ' . $e->getMessage() . "\n");
    exit(1);
}
