<?php
/**
 * Shared display helpers used across UFMS modules.
 */

declare(strict_types=1);

require_once __DIR__ . '/auth.php';

/**
 * Map a ticket status code to the label shown on screen.
 * DB keeps the code; only the UI uses this label.
 */
function status_label(string $code): string
{
    return match ($code) {
        'new'               => 'Submitted',
        'assigned'          => 'Assigned',
        'in_progress'       => 'Under Process',
        'awaiting_student'  => 'Awaiting Student Information',
        'resolved'          => 'Resolved',
        'closed'            => 'Closed',
        'reopened'          => 'Reopened',
        default             => $code,
    };
}

/**
 * Build the public reference number from a ticket id.
 * Format: UFMS-{year}-{ticket_id padded to 4 digits}.
 */
function ticket_reference(int $ticketId, ?int $year = null): string
{
    $year ??= (int) date('Y');
    return 'UFMS-' . $year . '-' . str_pad((string) $ticketId, 4, '0', STR_PAD_LEFT);
}

/**
 * Soft status badge: CSS class uses the DB code; text uses status_label().
 */
function status_badge(string $code): string
{
    $safeCode = preg_replace('/[^a-z_]/', '', $code) ?? '';
    return '<span class="badge-soft badge-status-' . e($safeCode) . '">'
        . e(status_label($code))
        . '</span>';
}

/**
 * Resolve the logged-in user's students.student_id (null if not a student row).
 */
function current_student_id(): ?int
{
    $user = current_user();
    if ($user === null) {
        return null;
    }

    $stmt = db()->prepare(
        'SELECT student_id FROM students WHERE user_id = :user_id LIMIT 1'
    );
    $stmt->execute([':user_id' => $user['user_id']]);
    $id = $stmt->fetchColumn();

    return $id === false ? null : (int) $id;
}

/**
 * Office IDs the logged-in staff member belongs to (office_staff).
 *
 * @return list<int>
 */
function current_office_ids(): array
{
    $user = current_user();
    if ($user === null) {
        return [];
    }

    $stmt = db()->prepare(
        'SELECT office_id FROM office_staff WHERE user_id = :user_id'
    );
    $stmt->execute([':user_id' => $user['user_id']]);

    $ids = [];
    while ($row = $stmt->fetch()) {
        $ids[] = (int) $row['office_id'];
    }
    return $ids;
}

/**
 * Build named placeholders for an IN (...) list of integers.
 *
 * @param list<int> $ids
 * @return array{sql:string,params:array<string,int>}
 */
function sql_int_in(array $ids, string $prefix = 'id'): array
{
    $params = [];
    $parts = [];
    foreach (array_values($ids) as $i => $id) {
        $key = ':' . $prefix . $i;
        $parts[] = $key;
        $params[$key] = (int) $id;
    }

    return [
        'sql'    => $parts === [] ? 'NULL' : implode(',', $parts),
        'params' => $params,
    ];
}

/**
 * Soft priority badge (CSS class uses the DB code).
 */
function priority_badge(string $code): string
{
    $safeCode = preg_replace('/[^a-z_]/', '', $code) ?? '';
    return '<span class="badge-soft badge-priority-' . e($safeCode) . '">'
        . e(ucfirst($code))
        . '</span>';
}

/**
 * Priority filter options (DB code => label).
 *
 * @return array<string, string>
 */
function priority_filter_options(): array
{
    return [
        'critical' => 'Critical',
        'high'     => 'High',
        'normal'   => 'Normal',
        'low'      => 'Low',
    ];
}

/**
 * Status codes available for student filters (value = DB code, label = screen).
 *
 * @return array<string, string>
 */
function status_filter_options(): array
{
    return [
        'new'              => status_label('new'),
        'assigned'         => status_label('assigned'),
        'in_progress'      => status_label('in_progress'),
        'awaiting_student' => status_label('awaiting_student'),
        'resolved'         => status_label('resolved'),
        'closed'           => status_label('closed'),
        'reopened'         => status_label('reopened'),
    ];
}

/**
 * Format a datetime string for compact display.
 */
function format_datetime(?string $value): string
{
    if ($value === null || $value === '') {
        return '—';
    }
    $ts = strtotime($value);
    if ($ts === false) {
        return '—';
    }
    return date('d M Y', $ts);
}

/**
 * Store a one-shot flash message in the session.
 */
function flash_set(string $key, string $message): void
{
    start_session();
    $_SESSION['_flash'][$key] = $message;
}

/**
 * Read and clear a flash message.
 */
function flash_get(string $key): ?string
{
    start_session();
    if (!isset($_SESSION['_flash'][$key])) {
        return null;
    }
    $message = (string) $_SESSION['_flash'][$key];
    unset($_SESSION['_flash'][$key]);
    return $message;
}
