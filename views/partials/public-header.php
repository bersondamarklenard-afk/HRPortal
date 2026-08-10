<?php
/**
 * Public site header.
 *
 * Landing page is the announcements feed — no separate Announcements nav item.
 *
 * Mobile UX:
 * - Guests on announcements: brand + Log In
 * - Guests on login: brand + Home CTA
 * - Authenticated: brand + hamburger (Dashboard, Log Out)
 *
 * Optional: $publicActiveNav — 'announcements' | 'login' | ''
 */
$publicActiveNav = (string) ($publicActiveNav ?? 'announcements');
$isLoginPage = $publicActiveNav === 'login';
$isAuth = isAuthenticated();
$showMobileMenu = $isAuth && !$isLoginPage;
?>
<header class="public-header<?= $isLoginPage ? ' public-header--login' : '' ?><?= $showMobileMenu ? ' public-header--has-menu' : ' public-header--simple' ?>" data-public-header>
    <div class="public-header-inner">
        <a href="<?= url('') ?>" class="public-brand"<?= $isLoginPage ? ' title="Back to home"' : '' ?>>
            <span class="public-brand-mark" aria-hidden="true">
                <i class="bi bi-briefcase"></i>
            </span>
            <span class="public-brand-text">
                <strong>HR Portal</strong>
                <small>Human Resource Management</small>
            </span>
        </a>

        <div class="public-header-actions">
            <nav class="public-nav public-nav--desktop public-nav--actions" aria-label="Primary">
                <?php if ($isAuth): ?>
                    <?php if (authUserRole() === ROLE_HR): ?>
                        <a href="<?= url('hr/dashboard') ?>" class="btn public-btn-secondary">
                            Dashboard
                        </a>
                    <?php elseif (authUserRole() === ROLE_EMPLOYEE): ?>
                        <a href="<?= url('employee/dashboard') ?>" class="btn public-btn-secondary">
                            Dashboard
                        </a>
                    <?php endif; ?>
                    <a href="<?= url('logout') ?>" class="btn public-btn-primary">
                        Log Out
                    </a>
                <?php elseif (!$isLoginPage): ?>
                    <a href="<?= url('login') ?>" class="btn public-btn-primary">
                        <i class="bi bi-box-arrow-in-right"></i>
                        <span>Log In</span>
                    </a>
                <?php endif; ?>
            </nav>

            <?php if ($isLoginPage || !$isAuth): ?>
            <div class="public-header-mobile-cta">
                <?php if ($isLoginPage): ?>
                    <a href="<?= url('') ?>" class="btn public-btn-secondary public-btn-compact">
                        <i class="bi bi-house" aria-hidden="true"></i>
                        <span>Home</span>
                    </a>
                <?php else: ?>
                    <a href="<?= url('login') ?>" class="btn public-btn-primary public-btn-compact">
                        <i class="bi bi-box-arrow-in-right" aria-hidden="true"></i>
                        <span>Log In</span>
                    </a>
                <?php endif; ?>
            </div>
            <?php endif; ?>

            <?php if ($showMobileMenu): ?>
            <button
                type="button"
                class="public-menu-toggle"
                id="publicMenuToggle"
                aria-controls="publicMobileMenu"
                aria-expanded="false"
                aria-label="Open menu">
                <i class="bi bi-list public-menu-icon-open" aria-hidden="true"></i>
                <i class="bi bi-x-lg public-menu-icon-close" aria-hidden="true"></i>
            </button>
            <?php endif; ?>
        </div>
    </div>

    <?php if ($showMobileMenu): ?>
    <div class="public-mobile-menu" id="publicMobileMenu" hidden>
        <nav class="public-mobile-nav" aria-label="Mobile">
            <?php if (authUserRole() === ROLE_HR): ?>
                <a href="<?= url('hr/dashboard') ?>" class="public-mobile-link">
                    <i class="bi bi-grid" aria-hidden="true"></i>
                    Dashboard
                </a>
            <?php elseif (authUserRole() === ROLE_EMPLOYEE): ?>
                <a href="<?= url('employee/dashboard') ?>" class="public-mobile-link">
                    <i class="bi bi-grid" aria-hidden="true"></i>
                    Dashboard
                </a>
            <?php endif; ?>

            <a href="<?= url('logout') ?>" class="public-mobile-link public-mobile-link--action">
                <i class="bi bi-box-arrow-right" aria-hidden="true"></i>
                Log Out
            </a>
        </nav>
    </div>
    <?php endif; ?>
</header>
