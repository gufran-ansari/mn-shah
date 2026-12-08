<?php
/**
 * Public registration/setup has been removed. The first Super Admin is created on the server with
 * `php tools/create-super-admin.php`; everyone else is added under Users. Old links go to the login form.
 */
declare(strict_types=1);

header('Location: /admin/', true, 301);
exit;
