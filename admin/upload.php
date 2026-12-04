<?php
/** AJAX image upload for the editor and featured image. POST multipart "file" + CSRF → JSON {ok, url, width, height}. */
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/auth.php';
require_once dirname(__DIR__) . '/includes/upload.php';
require_once __DIR__ . '/_partials/layout.php';

require_cap('upload_files');
if (!is_post()) {
    header('Allow: POST');
    json_response(['ok' => false, 'error' => 'Method not allowed.'], 405);
}
if (($tooLarge = request_too_large_message()) !== null) {
    // An over-sized request body makes PHP drop $_POST and $_FILES entirely (including the CSRF token).
    json_response(['ok' => false, 'error' => 'The image is too large. The maximum size is ' . format_megabytes(upload_effective_max_bytes()) . '.'], 413);
}
if (!verify_csrf()) {
    json_response(['ok' => false, 'error' => 'Your session expired. Please reload the page and try again.'], 400);
}
$file = $_FILES['file'] ?? null;
if (!is_array($file)) {
    json_response(['ok' => false, 'error' => 'No file was received. The maximum size is ' . format_megabytes(upload_effective_max_bytes()) . '.'], 422);
}
$r = handle_image_upload($file);
json_response($r, $r['ok'] ? 200 : 422);
