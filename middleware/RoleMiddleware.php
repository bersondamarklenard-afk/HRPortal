<?php

declare(strict_types=1);

require_once __DIR__ . '/AuthMiddleware.php';

/**
 * Role-based access middleware.
 * Dual-role HR users (linked employee profile) may enter the Employee Portal
 * when their session workspace is Employee; pure role still gates capability.
 */
class RoleMiddleware
{
    /**
     * @param list<string> $allowedRoles
     */
    public static function handle(array $allowedRoles): void
    {
        AuthMiddleware::handle();

        $needsHr = in_array(ROLE_HR, $allowedRoles, true);
        $needsEmployee = in_array(ROLE_EMPLOYEE, $allowedRoles, true);

        if ($needsHr && self::canAccessHrRoutes()) {
            return;
        }

        if ($needsEmployee && self::canAccessEmployeeRoutes()) {
            return;
        }

        // Authenticated but unauthorized for this area
        if (authUserRole() === ROLE_HR) {
            if (canSwitchWorkspace() && authWorkspace() === WORKSPACE_EMPLOYEE) {
                // Dual-role in Employee workspace requested an HR route.
                // During first-time setup, never surface admin-access messaging.
                if (mustChangePassword() || mustCompleteProfile()) {
                    redirect(self::employeeHomePath());
                }
                flash('error', 'Switch to Administrator to open administration pages.');
                redirect(self::employeeHomePath());
            }
            // Pure admin (or admin workspace) opened an employee-only route by mistake.
            // Quiet during first-time setup; only warn for normal admin use.
            if (!mustChangePassword() && !mustCompleteProfile()) {
                flash('error', 'You do not have access to the Employee Portal.');
            }
            redirect(mustChangePassword() ? 'account/change-password' : 'hr/dashboard');
        }

        if (authUserRole() === ROLE_EMPLOYEE) {
            // Employees only use the Employee Portal. Never flash "no Administrator access"
            // — that confuses first-time login (password setup → dashboard).
            redirect(self::employeeHomePath());
        }

        clearAuthSession();
        destroySession();
        flash('error', 'Please log in to continue.');
        redirect('login');
    }

    public static function requireHr(): void
    {
        self::handle([ROLE_HR]);
    }

    public static function requireEmployee(): void
    {
        self::handle([ROLE_EMPLOYEE]);
    }

    /**
     * Where pure employees (and dual-role in employee workspace) should land.
     * Honors first-time setup / onboarding gates from AuthMiddleware state.
     */
    private static function employeeHomePath(): string
    {
        if (mustChangePassword()) {
            return 'account/change-password';
        }

        if (mustCompleteProfile()) {
            return 'employee/onboarding';
        }

        return 'employee/dashboard';
    }

    private static function canAccessHrRoutes(): bool
    {
        if (authUserRole() !== ROLE_HR) {
            return false;
        }

        // Dual-role users must switch to Administrator workspace for HR routes.
        if (canSwitchWorkspace() && authWorkspace() === WORKSPACE_EMPLOYEE) {
            return false;
        }

        return true;
    }

    private static function canAccessEmployeeRoutes(): bool
    {
        if (authUserRole() === ROLE_EMPLOYEE) {
            return true;
        }

        // Dual-role: HR account with linked employee profile, in Employee workspace.
        return authUserRole() === ROLE_HR
            && canSwitchWorkspace()
            && authWorkspace() === WORKSPACE_EMPLOYEE;
    }
}
