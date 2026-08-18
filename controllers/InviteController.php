<?php



declare(strict_types=1);



/**

 * Public activation links from invitation emails.

 *

 * Valid tokens never auto-login. Recipients are sent to the public login page

 * (email/password or Continue with Google) so first-login setup stays intact.

 */

class InviteController extends BaseController

{

    /**

     * Validate invitation token, then open the public login page.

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



        // Invitation stays valid until first-time setup marks it activated

        // (see AuthController password/onboarding flow). Do not auto-login.



        // Force the public guest login UI (no Dashboard / Log Out header).

        if (isAuthenticated()) {

            clearAuthSession();

            regenerateCsrfToken();

        }



        $email = strtolower(trim((string) ($employee['email'] ?? $user['email'] ?? '')));



        flash(

            'success',

            "Your invitation is confirmed.\n"

            . "Sign in with your registered email and the default password, or use Continue with Google "

            . "with the same email address. You will complete first-time setup after signing in."

        );



        $loginPath = 'login';

        if ($email !== '' && filter_var($email, FILTER_VALIDATE_EMAIL)) {

            $loginPath .= '?email=' . rawurlencode($email) . '&invited=1';

        } else {

            $loginPath .= '?invited=1';

        }



        redirect($loginPath);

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


