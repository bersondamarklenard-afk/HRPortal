<?php

declare(strict_types=1);

/**
 * Shared authentication for administrators and employees (email/password + Google OAuth).
 */
class AuthController extends BaseController
{
    private const UNAUTH_GOOGLE_MESSAGE =
        'Your Google account is not authorized to access this HR Management System. Please contact your HR Administrator.';

    private User $userModel;

    public function __construct()
    {
        $this->userModel = new User();
    }

    /**
     * Display the shared login page.
     */
    public function showLogin(): void
    {
        if (isAuthenticated()) {
            if (mustChangePassword()) {
                redirect('account/change-password');
            }
            if (mustCompleteProfile()) {
                redirect('employee/onboarding');
            }
            $this->redirectByRole(authUserRole());
        }

        $google = new GoogleOAuth();

        // Prefill from invitation redirect (?email=) — guests only.
        $prefillEmail = strtolower(trim((string) ($_GET['email'] ?? '')));
        if ($prefillEmail !== '' && !filter_var($prefillEmail, FILTER_VALIDATE_EMAIL)) {
            $prefillEmail = '';
        }

        $this->render(
            'auth/login',
            [
                'pageTitle'                 => 'Log In',
                'metaDescription'           => 'Sign in to the HR Portal to access your administrator dashboard or employee portal.',
                'csrfToken'                 => csrfToken(),
                'publicActiveNav'           => 'login',
                'publicMainClass'           => 'public-main--login',
                'publicBodyClass'           => 'public-body--login',
                'publicHtmlClass'           => 'public-html--login',
                'skipPublicAnnouncementsJs' => true,
                'googleConfigured'          => $google->isConfigured(),
                'googleAuthUrl'             => $google->isConfigured() ? url('auth/google') : null,
                'prefillEmail'              => $prefillEmail,
                'fromInvitation'            => isset($_GET['invited']),
            ],
            'layouts/public'
        );
    }

    /**
     * Authenticate any registered user via email/password and redirect by role.
     */
    public function login(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            redirect('login');
        }

        if (!validateCsrfToken($_POST['_token'] ?? null)) {
            flash('danger', 'Invalid request.');
            redirect('login');
        }

        $email = strtolower(trim((string) ($_POST['email'] ?? '')));
        // Do not trim intentional internal spaces in passwords; only strip wrapping newlines
        // that some password managers accidentally inject.
        $password = (string) ($_POST['password'] ?? '');
        $password = str_replace(["\r", "\n"], '', $password);

        if ($email === '' || $password === '') {
            flash('danger', 'Email and password are required.');
            redirect('login');
        }

        $user = $this->userModel->findByEmail($email);

        if ($user === null) {
            flash(
                'danger',
                "Your account is not yet registered by the HR Administrator.\nPlease contact your HR Administrator if you believe this is an error."
            );
            redirect('login');
        }

        if (!(bool) $user['is_active']) {
            flash('danger', 'Your account has been disabled. Please contact your HR Administrator.');
            redirect('login');
        }

        $hash = (string) ($user['password_hash'] ?? '');
        if ($hash === '' || !verifyPassword($password, $hash)) {
            flash('danger', 'Invalid email or password.');
            redirect('login');
        }

        // First login is gated by durable first_login_completed_at — not default-password alone.
        $this->completeLogin($user, AUTH_PROVIDER_PASSWORD, User::needsFirstLoginSetup($user));
    }

    /**
     * Start Google OAuth authorization code flow.
     */
    public function googleRedirect(): void
    {
        if (isAuthenticated()) {
            $this->redirectByRole(authUserRole());
        }

        $google = new GoogleOAuth();
        if (!$google->isConfigured()) {
            flash(
                'danger',
                'Google Sign-In is not configured yet. Please contact your system administrator.'
            );
            redirect('login');
        }

        $state = bin2hex(random_bytes(16));
        $_SESSION[SESSION_GOOGLE_OAUTH_STATE] = $state;

        header('Location: ' . $google->buildAuthorizationUrl($state), true, 302);
        exit;
    }

    /**
     * Handle Google OAuth callback — verify token & registered email only (no auto-create).
     */
    public function googleCallback(): void
    {
        if (isAuthenticated()) {
            $this->redirectByRole(authUserRole());
        }

        $error = trim((string) ($_GET['error'] ?? ''));
        if ($error !== '') {
            if ($error === 'access_denied') {
                flash('danger', 'Google sign-in was cancelled. You can try again or use email and password.');
            } else {
                flash('danger', 'Google sign-in was unsuccessful. Please try again.');
            }
            redirect('login');
        }

        $state = (string) ($_GET['state'] ?? '');
        $expected = (string) ($_SESSION[SESSION_GOOGLE_OAUTH_STATE] ?? '');
        unset($_SESSION[SESSION_GOOGLE_OAUTH_STATE]);

        if ($state === '' || $expected === '' || !hash_equals($expected, $state)) {
            flash(
                'danger',
                'Your Google sign-in session expired or was reset. Please click “Continue with Google” again (do not use the browser Back button).'
            );
            redirect('login');
        }

        $code = trim((string) ($_GET['code'] ?? ''));
        if ($code === '') {
            flash('danger', 'Google did not return an authorization code. Please try again.');
            redirect('login');
        }

        $google = new GoogleOAuth();
        if (!$google->isConfigured()) {
            flash('danger', 'Google Sign-In is not configured yet.');
            redirect('login');
        }

        $tokens = $google->exchangeCode($code);
        if ($tokens === null) {
            $detail = $google->getLastError();
            $message = 'Unable to complete Google sign-in. Please try again.';
            if ($detail !== null && filter_var(env('APP_DEBUG', false), FILTER_VALIDATE_BOOLEAN)) {
                $message .= ' (' . $detail . ')';
            }
            flash('danger', $message);
            redirect('login');
        }

        $claims = $google->identityFromTokens($tokens);
        if ($claims === null) {
            $detail = $google->getLastError();
            $message = 'Unable to verify your Google account. Please try again.';
            if ($detail !== null && filter_var(env('APP_DEBUG', false), FILTER_VALIDATE_BOOLEAN)) {
                $message .= ' (' . $detail . ')';
            }
            flash('danger', $message);
            redirect('login');
        }

        $email = strtolower(trim((string) ($claims['email'] ?? '')));
        $user = $this->userModel->findByEmail($email);

        if ($user === null) {
            flash('danger', self::UNAUTH_GOOGLE_MESSAGE);
            redirect('login');
        }

        // Link Google subject & mark email verified (still no account creation).
        $this->userModel->linkGoogleAccount(
            (int) $user['id'],
            (string) $claims['sub'],
            $claims['name'] ?? null
        );

        // First Google login still requires first-time setup when never completed.
        $this->completeLogin($user, AUTH_PROVIDER_GOOGLE, User::needsFirstLoginSetup($user));
    }

    /**
     * First-time setup form (password change) — only for accounts that have not completed first login.
     */
    public function showChangePassword(): void
    {
        if (!isAuthenticated()) {
            flash('error', 'Please log in to continue.');
            redirect('login');
        }

        if (!mustChangePassword()) {
            if (mustCompleteProfile()) {
                redirect('employee/onboarding');
            }
            $this->redirectByRole(authUserRole());
        }

        $viaGoogle = authProvider() === AUTH_PROVIDER_GOOGLE;

        $this->render(
            'auth/change-password',
            [
                'pageTitle'                 => 'Change Password',
                'metaDescription'           => 'Set a new password for your HR Portal account.',
                'csrfToken'                 => csrfToken(),
                'publicActiveNav'           => 'login',
                'publicMainClass'           => 'public-main--login',
                'publicBodyClass'           => 'public-body--login',
                'publicHtmlClass'           => 'public-html--login',
                'skipPublicAnnouncementsJs' => true,
                'viaGoogle'                 => $viaGoogle,
                'requireCurrentPassword'    => !$viaGoogle,
            ],
            'layouts/public'
        );
    }

    /**
     * Complete first-time setup by setting a new permanent password.
     */
    public function updateChangePassword(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            redirect('account/change-password');
        }

        if (!isAuthenticated()) {
            redirect('login');
        }

        if (!mustChangePassword()) {
            if (mustCompleteProfile()) {
                redirect('employee/onboarding');
            }
            $this->redirectByRole(authUserRole());
        }

        if (!validateCsrfToken($_POST['_token'] ?? null)) {
            flash('danger', 'Invalid request.');
            redirect('account/change-password');
        }

        $current = (string) ($_POST['current_password'] ?? '');
        $new = (string) ($_POST['new_password'] ?? '');
        $confirm = (string) ($_POST['confirm_password'] ?? '');
        $current = str_replace(["\r", "\n"], '', $current);
        $new = str_replace(["\r", "\n"], '', $new);
        $confirm = str_replace(["\r", "\n"], '', $confirm);
        $viaGoogle = authProvider() === AUTH_PROVIDER_GOOGLE;
        $requireCurrent = !$viaGoogle;

        if ($new === '' || $confirm === '' || ($requireCurrent && $current === '')) {
            flash('danger', 'Please complete all required password fields.');
            redirect('account/change-password');
        }

        if (strlen($new) < 8) {
            flash('danger', 'New password must be at least 8 characters.');
            redirect('account/change-password');
        }

        // bcrypt ignores bytes past 72 — reject so stored credential matches what the user typed.
        if (strlen($new) > 72) {
            flash('danger', 'Password must be at most 72 characters.');
            redirect('account/change-password');
        }

        if ($new !== $confirm) {
            flash('danger', 'New password and confirmation do not match.');
            redirect('account/change-password');
        }

        if ($new === DEFAULT_ACCOUNT_PASSWORD) {
            flash('danger', 'Please choose a password different from the temporary default.');
            redirect('account/change-password');
        }

        $userId = (int) (authUserId() ?? 0);
        $user = $this->userModel->findById($userId);
        if ($user === null) {
            clearAuthSession();
            destroySession();
            flash('danger', 'Account not found. Please log in again.');
            redirect('login');
        }

        // Double-check durable flag — page is not for returning users.
        if (!User::needsFirstLoginSetup($user)) {
            unset($_SESSION[SESSION_MUST_CHANGE_PASSWORD]);
            if (mustCompleteProfile()) {
                redirect('employee/onboarding');
            }
            $this->redirectByRole(authUserRole());
        }

        if ($requireCurrent) {
            if (!verifyPassword($current, (string) ($user['password_hash'] ?? ''))) {
                flash('danger', 'Current password is incorrect.');
                redirect('account/change-password');
            }
        }

        if (!$this->userModel->updatePassword($userId, $new)) {
            flash('danger', 'Unable to update password. Please try again.');
            redirect('account/change-password');
        }

        // Permanently complete first login (independent of future password resets).
        $this->userModel->markFirstLoginCompleted($userId);

        // Reload session identity from DB so subsequent checks use the same account.
        $user = $this->userModel->findById($userId);
        if ($user === null) {
            clearAuthSession();
            destroySession();
            flash('danger', 'Account not found. Please log in again.');
            redirect('login');
        }

        unset($_SESSION[SESSION_MUST_CHANGE_PASSWORD]);
        regenerateCsrfToken();
        flash('success', 'Password updated successfully.');

        // Account considered activated once first-time setup finishes.
        (new EmployeeInvitationService())->markActivatedByUserId($userId);

        // First-time email-only registrations continue to Completing Profile next.
        if (mustCompleteProfile()) {
            redirect('employee/onboarding');
        }

        // Re-check in case session flag was not set at login (e.g. older sessions).
        $role = (string) ($user['role'] ?? authUserRole() ?? '');
        if (in_array($role, [ROLE_HR, ROLE_EMPLOYEE], true)) {
            $_SESSION[SESSION_USER_ROLE] = $role;
        }

        if ($role === ROLE_EMPLOYEE || $role === ROLE_HR) {
            $profile = (new Employee())->findByUserId($userId);
            if ($profile !== null && !Employee::isProfileComplete($profile)) {
                $_SESSION[SESSION_MUST_COMPLETE_PROFILE] = true;
                redirect('employee/onboarding');
            }

            // Full HR-registered (or already-complete) employees: password change completes activation.
            if (
                $role === ROLE_EMPLOYEE
                && $profile !== null
                && Employee::isProfileComplete($profile)
            ) {
                (new NotificationService())->employeeRegistrationCompleted($profile);
            }
        }

        $this->redirectByRole($role);
    }

    /**
     * End the current session and return to the public announcements page.
     */
    public function logout(): void
    {
        clearAuthSession();
        destroySession();
        redirect('');
    }

    /**
     * Finalize an authenticated session for a known user row.
     *
     * @param array<string, mixed> $user
     */
    private function completeLogin(array $user, string $provider, bool $forcePasswordChange): never
    {
        if (!(bool) $user['is_active']) {
            flash('danger', 'Your account has been disabled. Please contact HR.');
            redirect('login');
        }

        $role = (string) ($user['role'] ?? '');
        if (!in_array($role, [ROLE_HR, ROLE_EMPLOYEE], true)) {
            flash('danger', 'Your account role is not recognized. Please contact support.');
            redirect('login');
        }

        // Employees must have a linked profile before using the portal.
        $mustCompleteProfile = false;
        if ($role === ROLE_EMPLOYEE || $role === ROLE_HR) {
            $profile = (new Employee())->findByUserId((int) $user['id']);
            if ($profile === null) {
                if ($role === ROLE_EMPLOYEE) {
                    flash('danger', 'No employee record is linked to this account. Please contact HR.');
                    redirect('login');
                }
            } elseif (!Employee::isProfileComplete($profile)) {
                // Self / email-only registration — force profile completion (after password if needed).
                $mustCompleteProfile = true;
            }
        }

        if (
            $provider === AUTH_PROVIDER_PASSWORD
            && !empty($user['password_hash'])
            && passwordNeedsRehash((string) $user['password_hash'])
            && isset($_POST['password'])
        ) {
            $stmt = Database::getConnection()->prepare('
                UPDATE users
                SET password_hash = :password
                WHERE id = :id
            ');
            $stmt->execute([
                'password' => hashPassword((string) $_POST['password']),
                'id'       => (int) $user['id'],
            ]);
        }

        setAuthSession(
            (int) $user['id'],
            $role,
            $provider,
            $forcePasswordChange,
            $mustCompleteProfile
        );
        $this->userModel->updateLastLogin((int) $user['id'], $provider);
        regenerateCsrfToken();

        if ($forcePasswordChange) {
            flash(
                'success',
                'Welcome! Complete first-time setup by choosing a new password before accessing the portal.'
            );
            redirect('account/change-password');
        }

        if ($mustCompleteProfile) {
            flash('success', 'Please complete your employee profile to access the portal.');
            redirect('employee/onboarding');
        }

        $this->redirectByRole($role);
    }

    /**
     * Redirect to the dashboard that matches the authenticated role / workspace.
     * Pure employees never land on the Administrator area after login/setup.
     */
    private function redirectByRole(?string $role): never
    {
        if (mustChangePassword()) {
            redirect('account/change-password');
        }

        if (mustCompleteProfile()) {
            redirect('employee/onboarding');
        }

        // Prefer fresh role from the current session (set at login).
        $activeRole = authUserRole() ?? $role;

        if ($activeRole === ROLE_EMPLOYEE) {
            redirect('employee/dashboard');
        }

        if ($activeRole === ROLE_HR) {
            // Dual-role may be in Employee workspace after an explicit switch.
            if (isActingAsEmployee()) {
                redirect('employee/dashboard');
            }
            redirect('hr/dashboard');
        }

        redirect(authHomePath());
    }
}
