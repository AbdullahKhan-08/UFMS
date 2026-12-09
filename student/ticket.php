<?php
/**
 * Read-only ticket detail for the owning student.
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

$ticketId = (int) ($_GET['id'] ?? 0);
if ($ticketId <= 0) {
    http_response_code(404);
    echo 'Ticket not found.';
    exit;
}

$pdo = db();

$ticketStmt = $pdo->prepare(
    'SELECT t.ticket_id, t.reference_no, t.subject, t.description, t.priority, t.status,
            t.deadline_at, t.created_at, t.student_id,
            o.office_name, c.category_name
     FROM tickets t
     INNER JOIN offices o ON o.office_id = t.current_office_id
     INNER JOIN query_categories c ON c.category_id = t.category_id
     WHERE t.ticket_id = :ticket_id
     LIMIT 1'
);
$ticketStmt->execute([':ticket_id' => $ticketId]);
$ticket = $ticketStmt->fetch();

if (!$ticket) {
    http_response_code(404);
    echo 'Ticket not found.';
    exit;
}

if ((int) $ticket['student_id'] !== $studentId) {
    http_response_code(403);
    page_start('Forbidden');
    echo '<div class="ufms-card p-3"><p class="mb-0 text-danger">403 — You cannot view this query.</p></div>';
    page_end();
    exit;
}

$attStmt = $pdo->prepare(
    'SELECT attachment_id, file_name, file_path, file_type, uploaded_at
     FROM ticket_attachments
     WHERE ticket_id = :ticket_id
     ORDER BY uploaded_at ASC'
);
$attStmt->execute([':ticket_id' => $ticketId]);
$attachments = $attStmt->fetchAll();

$respStmt = $pdo->prepare(
    'SELECT r.response_id, r.message, r.created_at, u.name AS responder_name
     FROM ticket_responses r
     INNER JOIN users u ON u.user_id = r.responder_id
     WHERE r.ticket_id = :ticket_id AND r.is_internal = 0
     ORDER BY r.created_at ASC'
);
$respStmt->execute([':ticket_id' => $ticketId]);
$responses = $respStmt->fetchAll();

$histStmt = $pdo->prepare(
    'SELECT h.history_id, h.previous_status, h.new_status, h.note, h.changed_at, u.name AS changed_by_name
     FROM ticket_history h
     LEFT JOIN users u ON u.user_id = h.changed_by
     WHERE h.ticket_id = :ticket_id
     ORDER BY h.changed_at ASC, h.history_id ASC'
);
$histStmt->execute([':ticket_id' => $ticketId]);
$history = $histStmt->fetchAll();

$success = flash_get('success');

page_start($ticket['reference_no'], $ticket['subject']);
?>

<?php if ($success !== null): ?>
    <div class="success-ref-card">
        <div class="text-muted small">Query submitted successfully</div>
        <div class="ref-big"><?= e($ticket['reference_no']) ?></div>
        <div class="small mt-1"><?= e($success) ?></div>
    </div>
<?php endif; ?>

<div class="row g-3">
    <div class="col-lg-8">
        <div class="ufms-card p-3 mb-3">
            <div class="d-flex flex-wrap justify-content-between gap-2 mb-2">
                <div class="ref-link"><?= e($ticket['reference_no']) ?></div>
                <div class="d-flex flex-wrap gap-2">
                    <?= status_badge($ticket['status']) ?>
                    <?= priority_badge($ticket['priority']) ?>
                </div>
            </div>
            <h2 class="h5 mb-2"><?= e($ticket['subject']) ?></h2>
            <p class="mb-0"><?= nl2br(e($ticket['description'])) ?></p>
        </div>

        <div class="ufms-card p-3 mb-3">
            <h3 class="h6">Attachments</h3>
            <?php if ($attachments === []): ?>
                <p class="text-muted mb-0 small">No attachments.</p>
            <?php else: ?>
                <div>
                    <?php foreach ($attachments as $att): ?>
                        <a class="file-chip" href="<?= e(base_path($att['file_path'])) ?>" target="_blank" rel="noopener">
                            <i class="bi bi-paperclip" aria-hidden="true"></i>
                            <?= e($att['file_name']) ?>
                        </a>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>

        <div class="ufms-card p-3 mb-3">
            <h3 class="h6 mb-3">Conversation</h3>
            <?php if ($responses === []): ?>
                <?= empty_state('bi-chat-left-text', 'No responses yet', 'The office has not replied publicly on this query.') ?>
            <?php else: ?>
                <div class="chat-thread">
                    <?php foreach ($responses as $resp): ?>
                        <div class="chat-bubble office">
                            <div class="chat-meta">
                                <span><?= e($resp['responder_name']) ?></span>
                                <span><?= e(format_datetime($resp['created_at'])) ?></span>
                            </div>
                            <div><?= nl2br(e($resp['message'])) ?></div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="ufms-card p-3 mb-3">
            <h3 class="h6 mb-3">Progress</h3>
            <?= progress_stepper($ticket['status']) ?>
        </div>

        <div class="ufms-card p-3 mb-3">
            <h3 class="h6 mb-3">Details</h3>
            <div class="small mb-2">
                <div class="text-muted">Office</div>
                <div class="fw-semibold"><?= e($ticket['office_name']) ?></div>
            </div>
            <div class="small mb-2">
                <div class="text-muted">Category</div>
                <div class="fw-semibold"><?= e($ticket['category_name']) ?></div>
            </div>
            <div class="small mb-2">
                <div class="text-muted">Submitted on</div>
                <div class="fw-semibold"><?= e(format_datetime($ticket['created_at'])) ?></div>
            </div>
            <div class="small">
                <div class="text-muted">Expected date</div>
                <div><?= deadline_label($ticket['deadline_at'], $ticket['status']) ?></div>
            </div>
        </div>

        <div class="ufms-card p-3 mb-3">
            <h3 class="h6 mb-3">History</h3>
            <?php if ($history === []): ?>
                <p class="text-muted mb-0 small">No history yet.</p>
            <?php else: ?>
                <ul class="timeline">
                    <?php foreach ($history as $item): ?>
                        <li>
                            <div class="time"><?= e(format_datetime($item['changed_at'])) ?></div>
                            <div>
                                <?php if ($item['previous_status']): ?>
                                    <?= e(status_label($item['previous_status'])) ?> →
                                <?php endif; ?>
                                <?= status_badge($item['new_status']) ?>
                            </div>
                            <?php if (!empty($item['note'])): ?>
                                <div class="small"><?= e($item['note']) ?></div>
                            <?php endif; ?>
                            <div class="small text-muted"><?= e($item['changed_by_name'] ?? 'System') ?></div>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </div>
    </div>
</div>

<p class="mb-0">
    <a href="<?= e(base_path('student/queries.php')) ?>"><i class="bi bi-arrow-left"></i> Back to my queries</a>
</p>

<?php page_end(); ?>
