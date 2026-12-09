<?php
/**
 * Shared page chrome: sidebar, top bar, content wrapper.
 */

declare(strict_types=1);

require_once __DIR__ . '/ui.php';

/**
 * Menu items for the current role (label, href, Bootstrap Icons class).
 *
 * @return list<array{label:string,href:string,icon:string}>
 */
function layout_menu_items(string $role): array
{
    return match ($role) {
        'student' => [
            ['label' => 'Dashboard', 'href' => base_path('student/dashboard.php'), 'icon' => 'bi-grid'],
            ['label' => 'Submit query', 'href' => base_path('student/submit.php'), 'icon' => 'bi-plus-circle'],
            ['label' => 'My queries', 'href' => base_path('student/queries.php'), 'icon' => 'bi-list-ul'],
            ['label' => 'Track query', 'href' => base_path('student/track.php'), 'icon' => 'bi-search'],
        ],
        'office_operator', 'office_incharge' => [
            ['label' => 'Dashboard', 'href' => base_path('office/dashboard.php'), 'icon' => 'bi-grid'],
            ['label' => 'Queries', 'href' => base_path('office/tickets.php'), 'icon' => 'bi-inbox'],
        ],
        'chairperson', 'registrar', 'management' => [
            ['label' => 'Overview', 'href' => base_path('admin/overview.php'), 'icon' => 'bi-bar-chart'],
        ],
        'super_admin' => [
            ['label' => 'Dashboard', 'href' => base_path('admin/dashboard.php'), 'icon' => 'bi-grid'],
            ['label' => 'Overview', 'href' => base_path('admin/overview.php'), 'icon' => 'bi-bar-chart'],
            ['label' => 'Offices', 'href' => base_path('admin/offices.php'), 'icon' => 'bi-building'],
            ['label' => 'Categories', 'href' => base_path('admin/categories.php'), 'icon' => 'bi-tags'],
            ['label' => 'Users', 'href' => base_path('admin/users.php'), 'icon' => 'bi-people'],
        ],
        default => [],
    };
}

/**
 * Dark navy sidebar for leadership / super admin roles.
 */
function layout_is_dark_sidebar(string $role): bool
{
    return in_array($role, ['chairperson', 'registrar', 'management', 'super_admin'], true);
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
 * Render nav links (shared by desktop sidebar and offcanvas).
 *
 * @param list<array{label:string,href:string,icon:string}> $items
 */
function layout_render_nav(array $items): void
{
    echo '<nav class="ufms-nav">';
    foreach ($items as $item) {
        $active = layout_is_active($item['href']) ? ' active' : '';
        echo '<a href="' . e($item['href']) . '" class="' . $active . '">';
        echo '<i class="bi ' . e($item['icon']) . ' nav-ico" aria-hidden="true"></i>';
        echo '<span class="nav-label">' . e($item['label']) . '</span>';
        echo '</a>';
    }
    echo '</nav>';
}

/**
 * Sidebar user card with logout.
 *
 * @param array{name:string,role:string} $user
 */
function layout_render_user_card(array $user): void
{
    echo '<div class="sidebar-user-card">';
    echo '<div class="user-avatar">' . e(user_initials($user['name'])) . '</div>';
    echo '<div class="sidebar-user-meta">';
    echo '<div class="sidebar-user-name">' . e($user['name']) . '</div>';
    echo '<div class="sidebar-user-role">' . e(role_label($user['role'])) . '</div>';
    echo '</div>';
    echo '<a class="sidebar-logout" href="' . e(base_path('logout.php')) . '" title="Logout" aria-label="Logout">';
    echo '<i class="bi bi-box-arrow-right" aria-hidden="true"></i>';
    echo '</a></div>';
}

/**
 * Open HTML shell: sidebar + top bar. Optional subtitle under the title.
 */
function page_start(string $title, string $subtitle = ''): void
{
    require_login();
    $user = current_user();
    $role = $user['role'] ?? '';
    $items = layout_menu_items($role);
    $dark = layout_is_dark_sidebar($role);
    $sidebarClass = $dark ? 'sidebar-dark' : 'sidebar-light';
    $csrf = csrf_token();
    $favicon = __DIR__ . '/../assets/img/favicon.png';
    ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf" content="<?= e($csrf) ?>">
    <title><?= e($title) ?> · UFMS</title>
    <?php if (is_file($favicon)): ?>
        <link rel="icon" href="<?= e(base_path('assets/img/favicon.png')) ?>" type="image/png">
    <?php endif; ?>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="<?= e(base_path('assets/css/theme.css')) ?>" rel="stylesheet">
</head>
<body>
<div class="ufms-shell" id="ufmsShell">
    <aside class="ufms-sidebar d-none d-lg-flex flex-column <?= e($sidebarClass) ?>" id="ufmsDesktopSidebar">
        <div class="sidebar-top">
            <a class="brand-link" href="<?= e(role_home($role)) ?>"><?= brand_mark_html() ?></a>
            <button type="button" class="sidebar-collapse-btn" id="sidebarCollapseBtn"
                    title="Collapse sidebar" aria-label="Collapse sidebar">
                <i class="bi bi-chevron-left" aria-hidden="true"></i>
            </button>
        </div>
        <?php layout_render_nav($items); ?>
        <?php layout_render_user_card($user); ?>
    </aside>

    <div class="offcanvas offcanvas-start d-lg-none <?= e($sidebarClass) ?>" tabindex="-1" id="ufmsSidebar"
         aria-labelledby="ufmsSidebarLabel">
        <div class="offcanvas-header">
            <a class="brand-link" href="<?= e(role_home($role)) ?>" id="ufmsSidebarLabel"><?= brand_mark_html() ?></a>
            <button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="Close"></button>
        </div>
        <div class="offcanvas-body d-flex flex-column p-0">
            <?php layout_render_nav($items); ?>
            <?php layout_render_user_card($user); ?>
        </div>
    </div>

    <div class="ufms-main d-flex flex-column">
        <header class="ufms-topbar">
            <button class="btn btn-outline-secondary d-lg-none" type="button"
                    data-bs-toggle="offcanvas" data-bs-target="#ufmsSidebar"
                    aria-controls="ufmsSidebar" aria-label="Open menu">
                <i class="bi bi-list" aria-hidden="true"></i>
            </button>
            <div class="page-title-wrap">
                <h1 class="page-title"><?= e($title) ?></h1>
                <?php if ($subtitle !== ''): ?>
                    <p class="page-subtitle"><?= e($subtitle) ?></p>
                <?php endif; ?>
            </div>
            <span class="ufms-bell" title="Notifications" aria-label="Notifications">
                <i class="bi bi-bell" aria-hidden="true"></i>
            </span>
            <div class="user-chip" title="<?= e($user['email'] ?? '') ?>">
                <span class="user-avatar"><?= e(user_initials($user['name'] ?? '')) ?></span>
                <span class="user-chip-text">
                    <span class="user-chip-name d-block"><?= e($user['name'] ?? '') ?></span>
                    <span class="user-chip-role d-block"><?= e(role_label($role)) ?></span>
                </span>
            </div>
        </header>
        <main class="ufms-content flex-grow-1">
<?php
}

/**
 * Close content wrapper and load scripts.
 */
function page_end(): void
{
    ?>
        </main>
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
(function () {
    var shell = document.getElementById('ufmsShell');
    var btn = document.getElementById('sidebarCollapseBtn');
    if (!shell || !btn) return;
    try {
        if (localStorage.getItem('ufms_sidebar_collapsed') === '1') {
            shell.classList.add('sidebar-collapsed');
        }
    } catch (e) {}
    btn.addEventListener('click', function () {
        shell.classList.toggle('sidebar-collapsed');
        try {
            localStorage.setItem(
                'ufms_sidebar_collapsed',
                shell.classList.contains('sidebar-collapsed') ? '1' : '0'
            );
        } catch (e) {}
    });
})();
</script>
</body>
</html>
<?php
}
