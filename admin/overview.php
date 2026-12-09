<?php
/**
 * Leadership overview: KPIs and office workload (no charts yet).
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/layout.php';

require_role(['chairperson', 'registrar', 'management', 'super_admin']);

$range = trim((string) ($_GET['range'] ?? 'all'));
$ranges = [
    'today' => 'Today',
    '7d' => '7 days',
    '30d' => '30 days',
    'year' => 'This year',
    'all' => 'All',
];
if (!array_key_exists($range, $ranges)) {
    $range = 'all';
}

$dateFilter = match ($range) {
    'today' => ' AND t.created_at >= CURDATE()',
    '7d' => ' AND t.created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)',
    '30d' => ' AND t.created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)',
    'year' => ' AND t.created_at >= DATE_FORMAT(NOW(), \'%Y-01-01\')',
    default => '',
};

$pdo = db();

$kpiSql = 'SELECT
    COUNT(*) AS total,
    SUM(CASE WHEN status NOT IN (\'resolved\', \'closed\') THEN 1 ELSE 0 END) AS pending,
    SUM(CASE WHEN status IN (\'resolved\', \'closed\') THEN 1 ELSE 0 END) AS resolved,
    SUM(CASE WHEN status NOT IN (\'resolved\', \'closed\')
              AND deadline_at IS NOT NULL AND deadline_at < NOW() THEN 1 ELSE 0 END) AS overdue,
    AVG(CASE WHEN status IN (\'resolved\', \'closed\')
              AND resolved_at IS NOT NULL
             THEN TIMESTAMPDIFF(MINUTE, created_at, resolved_at) / 60 END) AS avg_hours,
    SUM(CASE WHEN status IN (\'resolved\', \'closed\')
              AND resolved_at IS NOT NULL AND deadline_at IS NOT NULL
              AND resolved_at <= deadline_at THEN 1 ELSE 0 END) AS sla_ok,
    SUM(CASE WHEN status IN (\'resolved\', \'closed\')
              AND resolved_at IS NOT NULL AND deadline_at IS NOT NULL THEN 1 ELSE 0 END) AS sla_base
 FROM tickets t
 WHERE 1=1' . $dateFilter;

$kpi = $pdo->query($kpiSql)->fetch() ?: [];
$total = (int) ($kpi['total'] ?? 0);
$pending = (int) ($kpi['pending'] ?? 0);
$resolved = (int) ($kpi['resolved'] ?? 0);
$overdue = (int) ($kpi['overdue'] ?? 0);
$avgHours = $kpi['avg_hours'] !== null ? number_format((float) $kpi['avg_hours'], 1) . ' h' : 'n/a';
$slaBase = (int) ($kpi['sla_base'] ?? 0);
$slaOk = (int) ($kpi['sla_ok'] ?? 0);
$slaPct = $slaBase > 0 ? number_format(($slaOk / $slaBase) * 100, 1) . '%' : 'n/a';

$officeSql = 'SELECT o.office_id, o.office_name,
        COUNT(t.ticket_id) AS total,
        SUM(CASE WHEN t.ticket_id IS NOT NULL AND t.status NOT IN (\'resolved\', \'closed\') THEN 1 ELSE 0 END) AS open_count,
        SUM(CASE WHEN t.ticket_id IS NOT NULL AND t.status NOT IN (\'resolved\', \'closed\')
                  AND t.deadline_at IS NOT NULL AND t.deadline_at < NOW() THEN 1 ELSE 0 END) AS overdue_count,
        AVG(CASE WHEN t.status IN (\'resolved\', \'closed\') AND t.resolved_at IS NOT NULL
                 THEN TIMESTAMPDIFF(MINUTE, t.created_at, t.resolved_at) / 60 END) AS avg_hours
 FROM offices o
 LEFT JOIN tickets t ON t.current_office_id = o.office_id';
if ($dateFilter !== '') {
    $officeSql .= $dateFilter;
}
$officeSql .= ' WHERE o.is_active = 1
 GROUP BY o.office_id, o.office_name
 ORDER BY overdue_count DESC, total DESC, o.office_name';

$offices = $pdo->query($officeSql)->fetchAll();

$mostOverdue = null;
$mostEfficient = null;
foreach ($offices as $o) {
    if ($mostOverdue === null || (int) $o['overdue_count'] > (int) $mostOverdue['overdue_count']) {
        if ((int) $o['overdue_count'] > 0) {
            $mostOverdue = $o;
        }
    }
    if ($o['avg_hours'] !== null && (int) $o['total'] > 0) {
        if ($mostEfficient === null || (float) $o['avg_hours'] < (float) $mostEfficient['avg_hours']) {
            // only offices with at least one resolved ticket (avg_hours not null implies that)
            $mostEfficient = $o;
        }
    }
}

$maxTotal = 1;
foreach ($offices as $o) {
    $maxTotal = max($maxTotal, (int) $o['total']);
}

$rangeSelect = '<form method="get" action="' . e(base_path('admin/overview.php')) . '" class="d-flex gap-2">'
    . '<select class="form-select form-select-sm" name="range" onchange="this.form.submit()" style="min-width:140px">'
    . implode('', array_map(static function ($k, $v) use ($range) {
        $sel = $range === $k ? ' selected' : '';
        return '<option value="' . e($k) . '"' . $sel . '>' . e($v) . '</option>';
    }, array_keys($ranges), array_values($ranges)))
    . '</select></form>';

page_start('University Overview', 'Live workload across facilitation offices');
page_header('University Overview', 'Computed from tickets and offices — charts are added later', $rangeSelect);
?>

<div class="stat-cards cols-7">
    <?= stat_card('bi-inbox', 'Total queries received', $total) ?>
    <?= stat_card('bi-hourglass-split', 'Pending', $pending) ?>
    <?= stat_card('bi-check2-circle', 'Resolved', $resolved) ?>
    <?= stat_card('bi-exclamation-triangle', 'Overdue', $overdue) ?>
    <?= stat_card('bi-stopwatch', 'Average resolution time', $avgHours) ?>
    <?= stat_card('bi-shield-check', 'SLA compliance', $slaPct) ?>
    <?= stat_card('bi-star', 'Student satisfaction', 'n/a', 'Available after feedback is built') ?>
</div>

<div class="row g-3 mb-3">
    <div class="col-md-6">
        <div class="ufms-card p-3 h-100">
            <h2 class="h6 mb-2">Most overdue office</h2>
            <?php if ($mostOverdue === null): ?>
                <p class="text-muted mb-0">No data yet</p>
            <?php else: ?>
                <div class="fw-semibold"><?= e($mostOverdue['office_name']) ?></div>
                <div class="text-muted small"><?= (int) $mostOverdue['overdue_count'] ?> overdue tickets</div>
            <?php endif; ?>
        </div>
    </div>
    <div class="col-md-6">
        <div class="ufms-card p-3 h-100">
            <h2 class="h6 mb-2">Most efficient office</h2>
            <?php if ($mostEfficient === null): ?>
                <p class="text-muted mb-0">No data yet</p>
            <?php else: ?>
                <div class="fw-semibold"><?= e($mostEfficient['office_name']) ?></div>
                <div class="text-muted small">
                    Avg <?= e(number_format((float) $mostEfficient['avg_hours'], 1)) ?> h to resolve
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<div class="ufms-card p-3">
    <h2 class="h6 mb-3">Office-wise workload</h2>
    <?php if ($offices === []): ?>
        <?= empty_state('bi-building', 'No active offices', 'Add offices in the admin module.') ?>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table-ufms">
                <thead>
                <tr>
                    <th>Office</th>
                    <th>Total</th>
                    <th>Open</th>
                    <th>Overdue</th>
                    <th>Avg resolution</th>
                    <th>Share</th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($offices as $o): ?>
                    <?php
                    $totalO = (int) $o['total'];
                    $overO = (int) $o['overdue_count'];
                    $openO = (int) $o['open_count'];
                    $pctTotal = $maxTotal > 0 ? ($totalO / $maxTotal) * 100 : 0;
                    $pctOver = $totalO > 0 ? ($overO / $totalO) * $pctTotal : 0;
                    $pctRest = max(0, $pctTotal - $pctOver);
                    $avg = $o['avg_hours'] !== null ? number_format((float) $o['avg_hours'], 1) . ' h' : '—';
                    ?>
                    <tr>
                        <td><?= e($o['office_name']) ?></td>
                        <td><?= $totalO ?></td>
                        <td><?= $openO ?></td>
                        <td><?= $overO ?></td>
                        <td><?= e($avg) ?></td>
                        <td style="min-width:120px">
                            <div class="workload-bar" title="<?= e((string) round($pctTotal)) ?>% of busiest">
                                <div class="seg-overdue" style="width: <?= e((string) $pctOver) ?>%"></div>
                                <div class="seg-total" style="width: <?= e((string) $pctRest) ?>%"></div>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<?php page_end(); ?>
