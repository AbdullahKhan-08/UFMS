<?php
/**
 * App entry: send visitors to login or their role dashboard.
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';

start_session();

$user = current_user();
if ($user === null) {
    header('Location: ' . base_path('login.php'));
    exit;
}

header('Location: ' . role_home($user['role']));
exit;
