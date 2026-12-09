<?php
/**
 * Leadership overview: ticket counts per office.
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/layout.php';
require_once __DIR__ . '/../includes/functions.php';

require_role(['chairperson', 'registrar', 'management', 'super_admin']);

$rows = db()->query(
    'SELECT o.office_id, o.office_name,
            COUNT(t.ticket_id) AS total,
            SUM(CASE WHEN t.ticket_id IS NOT NULL
                      AND t.status NOT IN (\'resolved\', \'closed\') THEN 1 ELSE 0 END) AS open_count,
            SUM(CASE WHEN t.ticket_id IS NOT NULL
                      AND t.status NOT IN (\'resolved\', \'closed\')
                      AND t.deadline_at IS NOT NULL
                      AND t.deadline_at < NOW() THEN 1 ELSE 0 END) AS overdue_count
     FROM offices o
     LEFT JOIN tickets t ON t.current_office_id = o.office_id
     WHERE o.is_active = 1
     GROUP BY o.office_id, o.office_name
     ORDER BY o.office_name'
)->fetchAll();

page_start('Overview');
?>

<p class="text-muted mb-3">Charts and live statistics are added later.</p>

<div class="ufms-card p-3">
    <div class="table-responsive">
        <table class="table-ufms">
            <thead>
            <tr>
                <th>Office</th>
                <th>Total</th>
                <th>Open</th>
                <th>Overdue</th>
            </tr>
            </thead>
            <tbody>
            <?php if ($rows === []): ?>
                <tr><td colspan="4" class="text-muted">No active offices.</td></tr>
            <?php else: ?>
                <?php foreach ($rows as $row): ?>
                    <tr>
                        <td><?= e($row['office_name']) ?></td>
                        <td><?= (int) $row['total'] ?></td>
                        <td><?= (int) $row['open_count'] ?></td>
                        <td><?= (int) $row['overdue_count'] ?></td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php page_end(); ?>
