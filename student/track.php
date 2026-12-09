<?php
/**
 * Track a single query by reference number (own tickets only).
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

$ref = trim((string) ($_GET['ref'] ?? ''));
$ticket = null;
$notFound = false;

if ($ref !== '') {
    $stmt = db()->prepare(
        'SELECT t.ticket_id, t.reference_no, t.subject, t.description, t.status, t.deadline_at, t.created_at,
                c.category_name, o.office_name
         FROM tickets t
         INNER JOIN query_categories c ON c.category_id = t.category_id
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

page_start('Track query', 'Look up one of your queries by reference number');
?>

<div class="row justify-content-center">
    <div class="col-lg-7">
        <div class="ufms-card p-4 mb-3">
            <form method="get" action="<?= e(base_path('student/track.php')) ?>">
                <label class="form-label" for="ref">Track by reference number</label>
                <div class="d-flex gap-2">
                    <div class="search-field flex-grow-1">
                        <i class="bi bi-search" aria-hidden="true"></i>
                        <input class="form-control" type="search" id="ref" name="ref" required
                               value="<?= e($ref) ?>" placeholder="e.g. UFMS-2026-0001">
                    </div>
                    <button class="btn btn-primary" type="submit">Track</button>
                </div>
            </form>
        </div>

        <?php if ($ref !== '' && $notFound): ?>
            <?= empty_state('bi-search', 'No query found with this reference', 'Check the number and try again. You can only track your own queries.') ?>
        <?php elseif ($ticket !== null): ?>
            <div class="ufms-card p-3">
                <div class="d-flex flex-wrap justify-content-between gap-2 mb-2">
                    <a class="ref-link" href="<?= e(base_path('student/ticket.php?id=' . (int) $ticket['ticket_id'])) ?>">
                        <?= e($ticket['reference_no']) ?>
                    </a>
                    <?= status_badge($ticket['status']) ?>
                </div>
                <div class="fw-semibold mb-1"><?= e($ticket['subject']) ?></div>
                <div class="clamp-2 text-muted mb-2"><?= e($ticket['description']) ?></div>
                <div class="small text-muted mb-3">
                    <?= e($ticket['category_name']) ?> · <?= e($ticket['office_name']) ?>
                    · Expected <?= e(format_datetime($ticket['deadline_at'])) ?>
                </div>
                <a class="btn btn-primary btn-sm"
                   href="<?= e(base_path('student/ticket.php?id=' . (int) $ticket['ticket_id'])) ?>">
                    Open details <i class="bi bi-chevron-right" aria-hidden="true"></i>
                </a>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php page_end(); ?>
