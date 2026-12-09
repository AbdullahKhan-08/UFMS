<?php
/**
 * Shared page chrome: sidebar, top bar, content wrapper.
 */

declare(strict_types=1);

require_once __DIR__ . '/auth.php';

/**
 * Menu items for the current role.
 *
 * @return list<array{label:string,href:string}>
 */
function layout_menu_items(string $role): array
{
    return match ($role) {
        'student' => [
            ['label' => 'Dashboard', 'href' => base_path('student/dashboard.php')],
            ['label' => 'Submit query', 'href' => base_path('student/submit.php')],
            ['label' => 'My queries', 'href' => base_path('student/queries.php')],
            ['label' => 'Track query', 'href' => base_path('student/track.php')],
        ],
        'office_operator', 'office_incharge' => [
            ['label' => 'Dashboard', 'href' => base_path('office/dashboard.php')],
            ['label' => 'Queries', 'href' => base_path('office/tickets.php')],
        ],
        'chairperson', 'registrar', 'management' => [
            ['label' => 'Overview', 'href' => base_path('admin/overview.php')],
        ],
        'super_admin' => [
            ['label' => 'Dashboard', 'href' => base_path('admin/dashboard.php')],
            ['label' => 'Overview', 'href' => base_path('admin/overview.php')],
            ['label' => 'Offices', 'href' => base_path('admin/offices.php')],
            ['label' => 'Categories', 'href' => base_path('admin/categories.php')],
            ['label' => 'Users', 'href' => base_path('admin/users.php')],
        ],
        default => [],
    };
}

/**
 * Whether a menu href matches the current request path.
 */
function layout_is_active(string $href): bool
{
    $current = parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH) ?: '';
    $target = parse_url($href, PHP_URL_PATH) ?: '';
    return $current !== '' && $current === $target;
}

/**
 * Render opening HTML, sidebar, and top bar. Call before page body content.
 */
function page_start(string $title): void
{
    require_login();
    $user = current_user();
    $role = $user['role'] ?? '';
    $items = layout_menu_items($role);
    $csrf = csrf_token();
    ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf" content="<?= e($csrf) ?>">
    <title><?= e($title) ?> · UFMS</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="<?= e(base_path('assets/css/theme.css')) ?>" rel="stylesheet">
</head>
<body>
<div class="ufms-shell">
    <!-- Desktop sidebar -->
    <aside class="ufms-sidebar d-none d-lg-flex flex-column">
        <a class="brand" href="<?= e(role_home($role)) ?>">UFMS</a>
        <nav class="ufms-nav flex-grow-1">
            <?php foreach ($items as $item): ?>
                <a href="<?= e($item['href']) ?>"
                   class="<?= layout_is_active($item['href']) ? 'active' : '' ?>">
                    <?= e($item['label']) ?>
                </a>
            <?php endforeach; ?>
        </nav>
    </aside>

    <!-- Mobile offcanvas sidebar -->
    <div class="offcanvas offcanvas-start d-lg-none" tabindex="-1" id="ufmsSidebar"
         aria-labelledby="ufmsSidebarLabel">
        <div class="offcanvas-header border-bottom">
            <h5 class="offcanvas-title text-primary fw-bold" id="ufmsSidebarLabel">UFMS</h5>
            <button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="Close"></button>
        </div>
        <div class="offcanvas-body p-0">
            <nav class="ufms-nav pt-2">
                <?php foreach ($items as $item): ?>
                    <a href="<?= e($item['href']) ?>"
                       class="<?= layout_is_active($item['href']) ? 'active' : '' ?>">
                        <?= e($item['label']) ?>
                    </a>
                <?php endforeach; ?>
            </nav>
        </div>
    </div>

    <div class="ufms-main d-flex flex-column">
        <header class="ufms-topbar">
            <button class="btn btn-outline-secondary btn-sm d-lg-none" type="button"
                    data-bs-toggle="offcanvas" data-bs-target="#ufmsSidebar"
                    aria-controls="ufmsSidebar" aria-label="Open menu">
                Menu
            </button>
            <h1 class="page-title"><?= e($title) ?></h1>
            <span class="ufms-bell" title="Notifications" aria-label="Notifications">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                     stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/>
                    <path d="M13.73 21a2 2 0 0 1-3.46 0"/>
                </svg>
            </span>
            <div class="dropdown ufms-user-menu">
                <a class="dropdown-toggle" href="#" role="button" data-bs-toggle="dropdown"
                   aria-expanded="false">
                    <?= e($user['name'] ?? '') ?>
                </a>
                <ul class="dropdown-menu dropdown-menu-end">
                    <li>
                        <span class="dropdown-item-text text-muted small">
                            <?= e($user['email'] ?? '') ?>
                        </span>
                    </li>
                    <li><hr class="dropdown-divider"></li>
                    <li>
                        <a class="dropdown-item" href="<?= e(base_path('logout.php')) ?>">Logout</a>
                    </li>
                </ul>
            </div>
        </header>
        <main class="ufms-content flex-grow-1">
<?php
}

/**
 * Close content wrapper and load Bootstrap JS.
 */
function page_end(): void
{
    ?>
        </main>
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
<?php
}
