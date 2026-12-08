# M N Shah & Co. — PHP website

A self-hosted rebuild of https://mnshahca.webflow.io in HTML, CSS, JS and PHP, with a working contact form.
The pages render the same markup as the Webflow site. In testing, all 18 page bodies matched the
originals exactly and screenshots were pixel-identical. The Webflow animations, dropdowns, sliders,
counters and smooth scrolling all work.
Every image, font, stylesheet and script is served from this folder, so the site no longer depends on Webflow.
(The Google Map on the Contact page is still a Google embed.)

## Requirements
- PHP 8.0+ (tested on PHP 8.3). No database. Only extensions that are on by default are used:
  `session`, `json`, `pcre`, `openssl` (SMTP over TLS/SSL), `hash`, `filter`, `ctype`.
  mbstring, iconv, fileinfo, GD, DOM and SQLite are **not** required (there are built-in fallbacks).
  Recommended: `fileinfo` (stricter upload type checks) and `intl` (readable URL slugs for Hindi/Gujarati titles —
  without it such posts get a slug like `post-2026-12-03`, which you can edit).
- Apache with `mod_rewrite` (most shared/cPanel hosting), or Nginx (see below)
- An SMTP email account for the contact form

## Install
1. Upload **everything in this folder** to your web root (`public_html/` on cPanel). Include the hidden `.htaccess` files.
   The site must sit at the domain root (e.g. `https://www.example.com/`), not in a sub-folder.
2. Edit `includes/config.php`:
   - `mail_to`: the address(es) that should receive enquiries
   - `mail_from` and the `smtp` block: your SMTP server and login (common providers are listed in the file)
   - `secret` is already set to a random value. You can leave it as is.
3. Make sure the `storage/` and `uploads/` folders are writable by PHP (permissions 755 or 775). `storage/` holds the
   enquiry CSV, rate-limit data, blog posts, user accounts and admin sessions and is blocked from public access.
   `uploads/` holds images uploaded in the blog admin.
4. Visit `/contact`, send a test enquiry and check your inbox.

## Folder layout
```
index.php, about-us.php, contact.php, disclaimer.php, 404.php
services/*.php           14 service pages
includes/head.php        shared <head>
includes/nav.php         shared navigation (marks the current page automatically)
includes/footer.php      shared footer (year updates automatically)
includes/functions.php   helpers
includes/config.php      ← your settings (SMTP, recipients)
forms/contact.php        contact form handler (PHPMailer over SMTP)
insights.php, insights-post.php, insights-feed.php, sitemap.php   blog archive, single post, RSS, sitemap
admin/                   blog admin (CMS) pages; admin/_* files are partials and blocked from direct access
includes/blog.php        blog data layer (posts, categories, JSON storage)
includes/auth.php        admin users, roles, login sessions, CSRF, password reset
includes/sanitize.php    HTML sanitizer for post content
includes/mailer.php      shared SMTP mailer (contact form + account emails)
includes/upload.php      image upload validation
assets/                  css, js, fonts, images (all local)
lib/PHPMailer/           PHPMailer 6.9.3 (no Composer needed)
storage/                 enquiries, blog posts, users, sessions (not web-accessible)
uploads/                 images uploaded in the blog admin (scripts can never run here)
router.php               only for local testing with PHP's built-in server
```

## Contact form
- Submits without reloading the page and shows the same "Thank you! / Oops!" messages as Webflow.
- Validates on the server (name, email, phone, service list) and highlights any field with a problem.
- Blocks spam with a hidden honeypot field, a signed time token (rejects bots that submit instantly) and
  a per-IP limit (default 5 per hour). No captcha, cookies or sessions are used.
- Sends an HTML email to `mail_to` with Reply-To set to the visitor, and an optional auto-reply to the visitor.
- Saves each enquiry to `storage/enquiries.csv`. Set `log_to_csv` to `false` to turn this off.
- Still works with JavaScript disabled: the handler redirects back to `/contact?sent=1`.

If emails don't arrive, set `'debug' => 2` in the SMTP config, submit again, and check your PHP error log.
Turn it back to `0` afterwards.

## Blog / Insights CMS
The site has a blog at `/insights/` with a WordPress-style admin at `/admin`. It needs no database: posts, categories
and users are JSON files in `storage/`, uploaded images go to `uploads/blog/YYYY/MM/`.

**Public pages**
- `/insights/`: all published posts, newest first, 9 per page (`?page=2`), with a category filter bar.
  `/insights/category/<slug>/` shows one category. Each card shows the featured image, title, category, date and
  a 20-word excerpt (the excerpt typed in the admin, or the start of the article if that's left blank).
- `/insights/<post-slug>/`: the article, with up to 3 other recent posts under "Latest articles".
- `/insights/feed/`: RSS feed. `/sitemap.xml`: all pages plus published posts.
- New posts appear automatically when they're published. A post with a future publish date stays hidden until then.

**First run**
1. Upload the site, make sure `storage/` and `uploads/` are writable. `includes/config.php` is not in git (it holds the
   secret key and SMTP password): copy `includes/config.sample.php` to `includes/config.php`, set `secret` to a long
   random string (e.g. the output of `php -r 'echo bin2hex(random_bytes(32));'`) and fill in the SMTP details.
2. Set `site_url` in `includes/config.php` to the site's real address (e.g. `https://www.mnshahca.com`).
3. Create the first **Super Admin** on the server. There is no registration page on the website. From the site
   folder (SSH, or cPanel → Terminal), run:
   ```
   php tools/create-super-admin.php
   ```
   It asks for the username, email, full name and password. You can also pass
   `--username=… --email=… --name="…"`; it always asks for the password.
   If your host has no terminal, run the same command on your own computer and upload the
   `storage/users.json` it creates.
4. Log in at `/admin/`. Old `/admin/login/` and `/admin/setup/` links redirect there.
5. Add everyone else under **Users → Add New User**.

If `storage/` isn't writable, or a storage file is damaged, the admin shows an error page saying which file or folder
to fix (details also go to the PHP error log). A damaged `storage/users.json` is never treated as "no users".

**Roles**
| Role        | Can do |
|-------------|--------|
| Super Admin | Everything: all posts and categories; creates users of any role (including Super Admins); edits, deletes and changes the role of any user |
| Admin       | All posts and categories; creates new Admins and Managers (not Super Admins); can't edit or delete other users |
| Manager     | All posts and categories (write, upload, publish, update, delete) |

Every role can see the whole admin (including the Users list) and edit their own profile: full name, username (if
free) and email. Changing the password needs the current password, then the new one twice. Changing the email also
needs the current password. Nobody can change their own role, and the last Super Admin can't be removed or demoted.
Accounts from the first version of the CMS are mapped automatically: Administrator becomes Super Admin, Editor becomes Admin and Author becomes Manager.

**Passwords**
- "Lost your password?" on the login page emails a single-use reset link (valid for 1 hour).
- A Super Admin can set a new password for any user, or email them a reset link, from **Users → Edit**.
- These emails use the same SMTP settings as the contact form (`includes/config.php`), so they only arrive once
  SMTP is set up. They also need `site_url` in the config: while it is empty these emails are **not sent** (and the
  PHP error log says why), because links carrying a reset key are never built from the browser's Host header.
- Changing a user's email or password cancels any reset link sent earlier.
- After 5 wrong passwords for the same account from the same IP within 15 minutes, logins for it are paused for
  15 minutes (30 failures from one IP pause that IP). Repeated failures for an account from many IPs slow its logins down.
- If every Super Admin is locked out and email isn't working, run
  `php tools/create-super-admin.php --reset-password=USERNAME` on the server (or create a new Super Admin with the
  same script). Posts are never affected.
- Posts larger than PHP's `post_max_size` (often 8 MB) can't be saved; the admin says so. Uploaded images are limited
  to the smallest of `upload_max_mb` (config), `upload_max_filesize` and `post_max_size`.

**Backups**
Copy the `storage/` and `uploads/` folders. Restoring them restores all posts, categories, users and images.

## Clean URLs
Every page URL ends with a slash, like a WordPress site: `/about-us/`, `/services/corporate-tax/`, `/insights/<post>/`,
`/admin/`. `.htaccess` serves `/about-us/` from `about-us.php` and 301-redirects the old forms
(`/about-us`, `/about-us.php`, `/index.php`) to the slash URL. The slash redirect only applies to GET/HEAD requests,
real files and URLs with a file extension (`/sitemap.xml`, images, `/forms/contact.php`), so posting a form never loses its data.

Blog and admin routes (the same rules are in `.htaccess`, `router.php` and the Nginx block below):

| URL                           | File                | Parameters |
|-------------------------------|---------------------|------------|
| `/insights/`                  | `insights.php`      | `?page=N` |
| `/insights/category/<slug>/`  | `insights.php`      | `$_GET['category']`, `?page=N` |
| `/insights/<slug>/`           | `insights-post.php` | `$_GET['slug']` (`?preview=1` for logged-in editors) |
| `/insights/feed/`             | `insights-feed.php` | |
| `/sitemap.xml`                | `sitemap.php`       | |
| `/insights-internal`          | 301 to `/insights/` | |
| `/admin/`                     | `admin/index.php`   | |
| `/admin/<page>/`              | `admin/<page>.php`  | |

### Nginx
```nginx
# Old .php URLs -> slash URLs (the contact form handler in /forms/ is excluded)
if ($request_uri ~ ^/((?:[^?]+/)?)index\.php(\?|$)) { return 301 /$1$is_args$args; }
if ($request_uri ~ ^/(?!forms/)([^?]+?)\.php(\?|$))  { return 301 /$1/$is_args$args; }

# Blog / Insights and admin routes
location ~ ^/insights-internal/?$ { return 301 /insights/; }
rewrite ^/sitemap\.xml$                       /sitemap.php last;
rewrite ^/insights/feed/?$                     /insights-feed.php last;
rewrite ^/insights/category/([a-z0-9-]+)/?$    /insights.php?category=$1 last;
rewrite ^/insights/([a-z0-9-]+)/?$             /insights-post.php?slug=$1 last;
rewrite ^/admin/?$                             /admin/index.php last;

# Private folders, admin partials, dev/docs files, dot-files
location ~ ^/(includes|lib|storage)/ { deny all; }
location ~ ^/admin/_ { deny all; }
location ~* ^/(README\.md|router(\.php)?)$ { deny all; }
location ~* \.sample\.php$ { deny all; }
location ~ /\.(?!well-known/) { deny all; }

# Uploaded images: serve images only, never run PHP
location ^~ /uploads/ {
    location ~* \.(jpe?g|png|gif|webp|avif)$ { add_header X-Content-Type-Options nosniff; try_files $uri =404; }
    return 403;
}

# Pages: /about-us -> 301 /about-us/ (GET/HEAD, no extension), then /about-us/ -> about-us.php
location / { try_files $uri @page; }
location @page {
    if ($request_method ~ ^(GET|HEAD)$) { rewrite ^(/[^.]*[^/])$ $1/ permanent; }
    rewrite ^/(.+?)/?$ /$1.php last;
}
error_page 404 /404.php;
location ~ \.php$ { try_files $uri =404; include fastcgi_params; fastcgi_param SCRIPT_FILENAME $document_root$fastcgi_script_name; fastcgi_pass unix:/run/php/php-fpm.sock; }
```
(The Nginx block has not been tested on a live Nginx server; `.htaccess` is the primary configuration.)

## Local testing
```
php -S localhost:8000 router.php
```
`router.php` only runs under PHP's built-in server; on Apache/Nginx it answers 404 and is also blocked by the rules above.

## Editing content
Each page's text is plain HTML inside its `.php` file. To change the navigation or footer, edit
`includes/nav.php` or `includes/footer.php` once and every page updates.
Set page titles and meta descriptions in the `$page = [...]` block at the top of each page.
