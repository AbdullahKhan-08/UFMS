<?php
/**
 * Super-admin dashboard: high-level entity counts.
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/layout.php';

require_role(['super_admin']);

$pdo = db();

$users = (int) $pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();
$offices = (int) $pdo->query('SELECT COUNT(*) FROM offices WHERE is_active = 1')->fetchColumn();
$categories = (int) $pdo->query('SELECT COUNT(*) FROM query_categories WHERE is_active = 1')->fetchColumn();
$tickets = (int) $pdo->query('SELECT COUNT(*) FROM tickets')->fetchColumn();

page_start('Dashboard', 'Administration overview');
page_header('Dashboard', 'Quick counts across the facilitation system');
?>

<div class="stat-cards cols-4">
    <?= stat_card('bi-people', 'Users', $users) ?>
    <?= stat_card('bi-building', 'Active offices', $offices) ?>
    <?= stat_card('bi-tags', 'Active categories', $categories) ?>
    <?= stat_card('bi-ticket-perforated', 'Tickets', $tickets) ?>
</div>

<div class="ufms-card p-3">
    <p class="text-muted mb-0">
        Manage
        <a href="<?= e(base_path('admin/offices.php')) ?>">offices</a>,
        <a href="<?= e(base_path('admin/categories.php')) ?>">categories</a>
        and
        <a href="<?= e(base_path('admin/users.php')) ?>">users</a>.
    </p>
</div>

<?php page_end(); ?>
