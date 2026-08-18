<?php

declare(strict_types=1);

/**
 * HR — Administrator accounts and department management.
 */
class AdministratorController extends BaseController
{
    private const PER_PAGE = 10;

    public function index(): void
    {
        $tab = $this->readTab();
        $userModel = new User();
        $deptModel = new Department();

        $adminSearch = trim((string) ($_GET['admin_search'] ?? ''));
        $deptSearch = trim((string) ($_GET['dept_search'] ?? ''));
        $page = max(1, (int) ($_GET['page'] ?? 1));

        $adminPage = $tab === 'admins' ? $page : 1;
        $deptPage = $tab === 'departments' ? $page : 1;

        $admins = $userModel->paginateAdministrators($adminSearch, $adminPage, self::PER_PAGE);
        $departments = $deptModel->paginate($deptSearch, $deptPage, self::PER_PAGE);
        $hrmoCandidates = (new Employee())->getHrmoAdminCandidates();

        $partial = (string) ($_GET['partial'] ?? '');
        if ($partial === 'admins') {
            view('hr/administrator/admins_list', [
                'admins'      => $admins['items'],
                'pagination'  => $admins,
                'adminSearch' => $adminSearch,
                'currentUserId' => (int) (authUserId() ?? 0),
            ]);
            return;
        }
        if ($partial === 'departments') {
            view('hr/administrator/departments_list', [
                'departments' => $departments['items'],
                'pagination'  => $departments,
                'deptSearch'  => $deptSearch,
            ]);
            return;
        }

        $this->render(
            'hr/administrator/index',
            [
                'pageTitle'     => 'Administrator Management',
                'tab'           => $tab,
                'admins'        => $admins['items'],
                'adminPagination' => $admins,
                'adminSearch'   => $adminSearch,
                'departments'   => $departments['items'],
                'deptPagination'=> $departments,
                'deptSearch'    => $deptSearch,
                'hrmoCandidates'=> $hrmoCandidates,
                'currentUserId' => (int) (authUserId() ?? 0),
                'csrfToken'     => csrfToken(),
            ],
            'layouts/admin'
        );
    }

    /**
     * JSON list of HRMO employees eligible for administrator access.
     */
    public function hrmoCandidates(): void
    {
        $items = (new Employee())->getHrmoAdminCandidates();
        $this->json(['ok' => true, 'items' => $items]);
    }

    public function storeAdmin(): void
    {
        if (!$this->assertCsrf()) {
            return;
        }

        $employeeId = (int) ($_POST['employee_id'] ?? 0);
        $password = (string) ($_POST['password'] ?? '');
        $isActive = !isset($_POST['is_active']) || (string) $_POST['is_active'] === '1';

        if ($employeeId <= 0) {
            $this->respond('Please select an HRMO employee to grant administrator access.', false, 422);
            return;
        }

        if ($password !== '' && strlen($password) < 8) {
            $this->respond('Password must be at least 8 characters when setting a new one.', false, 422);
            return;
        }

        $employeeModel = new Employee();
        $employee = $employeeModel->findEligibleHrmoEmployee($employeeId);

        if ($employee === null) {
            $this->respond(
                'That employee is not eligible. Only active HRMO staff who are not already administrators can be added.',
                false,
                422
            );
            return;
        }

        $userId = (int) ($employee['user_id'] ?? 0);
        $fullName = trim(
            (string) ($employee['first_name'] ?? '') . ' ' . (string) ($employee['last_name'] ?? '')
        );
        if ($fullName === '') {
            $fullName = (string) ($employee['employee_number'] ?? 'Administrator');
        }

        $userModel = new User();
        // Only set a new password when the form supplied one — keep existing credentials otherwise.
        $passwordToApply = $password !== '' ? $password : null;

        try {
            $ok = $userModel->promoteToAdministrator(
                $userId,
                $fullName,
                $isActive,
                $passwordToApply
            );

            if (!$ok) {
                $this->respond('Unable to create administrator. Please try again.', false, 500);
                return;
            }

            // Notify only after the role was saved.
            try {
                (new NotificationService())->administratorAccessGranted($employee, $userId);
            } catch (Throwable) {
                // Email / in-app failures must not undo a successful promotion.
            }

            $this->respond('Administrator account created and linked to the employee record.', true);
        } catch (Exception) {
            $this->respond('Unable to create administrator. Please try again.', false);
        }
    }

    public function updateAdmin(string $id): void
    {
        if (!$this->assertCsrf()) {
            return;
        }

        $adminId = (int) $id;
        $userModel = new User();
        $existing = $userModel->findById($adminId);

        if ($existing === null || ($existing['role'] ?? '') !== ROLE_HR) {
            $this->respond('Administrator not found.', false, 404);
            return;
        }

        // Primary Administrator: never modify via Admin Management (UI or direct request).
        if (!canModifyAdministratorAccount($existing, (int) (authUserId() ?? 0))) {
            $this->respond('The Primary Administrator account cannot be modified.', false, 403);
            return;
        }

        $name = trim((string) ($_POST['name'] ?? ''));
        $email = strtolower(trim((string) ($_POST['email'] ?? '')));
        $password = (string) ($_POST['password'] ?? '');
        $isActive = !isset($_POST['is_active']) || (string) $_POST['is_active'] === '1';
        $currentId = (int) (authUserId() ?? 0);

        // Cannot deactivate yourself
        if ($adminId === $currentId && !$isActive) {
            $this->respond('You cannot deactivate your own account.', false, 422);
            return;
        }

        $errors = [];
        if ($name === '') {
            $errors[] = 'Administrator name is required.';
        }
        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'A valid email address is required.';
        }
        if ($password !== '' && strlen($password) < 8) {
            $errors[] = 'Password must be at least 8 characters when changing it.';
        }
        if ($userModel->emailExists($email, $adminId)) {
            $errors[] = 'An account with this email already exists.';
        }

        if ($errors !== []) {
            $this->respond($errors[0], false, 422);
            return;
        }

        // Refuse attempts to change another account's email into the protected Primary address.
        if (
            isPrimaryAdministratorEmail($email)
            && !isPrimaryAdministratorEmail((string) ($existing['email'] ?? ''))
        ) {
            $this->respond('The Primary Administrator email cannot be assigned to another account.', false, 422);
            return;
        }

        $ok = $userModel->updateAdministrator(
            $adminId,
            $email,
            $name,
            $isActive,
            $password !== '' ? $password : null
        );

        if (!$ok) {
            $this->respond('Unable to update administrator.', false, 500);
            return;
        }

        $this->respond('Administrator updated successfully.', true);
    }

    public function deleteAdmin(string $id): void
    {
        if (!$this->assertCsrf()) {
            return;
        }

        $adminId = (int) $id;
        $currentId = (int) (authUserId() ?? 0);
        $userModel = new User();

        if ($adminId === $currentId) {
            $this->respond('You cannot delete your own account.', false, 422);
            return;
        }

        $existing = $userModel->findById($adminId);
        if ($existing === null || ($existing['role'] ?? '') !== ROLE_HR) {
            $this->respond('Administrator not found.', false, 404);
            return;
        }

        if (isPrimaryAdministratorEmail((string) ($existing['email'] ?? ''))) {
            $this->respond('The Primary Administrator account cannot be deleted.', false, 403);
            return;
        }

        // Prefer the shared gate so deletion never targets a protected primary identity.
        if (!canModifyAdministratorAccount($existing, $currentId)) {
            $this->respond('The Primary Administrator account cannot be modified.', false, 403);
            return;
        }

        $password = (string) ($_POST['password'] ?? '');
        $confirmEmail = (string) ($_POST['confirm_email'] ?? '');
        $verification = verifySensitiveAdminCredentials($password, $confirmEmail);
        if (!$verification['ok']) {
            $this->respond($verification['message'], false, 422);
            return;
        }

        $actor = $userModel->findById($currentId);
        if ($actor === null || ($actor['role'] ?? '') !== ROLE_HR) {
            $this->respond('Unauthorized.', false, 403);
            return;
        }

        if ($userModel->countAdministrators() <= 1) {
            $this->respond('At least one administrator account must remain.', false, 422);
            return;
        }

        // Linked employee profiles: demote to employee so CASCADE does not remove the staff record.
        $linkedEmployee = (new Employee())->findByUserId($adminId);
        if ($linkedEmployee !== null) {
            if (!$userModel->demoteAdministrator($adminId)) {
                $this->respond('Unable to remove administrator access.', false, 500);
                return;
            }

            $this->respond(
                'Administrator access removed. The linked employee account was retained.',
                true
            );
            return;
        }

        if (!$userModel->deleteAdministrator($adminId)) {
            $this->respond('Unable to delete administrator.', false, 500);
            return;
        }

        $this->respond('Administrator deleted successfully.', true);
    }

    public function storeDepartment(): void
    {
        if (!$this->assertCsrf()) {
            return;
        }

        $name = trim((string) ($_POST['name'] ?? ''));
        $code = trim((string) ($_POST['code'] ?? ''));

        if ($name === '') {
            $this->respond('Department name is required.', false, 422);
            return;
        }

        $model = new Department();
        if ($model->nameExists($name)) {
            $this->respond('A department with this name already exists.', false, 422);
            return;
        }

        try {
            $model->create($name, $code !== '' ? $code : null);
            $this->respond('Department created successfully.', true);
        } catch (Exception) {
            $this->respond('Unable to create department. Please try again.', false);
        }
    }

    public function updateDepartment(string $id): void
    {
        if (!$this->assertCsrf()) {
            return;
        }

        $deptId = (int) $id;
        $model = new Department();
        $existing = $model->findById($deptId);
        if ($existing === null) {
            $this->respond('Department not found.', false, 404);
            return;
        }

        $name = trim((string) ($_POST['name'] ?? ''));
        $code = trim((string) ($_POST['code'] ?? ''));

        if ($name === '') {
            $this->respond('Department name is required.', false, 422);
            return;
        }
        if ($model->nameExists($name, $deptId)) {
            $this->respond('A department with this name already exists.', false, 422);
            return;
        }

        if (!$model->update($deptId, $name, $code !== '' ? $code : null)) {
            $this->respond('Unable to update department.', false, 500);
            return;
        }

        $this->respond('Department updated successfully.', true);
    }

    public function deleteDepartment(string $id): void
    {
        if (!$this->assertCsrf()) {
            return;
        }

        $deptId = (int) $id;
        $model = new Department();
        $existing = $model->findById($deptId);
        if ($existing === null) {
            $this->respond('Department not found.', false, 404);
            return;
        }

        $name = (string) ($existing['name'] ?? '');
        $count = 0;
        if ($name !== '') {
            $db = Database::getConnection();
            $stmt = $db->prepare('SELECT COUNT(*) FROM employees WHERE department = :name');
            $stmt->execute(['name' => $name]);
            $count = (int) $stmt->fetchColumn();
        }

        if ($count > 0) {
            $this->respond(
                'Cannot delete this department while ' . $count . ' employee(s) are assigned to it.',
                false,
                422
            );
            return;
        }

        if (!$model->delete($deptId)) {
            $this->respond('Unable to delete department.', false, 500);
            return;
        }

        $this->respond('Department deleted successfully.', true);
    }

    private function readTab(): string
    {
        $tab = trim((string) ($_GET['tab'] ?? 'admins'));

        return $tab === 'departments' ? 'departments' : 'admins';
    }

    private function assertCsrf(): bool
    {
        if (!validateCsrfToken($_POST['_token'] ?? null)) {
            $this->respond('Invalid security token. Please refresh and try again.', false, 419);

            return false;
        }

        return true;
    }

    private function respond(string $message, bool $ok, int $status = 200): never
    {
        $wantsJson = strtolower((string) ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '')) === 'xmlhttprequest'
            || str_contains((string) ($_SERVER['HTTP_ACCEPT'] ?? ''), 'application/json');

        if ($wantsJson) {
            $this->json(['ok' => $ok, 'message' => $message], $ok ? $status : max($status, 400));
        }

        flash($ok ? 'success' : 'error', $message);
        redirect('hr/administrator');
    }
}
