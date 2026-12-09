<?php
/**
 * Super-admin: manage query categories.
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/layout.php';

require_role(['super_admin']);

$pdo = db();
$errors = [];
$success = flash_get('success');
$priorities = priority_filter_options();

$offices = $pdo->query(
    'SELECT office_id, office_name FROM offices WHERE is_active = 1 ORDER BY office_name'
)->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_check()) {
        $errors[] = 'Invalid session token. Please try again.';
    } else {
        $action = (string) ($_POST['action'] ?? '');

        try {
            if ($action === 'save') {
                $categoryId = (int) ($_POST['category_id'] ?? 0);
                $name = trim((string) ($_POST['category_name'] ?? ''));
                $officeId = (int) ($_POST['office_id'] ?? 0);
                $priority = trim((string) ($_POST['default_priority'] ?? ''));

                if ($name === '') {
                    $errors[] = 'Category name is required.';
                }
                if ($officeId <= 0) {
                    $errors[] = 'Please select an office.';
                }
                if (!array_key_exists($priority, $priorities)) {
                    $errors[] = 'Please select a valid priority.';
                }

                if ($errors === []) {
                    if ($categoryId > 0) {
                        $stmt = $pdo->prepare(
                            'UPDATE query_categories
                             SET category_name = :name, office_id = :office_id, default_priority = :priority
                             WHERE category_id = :id'
                        );
                        $stmt->execute([
                            ':name'      => $name,
                            ':office_id' => $officeId,
                            ':priority'  => $priority,
                            ':id'        => $categoryId,
                        ]);
                        flash_set('success', 'Category updated.');
                    } else {
                        $stmt = $pdo->prepare(
                            'INSERT INTO query_categories (category_name, office_id, default_priority, is_active)
                             VALUES (:name, :office_id, :priority, 1)'
                        );
                        $stmt->execute([
                            ':name'      => $name,
                            ':office_id' => $officeId,
                            ':priority'  => $priority,
                        ]);
                        flash_set('success', 'Category created.');
                    }
                    header('Location: ' . base_path('admin/categories.php'));
                    exit;
                }
            } elseif ($action === 'deactivate') {
                $categoryId = (int) ($_POST['category_id'] ?? 0);
                $stmt = $pdo->prepare(
                    'UPDATE query_categories SET is_active = 0 WHERE category_id = :id'
                );
                $stmt->execute([':id' => $categoryId]);
                flash_set('success', 'Category deactivated.');
                header('Location: ' . base_path('admin/categories.php'));
                exit;
            } elseif ($action === 'activate') {
                $categoryId = (int) ($_POST['category_id'] ?? 0);
                $stmt = $pdo->prepare(
                    'UPDATE query_categories SET is_active = 1 WHERE category_id = :id'
                );
                $stmt->execute([':id' => $categoryId]);
                flash_set('success', 'Category activated.');
                header('Location: ' . base_path('admin/categories.php'));
                exit;
            } else {
                $errors[] = 'Unknown action.';
            }
        } catch (Throwable $e) {
            $errors[] = 'Could not save category. The name may already exist.';
        }
    }
}

$categories = $pdo->query(
    'SELECT c.category_id, c.category_name, c.default_priority, c.is_active, c.office_id,
            o.office_name
     FROM query_categories c
     INNER JOIN offices o ON o.office_id = c.office_id
     ORDER BY c.is_active DESC, c.category_name'
)->fetchAll();

$addCategoryBtn = '<button class="btn btn-primary" type="button" data-bs-toggle="modal" data-bs-target="#categoryModal"'
    . ' data-id="0" data-name="" data-office="" data-priority="normal">'
    . '<i class="bi bi-plus-lg" aria-hidden="true"></i> Add category</button>';

page_start('Categories', 'Query types routed to offices');
page_header(
    'Categories',
    'Deactivated categories are hidden from the student submit form.',
    $addCategoryBtn
);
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
    <?php if ($categories === []): ?>
        <?= empty_state('bi-tags', 'No categories yet', 'Add a category and assign it to an office.') ?>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table-ufms">
                <thead>
                <tr>
                    <th>Name</th>
                    <th>Office</th>
                    <th>Default priority</th>
                    <th>Status</th>
                    <th></th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($categories as $cat): ?>
                    <tr>
                        <td><?= e($cat['category_name']) ?></td>
                        <td><?= e($cat['office_name']) ?></td>
                        <td><?= priority_badge($cat['default_priority']) ?></td>
                        <td><?= active_badge((int) $cat['is_active'] === 1) ?></td>
                        <td class="text-end text-nowrap">
                            <button class="btn-icon-action" type="button" title="Edit"
                                    data-bs-toggle="modal" data-bs-target="#categoryModal"
                                    data-id="<?= (int) $cat['category_id'] ?>"
                                    data-name="<?= e($cat['category_name']) ?>"
                                    data-office="<?= (int) $cat['office_id'] ?>"
                                    data-priority="<?= e($cat['default_priority']) ?>">
                                <i class="bi bi-pencil" aria-hidden="true"></i>
                            </button>
                            <?php if ((int) $cat['is_active'] === 1): ?>
                                <form class="d-inline" method="post" action="<?= e(base_path('admin/categories.php')) ?>"
                                      onsubmit="return confirm('Deactivate this category?');">
                                    <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                                    <input type="hidden" name="action" value="deactivate">
                                    <input type="hidden" name="category_id" value="<?= (int) $cat['category_id'] ?>">
                                    <button class="btn-icon-action danger" type="submit" title="Deactivate">
                                        <i class="bi bi-slash-circle" aria-hidden="true"></i>
                                    </button>
                                </form>
                            <?php else: ?>
                                <form class="d-inline" method="post" action="<?= e(base_path('admin/categories.php')) ?>">
                                    <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                                    <input type="hidden" name="action" value="activate">
                                    <input type="hidden" name="category_id" value="<?= (int) $cat['category_id'] ?>">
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

<div class="modal fade" id="categoryModal" tabindex="-1" aria-labelledby="categoryModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <form class="modal-content" method="post" action="<?= e(base_path('admin/categories.php')) ?>">
            <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="action" value="save">
            <input type="hidden" name="category_id" id="cat_id" value="0">
            <div class="modal-header">
                <h5 class="modal-title" id="categoryModalLabel">Category</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label" for="cat_name">Name</label>
                    <input class="form-control" type="text" name="category_name" id="cat_name" required maxlength="120">
                </div>
                <div class="mb-3">
                    <label class="form-label" for="cat_office">Office</label>
                    <select class="form-select" name="office_id" id="cat_office" required>
                        <option value="">Select office</option>
                        <?php foreach ($offices as $office): ?>
                            <option value="<?= (int) $office['office_id'] ?>"><?= e($office['office_name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="mb-0">
                    <label class="form-label" for="cat_priority">Default priority</label>
                    <select class="form-select" name="default_priority" id="cat_priority" required>
                        <?php foreach ($priorities as $code => $label): ?>
                            <option value="<?= e($code) ?>"><?= e($label) ?></option>
                        <?php endforeach; ?>
                    </select>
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
document.getElementById('categoryModal').addEventListener('show.bs.modal', function (event) {
    var btn = event.relatedTarget;
    if (!btn) return;
    document.getElementById('cat_id').value = btn.getAttribute('data-id') || '0';
    document.getElementById('cat_name').value = btn.getAttribute('data-name') || '';
    document.getElementById('cat_office').value = btn.getAttribute('data-office') || '';
    document.getElementById('cat_priority').value = btn.getAttribute('data-priority') || 'normal';
    document.getElementById('categoryModalLabel').textContent =
        (btn.getAttribute('data-id') === '0') ? 'Add category' : 'Edit category';
});
</script>

<?php page_end(); ?>
