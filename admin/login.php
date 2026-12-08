<?php
/** Old login address: the login form now lives at /admin/. Keeps ?redirect_to= so old links still work. */
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/auth.php';

$to = isset($_GET['redirect_to']) && is_string($_GET['redirect_to']) ? safe_admin_redirect($_GET['redirect_to']) : '/admin/';
header('Location: ' . ($to === '/admin/' ? '/admin/' : '/admin/?redirect_to=' . rawurlencode($to)), true, 301);
exit;
