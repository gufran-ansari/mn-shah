<?php
/**
 * Validated image uploads for the blog: stored as uploads/blog/YYYY/MM/<random>.<ext>.
 * The type is decided from the file contents (finfo, else getimagesize()), never from the name the browser sent.
 */
declare(strict_types=1);

require_once __DIR__ . '/functions.php';

const UPLOAD_IMAGE_TYPES = [
    'image/jpeg' => 'jpg',
    'image/png'  => 'png',
    'image/gif'  => 'gif',
    'image/webp' => 'webp',
    'image/avif' => 'avif',
];

/** The configured limit (config 'upload_max_mb'). */
function upload_max_bytes(): int
{
    return (int) round((float) (site_config()['upload_max_mb'] ?? 5) * 1024 * 1024);
}

/** The real upload limit: the smallest of the config value, upload_max_filesize and post_max_size. */
function upload_effective_max_bytes(): int
{
    $limits = array_filter([upload_max_bytes(), ini_bytes('upload_max_filesize'), ini_bytes('post_max_size')], static fn($b) => $b > 0);
    return $limits ? min($limits) : upload_max_bytes();
}

/**
 * Validate and store one uploaded image.
 *
 * $file is one entry of $_FILES (e.g. $_FILES['file']).
 * Returns on success:  ['ok' => true, 'url' => '/uploads/blog/2026/12/ab12….png', 'width' => int|null,
 *                       'height' => int|null, 'mime' => 'image/png', 'size' => bytes]
 *         on failure:  ['ok' => false, 'error' => 'message for the user']
 */
function handle_image_upload(array $file): array
{
    $fail = static fn(string $msg) => ['ok' => false, 'error' => $msg];
    $maxBytes = upload_effective_max_bytes();
    $tooLarge = 'The image is too large. The maximum size is ' . format_megabytes($maxBytes) . '.';

    if (!isset($file['error']) || is_array($file['error'])) {
        return $fail('No file was uploaded.');
    }
    switch ((int) $file['error']) {
        case UPLOAD_ERR_OK:
            break;
        case UPLOAD_ERR_INI_SIZE:
        case UPLOAD_ERR_FORM_SIZE:
            return $fail($tooLarge);
        case UPLOAD_ERR_NO_FILE:
            return $fail('Please choose an image to upload.');
        case UPLOAD_ERR_PARTIAL:
            return $fail('The upload was interrupted. Please try again.');
        default:
            error_log('[upload] PHP upload error code ' . (int) $file['error']);
            return $fail('The server could not receive the file. Please try again.');
    }
    $tmp = (string) ($file['tmp_name'] ?? '');
    if ($tmp === '' || !is_uploaded_file($tmp)) {
        return $fail('No file was uploaded.');
    }
    $size = (int) @filesize($tmp);
    if ($size <= 0) {
        return $fail('The file is empty.');
    }
    if ($size > $maxBytes) {
        return $fail($tooLarge);
    }

    // The type comes from the file contents: finfo (fileinfo extension) when available,
    // otherwise getimagesize(), which is part of core PHP and needs no GD.
    $info = @getimagesize($tmp);
    $mime = '';
    if (class_exists('finfo')) {
        $mime = (string) (new finfo(FILEINFO_MIME_TYPE))->file($tmp);
    } elseif (function_exists('mime_content_type')) {
        $mime = (string) @mime_content_type($tmp);
    }
    if (($mime === '' || $mime === 'application/octet-stream') && $info && isset($info['mime'])) {
        $mime = (string) $info['mime'];
    }
    if (!isset(UPLOAD_IMAGE_TYPES[$mime])) {
        return $fail('Only JPG, PNG, GIF, WebP and AVIF images can be uploaded.');
    }

    $width = $height = null;
    if ($info && $info[0] > 0 && $info[1] > 0) {
        [$width, $height] = [(int) $info[0], (int) $info[1]];
    } elseif ($mime !== 'image/avif') {
        // AVIF support in getimagesize() depends on the PHP version; the others must parse.
        return $fail('This file does not look like a valid image.');
    }

    $sub = 'blog/' . date('Y') . '/' . date('m');
    $dir = dirname(__DIR__) . '/uploads/' . $sub;
    if (!is_dir($dir) && !@mkdir($dir, 0755, true) && !is_dir($dir)) {
        error_log('[upload] Cannot create ' . $dir);
        return $fail('The server could not save the image (uploads/ is not writable).');
    }
    $name = bin2hex(random_bytes(10)) . '.' . UPLOAD_IMAGE_TYPES[$mime];
    if (!move_uploaded_file($tmp, $dir . '/' . $name)) {
        error_log('[upload] move_uploaded_file failed for ' . $dir . '/' . $name);
        return $fail('The server could not save the image.');
    }
    @chmod($dir . '/' . $name, 0644);

    return [
        'ok' => true,
        'url' => '/uploads/' . $sub . '/' . $name,
        'width' => $width,
        'height' => $height,
        'mime' => $mime,
        'size' => $size,
    ];
}
