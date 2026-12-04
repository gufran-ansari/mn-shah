<?php
/**
 * Contact form handler — validates the enquiry and emails it via SMTP (PHPMailer).
 *
 * Responds with JSON for AJAX requests (the site's normal behaviour), and falls back
 * to a redirect to /contact?sent=1 / ?error=1 when JavaScript is disabled.
 */
declare(strict_types=1);

require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../lib/PHPMailer/Exception.php';
require_once __DIR__ . '/../lib/PHPMailer/PHPMailer.php';
require_once __DIR__ . '/../lib/PHPMailer/SMTP.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception as MailException;

$config = site_config();
$isAjax = strtolower($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'xmlhttprequest'
    || str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json');

function respond(bool $ok, string $message, array $errors = [], int $status = 200): void
{
    global $isAjax;
    if ($isAjax) {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['ok' => $ok, 'message' => $message, 'errors' => (object) $errors]);
    } else {
        header('Location: /contact/?' . ($ok ? 'sent=1' : 'error=1') . '#form', true, 303);
    }
    exit;
}

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    header('Allow: POST');
    respond(false, 'Method not allowed.', [], 405);
}

// --- Spam checks -------------------------------------------------------------
// Honeypot filled in => pretend success so bots learn nothing.
if (trim((string) ($_POST['website_url'] ?? '')) !== '') {
    respond(true, 'Thank you! Your submission has been received!');
}
if (!verify_form_token((string) ($_POST['_token'] ?? ''))) {
    respond(false, 'Your session expired. Please refresh the page and try again.', [], 400);
}

// Simple per-IP rate limit, stored in storage/ratelimit.json.
$storage = __DIR__ . '/../storage';
if (!is_dir($storage)) {
    @mkdir($storage, 0750, true);
}
$ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
$limit = (int) ($config['rate_limit_per_hour'] ?? 5);
if ($limit > 0) {
    $rlFile = $storage . '/ratelimit.json';
    $fh = @fopen($rlFile, 'c+');
    if ($fh) {
        flock($fh, LOCK_EX);
        $hits = json_decode(stream_get_contents($fh) ?: '{}', true) ?: [];
        $now = time();
        foreach ($hits as $k => $times) {
            $hits[$k] = array_values(array_filter($times, fn($t) => $t > $now - 3600));
            if (!$hits[$k]) unset($hits[$k]);
        }
        $key = hash('sha256', $ip);
        if (count($hits[$key] ?? []) >= $limit) {
            flock($fh, LOCK_UN);
            fclose($fh);
            respond(false, 'Too many submissions. Please try again later or call us directly.', [], 429);
        }
        $hits[$key][] = $now;
        ftruncate($fh, 0);
        rewind($fh);
        fwrite($fh, json_encode($hits));
        flock($fh, LOCK_UN);
        fclose($fh);
    }
}

// --- Validation --------------------------------------------------------------
$clean = static fn($v, int $max) => utf8_substr(trim((string) preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', (string) $v)), $max);

$data = [
    'Full Name'        => $clean($_POST['Full-Name'] ?? '', 256),
    'Company Name'     => $clean($_POST['Company-Name'] ?? '', 256),
    'Email Address'    => $clean($_POST['Email-Address'] ?? '', 256),
    'Phone'            => $clean($_POST['Phone'] ?? '', 40),
    'Service Required' => $clean($_POST['Services'] ?? '', 256),
    'Message'          => $clean($_POST['Message'] ?? '', 5000),
];

$allowedServices = [
    'Audit & Assurance Services', 'Corporate Tax', 'TDS Advisory & Compliance Services',
    'Individuals, Firms & Trusts', 'Indirect Tax & GST Services', 'ROC & Company Secretarial Services',
    'SEBI & Capital Markets Advisory', 'RBI & FEMA Advisory Services', 'Mergers & Acquisitions (M&A) Advisory',
    'Specialized Advisory & Business Support', 'Strategic Advisory & Mentorship', 'Valuation Advisory Services',
    'Governance, Risk & Compliance (GRC)', 'Virtual CFO & Strategic Finance',
];

$errors = [];
if ($data['Full Name'] === '' || utf8_strlen($data['Full Name']) < 2) {
    $errors['Full-Name'] = 'Please enter your full name.';
}
if (!filter_var($data['Email Address'], FILTER_VALIDATE_EMAIL)) {
    $errors['Email-Address'] = 'Please enter a valid email address.';
}
$digits = preg_replace('/\D/', '', $data['Phone']);
if (strlen($digits) < 7 || strlen($digits) > 15 || !preg_match('/^[0-9+()\-.\s]+$/', $data['Phone'])) {
    $errors['Phone'] = 'Please enter a valid phone number.';
}
if ($data['Service Required'] !== '' && !in_array($data['Service Required'], $allowedServices, true)) {
    $errors['Services'] = 'Please choose a service from the list.';
}
if (preg_match_all('~https?://~i', $data['Message']) > 3) {
    $errors['Message'] = 'Please remove some of the links from your message.';
}
if ($errors) {
    respond(false, 'Please correct the highlighted fields.', $errors, 422);
}

// --- Optional CSV copy ---------------------------------------------------------
if (!empty($config['log_to_csv'])) {
    $csv = $storage . '/enquiries.csv';
    $new = !is_file($csv);
    if ($fh = @fopen($csv, 'a')) {
        flock($fh, LOCK_EX);
        if ($new) fputcsv($fh, array_merge(['Date', 'IP'], array_keys($data)));
        // Prefix cells that start with formula characters so the CSV is safe to open in Excel.
        $row = array_map(fn($v) => preg_match('/^([=@\t\r]|[+\-](?![\d\s(]))/', $v) ? "'" . $v : $v, array_values($data));
        fputcsv($fh, array_merge([date('Y-m-d H:i:s'), $ip], $row));
        flock($fh, LOCK_UN);
        fclose($fh);
    }
}

// --- Send email --------------------------------------------------------------
require_once __DIR__ . '/../includes/mailer.php'; // make_mailer(): shared SMTP setup

$rows = '';
$text = '';
foreach ($data as $label => $value) {
    $shown = $value === '' ? '—' : $value;
    $rows .= '<tr><td style="padding:8px 12px;border-bottom:1px solid #eee;color:#6b6b6b;white-space:nowrap;vertical-align:top">'
        . e($label) . '</td><td style="padding:8px 12px;border-bottom:1px solid #eee;color:#0d0d0d">'
        . nl2br(e($shown)) . '</td></tr>';
    $text .= $label . ': ' . $shown . "\n";
}

try {
    $mail = make_mailer($config);
    foreach ((array) $config['mail_to'] as $to) {
        $mail->addAddress($to);
    }
    $mail->addReplyTo($data['Email Address'], $data['Full Name']);
    $mail->Subject = $config['mail_subject'] . ' — ' . $data['Full Name']
        . ($data['Service Required'] !== '' ? ' (' . $data['Service Required'] . ')' : '');
    $mail->isHTML(true);
    $mail->Body = '<div style="font-family:Arial,sans-serif;font-size:14px">'
        . '<h2 style="font-size:18px;color:#0d0d0d">New enquiry from the website</h2>'
        . '<table style="border-collapse:collapse;width:100%;max-width:640px">' . $rows . '</table>'
        . '<p style="color:#999;font-size:12px;margin-top:16px">Sent ' . e(date('d M Y, H:i')) . ' from ' . e($ip) . '</p></div>';
    $mail->AltBody = "New enquiry from the website\n\n" . $text;
    $mail->send();
} catch (MailException $ex) {
    error_log('[contact form] Mail error: ' . ($mail->ErrorInfo ?? $ex->getMessage()));
    respond(false, 'Oops! Something went wrong while submitting the form.', [], 500);
}

// Auto-reply to the visitor (failure here doesn't fail the submission).
if (!empty($config['auto_reply'])) {
    try {
        $reply = make_mailer($config);
        $reply->addAddress($data['Email Address'], $data['Full Name']);
        $reply->Subject = 'We have received your enquiry — M N Shah & Co.';
        $reply->isHTML(true);
        $reply->Body = '<div style="font-family:Arial,sans-serif;font-size:14px;color:#0d0d0d">'
            . '<p>Dear ' . e($data['Full Name']) . ',</p>'
            . '<p>Thank you for contacting M N Shah &amp; Co. We have received your enquiry and a member of our team will get back to you shortly.</p>'
            . '<p>Regards,<br/>M N Shah &amp; Co.<br/>Chartered Accountants</p></div>';
        $reply->AltBody = "Dear {$data['Full Name']},\n\nThank you for contacting M N Shah & Co. We have received your enquiry and a member of our team will get back to you shortly.\n\nRegards,\nM N Shah & Co.\nChartered Accountants";
        $reply->send();
    } catch (MailException $ex) {
        error_log('[contact form] Auto-reply error: ' . $ex->getMessage());
    }
}

respond(true, 'Thank you! Your submission has been received!');
