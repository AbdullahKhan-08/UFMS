<?php
/**
 * Email / password login — redirects to the role dashboard on success.
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';

start_session();

// Already signed in → go to the right home.
$user = current_user();
if ($user !== null) {
    header('Location: ' . role_home($user['role']));
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_check()) {
        $error = 'Invalid session token. Please try again.';
    } else {
        $email = trim((string) ($_POST['email'] ?? ''));
        $password = (string) ($_POST['password'] ?? '');

        if ($email === '' || $password === '') {
            $error = 'Email and password are required.';
        } elseif (login($email, $password)) {
            $signedIn = current_user();
            header('Location: ' . role_home($signedIn['role'] ?? ''));
            exit;
        } else {
            $error = 'Invalid email or password.';
        }
    }
}

$csrf = csrf_token();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf" content="<?= e($csrf) ?>">
    <title>Login · UFMS</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="<?= e(base_path('assets/css/theme.css')) ?>" rel="stylesheet">
</head>
<body>
<div class="login-wrap">
    <div class="login-card">
        <h1>UFMS</h1>
        <p class="subtitle">University Facilitation Management System</p>

        <?php if ($error !== ''): ?>
            <div class="alert alert-danger py-2" role="alert"><?= e($error) ?></div>
        <?php endif; ?>

        <form method="post" action="<?= e(base_path('login.php')) ?>" autocomplete="on">
            <input type="hidden" name="csrf" value="<?= e($csrf) ?>">

            <div class="mb-3">
                <label class="form-label" for="email">Email</label>
                <input class="form-control" type="email" id="email" name="email" required
                       value="<?= e((string) ($_POST['email'] ?? '')) ?>">
            </div>

            <div class="mb-3">
                <label class="form-label" for="password">Password</label>
                <input class="form-control" type="password" id="password" name="password" required>
            </div>

            <button class="btn btn-primary w-100" type="submit">Sign in</button>
        </form>
    </div>
</div>
</body>
</html>
