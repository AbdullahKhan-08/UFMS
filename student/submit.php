<?php
/**
 * Submit a new facilitation query (ticket + optional attachment).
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
$config = app_config();

$catStmt = $pdo->query(
    'SELECT category_id, category_name, office_id, default_priority
     FROM query_categories
     WHERE is_active = 1
     ORDER BY category_name'
);
$categories = $catStmt->fetchAll();

$errors = [];
$form = [
    'category_id' => '',
    'subject'     => '',
    'description' => '',
];

$allowedMime = [
    'application/pdf',
    'image/jpeg',
    'image/png',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_check()) {
        $errors[] = 'Invalid session token. Please try again.';
    } else {
        $form['category_id'] = trim((string) ($_POST['category_id'] ?? ''));
        $form['subject'] = trim((string) ($_POST['subject'] ?? ''));
        $form['description'] = trim((string) ($_POST['description'] ?? ''));

        if ($form['category_id'] === '' || !ctype_digit($form['category_id'])) {
            $errors[] = 'Please select a category.';
        }
        if ($form['subject'] === '') {
            $errors[] = 'Subject is required.';
        } elseif (mb_strlen($form['subject']) > 200) {
            $errors[] = 'Subject must be at most 200 characters.';
        }
        if ($form['description'] === '') {
            $errors[] = 'Description is required.';
        }

        $category = null;
        if ($errors === []) {
            $findCat = $pdo->prepare(
                'SELECT category_id, office_id, default_priority
                 FROM query_categories
                 WHERE category_id = :id AND is_active = 1
                 LIMIT 1'
            );
            $findCat->execute([':id' => (int) $form['category_id']]);
            $category = $findCat->fetch();
            if (!$category) {
                $errors[] = 'Selected category is not available.';
            }
        }

        $upload = null;
        $file = $_FILES['attachment'] ?? null;
        $hasFile = is_array($file) && (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE;

        if ($hasFile) {
            if ((int) $file['error'] !== UPLOAD_ERR_OK) {
                $errors[] = 'Attachment upload failed. Please try again.';
            } else {
                $maxBytes = (int) $config['max_upload_bytes'];
                if ((int) $file['size'] > $maxBytes) {
                    $errors[] = 'Attachment must be 5 MB or smaller.';
                }

                $original = (string) $file['name'];
                $ext = strtolower(pathinfo($original, PATHINFO_EXTENSION));
                if ($ext === 'jpeg') {
                    $ext = 'jpg';
                }
                if (!in_array($ext, ['pdf', 'jpg', 'png'], true)) {
                    $errors[] = 'Attachment must be a PDF, JPG, or PNG file.';
                }

                $finfo = new finfo(FILEINFO_MIME_TYPE);
                $mime = $finfo->file($file['tmp_name']) ?: '';
                if (!in_array($mime, $allowedMime, true)) {
                    $errors[] = 'Attachment type is not allowed.';
                }

                if ($errors === []) {
                    $upload = [
                        'tmp'       => $file['tmp_name'],
                        'ext'       => $ext,
                        'mime'      => $mime,
                        'file_name' => $original,
                    ];
                }
            }
        }

        if ($errors === [] && $category !== null) {
            $officeId = (int) $category['office_id'];
            if ($officeId <= 0) {
                $def = $pdo->query(
                    'SELECT office_id FROM offices WHERE is_default = 1 AND is_active = 1 LIMIT 1'
                )->fetchColumn();
                if ($def === false) {
                    $errors[] = 'No default office is configured.';
                } else {
                    $officeId = (int) $def;
                }
            }

            if ($errors === []) {
                $storedPath = null;
                try {
                    $pdo->beginTransaction();

                    $tmpRef = 'TMP-' . uniqid('', true);
                    // PLACEHOLDER: SLA engine replaces deadline_at later.
                    $deadlineAt = (new DateTimeImmutable('+5 days'))->format('Y-m-d H:i:s');

                    $insTicket = $pdo->prepare(
                        'INSERT INTO tickets (
                            reference_no, student_id, category_id, subject, description,
                            priority, status, current_office_id, deadline_at
                         ) VALUES (
                            :reference_no, :student_id, :category_id, :subject, :description,
                            :priority, \'assigned\', :office_id, :deadline_at
                         )'
                    );
                    $insTicket->execute([
                        ':reference_no' => $tmpRef,
                        ':student_id'   => $studentId,
                        ':category_id'  => (int) $category['category_id'],
                        ':subject'      => $form['subject'],
                        ':description'  => $form['description'],
                        ':priority'     => $category['default_priority'],
                        ':office_id'    => $officeId,
                        ':deadline_at'  => $deadlineAt,
                    ]);

                    $ticketId = (int) $pdo->lastInsertId();
                    $referenceNo = ticket_reference($ticketId);

                    $updRef = $pdo->prepare(
                        'UPDATE tickets SET reference_no = :reference_no WHERE ticket_id = :ticket_id'
                    );
                    $updRef->execute([
                        ':reference_no' => $referenceNo,
                        ':ticket_id'    => $ticketId,
                    ]);

                    $insAssign = $pdo->prepare(
                        'INSERT INTO ticket_assignments (
                            ticket_id, office_id, assigned_user_id, assigned_by, reason, is_current
                         ) VALUES (
                            :ticket_id, :office_id, NULL, NULL, :reason, 1
                         )'
                    );
                    $insAssign->execute([
                        ':ticket_id' => $ticketId,
                        ':office_id' => $officeId,
                        ':reason'    => 'Routed automatically',
                    ]);

                    $insHist = $pdo->prepare(
                        'INSERT INTO ticket_history (
                            ticket_id, previous_status, new_status, changed_by, note
                         ) VALUES (
                            :ticket_id, NULL, \'assigned\', NULL, :note
                         )'
                    );
                    $insHist->execute([
                        ':ticket_id' => $ticketId,
                        ':note'      => 'Routed automatically',
                    ]);

                    if ($upload !== null) {
                        $uploadDir = realpath(__DIR__ . '/../' . trim((string) $config['upload_dir'], '/\\'));
                        if ($uploadDir === false || !is_dir($uploadDir)) {
                            throw new RuntimeException('Upload directory is missing.');
                        }

                        $randomName = bin2hex(random_bytes(16)) . '.' . $upload['ext'];
                        $dest = $uploadDir . DIRECTORY_SEPARATOR . $randomName;
                        if (!move_uploaded_file($upload['tmp'], $dest)) {
                            throw new RuntimeException('Could not save the attachment.');
                        }
                        $storedPath = $dest;

                        $relPath = rtrim((string) $config['upload_dir'], '/\\') . '/' . $randomName;
                        $insAtt = $pdo->prepare(
                            'INSERT INTO ticket_attachments (
                                ticket_id, file_name, file_path, file_type
                             ) VALUES (
                                :ticket_id, :file_name, :file_path, :file_type
                             )'
                        );
                        $insAtt->execute([
                            ':ticket_id'  => $ticketId,
                            ':file_name'  => $upload['file_name'],
                            ':file_path'  => $relPath,
                            ':file_type'  => $upload['mime'],
                        ]);
                    }

                    $pdo->commit();

                    flash_set('success', 'Query submitted. Reference number: ' . $referenceNo);
                    header('Location: ' . base_path('student/ticket.php?id=' . $ticketId));
                    exit;
                } catch (Throwable $e) {
                    if ($pdo->inTransaction()) {
                        $pdo->rollBack();
                    }
                    if ($storedPath !== null && is_file($storedPath)) {
                        unlink($storedPath);
                    }
                    $errors[] = 'Could not submit the query. Please try again.';
                }
            }
        }
    }
}

page_start('Submit query', 'Send a request to the right university office');
?>

<?php if ($errors !== []): ?>
    <div class="alert alert-danger py-2" role="alert">
        <ul class="mb-0 ps-3">
            <?php foreach ($errors as $err): ?>
                <li><?= e($err) ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<div class="row g-3">
    <div class="col-lg-7">
        <div class="ufms-card p-3 p-md-4">
            <form method="post" enctype="multipart/form-data" id="submitQueryForm" novalidate
                  action="<?= e(base_path('student/submit.php')) ?>">
                <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">

                <div class="mb-3">
                    <label class="form-label" for="category_id">Category</label>
                    <select class="form-select" id="category_id" name="category_id" required>
                        <option value="">Select a category</option>
                        <?php foreach ($categories as $cat): ?>
                            <option value="<?= (int) $cat['category_id'] ?>"
                                <?= (string) $cat['category_id'] === $form['category_id'] ? 'selected' : '' ?>>
                                <?= e($cat['category_name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="mb-3">
                    <label class="form-label" for="subject">Subject</label>
                    <input class="form-control" type="text" id="subject" name="subject" required maxlength="200"
                           value="<?= e($form['subject']) ?>">
                </div>

                <div class="mb-3">
                    <label class="form-label" for="description">Description</label>
                    <textarea class="form-control" id="description" name="description" rows="6" required><?= e($form['description']) ?></textarea>
                </div>

                <div class="mb-3">
                    <label class="form-label" for="attachment">Attachment (optional)</label>
                    <label class="upload-zone" id="uploadZone" for="attachment">
                        <i class="bi bi-cloud-arrow-up" aria-hidden="true"></i>
                        <div class="upload-zone-title">Drop a file or click to browse</div>
                        <div class="upload-zone-text">PDF, JPG or PNG — max 5 MB</div>
                        <div class="upload-zone-text mt-2" id="uploadFileName"></div>
                    </label>
                    <input class="visually-hidden" type="file" id="attachment" name="attachment"
                           accept=".pdf,.jpg,.jpeg,.png,application/pdf,image/jpeg,image/png">
                </div>

                <button class="btn btn-primary" type="submit">
                    <i class="bi bi-send" aria-hidden="true"></i> Submit query
                </button>
            </form>
        </div>
    </div>
    <div class="col-lg-5">
        <div class="ufms-card p-3 p-md-4">
            <h2 class="h6 mb-3">How it works</h2>
            <div class="how-step">
                <span class="how-ico"><i class="bi bi-pencil-square" aria-hidden="true"></i></span>
                <div>
                    <strong>You submit</strong>
                    <div class="text-muted small">Describe your request and attach evidence if needed.</div>
                </div>
            </div>
            <div class="how-step">
                <span class="how-ico"><i class="bi bi-building" aria-hidden="true"></i></span>
                <div>
                    <strong>The right office gets it</strong>
                    <div class="text-muted small">UFMS routes the query by category automatically.</div>
                </div>
            </div>
            <div class="how-step">
                <span class="how-ico"><i class="bi bi-search" aria-hidden="true"></i></span>
                <div>
                    <strong>You track it here</strong>
                    <div class="text-muted small">Follow progress with your reference number.</div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
(function () {
    var form = document.getElementById('submitQueryForm');
    var attachment = document.getElementById('attachment');
    var zone = document.getElementById('uploadZone');
    var nameEl = document.getElementById('uploadFileName');
    if (!form || !attachment) return;

    attachment.addEventListener('change', function () {
        var file = attachment.files && attachment.files[0];
        if (file) {
            zone.classList.add('has-file');
            nameEl.textContent = file.name;
        } else {
            zone.classList.remove('has-file');
            nameEl.textContent = '';
        }
    });

    form.addEventListener('submit', function (event) {
        var category = document.getElementById('category_id');
        var subject = document.getElementById('subject');
        var description = document.getElementById('description');
        var messages = [];

        if (!category.value) messages.push('Please select a category.');
        if (!subject.value.trim()) messages.push('Subject is required.');
        if (!description.value.trim()) messages.push('Description is required.');

        if (attachment.files && attachment.files[0]) {
            var file = attachment.files[0];
            var maxBytes = 5242880;
            var name = file.name.toLowerCase();
            var okExt = /\.(pdf|jpg|jpeg|png)$/.test(name);
            if (!okExt) messages.push('Attachment must be a PDF, JPG, or PNG file.');
            if (file.size > maxBytes) messages.push('Attachment must be 5 MB or smaller.');
        }

        if (messages.length) {
            event.preventDefault();
            alert(messages.join('\n'));
        }
    });
})();
</script>

<?php page_end(); ?>
