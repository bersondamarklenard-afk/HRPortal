<?php

declare(strict_types=1);

/**
 * First-login profile completion for email-only (self) registrations.
 */
class EmployeeOnboardingController extends EmployeePortalController
{
    /**
     * Show the complete-profile form (forced after password setup).
     */
    public function show(): void
    {
        $employee = $this->requireEmployeeProfile();

        if (Employee::isProfileComplete($employee)) {
            unset($_SESSION[SESSION_MUST_COMPLETE_PROFILE]);
            redirect(authHomePath());
        }

        $this->renderOnboardingForm($employee);
    }

    /**
     * Persist personal + employment details and unlock the employee dashboard.
     */
    public function store(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            redirect('employee/onboarding');
        }

        if (!validateCsrfToken($_POST['_token'] ?? null)) {
            flash('danger', 'Invalid request.');
            redirect('employee/onboarding');
        }

        $employee = $this->requireEmployeeProfile();

        if (Employee::isProfileComplete($employee)) {
            unset($_SESSION[SESSION_MUST_COMPLETE_PROFILE]);
            redirect(authHomePath());
        }

        /** @var list<string> $departments */
        $departments = (new Department())->getNames();

        $old = [
            'first_name'     => trim((string) ($_POST['first_name'] ?? '')),
            'middle_name'    => trim((string) ($_POST['middle_name'] ?? '')),
            'last_name'      => trim((string) ($_POST['last_name'] ?? '')),
            'department'     => trim((string) ($_POST['department'] ?? '')),
            'position'       => trim((string) ($_POST['position'] ?? '')),
            'hire_month'     => trim((string) ($_POST['hire_month'] ?? '')),
            'hire_year'      => trim((string) ($_POST['hire_year'] ?? '')),
            'date_hired'     => dateHiredFromMonthYear($_POST['hire_month'] ?? '', $_POST['hire_year'] ?? '') ?? '',
            'contact_number' => trim((string) ($_POST['contact_number'] ?? '')),
            'address'        => trim((string) ($_POST['address'] ?? '')),
        ];

        if ($old['first_name'] === '' || $old['last_name'] === '') {
            $this->renderOnboardingForm(
                $employee,
                $old,
                'First name and last name are required.',
                $departments
            );
            return;
        }

        if ($old['date_hired'] === '') {
            $this->renderOnboardingForm(
                $employee,
                $old,
                'Date hired month and year are required.',
                $departments
            );
            return;
        }

        if (
            $old['department'] !== ''
            && !in_array($old['department'], $departments, true)
        ) {
            $this->renderOnboardingForm(
                $employee,
                $old,
                'Please select a valid department.',
                $departments
            );
            return;
        }

        $model = new Employee();
        $ok = $model->completeSelfProfile((int) $employee['id'], $old);

        if (!$ok) {
            $this->renderOnboardingForm(
                $employee,
                $old,
                'Unable to save your profile. Please try again.',
                $departments
            );
            return;
        }

        // Keep users.name in sync when present.
        $userId = (int) ($employee['user_id'] ?? 0);
        if ($userId > 0) {
            try {
                $fullName = trim($old['first_name'] . ' ' . $old['last_name']);
                $stmt = Database::getConnection()->prepare('
                    UPDATE users
                    SET name = :name, updated_at = NOW()
                    WHERE id = :id
                ');
                $stmt->execute(['name' => $fullName, 'id' => $userId]);
            } catch (Throwable) {
                // Non-critical
            }
        }

        unset($_SESSION[SESSION_MUST_COMPLETE_PROFILE]);

        // Dual-role HR staff: unlock Employee workspace and land there after onboarding.
        if (authUserRole() === ROLE_HR && $userId > 0 && userHasSwitchableEmployeeProfile($userId)) {
            $_SESSION[SESSION_CAN_SWITCH_WORKSPACE] = true;
            $_SESSION[SESSION_WORKSPACE] = WORKSPACE_EMPLOYEE;
        }

        regenerateCsrfToken();

        $updated = $model->findById((int) $employee['id']);
        if ($updated !== null) {
            (new NotificationService())->employeeRegistrationCompleted($updated);
        }

        flash('success', 'Your profile is complete. Welcome to the Employee Portal.');
        redirect(authHomePath());
    }

    /**
     * @param array<string, mixed>  $employee
     * @param array<string, string> $old
     * @param list<string>|null     $departments
     */
    private function renderOnboardingForm(
        array $employee,
        array $old = [],
        ?string $error = null,
        ?array $departments = null
    ): void {
        if ($departments === null) {
            /** @var list<string> $departments */
            $departments = (new Department())->getNames();
        }

        if ($old === []) {
            $isPlaceholder =
                strcasecmp((string) ($employee['first_name'] ?? ''), 'Pending') === 0
                && strcasecmp((string) ($employee['last_name'] ?? ''), 'Registration') === 0;

            $old = [
                'first_name'     => $isPlaceholder ? '' : (string) ($employee['first_name'] ?? ''),
                'middle_name'    => (string) ($employee['middle_name'] ?? ''),
                'last_name'      => $isPlaceholder ? '' : (string) ($employee['last_name'] ?? ''),
                'department'     => (string) ($employee['department'] ?? ''),
                'position'       => (string) ($employee['position'] ?? ''),
                'date_hired'     => (string) ($employee['date_hired'] ?? ''),
                'hire_month'     => '',
                'hire_year'      => '',
                'contact_number' => (string) ($employee['contact_number'] ?? ''),
                'address'        => (string) ($employee['address'] ?? ''),
            ];
            $parts = monthYearFromDateHired($old['date_hired']);
            $old['hire_month'] = (string) ($parts['month'] ?? '');
            $old['hire_year'] = (string) ($parts['year'] ?? '');
        }

        $this->renderPortal(
            'employee/onboarding',
            $employee,
            [
                'pageTitle'   => 'Complete Your Profile',
                'departments' => $departments,
                'old'         => $old,
                'error'       => $error,
                // Hide main portal navigation while onboarding (layout may ignore).
                'hidePortalNav' => true,
            ]
        );
    }
}
