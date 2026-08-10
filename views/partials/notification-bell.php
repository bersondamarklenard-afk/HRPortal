<?php
/**
 * Shared notification bell + dropdown panel (admin + employee topbars).
 */
$notifCsrf = csrfToken();
$notifListUrl = url('notifications');
$notifPollUrl = url('notifications/poll');
$notifMarkAllUrl = url('notifications/read-all');
$notifMarkOneBase = url('notifications/read');
?>
<div
    class="notification-bell"
    data-notification-root
    data-list-url="<?= e($notifListUrl) ?>"
    data-poll-url="<?= e($notifPollUrl) ?>"
    data-mark-all-url="<?= e($notifMarkAllUrl) ?>"
    data-mark-one-base="<?= e($notifMarkOneBase) ?>"
    data-csrf="<?= e($notifCsrf) ?>"
>
    <button
        type="button"
        class="notification-bell-btn"
        data-notification-toggle
        aria-label="Notifications"
        aria-expanded="false"
        aria-haspopup="true"
        aria-controls="notificationPanel"
    >
        <i class="bi bi-bell" aria-hidden="true"></i>
        <span class="notification-badge is-hidden" data-notification-badge aria-hidden="true">0</span>
    </button>

    <div
        id="notificationPanel"
        class="notification-panel"
        data-notification-panel
        hidden
        role="dialog"
        aria-label="Notifications"
    >
        <div class="notification-panel-header">
            <div class="notification-panel-heading">
                <strong>Notifications</strong>
                <span class="notification-panel-count is-hidden" data-notification-header-count></span>
            </div>
            <button type="button" class="notification-mark-all" data-notification-mark-all>
                Mark all as read
            </button>
        </div>

        <div class="notification-panel-body" data-notification-list>
            <div class="notification-empty" data-notification-empty>
                <i class="bi bi-bell-slash" aria-hidden="true"></i>
                <p>No notifications yet</p>
            </div>
            <div class="notification-loading is-hidden" data-notification-loading>
                <span class="notification-spinner" aria-hidden="true"></span>
                Loading…
            </div>
        </div>
    </div>
</div>
