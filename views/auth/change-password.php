<?php
/**
 * First-time account setup — set a permanent password before portal access.
 *
 * @var string $csrfToken
 * @var bool   $viaGoogle
 * @var bool   $requireCurrentPassword
 */
$viaGoogle = !empty($viaGoogle);
$requireCurrentPassword = array_key_exists('requireCurrentPassword', get_defined_vars())
    ? (bool) $requireCurrentPassword
    : !$viaGoogle;
?>
<section class="login-page" aria-labelledby="change-password-heading">
    <div class="login-panel">
        <div class="login-panel-icon" aria-hidden="true">
            <i class="bi bi-shield-lock"></i>
        </div>

        <div class="login-panel-header">
            <span class="public-eyebrow">First-Time Setup</span>
            <h1 id="change-password-heading">Set Your Password</h1>
            <p class="login-lead">
                <?php if ($viaGoogle): ?>
                    You signed in with Google for the first time. Please create a permanent portal password
                    so you can use email login and confirm sensitive actions.
                <?php else: ?>
                    For your security, replace the temporary password from your invitation before accessing the portal.
                <?php endif; ?>
            </p>
        </div>

        <form action="<?= url('account/change-password') ?>" method="POST" class="login-form" novalidate>
            <input type="hidden" name="_token" value="<?= e($csrfToken) ?>">

            <?php if ($requireCurrentPassword): ?>
                <div class="login-field">
                    <label class="form-label" for="current_password">Current (temporary) Password</label>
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
            <?php endif; ?>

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
                Save Password &amp; Continue
            </button>
        </form>

        <p class="login-footnote">
            Need help? Contact your HR Administrator.
            <a href="<?= url('logout') ?>">Sign out</a>
        </p>
    </div>
</section>
