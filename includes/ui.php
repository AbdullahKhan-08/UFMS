<?php
/**
 * Reusable UI helpers for the UFMS look (markup only).
 */

declare(strict_types=1);

require_once __DIR__ . '/functions.php';

/**
 * Soft status pill: class uses DB code; text uses status_label().
 */
function status_badge(string $code): string
{
    $safe = preg_replace('/[^a-z_]/', '', $code) ?? '';
    return '<span class="badge-soft badge-status-' . e($safe) . '">'
        . '<span class="badge-dot" aria-hidden="true"></span>'
        . e(status_label($code))
        . '</span>';
}

/**
 * Soft priority pill (class uses DB code).
 */
function priority_badge(string $code): string
{
    $safe = preg_replace('/[^a-z_]/', '', $code) ?? '';
    return '<span class="badge-soft badge-priority-' . e($safe) . '">'
        . '<span class="badge-dot" aria-hidden="true"></span>'
        . e(ucfirst($code))
        . '</span>';
}

/**
 * Active / Inactive pill in the same visual language as status pills.
 */
function active_badge(bool $active): string
{
    $class = $active ? 'badge-active' : 'badge-inactive';
    $label = $active ? 'Active' : 'Inactive';
    return '<span class="badge-soft ' . $class . '">'
        . '<span class="badge-dot" aria-hidden="true"></span>'
        . e($label)
        . '</span>';
}

/**
 * KPI / summary card with a gold icon chip.
 */
function stat_card(string $icon, string $label, string|int $value, string $hint = ''): string
{
    $html = '<div class="stat-card">'
        . '<div class="stat-card-top">'
        . '<span class="stat-icon" aria-hidden="true"><i class="bi ' . e($icon) . '"></i></span>'
        . '<div class="stat-label">' . e($label) . '</div>'
        . '</div>'
        . '<div class="stat-value">' . e((string) $value) . '</div>';
    if ($hint !== '') {
        $html .= '<div class="stat-hint">' . e($hint) . '</div>';
    }
    $html .= '</div>';
    return $html;
}

/**
 * In-content page header with optional actions (buttons) on the right.
 */
function page_header(string $title, string $subtitle = '', string $actionsHtml = ''): void
{
    echo '<div class="content-header">';
    echo '<div class="content-header-text">';
    echo '<h2 class="content-header-title">' . e($title) . '</h2>';
    if ($subtitle !== '') {
        echo '<p class="content-header-sub">' . e($subtitle) . '</p>';
    }
    echo '</div>';
    if ($actionsHtml !== '') {
        echo '<div class="content-header-actions">' . $actionsHtml . '</div>';
    }
    echo '</div>';
}

/**
 * Empty state block with a gold icon.
 */
function empty_state(string $icon, string $title, string $text): string
{
    return '<div class="empty-state">'
        . '<div class="empty-state-icon" aria-hidden="true"><i class="bi ' . e($icon) . '"></i></div>'
        . '<div class="empty-state-title">' . e($title) . '</div>'
        . '<div class="empty-state-text">' . e($text) . '</div>'
        . '</div>';
}

/**
 * Numbered pagination: previous, pages, next.
 *
 * @param array<string, scalar> $query Base query params (without page)
 */
function render_pagination(string $path, array $query, int $page, int $totalPages): void
{
    if ($totalPages <= 1) {
        return;
    }

    $page = max(1, min($page, $totalPages));
    echo '<nav class="ufms-pager" aria-label="Pagination"><ul class="pagination mb-0">';

    $link = static function (int $p) use ($path, $query): string {
        $params = $query;
        $params['page'] = $p;
        return base_path($path . '?' . http_build_query($params));
    };

    $prevDisabled = $page <= 1;
    echo '<li class="page-item' . ($prevDisabled ? ' disabled' : '') . '">';
    echo $prevDisabled
        ? '<span class="page-link">Previous</span>'
        : '<a class="page-link" href="' . e($link($page - 1)) . '">Previous</a>';
    echo '</li>';

    $window = 2;
    $start = max(1, $page - $window);
    $end = min($totalPages, $page + $window);
    if ($start > 1) {
        echo '<li class="page-item"><a class="page-link" href="' . e($link(1)) . '">1</a></li>';
        if ($start > 2) {
            echo '<li class="page-item disabled"><span class="page-link">…</span></li>';
        }
    }
    for ($p = $start; $p <= $end; $p++) {
        $active = $p === $page ? ' active' : '';
        echo '<li class="page-item' . $active . '">';
        echo '<a class="page-link" href="' . e($link($p)) . '">' . $p . '</a></li>';
    }
    if ($end < $totalPages) {
        if ($end < $totalPages - 1) {
            echo '<li class="page-item disabled"><span class="page-link">…</span></li>';
        }
        echo '<li class="page-item"><a class="page-link" href="' . e($link($totalPages)) . '">'
            . $totalPages . '</a></li>';
    }

    $nextDisabled = $page >= $totalPages;
    echo '<li class="page-item' . ($nextDisabled ? ' disabled' : '') . '">';
    echo $nextDisabled
        ? '<span class="page-link">Next</span>'
        : '<a class="page-link" href="' . e($link($page + 1)) . '">Next</a>';
    echo '</li></ul></nav>';
}

/**
 * Human-readable role label for chips and the sidebar card.
 */
function role_label(string $role): string
{
    return match ($role) {
        'student' => 'Student',
        'office_operator' => 'Office operator',
        'office_incharge' => 'Office in-charge',
        'chairperson' => 'Chairperson',
        'registrar' => 'Registrar',
        'super_admin' => 'Super admin',
        'management' => 'Management',
        default => $role,
    };
}

/**
 * Initials from a display name (up to 2 letters).
 */
function user_initials(string $name): string
{
    $parts = preg_split('/\s+/', trim($name)) ?: [];
    $initials = '';
    foreach ($parts as $part) {
        if ($part === '') {
            continue;
        }
        $initials .= mb_strtoupper(mb_substr($part, 0, 1));
        if (mb_strlen($initials) >= 2) {
            break;
        }
    }
    return $initials !== '' ? $initials : 'U';
}

/**
 * Brand mark: logo.png when present, otherwise a navy "U" tile + UFMS text.
 */
function brand_mark_html(bool $compact = false): string
{
    $logoPath = __DIR__ . '/../assets/img/logo.png';
    $logoUrl = base_path('assets/img/logo.png');
    $html = '<span class="brand-mark">';
    if (is_file($logoPath)) {
        $html .= '<img src="' . e($logoUrl) . '" alt="" class="brand-logo" height="32" width="32">';
    } else {
        $html .= '<span class="brand-fallback" aria-hidden="true">U</span>';
    }
    if (!$compact) {
        $html .= '<span class="brand-text">UFMS</span>';
    }
    $html .= '</span>';
    return $html;
}

/**
 * Colored deadline label for office tables and ticket details.
 */
function deadline_label(?string $deadlineAt, string $status): string
{
    if ($deadlineAt === null || $deadlineAt === '') {
        return '<span class="deadline-label deadline-muted">—</span>';
    }
    if (in_array($status, ['resolved', 'closed'], true)) {
        return '<span class="deadline-label deadline-muted">' . e(format_datetime($deadlineAt)) . '</span>';
    }

    $ts = strtotime($deadlineAt);
    if ($ts === false) {
        return '<span class="deadline-label deadline-muted">—</span>';
    }

    $now = time();
    $diff = $ts - $now;
    if ($diff < 0) {
        $days = (int) ceil(abs($diff) / 86400);
        $text = $days <= 1 ? 'Overdue by 1 day' : ('Overdue by ' . $days . ' days');
        return '<span class="deadline-label deadline-overdue">' . e($text) . '</span>';
    }
    if ($diff <= 86400) {
        $hours = max(1, (int) ceil($diff / 3600));
        return '<span class="deadline-label deadline-soon">' . e('Due in ' . $hours . 'h') . '</span>';
    }

    return '<span class="deadline-label deadline-muted">' . e(format_datetime($deadlineAt)) . '</span>';
}

/**
 * Vertical progress stepper for ticket detail sidebars.
 */
function progress_stepper(string $status): string
{
    $steps = ['Submitted', 'Assigned', 'Under Process', 'Resolved', 'Closed'];
    $current = match ($status) {
        'new' => 0,
        'assigned' => 1,
        'in_progress', 'awaiting_student', 'reopened' => 2,
        'resolved' => 3,
        'closed' => 4,
        default => 0,
    };

    $html = '<ol class="progress-stepper">';
    foreach ($steps as $i => $label) {
        $class = 'step';
        if ($i < $current) {
            $class .= ' is-done';
        } elseif ($i === $current) {
            $class .= ' is-current';
        }
        $html .= '<li class="' . $class . '">';
        $html .= '<span class="step-marker">';
        $html .= $i < $current
            ? '<i class="bi bi-check" aria-hidden="true"></i>'
            : '<span class="step-num">' . ($i + 1) . '</span>';
        $html .= '</span>';
        $html .= '<span class="step-label">' . e($label);
        if ($i === 2 && $status === 'awaiting_student') {
            $html .= '<span class="step-note">Awaiting Student Information</span>';
        }
        if ($i === 2 && $status === 'reopened') {
            $html .= '<span class="step-note step-note-danger">Reopened</span>';
        }
        $html .= '</span></li>';
    }
    $html .= '</ol>';
    return $html;
}

/**
 * Square icon button linking to a ticket.
 */
function chevron_link(string $href, string $label = 'Open'): string
{
    return '<a class="btn-icon-square" href="' . e($href) . '" title="' . e($label)
        . '" aria-label="' . e($label) . '"><i class="bi bi-chevron-right" aria-hidden="true"></i></a>';
}
