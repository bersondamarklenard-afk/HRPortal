<?php

declare(strict_types=1);

/**
 * Public activation links from invitation emails.
 */
class InviteController extends BaseController
{
    /**
     * Validate one-time activation token and open the existing password-setup flow.
     */
    public function activate(string $token): void
    {
        $service = new EmployeeInvitationService();
        $result = $service->validateToken($token);

        if (!$result['ok']) {
            $reason = (string) ($result['reason'] ?? 'invalid');
            $this->renderInviteIssue($reason);
            return;
        }

        /** @var array<string, mixed> $employee */
        $employee = $result['employee'];
        $userId = (int) ($employee['user_id'] ?? 0);
        $role = (string) ($employee['role'] ?? ROLE_EMPLOYEE);

        if ($userId <= 0 || !in_array($role, [ROLE_HR, ROLE_EMPLOYEE], true)) {
            $this->renderInviteIssue('invalid');
            return;
        }

        $userModel = new User();
        $user = $userModel->findById($userId);
        if ($user === null || empty($user['is_active'])) {
            $this->renderInviteIssue('inactive');
            return;
        }

        // Mark invitation activated (token consumed). Password change still required when applicable.
        $service->markActivatedByEmployeeId((int) $employee['id']);

        $forcePasswordChange = User::needsPasswordChange($user);
        $mustCompleteProfile = !Employee::isProfileComplete($employee);

        setAuthSession(
            $userId,
            $role,
            AUTH_PROVIDER_PASSWORD,
            $forcePasswordChange,
            $mustCompleteProfile
        );
        $userModel->updateLastLogin($userId, AUTH_PROVIDER_PASSWORD);
        regenerateCsrfToken();

        if ($forcePasswordChange) {
            flash(
                'success',
                'Your invitation is confirmed. Please set a new password to continue.'
            );
            redirect('account/change-password');
        }

        if ($mustCompleteProfile) {
            flash(
                'success',
                'Your invitation is confirmed. Please complete your employee profile to continue.'
            );
            redirect('employee/onboarding');
        }

        flash('success', 'Your invitation is confirmed. Welcome to the HR Portal.');
        if ($role === ROLE_HR) {
            redirect('hr/dashboard');
        }
        redirect('employee/dashboard');
    }

    private function renderInviteIssue(string $reason): void
    {
        $defaultPassword = DEFAULT_ACCOUNT_PASSWORD;
        $location = defined('ORGANIZATION_LOCATION_DEFAULT')
            ? ORGANIZATION_LOCATION_DEFAULT
            : 'General Emilio Aguinaldo, Cavite';

        $titles = [
            'expired'   => 'Invitation Link Expired',
            'activated' => 'Invitation Already Used',
            'inactive'  => 'Account Unavailable',
            'invalid'   => 'Invitation Link Not Valid',
            'missing'   => 'Invitation Link Not Valid',
        ];

        $messages = [
            'expired' => 'This invitation link is no longer valid because it has expired for security reasons.',
            'activated' => 'This invitation link has already been used.',
            'inactive' => 'This account is currently disabled. Please contact your HR Administrator.',
            'invalid' => 'This invitation link is invalid or is no longer available.',
            'missing' => 'This invitation link is incomplete or no longer available.',
        ];

        $pageTitle = $titles[$reason] ?? $titles['invalid'];
        $message = $messages[$reason] ?? $messages['invalid'];

        // Login fallback applies for all non-inactive states.
        $showLoginFallback = $reason !== 'inactive';

        $this->render(
            'auth/invite-status',
            [
                'pageTitle'                 => $pageTitle,
                'metaDescription'           => $message,
                'inviteReason'              => $reason,
                'inviteMessage'             => $message,
                'showLoginFallback'         => $showLoginFallback,
                'defaultPassword'           => $defaultPassword,
                'organizationLocation'      => $location,
                'publicActiveNav'           => 'login',
                'publicMainClass'           => 'public-main--login',
                'publicBodyClass'           => 'public-body--login',
                'publicHtmlClass'           => 'public-html--login',
                'skipPublicAnnouncementsJs' => true,
            ],
            'layouts/public'
        );
    }
}
