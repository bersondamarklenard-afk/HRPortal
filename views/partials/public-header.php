<?php
/**
 * Public site header.
 *
 * Auth chrome (Dashboard, Log Out, mobile menu) is shown only when the user is
 * fully portal-ready — real session + first-time setup complete. Invitation,
 * log in, and change-password pages always use guest/public branding only.
 *
 * Guest announcements: brand + Log In
 * Login / first-time setup: brand only
 * Portal-ready on public pages: brand + Dashboard + Log Out
 *
 * Optional: $publicActiveNav — 'announcements' | 'login' | ''
 */
$publicActiveNav = (string) ($publicActiveNav ?? 'announcements');
$isLoginPage = $publicActiveNav === 'login';

// Backend session flags — never CSS-hide authenticated widgets for guests.
$hasSession = isAuthenticated();
$portalReady = isPortalReady();

// Authenticated navigation only when the portal is fully usable.
$showAuthNav = $portalReady && !$isLoginPage;
// Guests on public pages: Log In. Login/setup screens: brand-only header.
$showGuestLogin = !$hasSession && !$isLoginPage;
$showMobileMenu = $showAuthNav;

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
if ($brandLocation === '') {
    $brandLocation = defined('ORGANIZATION_LOCATION_DEFAULT')
        ? ORGANIZATION_LOCATION_DEFAULT
        : 'General Emilio Aguinaldo, Cavite';
}
?>
<header class="public-header<?= $isLoginPage ? ' public-header--login' : '' ?><?= $showMobileMenu ? ' public-header--has-menu' : ' public-header--simple' ?><?= ($isLoginPage || (!$showAuthNav && !$showGuestLogin)) ? ' public-header--brand-only' : '' ?>" data-public-header>
    <div class="public-header-inner">
        <a href="<?= url('') ?>" class="public-brand"<?= $isLoginPage ? ' title="Back to home"' : '' ?>>
            <span class="public-brand-mark" aria-hidden="true">
                <i class="bi bi-briefcase"></i>
            </span>
            <span class="public-brand-text">
                <strong><?= e($brandTitle) ?></strong>
                <small><?= e($brandLocation) ?></small>
            </span>
        </a>

        <?php if ($showAuthNav || $showGuestLogin): ?>
        <div class="public-header-actions">
            <nav class="public-nav public-nav--desktop public-nav--actions" aria-label="Primary">
                <?php if ($showAuthNav): ?>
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
                <?php elseif ($showGuestLogin): ?>
                    <a href="<?= url('login') ?>" class="btn public-btn-primary">
                        <i class="bi bi-box-arrow-in-right"></i>
                        <span>Log In</span>
                    </a>
                <?php endif; ?>
            </nav>

            <?php if ($showGuestLogin): ?>
            <div class="public-header-mobile-cta">
                <a href="<?= url('login') ?>" class="btn public-btn-primary public-btn-compact">
                    <i class="bi bi-box-arrow-in-right" aria-hidden="true"></i>
                    <span>Log In</span>
                </a>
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
        <?php endif; ?>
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
