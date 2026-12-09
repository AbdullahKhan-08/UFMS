<?php
/**
 * Super-admin: list users and create / activate / deactivate staff accounts.
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/layout.php';

require_role(['super_admin']);

$pdo = db();
$me = current_user();
$errors = [];
$success = flash_get('success');

$roles = $pdo->query(
    "SELECT role_id, role_name FROM roles WHERE role_name <> 'student' ORDER BY role_name"
)->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_check()) {
        $errors[] = 'Invalid session token. Please try again.';
    } else {
        $action = (string) ($_POST['action'] ?? '');

        try {
            if ($action === 'create') {
                $name = trim((string) ($_POST['name'] ?? ''));
                $email = trim((string) ($_POST['email'] ?? ''));
                $roleId = (int) ($_POST['role_id'] ?? 0);
                $password = (string) ($_POST['password'] ?? '');

                if ($name === '') {
                    $errors[] = 'Name is required.';
                }
                if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                    $errors[] = 'A valid email is required.';
                }
                if (strlen($password) < 8) {
                    $errors[] = 'Temporary password must be at least 8 characters.';
                }

                $roleOk = false;
                foreach ($roles as $role) {
                    if ((int) $role['role_id'] === $roleId) {
                        $roleOk = true;
                        break;
                    }
                }
                if (!$roleOk) {
                    $errors[] = 'Please select a staff role.';
                }

                if ($errors === []) {
                    $hash = password_hash($password, PASSWORD_DEFAULT);
                    $stmt = $pdo->prepare(
                        'INSERT INTO users (role_id, name, email, password_hash, is_active)
                         VALUES (:role_id, :name, :email, :password_hash, 1)'
                    );
                    $stmt->execute([
                        ':role_id'       => $roleId,
                        ':name'          => $name,
                        ':email'         => $email,
                        ':password_hash' => $hash,
                    ]);
                    flash_set('success', 'User created.');
                    header('Location: ' . base_path('admin/users.php'));
                    exit;
                }
            } elseif ($action === 'deactivate') {
                $userId = (int) ($_POST['user_id'] ?? 0);
                if ($userId === (int) $me['user_id']) {
                    $errors[] = 'You cannot deactivate your own account.';
                } else {
                    $stmt = $pdo->prepare('UPDATE users SET is_active = 0 WHERE user_id = :id');
                    $stmt->execute([':id' => $userId]);
                    flash_set('success', 'User deactivated.');
                    header('Location: ' . base_path('admin/users.php'));
                    exit;
                }
            } elseif ($action === 'activate') {
                $userId = (int) ($_POST['user_id'] ?? 0);
                $stmt = $pdo->prepare('UPDATE users SET is_active = 1 WHERE user_id = :id');
                $stmt->execute([':id' => $userId]);
                flash_set('success', 'User activated.');
                header('Location: ' . base_path('admin/users.php'));
                exit;
            } else {
                $errors[] = 'Unknown action.';
            }
        } catch (Throwable $e) {
            $errors[] = 'Could not save user. The email may already be in use.';
        }
    }
}

$users = $pdo->query(
    'SELECT u.user_id, u.name, u.email, u.is_active, u.created_at, r.role_name
     FROM users u
     INNER JOIN roles r ON r.role_id = u.role_id
     ORDER BY u.is_active DESC, u.name'
)->fetchAll();

$createUserBtn = '<button class="btn btn-primary" type="button" data-bs-toggle="modal" data-bs-target="#userModal">'
    . '<i class="bi bi-plus-lg" aria-hidden="true"></i> Create staff account</button>';

page_start('Users', 'Staff and leadership accounts');
page_header('Users', 'Deactivated users cannot sign in.', $createUserBtn);
?>

<?php if ($success !== null): ?>
    <div class="alert alert-success py-2"><?= e($success) ?></div>
<?php endif; ?>
<?php if ($errors !== []): ?>
    <div class="alert alert-danger py-2">
        <ul class="mb-0 ps-3">
            <?php foreach ($errors as $err): ?><li><?= e($err) ?></li><?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<div class="ufms-card p-3">
    <?php if ($users === []): ?>
        <?= empty_state('bi-people', 'No users yet', 'Create a staff account to get started.') ?>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table-ufms">
                <thead>
                <tr>
                    <th>Name</th>
                    <th>Email</th>
                    <th>Role</th>
                    <th>Status</th>
                    <th></th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($users as $user): ?>
                    <tr>
                        <td><?= e($user['name']) ?></td>
                        <td><?= e($user['email']) ?></td>
                        <td><?= e(role_label($user['role_name'])) ?></td>
                        <td><?= active_badge((int) $user['is_active'] === 1) ?></td>
                        <td class="text-end text-nowrap">
                            <?php if ((int) $user['user_id'] === (int) $me['user_id']): ?>
                                <span class="text-muted small">You</span>
                            <?php elseif ((int) $user['is_active'] === 1): ?>
                                <form class="d-inline" method="post" action="<?= e(base_path('admin/users.php')) ?>"
                                      onsubmit="return confirm('Deactivate this user?');">
                                    <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                                    <input type="hidden" name="action" value="deactivate">
                                    <input type="hidden" name="user_id" value="<?= (int) $user['user_id'] ?>">
                                    <button class="btn-icon-action danger" type="submit" title="Deactivate">
                                        <i class="bi bi-slash-circle" aria-hidden="true"></i>
                                    </button>
                                </form>
                            <?php else: ?>
                                <form class="d-inline" method="post" action="<?= e(base_path('admin/users.php')) ?>">
                                    <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                                    <input type="hidden" name="action" value="activate">
                                    <input type="hidden" name="user_id" value="<?= (int) $user['user_id'] ?>">
                                    <button class="btn-icon-action" type="submit" title="Activate">
                                        <i class="bi bi-check2" aria-hidden="true"></i>
                                    </button>
                                </form>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<div class="modal fade" id="userModal" tabindex="-1" aria-labelledby="userModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <form class="modal-content" method="post" action="<?= e(base_path('admin/users.php')) ?>">
            <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="action" value="create">
            <div class="modal-header">
                <h5 class="modal-title" id="userModalLabel">Create staff account</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label" for="user_name">Name</label>
                    <input class="form-control" type="text" name="name" id="user_name" required maxlength="120">
                </div>
                <div class="mb-3">
                    <label class="form-label" for="user_email">Email</label>
                    <input class="form-control" type="email" name="email" id="user_email" required maxlength="150">
                </div>
                <div class="mb-3">
                    <label class="form-label" for="user_role">Role</label>
                    <select class="form-select" name="role_id" id="user_role" required>
                        <option value="">Select role</option>
                        <?php foreach ($roles as $role): ?>
                            <option value="<?= (int) $role['role_id'] ?>"><?= e($role['role_name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="mb-0">
                    <label class="form-label" for="user_password">Temporary password</label>
                    <input class="form-control" type="text" name="password" id="user_password" required minlength="8">
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-primary">Create</button>
            </div>
        </form>
    </div>
</div>

<?php page_end(); ?>
