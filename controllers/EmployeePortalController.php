<?php

declare(strict_types=1);

/**
 * Shared helpers for authenticated employee-portal controllers.
 */
abstract class EmployeePortalController extends BaseController
{
    /**
     * Resolve the logged-in employee profile or deny access.
     *
     * @return array<string, mixed>
     */
    protected function requireEmployeeProfile(): array
    {
        $userId = (int) (authUserId() ?? 0);
        if ($userId <= 0) {
            flash('error', 'Please log in to continue.');
            redirect('login');
        }

        $employee = (new Employee())->findByUserId($userId);
        if ($employee === null) {
            flash('error', 'No employee profile is linked to your account. Please contact HR.');
            clearAuthSession();
            destroySession();
            redirect('login');
        }

        return $employee;
    }

    /**
     * Render a view with employee layout and nav context.
     *
     * @param array<string, mixed> $employee
     * @param array<string, mixed> $data
     */
    protected function renderPortal(string $view, array $employee, array $data = []): void
    {
        $fullName = Employee::fullName($employee);
        $initial = strtoupper(substr((string) ($employee['first_name'] ?? $fullName), 0, 1));
        if ($initial === '') {
            $initial = 'E';
        }

        $this->render(
            $view,
            array_merge([
                'portalEmployee'   => $employee,
                'portalFullName'   => $fullName,
                'portalInitial'    => $initial,
                'portalHasPhoto'   => !empty($employee['profile_photo']),
                'csrfToken'        => csrfToken(),
            ], $data),
            'layouts/employee'
        );
    }
}
