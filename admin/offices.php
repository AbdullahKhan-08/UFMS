<?php
/**
 * Super-admin: manage offices and office_staff membership.
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/layout.php';

require_role(['super_admin']);

$pdo = db();
$errors = [];
$success = flash_get('success');

$headCandidates = $pdo->query(
    "SELECT u.user_id, u.name, u.email
     FROM users u
     INNER JOIN roles r ON r.role_id = u.role_id
     WHERE u.is_active = 1 AND r.role_name <> 'student'
     ORDER BY u.name"
)->fetchAll();

$staffCandidates = $headCandidates;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_check()) {
        $errors[] = 'Invalid session token. Please try again.';
    } else {
        $action = (string) ($_POST['action'] ?? '');

        try {
            if ($action === 'save_office') {
                $officeId = (int) ($_POST['office_id'] ?? 0);
                $name = trim((string) ($_POST['office_name'] ?? ''));
                $email = trim((string) ($_POST['email'] ?? ''));
                $headId = (int) ($_POST['office_head_id'] ?? 0);
                $isDefault = isset($_POST['is_default']) ? 1 : 0;

                if ($name === '') {
                    $errors[] = 'Office name is required.';
                }
                if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                    $errors[] = 'Office email is not valid.';
                }

                if ($errors === []) {
                    $pdo->beginTransaction();

                    if ($isDefault === 1) {
                        // Only one default office at a time.
                        $pdo->exec('UPDATE offices SET is_default = 0');
                    }

                    if ($officeId > 0) {
                        $stmt = $pdo->prepare(
                            'UPDATE offices
                             SET office_name = :name,
                                 email = :email,
                                 office_head_id = :head_id,
                                 is_default = :is_default
                             WHERE office_id = :id'
                        );
                        $stmt->execute([
                            ':name'       => $name,
                            ':email'      => $email !== '' ? $email : null,
                            ':head_id'    => $headId > 0 ? $headId : null,
                            ':is_default' => $isDefault,
                            ':id'         => $officeId,
                        ]);
                        flash_set('success', 'Office updated.');
                    } else {
                        $stmt = $pdo->prepare(
                            'INSERT INTO offices (office_name, email, office_head_id, is_default, is_active)
                             VALUES (:name, :email, :head_id, :is_default, 1)'
                        );
                        $stmt->execute([
                            ':name'       => $name,
                            ':email'      => $email !== '' ? $email : null,
                            ':head_id'    => $headId > 0 ? $headId : null,
                            ':is_default' => $isDefault,
                        ]);
                        flash_set('success', 'Office created.');
                    }

                    $pdo->commit();
                    header('Location: ' . base_path('admin/offices.php'));
                    exit;
                }
            } elseif ($action === 'deactivate_office') {
                $officeId = (int) ($_POST['office_id'] ?? 0);
                $stmt = $pdo->prepare(
                    'UPDATE offices SET is_active = 0, is_default = 0 WHERE office_id = :id'
                );
                $stmt->execute([':id' => $officeId]);
                flash_set('success', 'Office deactivated.');
                header('Location: ' . base_path('admin/offices.php'));
                exit;
            } elseif ($action === 'activate_office') {
                $officeId = (int) ($_POST['office_id'] ?? 0);
                $stmt = $pdo->prepare('UPDATE offices SET is_active = 1 WHERE office_id = :id');
                $stmt->execute([':id' => $officeId]);
                flash_set('success', 'Office activated.');
                header('Location: ' . base_path('admin/offices.php'));
                exit;
            } elseif ($action === 'add_staff') {
                $officeId = (int) ($_POST['office_id'] ?? 0);
                $userId = (int) ($_POST['user_id'] ?? 0);
                $staffRole = (string) ($_POST['staff_role'] ?? '');
                if (!in_array($staffRole, ['operator', 'incharge'], true)) {
                    $errors[] = 'Staff role must be operator or in-charge.';
                } elseif ($officeId <= 0 || $userId <= 0) {
                    $errors[] = 'Office and user are required.';
                } else {
                    $stmt = $pdo->prepare(
                        'INSERT INTO office_staff (office_id, user_id, staff_role)
                         VALUES (:office_id, :user_id, :staff_role)
                         ON DUPLICATE KEY UPDATE staff_role = VALUES(staff_role)'
                    );
                    $stmt->execute([
                        ':office_id'  => $officeId,
                        ':user_id'    => $userId,
                        ':staff_role' => $staffRole,
                    ]);
                    flash_set('success', 'Staff member saved.');
                    header('Location: ' . base_path('admin/offices.php#office-' . $officeId));
                    exit;
                }
            } elseif ($action === 'update_staff_role') {
                $officeId = (int) ($_POST['office_id'] ?? 0);
                $userId = (int) ($_POST['user_id'] ?? 0);
                $staffRole = (string) ($_POST['staff_role'] ?? '');
                if (!in_array($staffRole, ['operator', 'incharge'], true)) {
                    $errors[] = 'Staff role must be operator or in-charge.';
                } else {
                    $stmt = $pdo->prepare(
                        'UPDATE office_staff SET staff_role = :staff_role
                         WHERE office_id = :office_id AND user_id = :user_id'
                    );
                    $stmt->execute([
                        ':staff_role' => $staffRole,
                        ':office_id'  => $officeId,
                        ':user_id'    => $userId,
                    ]);
                    flash_set('success', 'Staff role updated.');
                    header('Location: ' . base_path('admin/offices.php#office-' . $officeId));
                    exit;
                }
            } elseif ($action === 'remove_staff') {
                $officeId = (int) ($_POST['office_id'] ?? 0);
                $userId = (int) ($_POST['user_id'] ?? 0);
                $stmt = $pdo->prepare(
                    'DELETE FROM office_staff WHERE office_id = :office_id AND user_id = :user_id'
                );
                $stmt->execute([':office_id' => $officeId, ':user_id' => $userId]);
                flash_set('success', 'Staff member removed.');
                header('Location: ' . base_path('admin/offices.php#office-' . $officeId));
                exit;
            } else {
                $errors[] = 'Unknown action.';
            }
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $errors[] = 'Could not save office changes. The name may already exist.';
        }
    }
}

$offices = $pdo->query(
    'SELECT o.office_id, o.office_name, o.email, o.is_default, o.is_active, o.office_head_id,
            h.name AS head_name,
            (SELECT COUNT(*) FROM office_staff os WHERE os.office_id = o.office_id) AS staff_count
     FROM offices o
     LEFT JOIN users h ON h.user_id = o.office_head_id
     ORDER BY o.is_active DESC, o.office_name'
)->fetchAll();

$staffByOffice = [];
$staffStmt = $pdo->query(
    'SELECT os.office_id, os.user_id, os.staff_role, u.name, u.email
     FROM office_staff os
     INNER JOIN users u ON u.user_id = os.user_id
     ORDER BY u.name'
);
while ($row = $staffStmt->fetch()) {
    $staffByOffice[(int) $row['office_id']][] = $row;
}

$addOfficeBtn = '<button class="btn btn-primary" type="button" data-bs-toggle="modal" data-bs-target="#officeModal"'
    . ' data-id="0" data-name="" data-email="" data-head="" data-default="0">'
    . '<i class="bi bi-plus-lg" aria-hidden="true"></i> Add office</button>';

page_start('Offices', 'Facilitation units and staff');
page_header('Offices', 'Only one office can be the default fallback.', $addOfficeBtn);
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

<?php if ($offices === []): ?>
    <div class="ufms-card p-3">
        <?= empty_state('bi-building', 'No offices yet', 'Add an office to route queries and assign staff.') ?>
    </div>
<?php endif; ?>

<?php foreach ($offices as $office): ?>
    <?php $oid = (int) $office['office_id']; ?>
    <div class="ufms-card p-3 mb-3" id="office-<?= $oid ?>">
        <div class="content-header mb-3">
            <div class="content-header-text">
                <h3 class="content-header-title h5 mb-1">
                    <?= e($office['office_name']) ?>
                    <?php if ((int) $office['is_default'] === 1): ?>
                        <span class="badge-soft badge-status-assigned ms-1">Default</span>
                    <?php endif; ?>
                </h3>
                <p class="content-header-sub mb-0">
                    <?= e($office['email'] ?: 'No email') ?>
                    · Head: <?= e($office['head_name'] ?: '—') ?>
                    · Staff: <?= (int) $office['staff_count'] ?>
                </p>
            </div>
            <div class="content-header-actions d-flex align-items-center gap-1 flex-wrap">
                <?= active_badge((int) $office['is_active'] === 1) ?>
                <button class="btn-icon-action" type="button" title="Edit"
                        data-bs-toggle="modal" data-bs-target="#officeModal"
                        data-id="<?= $oid ?>"
                        data-name="<?= e($office['office_name']) ?>"
                        data-email="<?= e((string) $office['email']) ?>"
                        data-head="<?= (int) ($office['office_head_id'] ?? 0) ?>"
                        data-default="<?= (int) $office['is_default'] ?>">
                    <i class="bi bi-pencil" aria-hidden="true"></i>
                </button>
                <?php if ((int) $office['is_active'] === 1): ?>
                    <form class="d-inline" method="post" action="<?= e(base_path('admin/offices.php')) ?>"
                          onsubmit="return confirm('Deactivate this office?');">
                        <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                        <input type="hidden" name="action" value="deactivate_office">
                        <input type="hidden" name="office_id" value="<?= $oid ?>">
                        <button class="btn-icon-action danger" type="submit" title="Deactivate">
                            <i class="bi bi-slash-circle" aria-hidden="true"></i>
                        </button>
                    </form>
                <?php else: ?>
                    <form class="d-inline" method="post" action="<?= e(base_path('admin/offices.php')) ?>">
                        <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                        <input type="hidden" name="action" value="activate_office">
                        <input type="hidden" name="office_id" value="<?= $oid ?>">
                        <button class="btn-icon-action" type="submit" title="Activate">
                            <i class="bi bi-check2" aria-hidden="true"></i>
                        </button>
                    </form>
                <?php endif; ?>
            </div>
        </div>

        <h4 class="h6 text-muted text-uppercase small mb-2">Staff</h4>
        <?php $staff = $staffByOffice[$oid] ?? []; ?>
        <?php if ($staff === []): ?>
            <?= empty_state('bi-person-badge', 'No staff assigned', 'Add an operator or in-charge below.') ?>
        <?php else: ?>
            <div class="table-responsive mb-3">
                <table class="table-ufms">
                    <thead>
                    <tr>
                        <th>Name</th>
                        <th>Email</th>
                        <th>Role</th>
                        <th></th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($staff as $member): ?>
                        <tr>
                            <td><?= e($member['name']) ?></td>
                            <td><?= e($member['email']) ?></td>
                            <td>
                                <form class="d-flex gap-2 align-items-center flex-wrap" method="post"
                                      action="<?= e(base_path('admin/offices.php')) ?>">
                                    <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                                    <input type="hidden" name="action" value="update_staff_role">
                                    <input type="hidden" name="office_id" value="<?= $oid ?>">
                                    <input type="hidden" name="user_id" value="<?= (int) $member['user_id'] ?>">
                                    <select class="form-select form-select-sm" name="staff_role" style="max-width: 10rem;">
                                        <option value="operator" <?= $member['staff_role'] === 'operator' ? 'selected' : '' ?>>operator</option>
                                        <option value="incharge" <?= $member['staff_role'] === 'incharge' ? 'selected' : '' ?>>incharge</option>
                                    </select>
                                    <button class="btn-icon-action" type="submit" title="Save role">
                                        <i class="bi bi-check2" aria-hidden="true"></i>
                                    </button>
                                </form>
                            </td>
                            <td class="text-end">
                                <form class="d-inline" method="post" action="<?= e(base_path('admin/offices.php')) ?>"
                                      onsubmit="return confirm('Remove this staff member?');">
                                    <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                                    <input type="hidden" name="action" value="remove_staff">
                                    <input type="hidden" name="office_id" value="<?= $oid ?>">
                                    <input type="hidden" name="user_id" value="<?= (int) $member['user_id'] ?>">
                                    <button class="btn-icon-action danger" type="submit" title="Remove">
                                        <i class="bi bi-slash-circle" aria-hidden="true"></i>
                                    </button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>

        <form class="row g-2 align-items-end border-top pt-3" method="post"
              action="<?= e(base_path('admin/offices.php')) ?>">
            <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="action" value="add_staff">
            <input type="hidden" name="office_id" value="<?= $oid ?>">
            <div class="col-md-6">
                <label class="form-label">Add staff</label>
                <select class="form-select" name="user_id" required>
                    <option value="">Select user</option>
                    <?php foreach ($staffCandidates as $cand): ?>
                        <option value="<?= (int) $cand['user_id'] ?>">
                            <?= e($cand['name'] . ' (' . $cand['email'] . ')') ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label">Staff role</label>
                <select class="form-select" name="staff_role" required>
                    <option value="operator">operator</option>
                    <option value="incharge">incharge</option>
                </select>
            </div>
            <div class="col-md-3">
                <button class="btn btn-primary w-100" type="submit">
                    <i class="bi bi-plus-lg" aria-hidden="true"></i> Add
                </button>
            </div>
        </form>
    </div>
<?php endforeach; ?>

<div class="modal fade" id="officeModal" tabindex="-1" aria-labelledby="officeModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <form class="modal-content" method="post" action="<?= e(base_path('admin/offices.php')) ?>">
            <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="action" value="save_office">
            <input type="hidden" name="office_id" id="office_id" value="0">
            <div class="modal-header">
                <h5 class="modal-title" id="officeModalLabel">Office</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label" for="office_name">Name</label>
                    <input class="form-control" type="text" name="office_name" id="office_name" required maxlength="120">
                </div>
                <div class="mb-3">
                    <label class="form-label" for="office_email">Email</label>
                    <input class="form-control" type="email" name="email" id="office_email" maxlength="150">
                </div>
                <div class="mb-3">
                    <label class="form-label" for="office_head_id">Head</label>
                    <select class="form-select" name="office_head_id" id="office_head_id">
                        <option value="0">None</option>
                        <?php foreach ($headCandidates as $cand): ?>
                            <option value="<?= (int) $cand['user_id'] ?>">
                                <?= e($cand['name'] . ' (' . $cand['email'] . ')') ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-check">
                    <input class="form-check-input" type="checkbox" name="is_default" value="1" id="office_is_default">
                    <label class="form-check-label" for="office_is_default">Default fallback office</label>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-primary">Save</button>
            </div>
        </form>
    </div>
</div>

<script>
document.getElementById('officeModal').addEventListener('show.bs.modal', function (event) {
    var btn = event.relatedTarget;
    if (!btn) return;
    document.getElementById('office_id').value = btn.getAttribute('data-id') || '0';
    document.getElementById('office_name').value = btn.getAttribute('data-name') || '';
    document.getElementById('office_email').value = btn.getAttribute('data-email') || '';
    document.getElementById('office_head_id').value = btn.getAttribute('data-head') || '0';
    document.getElementById('office_is_default').checked = btn.getAttribute('data-default') === '1';
    document.getElementById('officeModalLabel').textContent =
        (btn.getAttribute('data-id') === '0') ? 'Add office' : 'Edit office';
});
</script>

<?php page_end(); ?>
