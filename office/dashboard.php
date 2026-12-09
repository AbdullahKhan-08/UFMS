<?php
/**
 * Office staff dashboard: workload cards, tabs, paginated ticket table.
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/layout.php';

require_role(['office_operator', 'office_incharge']);

$officeIds = current_office_ids();
$q = trim((string) ($_GET['q'] ?? ''));
$tab = trim((string) ($_GET['tab'] ?? 'all'));
$priority = trim((string) ($_GET['priority'] ?? ''));
$page = max(1, (int) ($_GET['page'] ?? 1));
$perPage = 15;

$allowedTabs = ['all', 'new', 'in_progress', 'due_soon', 'overdue'];
if (!in_array($tab, $allowedTabs, true)) {
    $tab = 'all';
}
$priorityOptions = priority_filter_options();
if ($priority !== '' && !array_key_exists($priority, $priorityOptions)) {
    $priority = '';
}

$counts = [
    'new' => 0,
    'in_progress' => 0,
    'due_soon' => 0,
    'overdue' => 0,
    'resolved_week' => 0,
    'all' => 0,
];
$tickets = [];
$total = 0;
$totalPages = 1;

if ($officeIds !== []) {
    $in = sql_int_in($officeIds, 'oid');
    $pdo = db();

    $countSql = 'SELECT
            COUNT(*) AS total_all,
            SUM(CASE WHEN status IN (\'new\', \'assigned\') THEN 1 ELSE 0 END) AS new_count,
            SUM(CASE WHEN status = \'in_progress\' THEN 1 ELSE 0 END) AS in_progress,
            SUM(CASE
                WHEN status NOT IN (\'resolved\', \'closed\')
                     AND deadline_at IS NOT NULL
                     AND deadline_at >= NOW()
                     AND deadline_at <= DATE_ADD(NOW(), INTERVAL 24 HOUR)
                THEN 1 ELSE 0 END) AS due_soon,
            SUM(CASE
                WHEN status NOT IN (\'resolved\', \'closed\')
                     AND deadline_at IS NOT NULL
                     AND deadline_at < NOW()
                THEN 1 ELSE 0 END) AS overdue,
            SUM(CASE
                WHEN status = \'resolved\'
                     AND resolved_at IS NOT NULL
                     AND resolved_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)
                THEN 1 ELSE 0 END) AS resolved_week
         FROM tickets
         WHERE current_office_id IN (' . $in['sql'] . ')';
    $countStmt = $pdo->prepare($countSql);
    $countStmt->execute($in['params']);
    $row = $countStmt->fetch() ?: [];
    $counts['all'] = (int) ($row['total_all'] ?? 0);
    $counts['new'] = (int) ($row['new_count'] ?? 0);
    $counts['in_progress'] = (int) ($row['in_progress'] ?? 0);
    $counts['due_soon'] = (int) ($row['due_soon'] ?? 0);
    $counts['overdue'] = (int) ($row['overdue'] ?? 0);
    $counts['resolved_week'] = (int) ($row['resolved_week'] ?? 0);

    $where = ' WHERE t.current_office_id IN (' . $in['sql'] . ')';
    $params = $in['params'];

    if ($tab === 'new') {
        $where .= ' AND t.status IN (\'new\', \'assigned\')';
    } elseif ($tab === 'in_progress') {
        $where .= ' AND t.status = \'in_progress\'';
    } elseif ($tab === 'due_soon') {
        $where .= ' AND t.status NOT IN (\'resolved\', \'closed\')
                    AND t.deadline_at IS NOT NULL
                    AND t.deadline_at >= NOW()
                    AND t.deadline_at <= DATE_ADD(NOW(), INTERVAL 24 HOUR)';
    } elseif ($tab === 'overdue') {
        $where .= ' AND t.status NOT IN (\'resolved\', \'closed\')
                    AND t.deadline_at IS NOT NULL
                    AND t.deadline_at < NOW()';
    }

    if ($q !== '') {
        $where .= ' AND (t.reference_no LIKE :q OR t.subject LIKE :q OR su.name LIKE :q)';
        $params[':q'] = '%' . $q . '%';
    }
    if ($priority !== '') {
        $where .= ' AND t.priority = :priority';
        $params[':priority'] = $priority;
    }

    $from = ' FROM tickets t
              INNER JOIN students s ON s.student_id = t.student_id
              INNER JOIN users su ON su.user_id = s.user_id';

    $totalStmt = $pdo->prepare('SELECT COUNT(*)' . $from . $where);
    $totalStmt->execute($params);
    $total = (int) $totalStmt->fetchColumn();
    $totalPages = max(1, (int) ceil($total / $perPage));
    if ($page > $totalPages) {
        $page = $totalPages;
    }
    $offset = ($page - 1) * $perPage;

    $listSql = 'SELECT t.ticket_id, t.reference_no, t.subject, t.priority, t.status, t.deadline_at,
                       su.name AS student_name'
        . $from . $where
        . ' ORDER BY t.created_at DESC LIMIT ' . (int) $perPage . ' OFFSET ' . (int) $offset;
    $listStmt = $pdo->prepare($listSql);
    $listStmt->execute($params);
    $tickets = $listStmt->fetchAll();
}

$pageQuery = ['tab' => $tab, 'q' => $q, 'priority' => $priority];

page_start('Queries Dashboard', 'Tickets currently with your office');
?>

<div class="stat-cards">
    <?= stat_card('bi-envelope-open', 'New', (int) $counts['new']) ?>
    <?= stat_card('bi-arrow-repeat', 'Under process', (int) $counts['in_progress']) ?>
    <?= stat_card('bi-clock', 'Due within 24 hours', (int) $counts['due_soon']) ?>
    <?= stat_card('bi-exclamation-triangle', 'Overdue', (int) $counts['overdue']) ?>
    <?= stat_card('bi-check2-circle', 'Resolved this week', (int) $counts['resolved_week']) ?>
</div>

<div class="ufms-card p-3">
    <div class="ufms-tabs">
        <?php
        $tabs = [
            'all' => ['All', $counts['all']],
            'new' => ['New', $counts['new']],
            'in_progress' => ['Under process', $counts['in_progress']],
            'due_soon' => ['Due soon', $counts['due_soon']],
            'overdue' => ['Overdue', $counts['overdue']],
        ];
        foreach ($tabs as $key => [$label, $n]):
            $href = base_path('office/dashboard.php?' . http_build_query([
                'tab' => $key,
                'q' => $q,
                'priority' => $priority,
            ]));
            ?>
            <a href="<?= e($href) ?>" class="<?= $tab === $key ? 'active' : '' ?>">
                <?= e($label) ?>
                <span class="tab-count"><?= (int) $n ?></span>
            </a>
        <?php endforeach; ?>
    </div>

    <form class="row g-2 align-items-end mb-3" method="get" action="<?= e(base_path('office/dashboard.php')) ?>">
        <input type="hidden" name="tab" value="<?= e($tab) ?>">
        <div class="col-md-6">
            <label class="form-label" for="q">Search</label>
            <div class="search-field">
                <i class="bi bi-search" aria-hidden="true"></i>
                <input class="form-control" type="search" id="q" name="q"
                       value="<?= e($q) ?>" placeholder="Reference, subject or student">
            </div>
        </div>
        <div class="col-md-4">
            <label class="form-label" for="priority">Priority</label>
            <select class="form-select" id="priority" name="priority">
                <option value="">All priorities</option>
                <?php foreach ($priorityOptions as $code => $label): ?>
                    <option value="<?= e($code) ?>" <?= $priority === $code ? 'selected' : '' ?>><?= e($label) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-2">
            <button class="btn btn-primary w-100" type="submit">Filter</button>
        </div>
    </form>

    <?php if ($officeIds === []): ?>
        <?= empty_state('bi-building', 'No office assignment', 'You are not assigned to any office yet.') ?>
    <?php elseif ($tickets === []): ?>
        <?= empty_state('bi-inbox', 'No queries match', 'Try another tab or clear your filters.') ?>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table-ufms">
                <thead>
                <tr>
                    <th>Reference</th>
                    <th>Subject</th>
                    <th>Priority</th>
                    <th>Status</th>
                    <th>Deadline</th>
                    <th></th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($tickets as $row): ?>
                    <tr>
                        <td>
                            <a class="ref-link" href="<?= e(base_path('office/ticket.php?id=' . (int) $row['ticket_id'])) ?>">
                                <?= e($row['reference_no']) ?>
                            </a>
                        </td>
                        <td>
                            <?= e($row['subject']) ?>
                            <span class="sub-muted"><?= e($row['student_name']) ?></span>
                        </td>
                        <td><?= priority_badge($row['priority']) ?></td>
                        <td><?= status_badge($row['status']) ?></td>
                        <td><?= deadline_label($row['deadline_at'], $row['status']) ?></td>
                        <td><?= chevron_link(base_path('office/ticket.php?id=' . (int) $row['ticket_id'])) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php render_pagination('office/dashboard.php', $pageQuery, $page, $totalPages); ?>
    <?php endif; ?>
</div>

<?php page_end(); ?>
