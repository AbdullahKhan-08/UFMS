<?php
/**
 * End the session and return to the login page.
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';

logout();
header('Location: ' . base_path('login.php'));
exit;
