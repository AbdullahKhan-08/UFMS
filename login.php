<?php
/**
 * Email / password login — redirects to the role dashboard on success.
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/ui.php';

start_session();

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
$favicon = __DIR__ . '/assets/img/favicon.png';
$logoPath = __DIR__ . '/assets/img/logo.png';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf" content="<?= e($csrf) ?>">
    <title>Login · UFMS</title>
    <?php if (is_file($favicon)): ?>
        <link rel="icon" href="<?= e(base_path('assets/img/favicon.png')) ?>" type="image/png">
    <?php endif; ?>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="<?= e(base_path('assets/css/theme.css')) ?>" rel="stylesheet">
</head>
<body>
<div class="login-wrap">
    <div class="login-split">
        <div class="login-band">
            <?php if (is_file($logoPath)): ?>
                <img src="<?= e(base_path('assets/img/logo.png')) ?>" alt="" class="brand-logo" height="32" width="32">
            <?php else: ?>
                <span class="brand-fallback" aria-hidden="true">U</span>
            <?php endif; ?>
            <div class="login-band-text">Welcome to UFMS</div>
        </div>
        <div class="login-form-pane">
            <h1>Sign in to your UFMS account</h1>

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
                    <div class="password-wrap">
                        <input class="form-control" type="password" id="password" name="password" required>
                        <button type="button" class="toggle-eye" id="togglePassword" aria-label="Show password">
                            <i class="bi bi-eye" aria-hidden="true"></i>
                        </button>
                    </div>
                </div>

                <button class="btn btn-primary w-100" type="submit">Login</button>
            </form>
        </div>
    </div>
    <p class="login-footer">University Facilitation Management System</p>
</div>
<script>
(function () {
    var btn = document.getElementById('togglePassword');
    var input = document.getElementById('password');
    if (!btn || !input) return;
    btn.addEventListener('click', function () {
        var show = input.type === 'password';
        input.type = show ? 'text' : 'password';
        btn.innerHTML = show
            ? '<i class="bi bi-eye-slash" aria-hidden="true"></i>'
            : '<i class="bi bi-eye" aria-hidden="true"></i>';
        btn.setAttribute('aria-label', show ? 'Hide password' : 'Show password');
    });
})();
</script>
</body>
</html>
