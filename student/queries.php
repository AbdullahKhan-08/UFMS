<?php
/**
 * List the student's queries with search and status filter.
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/layout.php';

require_role(['student']);

$studentId = current_student_id();
if ($studentId === null) {
    http_response_code(403);
    echo 'Student profile not found.';
    exit;
}

$q = trim((string) ($_GET['q'] ?? ''));
$status = trim((string) ($_GET['status'] ?? ''));
$page = max(1, (int) ($_GET['page'] ?? 1));
$perPage = 15;
$options = status_filter_options();
if ($status !== '' && !array_key_exists($status, $options)) {
    $status = '';
}

$where = ' WHERE t.student_id = :student_id';
$params = [':student_id' => $studentId];

if ($q !== '') {
    $where .= ' AND (t.reference_no LIKE :q OR t.subject LIKE :q)';
    $params[':q'] = '%' . $q . '%';
}
if ($status !== '') {
    $where .= ' AND t.status = :status';
    $params[':status'] = $status;
}

$pdo = db();
$countStmt = $pdo->prepare('SELECT COUNT(*) FROM tickets t' . $where);
$countStmt->execute($params);
$total = (int) $countStmt->fetchColumn();
$totalPages = max(1, (int) ceil($total / $perPage));
if ($page > $totalPages) {
    $page = $totalPages;
}
$offset = ($page - 1) * $perPage;

$sql = 'SELECT t.ticket_id, t.reference_no, t.subject, t.description, t.status, t.deadline_at, t.created_at,
               c.category_name
        FROM tickets t
        INNER JOIN query_categories c ON c.category_id = t.category_id'
    . $where
    . ' ORDER BY t.created_at DESC LIMIT ' . (int) $perPage . ' OFFSET ' . (int) $offset;

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$rows = $stmt->fetchAll();

page_start('My queries', 'All of your facilitation requests');
page_header(
    'My queries',
    'Filter by status or search by reference',
    '<a class="btn btn-primary" href="' . e(base_path('student/submit.php')) . '"><i class="bi bi-plus-lg"></i> New query</a>'
);
?>

<div class="ufms-card p-3">
    <form class="row g-2 align-items-end mb-3" method="get" action="<?= e(base_path('student/queries.php')) ?>">
        <div class="col-md-6">
            <label class="form-label" for="q">Search</label>
            <div class="search-field">
                <i class="bi bi-search" aria-hidden="true"></i>
                <input class="form-control" type="search" id="q" name="q"
                       value="<?= e($q) ?>" placeholder="Reference or subject">
            </div>
        </div>
        <div class="col-md-4">
            <label class="form-label" for="status">Status</label>
            <select class="form-select" id="status" name="status">
                <option value="">All statuses</option>
                <?php foreach ($options as $code => $label): ?>
                    <option value="<?= e($code) ?>" <?= $status === $code ? 'selected' : '' ?>><?= e($label) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-2">
            <button class="btn btn-primary w-100" type="submit">Filter</button>
        </div>
    </form>

    <?php if ($rows === []): ?>
        <?= empty_state('bi-inbox', 'No queries match', 'Try another search or submit a new query.') ?>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table-ufms">
                <thead>
                <tr>
                    <th>Reference</th>
                    <th>Status</th>
                    <th>Category</th>
                    <th>Description</th>
                    <th>Expected date</th>
                    <th></th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($rows as $row): ?>
                    <tr>
                        <td>
                            <a class="ref-link" href="<?= e(base_path('student/ticket.php?id=' . (int) $row['ticket_id'])) ?>">
                                <?= e($row['reference_no']) ?>
                            </a>
                        </td>
                        <td><?= status_badge($row['status']) ?></td>
                        <td><?= e($row['category_name']) ?></td>
                        <td><div class="clamp-2"><?= e($row['description']) ?></div></td>
                        <td><?= e(format_datetime($row['deadline_at'])) ?></td>
                        <td><?= chevron_link(base_path('student/ticket.php?id=' . (int) $row['ticket_id'])) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php
        render_pagination('student/queries.php', [
            'q' => $q,
            'status' => $status,
        ], $page, $totalPages);
        ?>
    <?php endif; ?>
</div>

<?php page_end(); ?>
