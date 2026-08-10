<?php

declare(strict_types=1);

/**
 * Legacy employee auth routes — redirect to the shared login / public landing logout.
 */
class EmployeeAuthController extends BaseController
{
    public function showLogin(): void
    {
        redirect('login');
    }

    public function login(): void
    {
        redirect('login');
    }

    public function logout(): void
    {
        clearAuthSession();
        destroySession();
        redirect('');
    }
}
