<?php
/**
 * List the student's queries with search and status filter.
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/layout.php';
require_once __DIR__ . '/../includes/functions.php';

require_role(['student']);

$studentId = current_student_id();
if ($studentId === null) {
    http_response_code(403);
    echo 'Student profile not found.';
    exit;
}

$q = trim((string) ($_GET['q'] ?? ''));
$status = trim((string) ($_GET['status'] ?? ''));
$options = status_filter_options();
if ($status !== '' && !array_key_exists($status, $options)) {
    $status = '';
}

$sql = 'SELECT t.ticket_id, t.reference_no, t.subject, t.status, t.deadline_at, t.created_at,
               o.office_name
        FROM tickets t
        INNER JOIN offices o ON o.office_id = t.current_office_id
        WHERE t.student_id = :student_id';
$params = [':student_id' => $studentId];

if ($q !== '') {
    $sql .= ' AND (t.reference_no LIKE :q OR t.subject LIKE :q)';
    $params[':q'] = '%' . $q . '%';
}
if ($status !== '') {
    $sql .= ' AND t.status = :status';
    $params[':status'] = $status;
}

$sql .= ' ORDER BY t.created_at DESC';

$stmt = db()->prepare($sql);
$stmt->execute($params);
$rows = $stmt->fetchAll();

page_start('My queries');
?>

<form class="ufms-card p-3 mb-3" method="get" action="<?= e(base_path('student/queries.php')) ?>">
    <div class="row g-2 align-items-end">
        <div class="col-md-6">
            <label class="form-label" for="q">Search</label>
            <input class="form-control" type="search" id="q" name="q"
                   value="<?= e($q) ?>" placeholder="Reference or subject">
        </div>
        <div class="col-md-4">
            <label class="form-label" for="status">Status</label>
            <select class="form-select" id="status" name="status">
                <option value="">All statuses</option>
                <?php foreach ($options as $code => $label): ?>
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
    <?php if ($rows === []): ?>
        <p class="text-muted mb-0">No queries match your filters.</p>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table-ufms">
                <thead>
                <tr>
                    <th>Reference</th>
                    <th>Subject</th>
                    <th>Status</th>
                    <th>Office</th>
                    <th>Expected date</th>
                    <th>Submitted</th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($rows as $row): ?>
                    <tr>
                        <td>
                            <a href="<?= e(base_path('student/ticket.php?id=' . (int) $row['ticket_id'])) ?>">
                                <?= e($row['reference_no']) ?>
                            </a>
                        </td>
                        <td><?= e($row['subject']) ?></td>
                        <td><?= status_badge($row['status']) ?></td>
                        <td><?= e($row['office_name']) ?></td>
                        <td><?= e(format_datetime($row['deadline_at'])) ?></td>
                        <td><?= e(format_datetime($row['created_at'])) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<?php page_end(); ?>
