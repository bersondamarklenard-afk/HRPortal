<?php

declare(strict_types=1);

/**
 * Switch active UI workspace for dual-role (Administrator + Employee profile) accounts.
 */
class WorkspaceController extends BaseController
{
    /**
     * Switch to Employee Portal.
     */
    public function toEmployee(): void
    {
        $this->switchTo(WORKSPACE_EMPLOYEE, 'employee/dashboard');
    }

    /**
     * Switch to Administrator area.
     */
    public function toAdmin(): void
    {
        $this->switchTo(WORKSPACE_ADMIN, 'hr/dashboard');
    }

    private function switchTo(string $workspace, string $redirectPath): void
    {
        if (!isAuthenticated()) {
            flash('error', 'Please log in to continue.');
            redirect('login');
        }

        if (!canSwitchWorkspace()) {
            flash('error', 'Workspace switching is not available for this account.');
            redirect(authHomePath());
        }

        // Prefer POST + CSRF; allow GET for simple sidebar links with optional token.
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
            if (!validateCsrfToken($_POST['_token'] ?? null)) {
                flash('error', 'Invalid security token. Please try again.');
                redirect(authHomePath());
            }
        }

        if (!setAuthWorkspace($workspace)) {
            flash('error', 'Unable to switch workspace.');
            redirect(authHomePath());
        }

        // Soft success — destination is clear from the new UI.
        redirect($redirectPath);
    }
}
