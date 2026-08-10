<?php
$portalFullName = $portalFullName ?? 'Employee';
$portalInitial = $portalInitial ?? 'E';
$portalHasPhoto = !empty($portalHasPhoto);
$portalEmployee = $portalEmployee ?? [];
$position = trim((string) ($portalEmployee['position'] ?? 'Employee'));
?>
<header class="topbar">
    <div class="topbar-left">
        <button type="button" id="menuButton" class="menu-btn" aria-label="Open menu">
            <i class="bi bi-list"></i>
        </button>
        <div class="topbar-title-group">
            <h4 class="portal-title">Employee Portal</h4>
            <small>General Emilio Aguinaldo, Cavite</small>
        </div>
    </div>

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
</header>
