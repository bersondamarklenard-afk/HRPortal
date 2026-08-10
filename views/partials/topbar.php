<header class="topbar">

    <div class="topbar-left">
        <button type="button" id="menuButton" class="menu-btn" aria-label="Open menu">
            <i class="bi bi-list"></i>
        </button>
        <div class="topbar-title-group">
            <h4 class="portal-title">Human Resource Portal</h4>
            <small>General Emilio Aguinaldo, Cavite</small>
        </div>
    </div>

    <div class="topbar-right">
        <?php require VIEWS_PATH . '/partials/notification-bell.php'; ?>
        <a
            href="<?= url('hr/administrator') ?>"
            class="admin-profile admin-profile-link"
            title="Administrator Management"
            aria-label="Open administrator management">
            <div class="profile-image">A</div>
            <div class="admin-profile-text">
                <strong>Administrator</strong>
                <small>HR Admin</small>
            </div>
        </a>
    </div>

</header>
