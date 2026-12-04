<?php
/**
 * Shared PHPMailer factory (SMTP settings from includes/config.php) and the CMS account emails.
 */
declare(strict_types=1);

require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/../lib/PHPMailer/Exception.php';
require_once __DIR__ . '/../lib/PHPMailer/PHPMailer.php';
require_once __DIR__ . '/../lib/PHPMailer/SMTP.php';

use PHPMailer\PHPMailer\PHPMailer;

if (!function_exists('make_mailer')) {
    /** A PHPMailer instance (exceptions on) configured for the site's SMTP account and From address. */
    function make_mailer(array $config): PHPMailer
    {
        $m = new PHPMailer(true);
        $m->isSMTP();
        $m->Host       = $config['smtp']['host'];
        $m->Port       = (int) $config['smtp']['port'];
        $m->SMTPAuth   = $config['smtp']['username'] !== '';
        $m->Username   = $config['smtp']['username'];
        $m->Password   = $config['smtp']['password'];
        $enc = strtolower((string) $config['smtp']['encryption']);
        $m->SMTPSecure = $enc === 'ssl' ? PHPMailer::ENCRYPTION_SMTPS : ($enc === 'tls' ? PHPMailer::ENCRYPTION_STARTTLS : '');
        $m->SMTPAutoTLS = $enc !== '';
        $m->SMTPDebug  = (int) ($config['smtp']['debug'] ?? 0);
        $m->Debugoutput = 'error_log';
        $m->CharSet    = PHPMailer::CHARSET_UTF8;
        $m->Timeout    = 20;
        $m->setFrom($config['mail_from'], $config['mail_from_name']);
        return $m;
    }
}

/** Send a simple branded email. Returns false (and logs) on failure; never throws. */
function send_site_email(string $toEmail, string $toName, string $subject, string $htmlBody, string $textBody): bool
{
    $mail = null;
    try {
        $mail = make_mailer(site_config());
        $mail->addAddress($toEmail, $toName);
        $mail->Subject = $subject;
        $mail->isHTML(true);
        $mail->Body = '<div style="font-family:Arial,sans-serif;font-size:14px;line-height:1.6;color:#0d0d0d;max-width:600px">'
            . $htmlBody
            . '<p style="color:#6b6b6b;font-size:12px;margin-top:24px">M N Shah &amp; Co. — Chartered Accountants</p></div>';
        $mail->AltBody = $textBody . "\n\n-- \nM N Shah & Co. — Chartered Accountants";
        $mail->send();
        return true;
    } catch (\Throwable $ex) {
        error_log('[admin mail] ' . $subject . ' to ' . $toEmail . ' failed: ' . ($mail->ErrorInfo ?? '') . ' ' . $ex->getMessage());
        return false;
    }
}

/**
 * Absolute URL of the password-reset form for a raw token, or null while config 'site_url' is not
 * set: the link must never be built from the request's Host header (reset-link poisoning).
 */
function password_reset_url(array $user, string $key): ?string
{
    return site_url_trusted('/admin/reset-password/?key=' . rawurlencode($key) . '&login=' . rawurlencode($user['username']));
}

/** Log why an account email can't be sent while 'site_url' is missing. */
function mail_log_missing_site_url(string $what, array $user): void
{
    error_log('[admin mail] ' . $what . ' for user ' . $user['username'] . ' was NOT sent: set \'site_url\' in includes/config.php '
        . '(e.g. https://www.example.com) — links in emails are never built from the request Host header.');
}

/** "Someone requested a password reset" email. $key is the raw token from password_reset_create(). */
function send_password_reset_email(array $user, string $key): bool
{
    $url = password_reset_url($user, $key);
    $site = site_url_trusted();
    if ($url === null || $site === null) {
        mail_log_missing_site_url('Password reset email', $user);
        return false;
    }
    $minutes = (int) (site_config()['admin']['reset_link_minutes'] ?? 60);
    $html = '<p>Hi ' . e($user['display_name']) . ',</p>'
        . '<p>Someone asked to reset the password for the account <strong>' . e($user['username']) . '</strong> on '
        . e($site) . '.</p>'
        . '<p>If this was a mistake, ignore this email and nothing will happen.</p>'
        . '<p>To choose a new password, open this link (valid for ' . $minutes . ' minutes, single use):</p>'
        . '<p><a href="' . e($url) . '" style="display:inline-block;background:#152d53;color:#ffffff;padding:10px 18px;border-radius:6px;text-decoration:none">Reset your password</a></p>'
        . '<p style="word-break:break-all;color:#6b6b6b;font-size:12px">' . e($url) . '</p>';
    $text = "Hi {$user['display_name']},\n\nSomeone asked to reset the password for the account \"{$user['username']}\" on " . $site . ".\n"
        . "If this was a mistake, ignore this email and nothing will happen.\n\n"
        . "To choose a new password, open this link (valid for {$minutes} minutes, single use):\n{$url}";
    return send_site_email($user['email'], $user['display_name'], 'Password reset — M N Shah & Co. website', $html, $text);
}

/** Welcome email for a new account: login URL + a link to set the password (never the password itself). */
function send_new_user_email(array $user, string $key): bool
{
    $url = password_reset_url($user, $key);
    $login = site_url_trusted('/admin/login/');
    if ($url === null || $login === null) {
        mail_log_missing_site_url('Welcome email', $user);
        return false;
    }
    $html = '<p>Hi ' . e($user['display_name']) . ',</p>'
        . '<p>An account has been created for you on the M N Shah &amp; Co. website.</p>'
        . '<p>Username: <strong>' . e($user['username']) . '</strong></p>'
        . '<p>To set your password, open this link:</p>'
        . '<p><a href="' . e($url) . '" style="display:inline-block;background:#152d53;color:#ffffff;padding:10px 18px;border-radius:6px;text-decoration:none">Set your password</a></p>'
        . '<p style="word-break:break-all;color:#6b6b6b;font-size:12px">' . e($url) . '</p>'
        . '<p>Afterwards you can sign in at <a href="' . e($login) . '">' . e($login) . '</a>.</p>';
    $text = "Hi {$user['display_name']},\n\nAn account has been created for you on the M N Shah & Co. website.\n"
        . "Username: {$user['username']}\n\nTo set your password, open this link:\n{$url}\n\n"
        . "Afterwards you can sign in at {$login}";
    return send_site_email($user['email'], $user['display_name'], 'Your account on the M N Shah & Co. website', $html, $text);
}
