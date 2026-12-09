<?php
/**
 * Super-admin dashboard: high-level entity counts.
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/layout.php';
require_once __DIR__ . '/../includes/functions.php';

require_role(['super_admin']);

$pdo = db();

$users = (int) $pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();
$offices = (int) $pdo->query('SELECT COUNT(*) FROM offices WHERE is_active = 1')->fetchColumn();
$categories = (int) $pdo->query('SELECT COUNT(*) FROM query_categories WHERE is_active = 1')->fetchColumn();
$tickets = (int) $pdo->query('SELECT COUNT(*) FROM tickets')->fetchColumn();

page_start('Dashboard');
?>

<div class="stat-cards">
    <div class="stat-card">
        <div class="stat-label">Users</div>
        <div class="stat-value"><?= $users ?></div>
    </div>
    <div class="stat-card">
        <div class="stat-label">Active offices</div>
        <div class="stat-value"><?= $offices ?></div>
    </div>
    <div class="stat-card">
        <div class="stat-label">Active categories</div>
        <div class="stat-value"><?= $categories ?></div>
    </div>
    <div class="stat-card">
        <div class="stat-label">Tickets</div>
        <div class="stat-value"><?= $tickets ?></div>
    </div>
</div>

<p class="text-muted mb-0">
    Manage <a href="<?= e(base_path('admin/offices.php')) ?>">offices</a>,
    <a href="<?= e(base_path('admin/categories.php')) ?>">categories</a>
    and <a href="<?= e(base_path('admin/users.php')) ?>">users</a>.
</p>

<?php page_end(); ?>
