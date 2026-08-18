<?php
$portalFullName = $portalFullName ?? 'Employee';
$portalInitial = $portalInitial ?? 'E';
$portalHasPhoto = !empty($portalHasPhoto);
$portalEmployee = $portalEmployee ?? [];
$position = trim((string) ($portalEmployee['position'] ?? 'Employee'));

// Full portal chrome only when first-time gates are clear (not CSS-hidden).
$portalReady = isPortalReady() && empty($hidePortalNav);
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
<header class="topbar<?= $portalReady ? '' : ' topbar--setup' ?>">
    <div class="topbar-left">
        <?php if ($portalReady): ?>
        <button type="button" id="menuButton" class="menu-btn" aria-label="Open menu">
            <i class="bi bi-list"></i>
        </button>
        <?php endif; ?>
        <div class="topbar-title-group">
            <h4 class="portal-title"><?= e($portalReady ? 'Employee Portal' : $brandTitle) ?></h4>
            <small><?= e($brandLocation !== '' ? $brandLocation : 'General Emilio Aguinaldo, Cavite') ?></small>
        </div>
    </div>

    <?php if ($portalReady): ?>
    <div class="topbar-right">
        <?php require VIEWS_PATH . '/partials/notification-bell.php'; ?>
        <a
            href="<?= url('employee/profile') ?>"
            class="admin-profile admin-profile-link"
            title="My Profile"
            aria-label="Open my profile">
            <div class="profile-image employee-avatar<?= $portalHasPhoto ? ' has-photo' : '' ?>">
                <?php
                $topbarPhotoUrl = employeeProfilePhotoUrl($portalEmployee ?? [], 'self');
                if ($topbarPhotoUrl): ?>
                    <img src="<?= e($topbarPhotoUrl) ?>" alt="">
                <?php else: ?>
                    <?= e($portalInitial) ?>
                <?php endif; ?>
            </div>
            <div class="admin-profile-text">
                <strong><?= e($portalFullName) ?></strong>
                <small><?= e($position !== '' ? $position : 'Employee') ?></small>
            </div>
        </a>
    </div>
    <?php endif; ?>
</header>
