<?php

declare(strict_types=1);

class EmployeeController extends BaseController
{
    /**
     * Employee List (completed) + Pending Registrations tabs.
     */
    public function index(): void
    {
        $employeeModel = new Employee();

        $tab = strtolower(trim((string) ($_GET['tab'] ?? 'employees')));
        if ($tab !== 'pending') {
            $tab = 'employees';
        }

        $department = trim((string) ($_GET['department'] ?? ''));
        $search = trim((string) ($_GET['search'] ?? ''));
        $role = trim((string) ($_GET['role'] ?? ''));
        if ($role !== '' && !in_array($role, [ROLE_HR, ROLE_EMPLOYEE], true)) {
            $role = '';
        }
        $page = max(1, (int) ($_GET['page'] ?? 1));
        $perPage = 15;

        $departments = (new Department())->getNames();
        $pendingCount = $employeeModel->countPendingRegistrations();

        if ($tab === 'pending') {
            $result = $employeeModel->paginatePending(
                $search !== '' ? $search : null,
                $page,
                $perPage
            );

            if (isset($_GET['partial']) && (string) $_GET['partial'] === '1') {
                view('hr/employees/pending_list', [
                    'pending'    => $result['items'],
                    'search'     => $search,
                    'pagination' => $result,
                    'tab'        => 'pending',
                ]);
                return;
            }

            $this->render(
                'hr/employees/index',
                [
                    'pageTitle'    => 'Employee Management',
                    'tab'          => 'pending',
                    'employees'    => [],
                    'pending'      => $result['items'],
                    'department'   => '',
                    'departments'  => $departments,
                    'search'       => $search,
                    'role'         => '',
                    'pagination'   => $result,
                    'pendingCount' => $pendingCount,
                ],
                'layouts/admin'
            );
            return;
        }

        $result = $employeeModel->paginate(
            $search !== '' ? $search : null,
            $department !== '' ? $department : null,
            $page,
            $perPage,
            $role !== '' ? $role : null
        );

        if (isset($_GET['partial']) && (string) $_GET['partial'] === '1') {
            view('hr/employees/list', [
                'employees'  => $result['items'],
                'department' => $department,
                'search'     => $search,
                'role'       => $role,
                'pagination' => $result,
                'tab'        => 'employees',
            ]);
            return;
        }

        $this->render(
            'hr/employees/index',
            [
                'pageTitle'    => 'Employee Management',
                'tab'          => 'employees',
                'employees'    => $result['items'],
                'pending'      => [],
                'department'   => $department,
                'departments'  => $departments,
                'search'       => $search,
                'role'         => $role,
                'pagination'   => $result,
                'pendingCount' => $pendingCount,
            ],
            'layouts/admin'
        );
    }

    /**
     * View Employee
     */
    public function show(string $id): void
    {
        $id = (int) $id;

        $employeeModel = new Employee();
        $employee = $employeeModel->findById($id);

        if (!$employee) {
            flash('danger', 'Employee not found.');
            redirect('hr/employees');
        }

        if (!Employee::isProfileComplete($employee)) {
            flash('danger', 'This registration is still pending profile completion.');
            redirect('hr/employees?tab=pending');
        }

        $this->render(
            'hr/employees/show',
            [
                'pageTitle' => 'Employee Profile',
                'employee'  => $employee,
            ],
            'layouts/admin'
        );
    }

    /**
     * Stream an employee profile photo for HR (same file as portal upload).
     */
    public function photo(string $id): void
    {
        $employee = (new Employee())->findById((int) $id);
        if ($employee === null) {
            http_response_code(404);
            exit;
        }

        $relative = trim((string) ($employee['profile_photo'] ?? ''));
        if ($relative === '') {
            http_response_code(404);
            exit;
        }

        streamProfilePhotoFile($relative);
    }

    /**
     * Edit Employee Form
     */
    public function edit($id): void
    {
        $employeeModel = new Employee();
        $employee = $employeeModel->findById((int) $id);

        if (!$employee) {
            flash('danger', 'Employee not found.');
            redirect('hr/employees');
        }

        if (!Employee::isProfileComplete($employee)) {
            flash('danger', 'Pending registrations cannot be edited until the employee completes their profile.');
            redirect('hr/employees?tab=pending');
        }

        if (!canModifyEmployeeRecord($employee)) {
            flash('danger', 'The Primary Administrator cannot be modified from the Employee Management system.');
            redirect('hr/employees');
        }

        /** @var list<string> $departments */
        $departments = (new Department())->getNames();

        $this->renderEditForm($employee, $departments);
    }

    /**
     * Update Employee
     */
    public function update($id): void
    {
        if (!validateCsrfToken($_POST['_token'] ?? null)) {
            die('Invalid CSRF Token.');
        }

        $id = (int) $id;
        $employeeModel = new Employee();
        $userModel = new User();

        $original = $employeeModel->findById($id);

        if (!$original) {
            flash('danger', 'Employee not found.');
            redirect('hr/employees');
        }

        if (!Employee::isProfileComplete($original)) {
            flash('danger', 'Pending registrations cannot be edited until the employee completes their profile.');
            redirect('hr/employees?tab=pending');
        }

        if (!canModifyEmployeeRecord($original)) {
            flash('danger', 'The Primary Administrator cannot be modified from the Employee Management system.');
            redirect('hr/employees');
        }

        /** @var list<string> $departments */
        $departments = (new Department())->getNames();

        $status = strtolower(trim((string) ($_POST['status'] ?? '')));
        if ($status !== 'active' && $status !== 'inactive') {
            $status = '';
        }

        $data = [
            'first_name'  => trim($_POST['first_name'] ?? ''),
            'middle_name' => trim($_POST['middle_name'] ?? ''),
            'last_name'   => trim($_POST['last_name'] ?? ''),
            'department'  => trim($_POST['department'] ?? ''),
            'position'    => trim($_POST['position'] ?? ''),
            'hire_month'  => trim((string) ($_POST['hire_month'] ?? '')),
            'hire_year'   => trim((string) ($_POST['hire_year'] ?? '')),
            'date_hired'  => dateHiredFromMonthYear($_POST['hire_month'] ?? '', $_POST['hire_year'] ?? '') ?? '',
            'email'       => trim($_POST['email'] ?? ''),
            'status'      => $status,
            'is_active'   => $status === 'active' ? 1 : ($status === 'inactive' ? 0 : null),
        ];

        $employee = array_merge($original, $data);
        if ($status !== '') {
            $employee['is_active'] = $status === 'active' ? 1 : 0;
        }

        if ($data['email'] === '' || $data['first_name'] === '' || $data['last_name'] === '') {
            $this->renderEditForm($employee, $departments, 'Email, first name, and last name are required.');
            return;
        }

        if ($data['date_hired'] === '') {
            $this->renderEditForm($employee, $departments, 'Date hired month and year are required.');
            return;
        }

        if ($status === '') {
            $this->renderEditForm($employee, $departments, 'Employee status is required. Choose Active or Inactive.');
            return;
        }

        if (
            $data['department'] !== ''
            && !in_array($data['department'], $departments, true)
        ) {
            $this->renderEditForm($employee, $departments, 'Please select a valid department.');
            return;
        }

        if (
            strcasecmp($data['email'], (string) $original['email']) !== 0
            && $userModel->emailExists($data['email'], (int) ($original['user_id'] ?? 0) ?: null)
        ) {
            $this->renderEditForm($employee, $departments, 'Email already exists.');
            return;
        }

        try {
            $employeeModel->update($id, $data);
            flash('success', 'Employee updated successfully.');
            redirect('hr/employees');
        } catch (Throwable $e) {
            $this->renderEditForm($employee, $departments, 'Unable to update employee. Please try again.');
        }
    }

    /**
     * @param array<string, mixed> $employee
     * @param list<string>         $departments
     */
    private function renderEditForm(array $employee, array $departments, ?string $error = null): void
    {
        $this->render(
            'hr/employees/edit',
            [
                'pageTitle'   => 'Edit Employee',
                'employee'    => $employee,
                'departments' => $departments,
                'error'       => $error,
            ],
            'layouts/admin'
        );
    }

    /**
     * Add Employee Form — method=email | method=full (default).
     */
    public function create(): void
    {
        $method = strtolower(trim((string) ($_GET['method'] ?? '')));
        if ($method === 'email' || $method === 'self') {
            $this->renderEmailCreateForm();
            return;
        }

        // Chooser lives on the index modal; allow deep-link to full form.
        $this->renderCreateForm();
    }

    /**
     * Full HR registration — complete employee record immediately.
     */
    public function store(): void
    {
        if (!validateCsrfToken($_POST['_token'] ?? null)) {
            die('Invalid CSRF Token.');
        }

        /** @var list<string> $departments */
        $departments = (new Department())->getNames();

        $old = [
            'email'       => trim((string) ($_POST['email'] ?? '')),
            'first_name'  => trim((string) ($_POST['first_name'] ?? '')),
            'middle_name' => trim((string) ($_POST['middle_name'] ?? '')),
            'last_name'   => trim((string) ($_POST['last_name'] ?? '')),
            'department'  => trim((string) ($_POST['department'] ?? '')),
            'position'    => trim((string) ($_POST['position'] ?? '')),
            'hire_month'  => trim((string) ($_POST['hire_month'] ?? '')),
            'hire_year'   => trim((string) ($_POST['hire_year'] ?? '')),
            'date_hired'  => dateHiredFromMonthYear($_POST['hire_month'] ?? '', $_POST['hire_year'] ?? '') ?? '',
        ];

        if ($old['email'] === '' || $old['first_name'] === '' || $old['last_name'] === '') {
            $this->renderCreateForm($old, 'Email, first name, and last name are required.', $departments);
            return;
        }

        if (!filter_var($old['email'], FILTER_VALIDATE_EMAIL)) {
            $this->renderCreateForm($old, 'Please enter a valid email address.', $departments);
            return;
        }

        if ($old['date_hired'] === '') {
            $this->renderCreateForm($old, 'Date hired month and year are required.', $departments);
            return;
        }

        if (
            $old['department'] !== ''
            && !in_array($old['department'], $departments, true)
        ) {
            $this->renderCreateForm($old, 'Please select a valid department.', $departments);
            return;
        }

        $userModel = new User();
        $employeeModel = new Employee();

        if ($userModel->emailExists($old['email'])) {
            $this->renderCreateForm($old, 'Email already exists.', $departments);
            return;
        }

        $db = Database::getConnection();

        try {
            $db->beginTransaction();

            $password = DEFAULT_ACCOUNT_PASSWORD;
            $userId = $userModel->create(
                $old['email'],
                $password,
                ROLE_EMPLOYEE
            );

            $employeeId = $employeeModel->create([
                'user_id'              => $userId,
                'registration_method'  => REGISTRATION_METHOD_HR,
                'profile_completed_at' => date('Y-m-d H:i:s'),
                'employee_number'      => $employeeModel->generateEmployeeNumber(),
                'first_name'           => $old['first_name'],
                'middle_name'          => $old['middle_name'],
                'last_name'            => $old['last_name'],
                'department'           => $old['department'],
                'position'             => $old['position'],
                'date_hired'           => $old['date_hired'],
            ]);

            $db->commit();

            $invite = (new EmployeeInvitationService())->issueAndSend($employeeId);
            if ($invite['sent']) {
                flash(
                    'success',
                    'Employee created successfully. An invitation email has been delivered to '
                    . $old['email'] . '.'
                );
            } else {
                flash(
                    'success',
                    'Employee created successfully.'
                );
                flash(
                    'danger',
                    'Invitation email was not delivered'
                    . ($invite['error'] ? ': ' . $invite['error'] : '.')
                    . ' Registration was saved. Configure SMTP in .env and use Resend Invitation.'
                );
            }
            redirect('hr/employees');
        } catch (Throwable $e) {
            $db->rollBack();
            $this->renderCreateForm($old, 'Unable to create employee. Please try again.', $departments);
        }
    }

    /**
     * Register by email only — pending self-registration.
     */
    public function storeEmail(): void
    {
        if (!validateCsrfToken($_POST['_token'] ?? null)) {
            die('Invalid CSRF Token.');
        }

        $email = strtolower(trim((string) ($_POST['email'] ?? '')));
        $old = ['email' => $email];

        if ($email === '') {
            $this->renderEmailCreateForm($old, 'Email address is required.');
            return;
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->renderEmailCreateForm($old, 'Please enter a valid email address.');
            return;
        }

        $userModel = new User();
        $employeeModel = new Employee();

        if ($userModel->emailExists($email)) {
            $this->renderEmailCreateForm($old, 'This email is already registered.');
            return;
        }

        $db = Database::getConnection();

        try {
            $db->beginTransaction();

            $userId = $userModel->create(
                $email,
                DEFAULT_ACCOUNT_PASSWORD,
                ROLE_EMPLOYEE
            );

            // Placeholders until the employee completes their profile (NOT NULL columns).
            $employeeId = $employeeModel->create([
                'user_id'              => $userId,
                'registration_method'  => REGISTRATION_METHOD_SELF,
                'profile_completed_at' => null,
                'employee_number'      => $employeeModel->generateEmployeeNumber(),
                'first_name'           => 'Pending',
                'middle_name'          => null,
                'last_name'            => 'Registration',
                'department'           => null,
                'position'             => null,
                'date_hired'           => null,
            ]);

            $db->commit();

            $invite = (new EmployeeInvitationService())->issueAndSend($employeeId);
            if ($invite['sent']) {
                flash(
                    'success',
                    'Email registered and welcome invitation delivered to ' . $email
                    . '. Ask the employee to check inbox (and Spam/Promotions).'
                );
            } else {
                flash(
                    'success',
                    'Email registered successfully. The account appears under Pending Registrations.'
                );
                flash(
                    'danger',
                    'Welcome email was not delivered to Gmail'
                    . ($invite['error'] ? ': ' . $invite['error'] : '.')
                    . ' Fix SMTP settings in .env, then use Resend on Pending Registrations.'
                );
            }
            redirect('hr/employees?tab=pending');
        } catch (Throwable $e) {
            $db->rollBack();
            $this->renderEmailCreateForm($old, 'Unable to register email. Please try again.');
        }
    }

    /**
     * Resend activation invitation email (new token + expiry).
     */
    public function resendInvitation(string $id): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            redirect('hr/employees?tab=pending');
        }

        if (!validateCsrfToken($_POST['_token'] ?? null)) {
            flash('danger', 'Invalid request.');
            redirect('hr/employees?tab=pending');
        }

        $employeeId = (int) $id;
        $employeeModel = new Employee();
        $employee = $employeeModel->findById($employeeId);

        if ($employee === null) {
            flash('danger', 'Employee or registration not found.');
            redirect('hr/employees?tab=pending');
        }

        if (!canModifyEmployeeRecord($employee)) {
            flash('danger', 'The Primary Administrator cannot be modified from the Employee Management system.');
            redirect('hr/employees');
        }

        if (!empty($employee['invitation_activated_at'])) {
            flash('warning', 'This account is already activated. No invitation is needed.');
            $redirect = Employee::isProfileComplete($employee)
                ? 'hr/employees'
                : 'hr/employees?tab=pending';
            redirect($redirect);
        }

        $result = (new EmployeeInvitationService())->resend($employeeId);
        $redirect = Employee::isProfileComplete($employee)
            ? 'hr/employees/view/' . $employeeId
            : 'hr/employees?tab=pending';

        if ($result['sent']) {
            flash('success', 'Invitation email resent and delivered successfully.');
        } else {
            flash(
                'danger',
                'Unable to deliver the invitation email'
                . ($result['error'] ? ': ' . $result['error'] : '.')
                . ' The registration is still saved. Check SMTP settings in .env and storage/logs/mail-error.log.'
            );
        }

        redirect($redirect);
    }

    /**
     * @param array<string, string> $old
     * @param list<string>|null     $departments
     */
    private function renderCreateForm(array $old = [], ?string $error = null, ?array $departments = null): void
    {
        if ($departments === null) {
            /** @var list<string> $departments */
            $departments = (new Department())->getNames();
        }

        $this->render(
            'hr/employees/create',
            [
                'pageTitle'   => 'Full HR Registration',
                'departments' => $departments,
                'old'         => $old,
                'error'       => $error,
                'regMethod'   => 'full',
            ],
            'layouts/admin'
        );
    }

    /**
     * @param array<string, string> $old
     */
    private function renderEmailCreateForm(array $old = [], ?string $error = null): void
    {
        $mail = new MailService();
        $this->render(
            'hr/employees/create_email',
            [
                'pageTitle'       => 'Register by Email',
                'old'             => $old,
                'error'           => $error,
                'regMethod'       => 'email',
                'mailConfigured'  => $mail->deliversToInbox(),
                'mailConfigIssue' => $mail->configurationIssue(),
            ],
            'layouts/admin'
        );
    }

    /**
     * Delete Employee (includes pending registrations).
     * Accepts POST (preferred, CSRF + JSON) or legacy GET redirects.
     */
    public function delete(string $id): void
    {
        $wantsJson = $this->wantsJson();
        $employeeId = (int) $id;

        // Prefer POST with CSRF for destructive actions.
        $method = strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET'));
        if ($method === 'POST') {
            if (!validateCsrfToken($_POST['_token'] ?? null)) {
                $this->deleteRespond(
                    false,
                    'Invalid security token. Please refresh and try again.',
                    419,
                    $wantsJson,
                    false
                );
            }
        } elseif ($method !== 'GET') {
            $this->deleteRespond(false, 'Method not allowed.', 405, $wantsJson, false);
        }

        if (authUserRole() !== ROLE_HR || (int) (authUserId() ?? 0) <= 0) {
            $this->deleteRespond(false, 'Unauthorized.', 403, $wantsJson, false);
        }

        $employeeModel = new Employee();
        $employee = $employeeModel->findById($employeeId);

        if ($employee === null) {
            $this->deleteRespond(false, 'Employee not found.', 404, $wantsJson, false);
        }

        $result = $employeeModel->deleteByIdDetailed($employeeId);
        $wasPending = !empty($result['was_pending']);
        $ok = !empty($result['ok']);
        $message = (string) ($result['message'] ?? ($ok ? 'Employee deleted successfully.' : 'Unable to delete this employee.'));
        $http = $ok ? 200 : match ((string) ($result['code'] ?? '')) {
            'not_found', 'invalid_id' => 404,
            'self_delete', 'primary_admin', 'last_admin', 'fk_constraint' => 422,
            default => 500,
        };

        $this->deleteRespond($ok, $message, $http, $wantsJson, $wasPending, (string) ($result['code'] ?? ''));
    }

    private function wantsJson(): bool
    {
        return strtolower((string) ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '')) === 'xmlhttprequest'
            || str_contains((string) ($_SERVER['HTTP_ACCEPT'] ?? ''), 'application/json');
    }

    private function deleteRespond(
        bool $ok,
        string $message,
        int $status,
        bool $wantsJson,
        bool $wasPending,
        string $code = ''
    ): never {
        if ($wantsJson) {
            $this->json([
                'ok'          => $ok,
                'message'     => $message,
                'code'        => $code,
                'was_pending' => $wasPending,
                'pending_count' => $ok ? (new Employee())->countPendingRegistrations() : null,
            ], $ok ? $status : max($status, 400));
        }

        flash($ok ? 'success' : 'danger', $message);
        redirect($wasPending ? 'hr/employees?tab=pending' : 'hr/employees');
    }
}
