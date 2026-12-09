<?php
/**
 * Student dashboard: My Queries — stats strip, filters, paginated table.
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

$pdo = db();
$q = trim((string) ($_GET['q'] ?? ''));
$status = trim((string) ($_GET['status'] ?? ''));
$page = max(1, (int) ($_GET['page'] ?? 1));
$perPage = 10;
$statusOptions = status_filter_options();
if ($status !== '' && !array_key_exists($status, $statusOptions)) {
    $status = '';
}

$countsStmt = $pdo->prepare(
    'SELECT
        SUM(CASE WHEN status IN (\'new\', \'assigned\', \'in_progress\', \'reopened\') THEN 1 ELSE 0 END) AS in_progress_count,
        SUM(CASE WHEN status = \'awaiting_student\' THEN 1 ELSE 0 END) AS awaiting_count,
        SUM(CASE WHEN status IN (\'resolved\', \'closed\') THEN 1 ELSE 0 END) AS resolved_count
     FROM tickets
     WHERE student_id = :student_id'
);
$countsStmt->execute([':student_id' => $studentId]);
$counts = $countsStmt->fetch() ?: [];

$where = ' WHERE t.student_id = :student_id';
$params = [':student_id' => $studentId];
if ($q !== '') {
    $where .= ' AND (t.reference_no LIKE :q OR t.subject LIKE :q OR t.description LIKE :q)';
    $params[':q'] = '%' . $q . '%';
}
if ($status !== '') {
    $where .= ' AND t.status = :status';
    $params[':status'] = $status;
}

$countStmt = $pdo->prepare(
    'SELECT COUNT(*) FROM tickets t' . $where
);
$countStmt->execute($params);
$total = (int) $countStmt->fetchColumn();
$totalPages = max(1, (int) ceil($total / $perPage));
if ($page > $totalPages) {
    $page = $totalPages;
}
$offset = ($page - 1) * $perPage;

$listStmt = $pdo->prepare(
    'SELECT t.ticket_id, t.reference_no, t.subject, t.description, t.status, t.deadline_at,
            c.category_name
     FROM tickets t
     INNER JOIN query_categories c ON c.category_id = t.category_id'
    . $where
    . ' ORDER BY t.created_at DESC LIMIT ' . (int) $perPage . ' OFFSET ' . (int) $offset
);
$listStmt->execute($params);
$rows = $listStmt->fetchAll();

$trackBox = '<form class="d-flex gap-2" method="get" action="' . e(base_path('student/track.php')) . '">'
    . '<div class="search-field">'
    . '<i class="bi bi-search" aria-hidden="true"></i>'
    . '<input class="form-control form-control-sm" type="search" name="ref" placeholder="Track by reference number" aria-label="Track by reference number" style="min-width:200px">'
    . '</div>'
    . '<button class="btn btn-outline-secondary btn-sm" type="submit">Track</button>'
    . '</form>';

page_start('My Queries', 'Track and manage your facilitation requests');
page_header('My Queries', 'Search, filter and open your tickets', $trackBox);
?>

<div class="stat-strip">
    <div class="stat-strip-cell">
        <span class="stat-icon"><i class="bi bi-hourglass-split" aria-hidden="true"></i></span>
        <div>
            <div class="stat-label">In progress</div>
            <div class="stat-value"><?= (int) ($counts['in_progress_count'] ?? 0) ?></div>
        </div>
    </div>
    <div class="stat-strip-cell">
        <span class="stat-icon"><i class="bi bi-chat-dots" aria-hidden="true"></i></span>
        <div>
            <div class="stat-label">Awaiting my reply</div>
            <div class="stat-value"><?= (int) ($counts['awaiting_count'] ?? 0) ?></div>
        </div>
    </div>
    <div class="stat-strip-cell">
        <span class="stat-icon"><i class="bi bi-check2-circle" aria-hidden="true"></i></span>
        <div>
            <div class="stat-label">Resolved</div>
            <div class="stat-value"><?= (int) ($counts['resolved_count'] ?? 0) ?></div>
        </div>
    </div>
    <div class="stat-strip-action">
        <a class="btn btn-primary" href="<?= e(base_path('student/submit.php')) ?>">
            <i class="bi bi-plus-lg" aria-hidden="true"></i> New query
        </a>
    </div>
</div>

<div class="ufms-card p-3">
    <form class="row g-2 align-items-end mb-3" method="get" action="<?= e(base_path('student/dashboard.php')) ?>">
        <div class="col-md-6">
            <label class="form-label" for="q">Search</label>
            <div class="search-field">
                <i class="bi bi-search" aria-hidden="true"></i>
                <input class="form-control" type="search" id="q" name="q"
                       value="<?= e($q) ?>" placeholder="Reference, subject or description">
            </div>
        </div>
        <div class="col-md-4">
            <label class="form-label" for="status">Status</label>
            <select class="form-select" id="status" name="status">
                <option value="">All statuses</option>
                <?php foreach ($statusOptions as $code => $label): ?>
                    <option value="<?= e($code) ?>" <?= $status === $code ? 'selected' : '' ?>><?= e($label) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-2">
            <button class="btn btn-primary w-100" type="submit">Filter</button>
        </div>
    </form>

    <?php if ($rows === []): ?>
        <?= empty_state('bi-inbox', 'No queries yet', 'Submit a query to get started with UFMS.') ?>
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
        render_pagination('student/dashboard.php', [
            'q' => $q,
            'status' => $status,
        ], $page, $totalPages);
        ?>
    <?php endif; ?>
</div>

<?php page_end(); ?>
