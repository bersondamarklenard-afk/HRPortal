<?php
/**
 * Shared login form — administrators and employees (email/password + Google OAuth).
 */
$googleConfigured = !empty($googleConfigured);
$googleAuthUrl = $googleAuthUrl ?? null;
$prefillEmail = strtolower(trim((string) ($prefillEmail ?? '')));
$fromInvitation = !empty($fromInvitation);

// Consume flashes here so they appear inside the card (layout skips when empty).
$loginFlashes = getFlashMessages();
?>
<section class="login-page" aria-labelledby="login-heading">
    <div class="login-card">
        <div class="login-card-brand" aria-hidden="true">
            <span class="login-card-mark">
                <i class="bi bi-buildings"></i>
            </span>
        </div>

        <header class="login-card-header">
            <p class="login-kicker">HR Management System</p>
            <h1 id="login-heading">Sign in</h1>
            <p class="login-lead"><?= $fromInvitation
                ? 'Use your invitation email and default password, or continue with Google using the same email.'
                : 'Use your registered email and password, or continue with Google.' ?></p>
        </header>

        <?php if (!empty($loginFlashes)): ?>
            <div class="login-alerts" role="status" aria-live="polite">
                <?php foreach ($loginFlashes as $type => $messages): ?>
                    <?php foreach ($messages as $message): ?>
                        <?php
                            $alertClass = match ($type) {
                                'success' => 'login-alert--success',
                                'warning' => 'login-alert--warning',
                                default   => 'login-alert--danger',
                            };
                            $lines = preg_split("/\r\n|\n|\r/", (string) $message) ?: [(string) $message];
                            $primary = array_shift($lines) ?? '';
                        ?>
                        <div class="login-alert <?= e($alertClass) ?>">
                            <i class="bi bi-exclamation-circle login-alert-icon" aria-hidden="true"></i>
                            <div class="login-alert-copy">
                                <p class="login-alert-title"><?= e($primary) ?></p>
                                <?php foreach ($lines as $line): ?>
                                    <?php if (trim($line) !== ''): ?>
                                        <p class="login-alert-hint"><?= e($line) ?></p>
                                    <?php endif; ?>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <form action="<?= url('login') ?>" method="POST" class="login-form" novalidate data-login-form>
            <input type="hidden" name="_token" value="<?= e($csrfToken) ?>">

            <div class="login-field">
                <label class="form-label" for="email">Email address</label>
                <div class="login-input-wrap">
                    <i class="bi bi-envelope" aria-hidden="true"></i>
                    <input
                        type="email"
                        id="email"
                        name="email"
                        class="form-control"
                        placeholder="name@example.com"
                        autocomplete="username"
                        inputmode="email"
                        enterkeyhint="next"
                        value="<?= e($prefillEmail) ?>"
                        required>
                </div>
            </div>

            <div class="login-field">
                <div class="login-label-row">
                    <label class="form-label" for="password">Password</label>
                </div>
                <div class="login-input-wrap login-input-wrap--password">
                    <i class="bi bi-lock" aria-hidden="true"></i>
                    <input
                        type="password"
                        id="password"
                        name="password"
                        class="form-control"
                        placeholder="Enter your password"
                        autocomplete="current-password"
                        enterkeyhint="go"
                        required
                        data-login-password>
                    <button
                        type="button"
                        class="login-toggle-password"
                        data-login-toggle-password
                        aria-label="Show password"
                        aria-pressed="false"
                        title="Show password">
                        <i class="bi bi-eye" data-login-toggle-icon aria-hidden="true"></i>
                    </button>
                </div>
            </div>

            <button type="submit" class="btn public-btn-primary login-submit">
                <span data-login-submit-label>Sign in</span>
                <i class="bi bi-arrow-right" aria-hidden="true"></i>
            </button>
        </form>

        <div class="login-divider" role="separator" aria-label="Or">
            <span>or</span>
        </div>

        <?php if ($googleConfigured && $googleAuthUrl): ?>
            <a
                href="<?= e($googleAuthUrl) ?>"
                class="btn login-google-btn"
                data-google-login>
                <span class="login-google-icon" aria-hidden="true">
                    <svg width="18" height="18" viewBox="0 0 48 48" xmlns="http://www.w3.org/2000/svg">
                        <path fill="#FFC107" d="M43.611 20.083H42V20H24v8h11.303C33.654 32.657 29.227 36 24 36c-6.627 0-12-5.373-12-12s5.373-12 12-12c3.059 0 5.842 1.154 7.961 3.039l5.657-5.657C34.046 6.053 29.268 4 24 4 12.955 4 4 12.955 4 24s8.955 20 20 20 20-8.955 20-20c0-1.341-.138-2.65-.389-3.917z"/>
                        <path fill="#FF3D00" d="M6.306 14.691l6.571 4.819C14.655 15.108 18.961 12 24 12c3.059 0 5.842 1.154 7.961 3.039l5.657-5.657C34.046 6.053 29.268 4 24 4 16.318 4 9.656 8.337 6.306 14.691z"/>
                        <path fill="#4CAF50" d="M24 44c5.166 0 9.86-1.977 13.409-5.192l-6.19-5.238C29.211 35.091 26.715 36 24 36c-5.202 0-9.619-3.317-11.283-7.946l-6.522 5.025C9.505 39.556 16.227 44 24 44z"/>
                        <path fill="#1976D2" d="M43.611 20.083H42V20H24v8h11.303a12.04 12.04 0 0 1-4.087 5.571l.003-.002 6.19 5.238C36.971 39.205 44 34 44 24c0-1.341-.138-2.65-.389-3.917z"/>
                    </svg>
                </span>
                <span data-google-label>Continue with Google</span>
                <span class="login-google-spinner" data-google-spinner hidden aria-hidden="true"></span>
            </a>
        <?php else: ?>
            <button type="button" class="btn login-google-btn" disabled title="Google Sign-In is not configured">
                <span class="login-google-icon" aria-hidden="true">
                    <svg width="18" height="18" viewBox="0 0 48 48" xmlns="http://www.w3.org/2000/svg">
                        <path fill="#FFC107" d="M43.611 20.083H42V20H24v8h11.303C33.654 32.657 29.227 36 24 36c-6.627 0-12-5.373-12-12s5.373-12 12-12c3.059 0 5.842 1.154 7.961 3.039l5.657-5.657C34.046 6.053 29.268 4 24 4 12.955 4 4 12.955 4 24s8.955 20 20 20 20-8.955 20-20c0-1.341-.138-2.65-.389-3.917z"/>
                        <path fill="#FF3D00" d="M6.306 14.691l6.571 4.819C14.655 15.108 18.961 12 24 12c3.059 0 5.842 1.154 7.961 3.039l5.657-5.657C34.046 6.053 29.268 4 24 4 16.318 4 9.656 8.337 6.306 14.691z"/>
                        <path fill="#4CAF50" d="M24 44c5.166 0 9.86-1.977 13.409-5.192l-6.19-5.238C29.211 35.091 26.715 36 24 36c-5.202 0-9.619-3.317-11.283-7.946l-6.522 5.025C9.505 39.556 16.227 44 24 44z"/>
                        <path fill="#1976D2" d="M43.611 20.083H42V20H24v8h11.303a12.04 12.04 0 0 1-4.087 5.571l.003-.002 6.19 5.238C36.971 39.205 44 34 44 24c0-1.341-.138-2.65-.389-3.917z"/>
                    </svg>
                </span>
                Continue with Google
            </button>
            <p class="login-google-hint">Google Sign-In is not configured.</p>
        <?php endif; ?>

        <p class="login-footnote">
            Only accounts created by your HR Administrator can sign in.
        </p>
    </div>
</section>

<script src="<?= asset('js/login.js') ?>"></script>
