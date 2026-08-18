<?php

declare(strict_types=1);

/**
 * Employee Portal sidebar navigation.
 */

global $appConfig;

$appBase = parse_url((string) ($appConfig['url'] ?? ''), PHP_URL_PATH) ?: '';
$appBase = trim((string) $appBase, '/');

$currentPath = trim((string) (parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH) ?? ''), '/');

if ($appBase !== '' && ($currentPath === $appBase || str_starts_with($currentPath, $appBase . '/'))) {
    $currentPath = $currentPath === $appBase
        ? ''
        : substr($currentPath, strlen($appBase) + 1);
}

if (!function_exists('sidebarIsActive')) {
    function sidebarIsActive(string $section, string $currentPath): string
    {
        $section = trim($section, '/');
        if ($section === '') {
            return '';
        }
        if ($currentPath === $section || str_starts_with($currentPath, $section . '/')) {
            return 'active';
        }
        return '';
    }
}

$portalFullName = $portalFullName ?? 'Employee';
$portalInitial = $portalInitial ?? 'E';
$portalHasPhoto = !empty($portalHasPhoto);
$portalEmployee = $portalEmployee ?? [];
$position = trim((string) ($portalEmployee['position'] ?? 'Staff'));
$department = trim((string) ($portalEmployee['department'] ?? ''));

// First-time onboarding / incomplete setup: branding only — no portal navigation.
$portalReady = isPortalReady() && empty($hidePortalNav);

$navItems = [
    [
        'label'   => 'Dashboard',
        'href'    => url('employee/dashboard'),
        'section' => 'employee/dashboard',
        'icon'    => 'bi-grid',
    ],
    [
        'label'   => 'Announcements',
        'href'    => url('employee/announcements'),
        'section' => 'employee/announcements',
        'icon'    => 'bi-megaphone',
    ],
    [
        'label'   => 'Requests',
        'href'    => url('employee/requests'),
        'section' => 'employee/requests',
        'icon'    => 'bi-file-earmark-text',
    ],
];

$brandTitle = defined('SYSTEM_DISPLAY_NAME')
    ? SYSTEM_DISPLAY_NAME
    : 'Human Resource Management System';
$brandLocation = trim((string) (
    function_exists('env')
        ? env('ORGANIZATION_LOCATION', defined('ORGANIZATION_LOCATION_DEFAULT')
            ? ORGANIZATION_LOCATION_DEFAULT
            : 'General Emilio Aguinaldo, Cavite')
        : (defined('ORGANIZATION_LOCATION_DEFAULT')
            ? ORGANIZATION_LOCATION_DEFAULT
            : 'General Emilio Aguinaldo, Cavite')
));
?>

<aside id="sidebar" class="<?= $portalReady ? '' : 'sidebar--setup' ?>" aria-label="<?= $portalReady ? 'Employee navigation' : 'Site branding' ?>">
    <div class="sidebar-header">
        <?php if ($portalReady): ?>
        <a href="<?= url('employee/dashboard') ?>" class="sidebar-brand">
            <span class="sidebar-brand-mark" aria-hidden="true">
                <i class="bi bi-person-badge"></i>
            </span>
            <span class="sidebar-brand-text">
                <strong>HR Portal</strong>
                <small>Employee</small>
            </span>
        </a>
        <?php else: ?>
        <div class="sidebar-brand">
            <span class="sidebar-brand-mark" aria-hidden="true">
                <i class="bi bi-briefcase"></i>
            </span>
            <span class="sidebar-brand-text">
                <strong><?= e($brandTitle) ?></strong>
                <small><?= e($brandLocation !== '' ? $brandLocation : 'Cavite') ?></small>
            </span>
        </div>
        <?php endif; ?>
    </div>

    <?php if ($portalReady): ?>
    <div class="sidebar-profile-card">
        <a
            href="<?= url('employee/profile') ?>"
            class="sidebar-profile sidebar-profile-link<?= sidebarIsActive('employee/profile', $currentPath) !== '' ? ' is-active' : '' ?>"
            title="My Profile"
            aria-label="Open my profile"
            <?php if (sidebarIsActive('employee/profile', $currentPath) !== ''): ?>aria-current="page"<?php endif; ?>>
            <div class="profile-image employee-avatar<?= $portalHasPhoto ? ' has-photo' : '' ?>" aria-hidden="true">
                <?php
                $sidebarPhotoUrl = employeeProfilePhotoUrl($portalEmployee ?? [], 'self');
                if ($sidebarPhotoUrl): ?>
                    <img src="<?= e($sidebarPhotoUrl) ?>" alt="">
                <?php else: ?>
                    <?= e($portalInitial) ?>
                <?php endif; ?>
            </div>
            <div class="sidebar-profile-text">
                <strong><?= e($portalFullName) ?></strong>
                <small><?= e($position !== '' ? $position : 'Employee') ?></small>
                <?php if ($department !== ''): ?>
                    <small class="sidebar-profile-dept"><?= e($department) ?></small>
                <?php endif; ?>
            </div>
        </a>

        <?php require VIEWS_PATH . '/partials/sidebar-workspace-switch.php'; ?>
    </div>

    <div class="sidebar-nav-label" id="emp-sidebar-nav-label">Navigation</div>

    <nav class="sidebar-nav" aria-labelledby="emp-sidebar-nav-label">
        <?php foreach ($navItems as $item): ?>
            <?php
            $isActive = sidebarIsActive($item['section'], $currentPath);
            $classes = trim('sidebar-link ' . $isActive);
            ?>
            <a
                href="<?= e($item['href']) ?>"
                class="<?= e($classes) ?>"
                <?php if ($isActive !== ''): ?>aria-current="page"<?php endif; ?>
            >
                <span class="sidebar-link-icon" aria-hidden="true">
                    <i class="bi <?= e($item['icon']) ?>"></i>
                </span>
                <span class="sidebar-link-text"><?= e($item['label']) ?></span>
            </a>
        <?php endforeach; ?>
    </nav>

    <div class="sidebar-footer">
        <a href="<?= url('logout') ?>" class="sidebar-link sidebar-link--logout">
            <span class="sidebar-link-icon" aria-hidden="true">
                <i class="bi bi-box-arrow-right"></i>
            </span>
            <span class="sidebar-link-text">Logout</span>
        </a>
    </div>
    <?php endif; ?>
</aside>
