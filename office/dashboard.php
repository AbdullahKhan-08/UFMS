<?php
/**
 * Office staff dashboard: workload cards + latest office tickets.
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/layout.php';
require_once __DIR__ . '/../includes/functions.php';

require_role(['office_operator', 'office_incharge']);

$officeIds = current_office_ids();
$q = trim((string) ($_GET['q'] ?? ''));
$status = trim((string) ($_GET['status'] ?? ''));
$statusOptions = status_filter_options();
if ($status !== '' && !array_key_exists($status, $statusOptions)) {
    $status = '';
}

$counts = [
    'new_assigned' => 0,
    'in_progress'  => 0,
    'due_soon'     => 0,
    'overdue'      => 0,
];
$tickets = [];

if ($officeIds !== []) {
    $in = sql_int_in($officeIds, 'oid');
    $pdo = db();

    $countSql = 'SELECT
            SUM(CASE WHEN status IN (\'new\', \'assigned\') THEN 1 ELSE 0 END) AS new_assigned,
            SUM(CASE WHEN status = \'in_progress\' THEN 1 ELSE 0 END) AS in_progress,
            SUM(CASE
                WHEN status NOT IN (\'resolved\', \'closed\')
                     AND deadline_at IS NOT NULL
                     AND deadline_at >= NOW()
                     AND deadline_at <= DATE_ADD(NOW(), INTERVAL 24 HOUR)
                THEN 1 ELSE 0 END) AS due_soon,
            SUM(CASE
                WHEN status NOT IN (\'resolved\', \'closed\')
                     AND deadline_at IS NOT NULL
                     AND deadline_at < NOW()
                THEN 1 ELSE 0 END) AS overdue
         FROM tickets
         WHERE current_office_id IN (' . $in['sql'] . ')';

    $countStmt = $pdo->prepare($countSql);
    $countStmt->execute($in['params']);
    $row = $countStmt->fetch() ?: [];
    $counts['new_assigned'] = (int) ($row['new_assigned'] ?? 0);
    $counts['in_progress'] = (int) ($row['in_progress'] ?? 0);
    $counts['due_soon'] = (int) ($row['due_soon'] ?? 0);
    $counts['overdue'] = (int) ($row['overdue'] ?? 0);

    $listSql = 'SELECT t.ticket_id, t.reference_no, t.subject, t.priority, t.status, t.deadline_at,
                       su.name AS student_name
                FROM tickets t
                INNER JOIN students s ON s.student_id = t.student_id
                INNER JOIN users su ON su.user_id = s.user_id
                WHERE t.current_office_id IN (' . $in['sql'] . ')';
    $params = $in['params'];

    if ($q !== '') {
        $listSql .= ' AND (t.reference_no LIKE :q OR t.subject LIKE :q OR su.name LIKE :q)';
        $params[':q'] = '%' . $q . '%';
    }
    if ($status !== '') {
        $listSql .= ' AND t.status = :status';
        $params[':status'] = $status;
    }

    $listSql .= ' ORDER BY t.created_at DESC LIMIT 10';

    $listStmt = $pdo->prepare($listSql);
    $listStmt->execute($params);
    $tickets = $listStmt->fetchAll();
}

page_start('Dashboard');
?>

<div class="stat-cards">
    <div class="stat-card">
        <div class="stat-label">New or assigned</div>
        <div class="stat-value"><?= (int) $counts['new_assigned'] ?></div>
    </div>
    <div class="stat-card">
        <div class="stat-label">In progress</div>
        <div class="stat-value"><?= (int) $counts['in_progress'] ?></div>
    </div>
    <div class="stat-card">
        <div class="stat-label">Due within 24 hours</div>
        <div class="stat-value"><?= (int) $counts['due_soon'] ?></div>
    </div>
    <div class="stat-card">
        <div class="stat-label">Overdue</div>
        <div class="stat-value"><?= (int) $counts['overdue'] ?></div>
    </div>
</div>

<form class="ufms-card p-3 mb-3" method="get" action="<?= e(base_path('office/dashboard.php')) ?>">
    <div class="row g-2 align-items-end">
        <div class="col-md-6">
            <label class="form-label" for="q">Search</label>
            <input class="form-control" type="search" id="q" name="q"
                   value="<?= e($q) ?>" placeholder="Reference, subject or student">
        </div>
        <div class="col-md-4">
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
        <div class="col-md-2">
            <button class="btn btn-primary w-100" type="submit">Filter</button>
        </div>
    </div>
</form>

<div class="ufms-card p-3">
    <div class="d-flex justify-content-between align-items-center mb-2">
        <h2 class="h6 mb-0">Latest queries</h2>
        <a href="<?= e(base_path('office/tickets.php')) ?>">View all</a>
    </div>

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
    <?php endif; ?>
</div>

<?php page_end(); ?>
