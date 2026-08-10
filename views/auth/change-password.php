<?php
/**
 * Forced password change after first email/password login.
 */
?>
<section class="login-page" aria-labelledby="change-password-heading">
    <div class="login-panel">
        <div class="login-panel-icon" aria-hidden="true">
            <i class="bi bi-shield-lock"></i>
        </div>

        <div class="login-panel-header">
            <span class="public-eyebrow">Account Security</span>
            <h1 id="change-password-heading">Change Password</h1>
            <p class="login-lead">
                For your security, set a new password before accessing the portal.
                The temporary password was only for first-time activation.
            </p>
        </div>

        <form action="<?= url('account/change-password') ?>" method="POST" class="login-form" novalidate>
            <input type="hidden" name="_token" value="<?= e($csrfToken) ?>">

            <div class="login-field">
                <label class="form-label" for="current_password">Current Password</label>
                <div class="login-input-wrap">
                    <i class="bi bi-lock" aria-hidden="true"></i>
                    <input
                        type="password"
                        id="current_password"
                        name="current_password"
                        class="form-control"
                        autocomplete="current-password"
                        required>
                </div>
            </div>

            <div class="login-field">
                <label class="form-label" for="new_password">New Password</label>
                <div class="login-input-wrap">
                    <i class="bi bi-key" aria-hidden="true"></i>
                    <input
                        type="password"
                        id="new_password"
                        name="new_password"
                        class="form-control"
                        autocomplete="new-password"
                        minlength="8"
                        required>
                </div>
            </div>

            <div class="login-field">
                <label class="form-label" for="confirm_password">Confirm New Password</label>
                <div class="login-input-wrap">
                    <i class="bi bi-key-fill" aria-hidden="true"></i>
                    <input
                        type="password"
                        id="confirm_password"
                        name="confirm_password"
                        class="form-control"
                        autocomplete="new-password"
                        minlength="8"
                        required>
                </div>
            </div>

            <button type="submit" class="btn public-btn-primary login-submit w-100">
                <i class="bi bi-check2-circle" aria-hidden="true"></i>
                Save New Password
            </button>
        </form>

        <p class="login-footnote">
            Need help? Contact your HR Administrator.
            <a href="<?= url('logout') ?>">Sign out</a>
        </p>
    </div>
</section>
