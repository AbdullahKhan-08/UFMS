<?php
/**
 * Student dashboard: summary cards + five latest queries.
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

$pdo = db();

$countsStmt = $pdo->prepare(
    'SELECT
        COUNT(*) AS total,
        SUM(CASE WHEN status NOT IN (\'resolved\', \'closed\') THEN 1 ELSE 0 END) AS open_count,
        SUM(CASE WHEN status = \'awaiting_student\' THEN 1 ELSE 0 END) AS awaiting_count,
        SUM(CASE WHEN status = \'resolved\' THEN 1 ELSE 0 END) AS resolved_count
     FROM tickets
     WHERE student_id = :student_id'
);
$countsStmt->execute([':student_id' => $studentId]);
$counts = $countsStmt->fetch() ?: [
    'total' => 0,
    'open_count' => 0,
    'awaiting_count' => 0,
    'resolved_count' => 0,
];

$latestStmt = $pdo->prepare(
    'SELECT t.ticket_id, t.reference_no, t.subject, t.status, t.deadline_at,
            o.office_name
     FROM tickets t
     INNER JOIN offices o ON o.office_id = t.current_office_id
     WHERE t.student_id = :student_id
     ORDER BY t.created_at DESC
     LIMIT 5'
);
$latestStmt->execute([':student_id' => $studentId]);
$latest = $latestStmt->fetchAll();

page_start('Dashboard');
?>

<div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
    <p class="text-muted mb-0">Overview of your facilitation queries.</p>
    <form class="d-flex gap-2" method="get" action="<?= e(base_path('student/track.php')) ?>">
        <input class="form-control form-control-sm" type="search" name="ref"
               placeholder="Track by reference" aria-label="Track by reference" style="min-width: 180px;">
        <button class="btn btn-sm btn-outline-primary" type="submit">Track</button>
    </form>
</div>

<div class="stat-cards">
    <div class="stat-card">
        <div class="stat-label">My queries</div>
        <div class="stat-value"><?= (int) $counts['total'] ?></div>
    </div>
    <div class="stat-card">
        <div class="stat-label">Open</div>
        <div class="stat-value"><?= (int) $counts['open_count'] ?></div>
    </div>
    <div class="stat-card">
        <div class="stat-label">Awaiting my reply</div>
        <div class="stat-value"><?= (int) $counts['awaiting_count'] ?></div>
    </div>
    <div class="stat-card">
        <div class="stat-label">Resolved</div>
        <div class="stat-value"><?= (int) $counts['resolved_count'] ?></div>
    </div>
</div>

<div class="ufms-card p-3">
    <div class="d-flex justify-content-between align-items-center mb-2">
        <h2 class="h6 mb-0">Latest queries</h2>
        <a href="<?= e(base_path('student/queries.php')) ?>">View all</a>
    </div>

    <?php if ($latest === []): ?>
        <p class="text-muted mb-0">You have not submitted any queries yet.
            <a href="<?= e(base_path('student/submit.php')) ?>">Submit a query</a>
        </p>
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
                </tr>
                </thead>
                <tbody>
                <?php foreach ($latest as $row): ?>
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
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<?php page_end(); ?>
