<?php

declare(strict_types=1);

/**
 * Admin sidebar navigation.
 * Active state is derived from the request path (APP_URL-aware).
 */

global $appConfig;

$appBase = parse_url((string) ($appConfig['url'] ?? ''), PHP_URL_PATH) ?: '';
$appBase = trim((string) $appBase, '/');

$currentPath = trim((string) (parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH) ?? ''), '/');

// Strip application base path → e.g. "hrweb/hr/employees" → "hr/employees"
if ($appBase !== '' && ($currentPath === $appBase || str_starts_with($currentPath, $appBase . '/'))) {
    $currentPath = $currentPath === $appBase
        ? ''
        : substr($currentPath, strlen($appBase) + 1);
}

/**
 * Return "active" when the current path is this section (and only that section wins).
 */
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

$navItems = [
    [
        'label'   => 'Dashboard',
        'href'    => url('hr/dashboard'),
        'section' => 'hr/dashboard',
        'icon'    => 'bi-grid',
    ],
    [
        'label'   => 'Employees',
        'href'    => url('hr/employees'),
        'section' => 'hr/employees',
        'icon'    => 'bi-people',
    ],
    [
        'label'   => 'Announcements',
        'href'    => url('hr/announcements'),
        'section' => 'hr/announcements',
        'icon'    => 'bi-megaphone',
    ],
    [
        'label'   => 'Requests',
        'href'    => url('hr/requests'),
        'section' => 'hr/requests',
        'icon'    => 'bi-file-earmark-text',
    ],
];

// Resolve profile for dual-role / HR accounts when linked to an employee record.
$sidebarUserId = (int) (authUserId() ?? 0);
$sidebarEmployee = $sidebarUserId > 0 ? (new Employee())->findByUserId($sidebarUserId) : null;
$sidebarFullName = 'Administrator';
$sidebarPosition = 'HR Admin';
$sidebarDepartment = '';
$sidebarInitial = 'A';
$sidebarPhotoUrl = null;

if ($sidebarEmployee !== null) {
    $sidebarFullName = Employee::fullName($sidebarEmployee);
    if ($sidebarFullName === '' || strcasecmp($sidebarFullName, 'Pending Registration') === 0) {
        $authUser = (new User())->findById($sidebarUserId);
        $sidebarFullName = $authUser !== null ? User::displayName($authUser) : 'Administrator';
    }
    $sidebarPosition = trim((string) ($sidebarEmployee['position'] ?? ''));
    if ($sidebarPosition === '') {
        $sidebarPosition = 'Administrator';
    }
    $sidebarDepartment = trim((string) ($sidebarEmployee['department'] ?? ''));
    $sidebarInitial = strtoupper(substr((string) ($sidebarEmployee['first_name'] ?? $sidebarFullName), 0, 1));
    if ($sidebarInitial === '') {
        $sidebarInitial = 'A';
    }
    $sidebarPhotoUrl = employeeProfilePhotoUrl($sidebarEmployee, 'hr');
} else {
    $authUser = $sidebarUserId > 0 ? (new User())->findById($sidebarUserId) : null;
    if ($authUser !== null) {
        $sidebarFullName = User::displayName($authUser);
        $sidebarInitial = strtoupper(substr($sidebarFullName, 0, 1)) ?: 'A';
    }
}
?>

<aside id="sidebar" aria-label="Admin navigation">
    <div class="sidebar-header">
        <a href="<?= url('hr/dashboard') ?>" class="sidebar-brand">
            <span class="sidebar-brand-mark" aria-hidden="true">
                <i class="bi bi-briefcase"></i>
            </span>
            <span class="sidebar-brand-text">
                <strong>HR Portal</strong>
                <small>Administration</small>
            </span>
        </a>
    </div>

    <div class="sidebar-profile-card">
        <a
            href="<?= url('hr/administrator') ?>"
            class="sidebar-profile sidebar-profile-link<?= sidebarIsActive('hr/administrator', $currentPath) !== '' ? ' is-active' : '' ?>"
            title="Administrator Management"
            aria-label="Open administrator management">
            <div class="profile-image employee-avatar<?= $sidebarPhotoUrl ? ' has-photo' : '' ?>" aria-hidden="true">
                <?php if ($sidebarPhotoUrl): ?>
                    <img src="<?= e($sidebarPhotoUrl) ?>" alt="">
                <?php else: ?>
                    <?= e($sidebarInitial) ?>
                <?php endif; ?>
            </div>
            <div class="sidebar-profile-text">
                <strong><?= e($sidebarFullName) ?></strong>
                <small><?= e($sidebarPosition) ?></small>
                <?php if ($sidebarDepartment !== ''): ?>
                    <small class="sidebar-profile-dept"><?= e($sidebarDepartment) ?></small>
                <?php endif; ?>
            </div>
        </a>

        <?php require VIEWS_PATH . '/partials/sidebar-workspace-switch.php'; ?>
    </div>

    <div class="sidebar-nav-label" id="sidebar-nav-label">Navigation</div>

    <nav class="sidebar-nav" aria-labelledby="sidebar-nav-label">
        <?php foreach ($navItems as $item): ?>
            <?php
            $isActive = sidebarIsActive($item['section'], $currentPath);
            $isDisabled = !empty($item['disabled']);
            $classes = trim('sidebar-link ' . $isActive . ($isDisabled ? ' is-disabled' : ''));
            ?>
            <a
                href="<?= e($item['href']) ?>"
                class="<?= e($classes) ?>"
                <?php if ($isActive !== ''): ?>aria-current="page"<?php endif; ?>
                <?php if ($isDisabled): ?>aria-disabled="true" tabindex="-1"<?php endif; ?>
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
            <span class="sidebar-link-text">Log out</span>
        </a>
    </div>
</aside>
