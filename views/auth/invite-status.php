<?php
/**
 * Invitation activation status (expired / invalid / used).
 *
 * @var string      $pageTitle
 * @var string      $inviteMessage
 * @var string      $inviteReason
 * @var bool        $showLoginFallback
 * @var string      $defaultPassword
 * @var string|null $organizationLocation
 */
$reason = (string) ($inviteReason ?? 'invalid');
$message = (string) ($inviteMessage ?? 'This invitation link is no longer valid.');
$showLoginFallback = (bool) ($showLoginFallback ?? true);
$defaultPassword = (string) ($defaultPassword ?? DEFAULT_ACCOUNT_PASSWORD);
$location = (string) ($organizationLocation
    ?? (defined('ORGANIZATION_LOCATION_DEFAULT')
        ? ORGANIZATION_LOCATION_DEFAULT
        : 'General Emilio Aguinaldo, Cavite'));
$isExpired = $reason === 'expired';
$icon = match ($reason) {
    'expired'   => 'hourglass-split',
    'activated' => 'check2-circle',
    'inactive'  => 'slash-circle',
    default     => 'link-45deg',
};
?>

<section class="login-page" aria-labelledby="invite-status-heading">
    <div class="login-panel">
        <div class="login-panel-icon" aria-hidden="true">
            <i class="bi bi-<?= e($icon) ?>"></i>
        </div>

        <div class="login-panel-header">
            <span class="public-eyebrow">Human Resource Management System</span>
            <h1 id="invite-status-heading"><?= e((string) ($pageTitle ?? 'Invitation')) ?></h1>
            <p class="login-lead">
                <?= e($message) ?>
            </p>
            <?php if ($location !== ''): ?>
                <p class="login-lead" style="margin-top:0.35rem;opacity:0.9;">
                    <?= e($location) ?>
                </p>
            <?php endif; ?>
        </div>

        <?php if ($showLoginFallback): ?>
            <div class="invite-fallback" style="text-align:left;margin:0 0 1.25rem;padding:1rem 1.1rem;border:1px solid var(--border, #e2e8f0);border-radius:10px;background:var(--surface, #f8fafc);">
                <p style="margin:0 0 0.65rem;font-size:0.92rem;font-weight:600;color:var(--text, #0f172a);">
                    You can still access your account
                </p>
                <p style="margin:0 0 0.75rem;font-size:0.88rem;line-height:1.5;color:var(--text-muted, #64748b);">
                    Go to the system login page and sign in with:
                </p>
                <ul style="margin:0 0 0.75rem;padding-left:1.15rem;font-size:0.88rem;line-height:1.55;color:var(--text, #334155);">
                    <li>Your registered <strong>email address</strong></li>
                    <li>
                        The default password
                        <code style="font-weight:700;letter-spacing:0.02em;"><?= e($defaultPassword) ?></code>
                        <?php if ($reason !== 'activated'): ?>
                            <span style="color:var(--text-muted, #64748b);">(if you have not changed it yet)</span>
                        <?php else: ?>
                            <span style="color:var(--text-muted, #64748b);">or the password you already set</span>
                        <?php endif; ?>
                    </li>
                </ul>
                <p style="margin:0;font-size:0.85rem;line-height:1.5;color:var(--text-muted, #64748b);">
                    After a successful login, you will continue with the required first-time
                    password change process (if you are still using the default password).
                </p>
            </div>
        <?php endif; ?>

        <div class="login-actions" style="display:flex;flex-wrap:wrap;gap:10px;justify-content:center;">
            <a href="<?= url('login') ?>" class="btn btn-primary login-submit">
                Go to Log In
            </a>
            <a href="<?= url('') ?>" class="btn btn-light border">
                Home
            </a>
        </div>
    </div>
</section>
