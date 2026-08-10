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
                flash('error', 'Switch to Administrator to open administration pages.');
                redirect('employee/dashboard');
            }
            flash('error', 'You do not have access to the Employee Portal.');
            redirect('hr/dashboard');
        }

        if (authUserRole() === ROLE_EMPLOYEE) {
            flash('error', 'You do not have access to administrator pages.');
            redirect('employee/dashboard');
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
