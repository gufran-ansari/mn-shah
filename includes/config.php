<?php
/**
 * Site configuration.
 *
 * Copy this file to config.php (same folder) and fill in your real values.
 * config.php is what the site actually uses; this sample is only a fallback.
 */
return [
    // Long random string used to sign form tokens. Change it!
    // Generate one with:  php -r "echo bin2hex(random_bytes(32));"
    'secret' => 'b2de3d389ba97a7db55aef5c0a893f30cee4969658f9e5b5ac20c57e77fb3c8c',

    // Timezone used for dates in emails and the CSV log.
    'timezone' => 'Asia/Kolkata',

    // Where enquiries are delivered (one or more addresses).
    'mail_to' => ['info@example.com'],

    // Sender shown on the notification email. Must be an address your SMTP account may send as.
    'mail_from'      => 'no-reply@example.com',
    'mail_from_name' => 'M N Shah & Co. Website',

    // Subject line prefix for notifications.
    'mail_subject' => 'New website enquiry',

    // Send the visitor an automatic "we received your message" reply.
    'auto_reply' => true,

    // SMTP (PHPMailer). Typical values:
    //   Gmail / Google Workspace: smtp.gmail.com, 587, tls (use an App Password)
    //   Microsoft 365:            smtp.office365.com, 587, tls
    //   Zoho:                     smtp.zoho.in, 465, ssl
    //   cPanel hosting:           mail.yourdomain.com, 465, ssl
    'smtp' => [
        'host'       => 'smtp.example.com',
        'port'       => 587,
        'encryption' => 'tls',          // 'tls', 'ssl' or '' for none
        'username'   => 'no-reply@example.com',
        'password'   => 'your-smtp-password',
        'debug'      => 0,              // 0 = off, 2 = verbose (only while testing)
    ],

    // Also keep a copy of every enquiry in storage/enquiries.csv (outside public view).
    'log_to_csv' => true,

    // Basic flood protection: max submissions per IP per hour.
    'rate_limit_per_hour' => 5,

    // --- Blog / Insights CMS ---------------------------------------------------
    // Full public address of the site, without a trailing slash, e.g. 'https://www.mnshahca.com'.
    // REQUIRED for password-reset and new-user emails: while it is '' those emails are not sent
    // (links are never built from the request's Host header, which a visitor can forge).
    // The RSS feed and sitemap fall back to the current request's address.
    'site_url' => '',

    // Largest image the admin may upload, in megabytes (PHP's upload_max_filesize must allow it too).
    'upload_max_mb' => 5,

    // Posts per page on /insights.
    'posts_per_page' => 9,

    // Admin login sessions.
    'admin' => [
        'session_idle_minutes'  => 120, // signed out after this much inactivity
        'remember_days'         => 14,  // "Remember me" keeps the login for this many days
        'login_max_attempts'    => 5,   // failed logins per IP + username ...
        'login_lockout_minutes' => 15,  // ... within this window lock that pair for this long
        'reset_link_minutes'    => 60,  // password-reset links expire after this long
        // First-run /admin/setup asks for this key. Leave '' to use the random key that is written
        // to storage/auth/setup-key.txt on the first visit to /admin/setup (read it via FTP/File Manager).
        'setup_key'             => 'mnshah_setupkeyforadmin',
    ],
];
