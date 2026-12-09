<?php
/**
 * Full office ticket list with search, filters, and pagination.
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/layout.php';
require_once __DIR__ . '/../includes/functions.php';

require_role(['office_operator', 'office_incharge']);

$officeIds = current_office_ids();
$q = trim((string) ($_GET['q'] ?? ''));
$status = trim((string) ($_GET['status'] ?? ''));
$priority = trim((string) ($_GET['priority'] ?? ''));
$page = max(1, (int) ($_GET['page'] ?? 1));
$perPage = 15;

$statusOptions = status_filter_options();
$priorityOptions = priority_filter_options();
if ($status !== '' && !array_key_exists($status, $statusOptions)) {
    $status = '';
}
if ($priority !== '' && !array_key_exists($priority, $priorityOptions)) {
    $priority = '';
}

$total = 0;
$tickets = [];
$totalPages = 1;

if ($officeIds !== []) {
    $in = sql_int_in($officeIds, 'oid');
    $pdo = db();

    $where = ' WHERE t.current_office_id IN (' . $in['sql'] . ')';
    $params = $in['params'];

    if ($q !== '') {
        $where .= ' AND (t.reference_no LIKE :q OR t.subject LIKE :q OR su.name LIKE :q)';
        $params[':q'] = '%' . $q . '%';
    }
    if ($status !== '') {
        $where .= ' AND t.status = :status';
        $params[':status'] = $status;
    }
    if ($priority !== '') {
        $where .= ' AND t.priority = :priority';
        $params[':priority'] = $priority;
    }

    $from = ' FROM tickets t
              INNER JOIN students s ON s.student_id = t.student_id
              INNER JOIN users su ON su.user_id = s.user_id';

    $countStmt = $pdo->prepare('SELECT COUNT(*)' . $from . $where);
    $countStmt->execute($params);
    $total = (int) $countStmt->fetchColumn();
    $totalPages = max(1, (int) ceil($total / $perPage));
    if ($page > $totalPages) {
        $page = $totalPages;
    }
    $offset = ($page - 1) * $perPage;

    $listSql = 'SELECT t.ticket_id, t.reference_no, t.subject, t.priority, t.status, t.deadline_at,
                       su.name AS student_name'
        . $from . $where
        . ' ORDER BY t.created_at DESC LIMIT ' . (int) $perPage . ' OFFSET ' . (int) $offset;

    $listStmt = $pdo->prepare($listSql);
    $listStmt->execute($params);
    $tickets = $listStmt->fetchAll();
}

$queryBase = [
    'q'        => $q,
    'status'   => $status,
    'priority' => $priority,
];

page_start('Queries');
?>

<form class="ufms-card p-3 mb-3" method="get" action="<?= e(base_path('office/tickets.php')) ?>">
    <div class="row g-2 align-items-end">
        <div class="col-md-4">
            <label class="form-label" for="q">Search</label>
            <input class="form-control" type="search" id="q" name="q"
                   value="<?= e($q) ?>" placeholder="Reference, subject or student">
        </div>
        <div class="col-md-3">
            <label class="form-label" for="status">Status</label>
            <select class="form-select" id="status" name="status">
                <option value="">All statuses</option>
                <?php foreach ($statusOptions as $code => $label): ?>
                    <option value="<?= e($code) ?>" <?= $status === $code ? 'selected' : '' ?>>
                        <?= e($label) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-3">
            <label class="form-label" for="priority">Priority</label>
            <select class="form-select" id="priority" name="priority">
                <option value="">All priorities</option>
                <?php foreach ($priorityOptions as $code => $label): ?>
                    <option value="<?= e($code) ?>" <?= $priority === $code ? 'selected' : '' ?>>
                        <?= e($label) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-2">
            <button class="btn btn-primary w-100" type="submit">Filter</button>
        </div>
    </div>
</form>

<div class="ufms-card p-3">
    <?php if ($officeIds === []): ?>
        <p class="text-muted mb-0">You are not assigned to any office.</p>
    <?php elseif ($tickets === []): ?>
        <p class="text-muted mb-0">No queries match your filters.</p>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table-ufms">
                <thead>
                <tr>
                    <th>Reference</th>
                    <th>Subject</th>
                    <th>Student</th>
                    <th>Priority</th>
                    <th>Status</th>
                    <th>Deadline</th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($tickets as $row): ?>
                    <tr>
                        <td>
                            <a href="<?= e(base_path('office/ticket.php?id=' . (int) $row['ticket_id'])) ?>">
                                <?= e($row['reference_no']) ?>
                            </a>
                        </td>
                        <td><?= e($row['subject']) ?></td>
                        <td><?= e($row['student_name']) ?></td>
                        <td><?= priority_badge($row['priority']) ?></td>
                        <td><?= status_badge($row['status']) ?></td>
                        <td><?= e(format_datetime($row['deadline_at'])) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <?php if ($totalPages > 1): ?>
            <nav class="mt-3" aria-label="Queries pagination">
                <ul class="pagination pagination-sm mb-0">
                    <?php for ($p = 1; $p <= $totalPages; $p++): ?>
                        <?php
                        $linkParams = $queryBase;
                        $linkParams['page'] = (string) $p;
                        $href = base_path('office/tickets.php?' . http_build_query($linkParams));
                        ?>
                        <li class="page-item <?= $p === $page ? 'active' : '' ?>">
                            <a class="page-link" href="<?= e($href) ?>"><?= $p ?></a>
                        </li>
                    <?php endfor; ?>
                </ul>
            </nav>
            <p class="text-muted small mb-0 mt-2">
                Showing page <?= (int) $page ?> of <?= (int) $totalPages ?> (<?= (int) $total ?> total)
            </p>
        <?php endif; ?>
    <?php endif; ?>
</div>

<?php page_end(); ?>
