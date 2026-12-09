<?php
/**
 * Track a single query by reference number (own tickets only).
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

$ref = trim((string) ($_GET['ref'] ?? ''));
$ticket = null;
$notFound = false;

if ($ref !== '') {
    $stmt = db()->prepare(
        'SELECT t.ticket_id, t.reference_no, t.subject, t.status, t.deadline_at, t.created_at,
                o.office_name
         FROM tickets t
         INNER JOIN offices o ON o.office_id = t.current_office_id
         WHERE t.reference_no = :ref AND t.student_id = :student_id
         LIMIT 1'
    );
    $stmt->execute([
        ':ref'        => $ref,
        ':student_id' => $studentId,
    ]);
    $ticket = $stmt->fetch() ?: null;
    $notFound = $ticket === null;
}

page_start('Track query');
?>

<div class="ufms-card p-3 mb-3" style="max-width: 520px;">
    <form method="get" action="<?= e(base_path('student/track.php')) ?>">
        <label class="form-label" for="ref">Track by reference number</label>
        <div class="d-flex gap-2">
            <input class="form-control" type="search" id="ref" name="ref" required
                   value="<?= e($ref) ?>" placeholder="e.g. UFMS-2026-0001">
            <button class="btn btn-primary" type="submit">Track</button>
        </div>
    </form>
</div>

<?php if ($ref !== '' && $notFound): ?>
    <div class="alert alert-danger py-2" role="alert">
        No query found with this reference.
    </div>
<?php elseif ($ticket !== null): ?>
    <div class="ufms-card p-3">
        <div class="d-flex flex-wrap justify-content-between gap-2 mb-2">
            <div>
                <div class="text-muted small">Reference</div>
                <strong><?= e($ticket['reference_no']) ?></strong>
            </div>
            <div><?= status_badge($ticket['status']) ?></div>
        </div>
        <p class="mb-1"><strong><?= e($ticket['subject']) ?></strong></p>
        <p class="text-muted mb-2">
            Office: <?= e($ticket['office_name']) ?>
            · Expected: <?= e(format_datetime($ticket['deadline_at'])) ?>
            · Submitted: <?= e(format_datetime($ticket['created_at'])) ?>
        </p>
        <a class="btn btn-sm btn-primary"
           href="<?= e(base_path('student/ticket.php?id=' . (int) $ticket['ticket_id'])) ?>">
            Open details
        </a>
    </div>
<?php endif; ?>

<?php page_end(); ?>
