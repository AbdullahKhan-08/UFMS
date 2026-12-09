<?php
/**
 * Read-only office ticket detail (no action buttons yet).
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/layout.php';
require_once __DIR__ . '/../includes/functions.php';

require_role(['office_operator', 'office_incharge']);

$officeIds = current_office_ids();
$ticketId = (int) ($_GET['id'] ?? 0);

if ($ticketId <= 0) {
    http_response_code(404);
    echo 'Ticket not found.';
    exit;
}

$pdo = db();

$ticketStmt = $pdo->prepare(
    'SELECT t.ticket_id, t.reference_no, t.subject, t.description, t.priority, t.status,
            t.deadline_at, t.created_at, t.current_office_id,
            o.office_name, c.category_name,
            s.registration_no, su.name AS student_name
     FROM tickets t
     INNER JOIN offices o ON o.office_id = t.current_office_id
     INNER JOIN query_categories c ON c.category_id = t.category_id
     INNER JOIN students s ON s.student_id = t.student_id
     INNER JOIN users su ON su.user_id = s.user_id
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

// Only tickets currently in one of this staff member's offices.
if ($officeIds === [] || !in_array((int) $ticket['current_office_id'], $officeIds, true)) {
    http_response_code(403);
    page_start('Forbidden');
    echo '<div class="ufms-card p-3"><p class="mb-0 text-danger">403 — This query belongs to another office.</p></div>';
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
    'SELECT r.response_id, r.message, r.is_internal, r.created_at, u.name AS responder_name
     FROM ticket_responses r
     INNER JOIN users u ON u.user_id = r.responder_id
     WHERE r.ticket_id = :ticket_id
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

page_start('Query ' . $ticket['reference_no']);
?>

<p class="text-muted small mb-3">Actions are added next.</p>

<div class="ufms-card p-3 mb-3">
    <div class="d-flex flex-wrap justify-content-between gap-2 mb-2">
        <div>
            <div class="text-muted small">Reference</div>
            <strong><?= e($ticket['reference_no']) ?></strong>
        </div>
        <div><?= status_badge($ticket['status']) ?></div>
    </div>

    <h2 class="h5 mb-2"><?= e($ticket['subject']) ?></h2>
    <p class="mb-3"><?= nl2br(e($ticket['description'])) ?></p>

    <div class="row g-3 small">
        <div class="col-sm-6 col-md-3">
            <div class="text-muted">Student</div>
            <div><?= e($ticket['student_name']) ?></div>
        </div>
        <div class="col-sm-6 col-md-3">
            <div class="text-muted">Registration number</div>
            <div><?= e($ticket['registration_no']) ?></div>
        </div>
        <div class="col-sm-6 col-md-3">
            <div class="text-muted">Category</div>
            <div><?= e($ticket['category_name']) ?></div>
        </div>
        <div class="col-sm-6 col-md-3">
            <div class="text-muted">Office</div>
            <div><?= e($ticket['office_name']) ?></div>
        </div>
        <div class="col-sm-6 col-md-3">
            <div class="text-muted">Priority</div>
            <div><?= priority_badge($ticket['priority']) ?></div>
        </div>
        <div class="col-sm-6 col-md-3">
            <div class="text-muted">Status</div>
            <div><?= status_badge($ticket['status']) ?></div>
        </div>
        <div class="col-sm-6 col-md-3">
            <div class="text-muted">Deadline</div>
            <div><?= e(format_datetime($ticket['deadline_at'])) ?></div>
        </div>
        <div class="col-sm-6 col-md-3">
            <div class="text-muted">Submitted</div>
            <div><?= e(format_datetime($ticket['created_at'])) ?></div>
        </div>
    </div>
</div>

<div class="ufms-card p-3 mb-3">
    <h3 class="h6">Attachments</h3>
    <?php if ($attachments === []): ?>
        <p class="text-muted mb-0">No attachments.</p>
    <?php else: ?>
        <ul class="mb-0 ps-3">
            <?php foreach ($attachments as $att): ?>
                <li>
                    <a href="<?= e(base_path($att['file_path'])) ?>" download>
                        <?= e($att['file_name']) ?>
                    </a>
                    <span class="text-muted small">
                        (<?= e(format_datetime($att['uploaded_at'])) ?>)
                    </span>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>
</div>

<div class="ufms-card p-3 mb-3">
    <h3 class="h6">Responses</h3>
    <?php if ($responses === []): ?>
        <p class="text-muted mb-0">No responses yet.</p>
    <?php else: ?>
        <?php foreach ($responses as $resp): ?>
            <?php $isInternal = (int) $resp['is_internal'] === 1; ?>
            <div class="<?= $isInternal ? 'response-internal' : 'response-public' ?>">
                <div class="d-flex justify-content-between gap-2 small text-muted mb-1">
                    <span>
                        <?= e($resp['responder_name']) ?>
                        <?php if ($isInternal): ?>
                            · Internal note
                        <?php endif; ?>
                    </span>
                    <span><?= e(format_datetime($resp['created_at'])) ?></span>
                </div>
                <div><?= nl2br(e($resp['message'])) ?></div>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>
</div>

<div class="ufms-card p-3 mb-3">
    <h3 class="h6">History</h3>
    <?php if ($history === []): ?>
        <p class="text-muted mb-0">No history yet.</p>
    <?php else: ?>
        <ul class="timeline">
            <?php foreach ($history as $item): ?>
                <li>
                    <div class="time"><?= e(format_datetime($item['changed_at'])) ?></div>
                    <div>
                        <?php if ($item['previous_status']): ?>
                            <?= e(status_label($item['previous_status'])) ?>
                            →
                        <?php endif; ?>
                        <?= status_badge($item['new_status']) ?>
                    </div>
                    <?php if (!empty($item['note'])): ?>
                        <div class="small"><?= e($item['note']) ?></div>
                    <?php endif; ?>
                    <div class="small text-muted">
                        <?= e($item['changed_by_name'] ?? 'System') ?>
                    </div>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>
</div>

<p class="mb-0">
    <a href="<?= e(base_path('office/tickets.php')) ?>">Back to queries</a>
</p>

<?php page_end(); ?>
