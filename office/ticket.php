<?php
/**
 * Read-only office ticket detail (no action buttons yet).
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/layout.php';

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
            s.registration_no, s.program, su.name AS student_name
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

page_start($ticket['reference_no'], $ticket['subject']);
?>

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
                        <a class="file-chip" href="<?= e(base_path($att['file_path'])) ?>" download>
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
                <?= empty_state('bi-chat-left-text', 'No responses yet', 'Replies and internal notes will appear here.') ?>
            <?php else: ?>
                <div class="chat-thread">
                    <?php foreach ($responses as $resp): ?>
                        <?php $isInternal = (int) $resp['is_internal'] === 1; ?>
                        <div class="chat-bubble <?= $isInternal ? 'internal' : 'office' ?>">
                            <div class="chat-meta">
                                <span>
                                    <?php if ($isInternal): ?>
                                        <i class="bi bi-lock-fill" aria-hidden="true"></i>
                                        Internal ·
                                    <?php endif; ?>
                                    <?= e($resp['responder_name']) ?>
                                </span>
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
            <h3 class="h6 mb-3">Student</h3>
            <div class="small mb-2">
                <div class="text-muted">Name</div>
                <div class="fw-semibold"><?= e($ticket['student_name']) ?></div>
            </div>
            <div class="small mb-2">
                <div class="text-muted">Registration number</div>
                <div class="fw-semibold"><?= e($ticket['registration_no']) ?></div>
            </div>
            <div class="small">
                <div class="text-muted">Program</div>
                <div class="fw-semibold"><?= e($ticket['program']) ?></div>
            </div>
        </div>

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
            <div class="small mb-3">
                <div class="text-muted">Expected date</div>
                <div><?= deadline_label($ticket['deadline_at'], $ticket['status']) ?></div>
            </div>
            <div class="actions-placeholder">Actions are added next</div>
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
    <a href="<?= e(base_path('office/dashboard.php')) ?>"><i class="bi bi-arrow-left"></i> Back to queries</a>
</p>

<?php page_end(); ?>
