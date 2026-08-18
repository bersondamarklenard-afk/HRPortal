<?php

declare(strict_types=1);

require_once __DIR__ . '/BaseModel.php';

class Employee extends BaseModel
{
    /**
     * Get all employees.
     */
    public function getAll(): array
    {
        $stmt = $this->db->query("
            SELECT
                employees.id,
                employees.employee_number,
                employees.first_name,
                employees.middle_name,
                employees.last_name,
                employees.department,
                employees.position,
                users.email,
                users.role,
                users.is_active
            FROM employees
            INNER JOIN users
                ON employees.user_id = users.id
            ORDER BY employees.last_name ASC
        ");

        return $stmt->fetchAll();
    }

    /**
     * Total employee profiles in the system.
     */
    public function countEmployees(): int
    {
        try {
            $stmt = $this->db->query('
                SELECT COUNT(*) AS total
                FROM employees
                WHERE profile_completed_at IS NOT NULL
            ');
            $row = $stmt->fetch();

            return (int) ($row['total'] ?? 0);
        } catch (Exception) {
            $stmt = $this->db->query('SELECT COUNT(*) AS total FROM employees');
            $row = $stmt->fetch();

            return (int) ($row['total'] ?? 0);
        }
    }

    /**
     * Active employees (linked user account is active, profile completed).
     */
    public function countActiveEmployees(): int
    {
        try {
            $stmt = $this->db->query("
                SELECT COUNT(*) AS total
                FROM employees
                INNER JOIN users
                    ON users.id = employees.user_id
                WHERE users.is_active = 1
                  AND employees.profile_completed_at IS NOT NULL
            ");
            $row = $stmt->fetch();

            return (int) ($row['total'] ?? 0);
        } catch (Exception) {
            $stmt = $this->db->query("
                SELECT COUNT(*) AS total
                FROM employees
                INNER JOIN users ON users.id = employees.user_id
                WHERE users.is_active = 1
            ");
            $row = $stmt->fetch();

            return (int) ($row['total'] ?? 0);
        }
    }

    /**
     * Most recently registered completed employees (by employees.created_at).
     *
     * @return list<array<string, mixed>>
     */
    public function getRecentEmployees(int $limit = 4): array
    {
        try {
            $limit = max(1, min(50, $limit));

            $stmt = $this->db->query("
                SELECT
                    employees.id,
                    employees.first_name,
                    employees.last_name,
                    employees.department,
                    employees.position,
                    employees.created_at,
                    employees.employee_number,
                    users.is_active,
                    users.email
                FROM employees
                INNER JOIN users
                    ON users.id = employees.user_id
                WHERE employees.profile_completed_at IS NOT NULL
                ORDER BY employees.created_at DESC, employees.id DESC
                LIMIT {$limit}
            ");

            return $stmt->fetchAll() ?: [];
        } catch (Exception) {
            return [];
        }
    }
    /**
     * Generate the next unique employee number (EMP-0001, EMP-0002, ...).
     */
    public function generateEmployeeNumber(): string
    {
        $stmt = $this->db->query("
            SELECT employee_number
            FROM employees
            WHERE employee_number LIKE 'EMP-%'
        ");

        $max = 0;

        foreach ($stmt->fetchAll() as $row) {
            if (preg_match('/^EMP-(\d+)$/', (string) $row['employee_number'], $matches)) {
                $max = max($max, (int) $matches[1]);
            }
        }

        return sprintf('EMP-%04d', $max + 1);
    }

    /**
     * Create Employee Profile
     *
     * @return int Newly created employee id
     */
    public function create(array $data): int
    {
        $method = (string) ($data['registration_method'] ?? REGISTRATION_METHOD_HR);
        if (!in_array($method, [REGISTRATION_METHOD_SELF, REGISTRATION_METHOD_HR], true)) {
            $method = REGISTRATION_METHOD_HR;
        }

        // Completed unless explicitly left pending (self-registration invite).
        $completedAt = null;
        if (array_key_exists('profile_completed_at', $data)) {
            $completedAt = $data['profile_completed_at'];
        } elseif ($method === REGISTRATION_METHOD_HR) {
            $completedAt = date('Y-m-d H:i:s');
        }

        $stmt = $this->db->prepare("
            INSERT INTO employees
            (
                user_id,
                registration_method,
                employee_number,
                first_name,
                middle_name,
                last_name,
                department,
                position,
                date_hired,
                profile_completed_at,
                invitation_status
            )
            VALUES
            (
                :user_id,
                :registration_method,
                :employee_number,
                :first_name,
                :middle_name,
                :last_name,
                :department,
                :position,
                :date_hired,
                :profile_completed_at,
                :invitation_status
            )
        ");

        $stmt->execute([
            'user_id'              => $data['user_id'],
            'registration_method'  => $method,
            'employee_number'      => $data['employee_number'],
            'first_name'           => $data['first_name'],
            'middle_name'          => ($data['middle_name'] ?? '') !== '' ? $data['middle_name'] : null,
            'last_name'            => $data['last_name'],
            'department'           => ($data['department'] ?? '') !== '' ? $data['department'] : null,
            'position'             => ($data['position'] ?? '') !== '' ? $data['position'] : null,
            'date_hired'           => ($data['date_hired'] ?? '') !== '' ? $data['date_hired'] : null,
            'profile_completed_at' => $completedAt,
            'invitation_status'    => INVITATION_STATUS_PENDING,
        ]);

        return (int) $this->db->lastInsertId();
    }

    /**
     * @param array<string, mixed> $employee
     */
    public static function isProfileComplete(array $employee): bool
    {
        return !empty($employee['profile_completed_at']);
    }

    /**
     * Resolved invitation status for UI (considers expiry).
     *
     * @param array<string, mixed> $employee
     */
    public static function invitationDisplayStatus(array $employee): string
    {
        if (
            !empty($employee['invitation_activated_at'])
            || (string) ($employee['invitation_status'] ?? '') === INVITATION_STATUS_ACTIVATED
        ) {
            return INVITATION_STATUS_ACTIVATED;
        }

        $expires = (string) ($employee['invite_token_expires_at'] ?? '');
        if ($expires !== '' && strtotime($expires) < time()) {
            return INVITATION_STATUS_EXPIRED;
        }

        if (
            !empty($employee['invitation_sent_at'])
            || (string) ($employee['invitation_status'] ?? '') === INVITATION_STATUS_SENT
        ) {
            return INVITATION_STATUS_SENT;
        }

        return INVITATION_STATUS_PENDING;
    }

    /**
     * Human-readable invitation status label.
     *
     * @param array<string, mixed> $employee
     */
    public static function invitationStatusLabel(array $employee): string
    {
        return match (self::invitationDisplayStatus($employee)) {
            INVITATION_STATUS_ACTIVATED => 'Activated',
            INVITATION_STATUS_EXPIRED   => 'Expired',
            INVITATION_STATUS_SENT      => 'Invitation Sent',
            default                     => 'Pending',
        };
    }

    /**
     * Complete a pending self-registration profile.
     *
     * @param array<string, mixed> $data
     */
    public function completeSelfProfile(int $employeeId, array $data): bool
    {
        if ($employeeId <= 0) {
            return false;
        }

        $stmt = $this->db->prepare("
            UPDATE employees
            SET first_name = :first_name,
                middle_name = :middle_name,
                last_name = :last_name,
                department = :department,
                position = :position,
                date_hired = :date_hired,
                contact_number = :contact_number,
                address = :address,
                profile_completed_at = NOW(),
                updated_at = NOW()
            WHERE id = :id
              AND profile_completed_at IS NULL
        ");

        $stmt->execute([
            'id'             => $employeeId,
            'first_name'     => $data['first_name'],
            'middle_name'    => ($data['middle_name'] ?? '') !== '' ? $data['middle_name'] : null,
            'last_name'      => $data['last_name'],
            'department'     => ($data['department'] ?? '') !== '' ? $data['department'] : null,
            'position'       => ($data['position'] ?? '') !== '' ? $data['position'] : null,
            'date_hired'     => ($data['date_hired'] ?? '') !== '' ? $data['date_hired'] : null,
            'contact_number' => ($data['contact_number'] ?? '') !== '' ? $data['contact_number'] : null,
            'address'        => ($data['address'] ?? '') !== '' ? $data['address'] : null,
        ]);

        return $stmt->rowCount() > 0;
    }

    public function setInvitationToken(
        int $employeeId,
        string $tokenHash,
        string $expiresAt,
        string $status = INVITATION_STATUS_PENDING
    ): bool {
        if ($employeeId <= 0) {
            return false;
        }

        try {
            $stmt = $this->db->prepare("
                UPDATE employees
                SET invite_token_hash = :hash,
                    invite_token_expires_at = :expires,
                    invitation_status = :status,
                    invitation_last_error = NULL,
                    updated_at = NOW()
                WHERE id = :id
                  AND invitation_activated_at IS NULL
            ");
            $stmt->execute([
                'id'      => $employeeId,
                'hash'    => $tokenHash,
                'expires' => $expiresAt,
                'status'  => $status,
            ]);

            return $stmt->rowCount() > 0;
        } catch (Exception) {
            return false;
        }
    }

    public function recordInvitationSent(int $employeeId): void
    {
        if ($employeeId <= 0) {
            return;
        }

        try {
            $stmt = $this->db->prepare("
                UPDATE employees
                SET invitation_status = :status,
                    invitation_sent_at = NOW(),
                    invitation_last_error = NULL,
                    updated_at = NOW()
                WHERE id = :id
            ");
            $stmt->execute([
                'id'     => $employeeId,
                'status' => INVITATION_STATUS_SENT,
            ]);
        } catch (Exception) {
            // column may be missing on older DBs
        }
    }

    public function recordInvitationFailure(int $employeeId, string $error): void
    {
        if ($employeeId <= 0) {
            return;
        }

        $error = mb_substr(trim($error), 0, 500);

        try {
            $stmt = $this->db->prepare("
                UPDATE employees
                SET invitation_status = CASE
                        WHEN invitation_status = :activated THEN invitation_status
                        ELSE :pending
                    END,
                    invitation_last_error = :error,
                    updated_at = NOW()
                WHERE id = :id
            ");
            $stmt->execute([
                'id'        => $employeeId,
                'error'     => $error !== '' ? $error : null,
                'activated' => INVITATION_STATUS_ACTIVATED,
                'pending'   => INVITATION_STATUS_PENDING,
            ]);
        } catch (Exception) {
            // ignore
        }
    }

    public function markInvitationActivated(int $employeeId): void
    {
        if ($employeeId <= 0) {
            return;
        }

        try {
            $stmt = $this->db->prepare("
                UPDATE employees
                SET invitation_status = :status,
                    invitation_activated_at = COALESCE(invitation_activated_at, NOW()),
                    invite_token_hash = NULL,
                    invite_token_expires_at = NULL,
                    invitation_last_error = NULL,
                    updated_at = NOW()
                WHERE id = :id
            ");
            $stmt->execute([
                'id'     => $employeeId,
                'status' => INVITATION_STATUS_ACTIVATED,
            ]);
        } catch (Exception) {
            // ignore
        }
    }

    public function markInvitationExpired(int $employeeId): void
    {
        if ($employeeId <= 0) {
            return;
        }

        try {
            $stmt = $this->db->prepare("
                UPDATE employees
                SET invitation_status = :status,
                    updated_at = NOW()
                WHERE id = :id
                  AND invitation_activated_at IS NULL
            ");
            $stmt->execute([
                'id'     => $employeeId,
                'status' => INVITATION_STATUS_EXPIRED,
            ]);
        } catch (Exception) {
            // ignore
        }
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findByInviteTokenHash(string $hash): ?array
    {
        $hash = trim($hash);
        if ($hash === '') {
            return null;
        }

        try {
            $stmt = $this->db->prepare("
                SELECT
                    employees.*,
                    users.email,
                    users.role,
                    users.is_active,
                    users.password_hash,
                    users.password_changed_at,
                    users.auth_provider
                FROM employees
                INNER JOIN users ON users.id = employees.user_id
                WHERE employees.invite_token_hash = :hash
                LIMIT 1
            ");
            $stmt->execute(['hash' => $hash]);
            $row = $stmt->fetch();

            return $row ?: null;
        } catch (Exception) {
            return null;
        }
    }

    /**public function find(int $id): ?array
    {
        $stmt = $this->db->prepare("
            SELECT
                employees.*,
                users.email,
                users.is_active
            FROM employees
            INNER JOIN users
                ON employees.user_id = users.id
            WHERE employees.id = ?
            LIMIT 1
        ");

        $stmt->execute([$id]);

        $employee = $stmt->fetch();

        return $employee ?: null;
    }*/

    /**
    * Get one employee by ID
    */
    public function findById(int $id): ?array
    {
        $stmt = $this->db->prepare("
            SELECT
                employees.*,
                users.email,
                users.role,
                users.is_active
            FROM employees
            INNER JOIN users
                ON users.id = employees.user_id
            WHERE employees.id = :id
            LIMIT 1
        ");

        $stmt->execute([
            'id' => $id
        ]);

        $employee = $stmt->fetch();

        return $employee ?: null;
    }

    public function update(int $id, array $data): void
    {
        $existing = $this->findById($id);
        if ($existing === null) {
            return;
        }

        if (function_exists('canModifyEmployeeRecord') && !canModifyEmployeeRecord($existing)) {
            throw new RuntimeException(
                'The Primary Administrator cannot be modified from the Employee Management system.'
            );
        }

        // Get first the user_id
        $stmt = $this->db->prepare("
            SELECT user_id
            FROM employees
            WHERE id = ?
        ");

        $stmt->execute([$id]);

        $employee = $stmt->fetch();

        if (!$employee) {
            return;
        }

        $this->db->beginTransaction();

        try {

            // Update employees table
            $stmt = $this->db->prepare("
                UPDATE employees
                SET
                    first_name = :first_name,
                    middle_name = :middle_name,
                    last_name = :last_name,
                    department = :department,
                    position = :position,
                    date_hired = :date_hired
                WHERE id = :id
            ");

            $stmt->execute([

                'id' => $id,
                'first_name' => $data['first_name'],
                'middle_name' => ($data['middle_name'] ?? '') !== '' ? $data['middle_name'] : null,
                'last_name' => $data['last_name'],
                'department' => ($data['department'] ?? '') !== '' ? $data['department'] : null,
                'position' => ($data['position'] ?? '') !== '' ? $data['position'] : null,
                'date_hired' => ($data['date_hired'] ?? '') !== '' ? $data['date_hired'] : null

            ]);

            // Update users table (email + account status)
            $stmt = $this->db->prepare("
                UPDATE users
                SET email = :email,
                    is_active = :is_active
                WHERE id = :user_id
            ");

            $isActive = array_key_exists('is_active', $data)
                ? ((int) $data['is_active'] === 1 ? 1 : 0)
                : 1;

            $stmt->execute([
                'email'     => $data['email'],
                'is_active' => $isActive,
                'user_id'   => $employee['user_id'],
            ]);

            $this->db->commit();

        } catch (Throwable $e) {

            $this->db->rollBack();

            throw $e;

        }
    }

    /**
     * Permanently delete an employee profile and linked user account.
     * Prefer deleteByIdDetailed() for structured results.
     *
     * @throws RuntimeException when deletion cannot proceed
     */
    public function delete(int $id): void
    {
        $result = $this->deleteByIdDetailed($id);
        if (!$result['ok']) {
            throw new RuntimeException((string) ($result['message'] ?? 'Unable to delete this employee.'));
        }
    }

    /**
     * Permanently delete employee + linked login, handling related rows safely.
     *
     * Cascades (via FKs): employee_requests, notifications, password_reset_tokens, user_roles.
     * Announcements authored by the user cascade with user deletion.
     * request_deletion_logs keeps audit name fields; deleted_by_user_id is nulled (SET NULL).
     *
     * @return array{ok: bool, message: string, code: string, was_pending: bool, employee_id: int}
     */
    public function deleteByIdDetailed(int $id): array
    {
        if ($id <= 0) {
            return [
                'ok'          => false,
                'message'     => 'Invalid employee.',
                'code'        => 'invalid_id',
                'was_pending' => false,
                'employee_id' => 0,
            ];
        }

        $employee = $this->findById($id);
        if ($employee === null) {
            return [
                'ok'          => false,
                'message'     => 'Employee not found.',
                'code'        => 'not_found',
                'was_pending' => false,
                'employee_id' => $id,
            ];
        }

        $userId = (int) ($employee['user_id'] ?? 0);
        $email = strtolower(trim((string) ($employee['email'] ?? '')));
        $role = (string) ($employee['role'] ?? '');
        $wasPending = !self::isProfileComplete($employee);
        $currentUserId = (int) (authUserId() ?? 0);

        if ($userId <= 0) {
            return [
                'ok'          => false,
                'message'     => 'Employee account is missing a linked login.',
                'code'        => 'missing_user',
                'was_pending' => $wasPending,
                'employee_id' => $id,
            ];
        }

        if ($currentUserId > 0 && $userId === $currentUserId) {
            return [
                'ok'          => false,
                'message'     => 'You cannot delete your own employee account while signed in.',
                'code'        => 'self_delete',
                'was_pending' => $wasPending,
                'employee_id' => $id,
            ];
        }

        if (function_exists('isPrimaryAdministratorEmail') && isPrimaryAdministratorEmail($email)) {
            return [
                'ok'          => false,
                'message'     => 'The Primary Administrator cannot be removed from the Employee Management system.',
                'code'        => 'primary_admin',
                'was_pending' => $wasPending,
                'employee_id' => $id,
            ];
        }

        if ($role === ROLE_HR) {
            try {
                $adminCount = (new User())->countAdministrators();
            } catch (Throwable) {
                $adminCount = 1;
            }
            if ($adminCount <= 1) {
                return [
                    'ok'          => false,
                    'message'     => 'This is the only administrator account and cannot be deleted.',
                    'code'        => 'last_admin',
                    'was_pending' => $wasPending,
                    'employee_id' => $id,
                ];
            }
        }

        $profilePhoto = trim((string) ($employee['profile_photo'] ?? ''));

        $this->db->beginTransaction();

        try {
            // Detach optional links that may still RESTRICT user deletion on older schemas.
            $this->detachUserBeforeDelete($userId);

            // Remove employee first (cascade requests). Login user deleted next.
            $stmt = $this->db->prepare('DELETE FROM employees WHERE id = :id');
            $stmt->execute(['id' => $id]);

            $stmt = $this->db->prepare('DELETE FROM users WHERE id = :id');
            $stmt->execute(['id' => $userId]);

            if ($stmt->rowCount() < 1 && $this->userStillExists($userId)) {
                throw new RuntimeException(
                    'Unable to remove the linked user account because related records still reference it.'
                );
            }

            $this->db->commit();
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }

            $this->logEmployeeDeletionError($id, $userId, $e);

            $code = 'delete_failed';
            $message = 'Unable to delete this employee because they have existing records that must be handled first.';
            $sqlState = $e instanceof PDOException ? (string) $e->getCode() : '';
            $raw = $e->getMessage();

            if (str_contains($raw, '1451') || $sqlState === '23000') {
                $code = 'fk_constraint';
                $message = 'Unable to delete this employee because related records still depend on their account.';
            } elseif ($e instanceof RuntimeException) {
                $message = $e->getMessage();
                $code = 'runtime';
            }

            return [
                'ok'          => false,
                'message'     => $message,
                'code'        => $code,
                'was_pending' => $wasPending,
                'employee_id' => $id,
            ];
        }

        // Files after successful DB commit (best-effort).
        $this->deleteEmployeeUploadFiles($profilePhoto, $id);

        return [
            'ok'          => true,
            'message'     => $wasPending
                ? 'Pending registration removed successfully.'
                : 'Employee deleted successfully.',
            'code'        => 'deleted',
            'was_pending' => $wasPending,
            'employee_id' => $id,
        ];
    }

    private function userStillExists(int $userId): bool
    {
        try {
            $stmt = $this->db->prepare('SELECT id FROM users WHERE id = :id LIMIT 1');
            $stmt->execute(['id' => $userId]);

            return (bool) $stmt->fetch();
        } catch (Throwable) {
            return false;
        }
    }

    /**
     * Clear optional FK references that block user deletion on strict schemas.
     */
    private function detachUserBeforeDelete(int $userId): void
    {
        // Pivot (present in some environments).
        try {
            $stmt = $this->db->prepare('DELETE FROM user_roles WHERE user_id = :uid');
            $stmt->execute(['uid' => $userId]);
        } catch (Throwable) {
            // Table may not exist.
        }

        // Keep audit text (deleted_by_name); only clear the FK pointer if allowed.
        try {
            $stmt = $this->db->prepare('
                UPDATE request_deletion_logs
                SET deleted_by_user_id = NULL
                WHERE deleted_by_user_id = :uid
            ');
            $stmt->execute(['uid' => $userId]);
        } catch (Throwable) {
            // Column may still be NOT NULL / table missing — user deletion may still fail with clear message.
        }
    }

    /**
     * Best-effort removal of profile photo and any leftover request attachments for this employee.
     */
    private function deleteEmployeeUploadFiles(string $profilePhotoRelative, int $employeeId): void
    {
        if ($profilePhotoRelative !== '') {
            $this->safeUnlinkUpload($profilePhotoRelative);
        }

        // Request form files may remain after cascade if paths aren't tracked post-delete;
        // there is nothing to look up after rows are gone. Ignore.
        unset($employeeId);
    }

    private function safeUnlinkUpload(string $relativePath): void
    {
        $relative = str_replace(['\\', "\0"], ['/', ''], trim($relativePath));
        if (
            $relative === ''
            || str_contains($relative, '..')
            || !str_starts_with($relative, UPLOAD_BASE . '/')
        ) {
            return;
        }

        $absolute = ROOT_PATH . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relative);
        if (is_file($absolute)) {
            @unlink($absolute);
        }
    }

    private function logEmployeeDeletionError(int $employeeId, int $userId, Throwable $e): void
    {
        try {
            $dir = ROOT_PATH . '/storage/logs';
            if (!is_dir($dir)) {
                @mkdir($dir, 0755, true);
            }
            $line = sprintf(
                "[%s] employee_delete failed employee_id=%d user_id=%d error=%s\n",
                date('Y-m-d H:i:s'),
                $employeeId,
                $userId,
                $e->getMessage()
            );
            @file_put_contents($dir . '/employee-deletions.log', $line, FILE_APPEND | LOCK_EX);
        } catch (Throwable) {
            // ignore logging failures
        }
    }

    public function filterByDepartment(string $department): array
    {
        return $this->paginate(null, $department, 1, 10000)['items'];
    }

    /**
     * Search Employees (unpaginated — prefer paginate()).
     */
    public function search(string $keyword): array
    {
        return $this->paginate($keyword, null, 1, 10000)['items'];
    }

    /**
     * Paginated employee list with optional search, department, and role filters.
     * Includes all employee profiles (Administrator and Employee system roles).
     *
     * @return array{
     *   items: list<array<string, mixed>>,
     *   total: int,
     *   page: int,
     *   per_page: int,
     *   total_pages: int,
     *   from: int,
     *   to: int
     * }
     */
    public function paginate(
        ?string $search,
        ?string $department,
        int $page = 1,
        int $perPage = 15,
        ?string $role = null
    ): array {
        $perPage = max(5, min(50, $perPage));
        $page = max(1, $page);

        $search = $search !== null ? trim($search) : '';
        $department = $department !== null ? trim($department) : '';
        $role = $role !== null ? trim($role) : '';

        // Employee Management “Employees” tab: completed profiles only.
        $where = ['employees.profile_completed_at IS NOT NULL'];
        $params = [];

        if ($search !== '') {
            $where[] = '(
                employees.first_name LIKE :q_first
                OR employees.last_name LIKE :q_last
                OR employees.department LIKE :q_dept
                OR employees.position LIKE :q_pos
                OR users.email LIKE :q_email
                OR employees.employee_number LIKE :q_number
            )';
            $like = '%' . $search . '%';
            $params['q_first'] = $like;
            $params['q_last'] = $like;
            $params['q_dept'] = $like;
            $params['q_pos'] = $like;
            $params['q_email'] = $like;
            $params['q_number'] = $like;
        }

        if ($department !== '') {
            $where[] = 'employees.department = :department';
            $params['department'] = $department;
        }

        if ($role !== '' && in_array($role, [ROLE_HR, ROLE_EMPLOYEE], true)) {
            $where[] = 'users.role = :role';
            $params['role'] = $role;
        }

        $whereSql = 'WHERE ' . implode(' AND ', $where);

        $countSql = "
            SELECT COUNT(*) AS total
            FROM employees
            INNER JOIN users ON employees.user_id = users.id
            {$whereSql}
        ";

        $countStmt = $this->db->prepare($countSql);
        $countStmt->execute($params);
        $total = (int) ($countStmt->fetch()['total'] ?? 0);

        $totalPages = max(1, (int) ceil($total / $perPage));
        if ($page > $totalPages) {
            $page = $totalPages;
        }

        $offset = ($page - 1) * $perPage;

        $listSql = "
            SELECT
                employees.id,
                employees.employee_number,
                employees.first_name,
                employees.middle_name,
                employees.last_name,
                employees.department,
                employees.position,
                employees.employment_status,
                employees.date_hired,
                employees.profile_photo,
                employees.profile_completed_at,
                employees.registration_method,
                employees.updated_at,
                users.email,
                users.role,
                users.is_active
            FROM employees
            INNER JOIN users ON employees.user_id = users.id
            {$whereSql}
            ORDER BY employees.last_name ASC, employees.first_name ASC, employees.id ASC
            LIMIT {$perPage} OFFSET {$offset}
        ";

        $listStmt = $this->db->prepare($listSql);
        $listStmt->execute($params);
        $items = $listStmt->fetchAll() ?: [];

        $from = $total === 0 ? 0 : $offset + 1;
        $to = $total === 0 ? 0 : min($offset + count($items), $total);

        return [
            'items'       => $items,
            'total'       => $total,
            'page'        => $page,
            'per_page'    => $perPage,
            'total_pages' => $totalPages,
            'from'        => $from,
            'to'          => $to,
        ];
    }

    /**
     * Pending email-only registrations (incomplete profiles).
     *
     * @return array{
     *   items: list<array<string, mixed>>,
     *   total: int,
     *   page: int,
     *   per_page: int,
     *   total_pages: int,
     *   from: int,
     *   to: int
     * }
     */
    public function paginatePending(?string $search = null, int $page = 1, int $perPage = 15): array
    {
        $perPage = max(5, min(50, $perPage));
        $page = max(1, $page);
        $search = $search !== null ? trim($search) : '';

        $where = [
            'employees.profile_completed_at IS NULL',
            'employees.registration_method = :method',
        ];
        $params = ['method' => REGISTRATION_METHOD_SELF];

        if ($search !== '') {
            $where[] = '(
                users.email LIKE :q_email
                OR employees.employee_number LIKE :q_number
            )';
            $like = '%' . $search . '%';
            $params['q_email'] = $like;
            $params['q_number'] = $like;
        }

        $whereSql = 'WHERE ' . implode(' AND ', $where);

        $countStmt = $this->db->prepare("
            SELECT COUNT(*) AS total
            FROM employees
            INNER JOIN users ON employees.user_id = users.id
            {$whereSql}
        ");
        $countStmt->execute($params);
        $total = (int) ($countStmt->fetch()['total'] ?? 0);

        $totalPages = max(1, (int) ceil($total / $perPage));
        if ($page > $totalPages) {
            $page = $totalPages;
        }
        $offset = ($page - 1) * $perPage;

        $listStmt = $this->db->prepare("
            SELECT
                employees.id,
                employees.user_id,
                employees.employee_number,
                employees.first_name,
                employees.last_name,
                employees.created_at,
                employees.registration_method,
                employees.profile_completed_at,
                employees.invite_token_expires_at,
                employees.invitation_status,
                employees.invitation_sent_at,
                employees.invitation_activated_at,
                employees.invitation_last_error,
                users.email,
                users.is_active,
                users.last_login_at
            FROM employees
            INNER JOIN users ON employees.user_id = users.id
            {$whereSql}
            ORDER BY employees.created_at DESC, employees.id DESC
            LIMIT {$perPage} OFFSET {$offset}
        ");
        $listStmt->execute($params);
        $items = $listStmt->fetchAll() ?: [];

        $from = $total === 0 ? 0 : $offset + 1;
        $to = $total === 0 ? 0 : min($offset + count($items), $total);

        return [
            'items'       => $items,
            'total'       => $total,
            'page'        => $page,
            'per_page'    => $perPage,
            'total_pages' => $totalPages,
            'from'        => $from,
            'to'          => $to,
        ];
    }

    public function countPendingRegistrations(): int
    {
        try {
            $stmt = $this->db->prepare("
                SELECT COUNT(*) AS total
                FROM employees
                WHERE profile_completed_at IS NULL
                  AND registration_method = :method
            ");
            $stmt->execute(['method' => REGISTRATION_METHOD_SELF]);
            return (int) ($stmt->fetch()['total'] ?? 0);
        } catch (Exception) {
            return 0;
        }
    }

    /**
     * Compact fingerprint for realtime polling (HR Employee Management).
     *
     * @return array{
     *   version: string,
     *   pending_count: int,
     *   employee_count: int,
     *   latest_employee_id: int,
     *   latest_completed_at: string|null
     * }
     */
    public function getRealtimeSnapshot(): array
    {
        $pending = $this->countPendingRegistrations();
        $employees = $this->countEmployees();
        $latestId = 0;
        $latestCompleted = null;
        $maxUpdated = null;

        try {
            $stmt = $this->db->query("
                SELECT
                    MAX(id) AS max_id,
                    MAX(updated_at) AS max_updated,
                    MAX(profile_completed_at) AS max_completed
                FROM employees
            ");
            $row = $stmt->fetch() ?: [];
            $latestId = (int) ($row['max_id'] ?? 0);
            $maxUpdated = $row['max_updated'] ?? null;
            $latestCompleted = $row['max_completed'] ?? null;
        } catch (Exception) {
            // keep defaults
        }

        $version = hash(
            'sha256',
            implode('|', [
                $pending,
                $employees,
                $latestId,
                (string) $maxUpdated,
                (string) $latestCompleted,
            ])
        );

        return [
            'version'              => $version,
            'pending_count'        => $pending,
            'employee_count'       => $employees,
            'latest_employee_id'   => $latestId,
            'latest_completed_at'  => $latestCompleted !== null ? (string) $latestCompleted : null,
        ];
    }

    public function countCompletedEmployees(): int
    {
        try {
            $stmt = $this->db->query("
                SELECT COUNT(*) AS total
                FROM employees
                WHERE profile_completed_at IS NOT NULL
            ");
            return (int) ($stmt->fetch()['total'] ?? 0);
        } catch (Exception) {
            return $this->countEmployees();
        }
    }

    /**
     * HRMO employees eligible to be promoted to administrator.
     * Excludes anyone already holding the HR administrator role.
     *
     * @return list<array{
     *   id: int,
     *   user_id: int,
     *   employee_number: string,
     *   first_name: string,
     *   middle_name: string|null,
     *   last_name: string,
     *   email: string,
     *   full_name: string
     * }>
     */
    public function getHrmoAdminCandidates(): array
    {
        try {
            $stmt = $this->db->prepare("
                SELECT
                    employees.id,
                    employees.user_id,
                    employees.employee_number,
                    employees.first_name,
                    employees.middle_name,
                    employees.last_name,
                    users.email
                FROM employees
                INNER JOIN users ON users.id = employees.user_id
                WHERE employees.department = :department
                  AND users.role = :role
                  AND employees.profile_completed_at IS NOT NULL
                ORDER BY employees.last_name ASC, employees.first_name ASC, employees.id ASC
            ");
            $stmt->execute([
                'department' => 'HRMO',
                'role'       => ROLE_EMPLOYEE,
            ]);

            $rows = $stmt->fetchAll() ?: [];
            $out = [];
            foreach ($rows as $row) {
                $fullName = trim(
                    (string) ($row['first_name'] ?? '') . ' ' . (string) ($row['last_name'] ?? '')
                );
                $out[] = [
                    'id'              => (int) $row['id'],
                    'user_id'         => (int) $row['user_id'],
                    'employee_number' => (string) ($row['employee_number'] ?? ''),
                    'first_name'      => (string) ($row['first_name'] ?? ''),
                    'middle_name'     => $row['middle_name'] ?? null,
                    'last_name'       => (string) ($row['last_name'] ?? ''),
                    'email'           => (string) ($row['email'] ?? ''),
                    'full_name'       => $fullName !== '' ? $fullName : 'Unnamed employee',
                ];
            }

            return $out;
        } catch (Exception) {
            return [];
        }
    }

    /**
     * Find an HRMO employee still on the employee role (eligible for promotion).
     *
     * @return array<string, mixed>|null
     */
    public function findEligibleHrmoEmployee(int $employeeId): ?array
    {
        if ($employeeId <= 0) {
            return null;
        }

        try {
            $stmt = $this->db->prepare("
                SELECT
                    employees.id,
                    employees.user_id,
                    employees.employee_number,
                    employees.first_name,
                    employees.middle_name,
                    employees.last_name,
                    employees.department,
                    users.email,
                    users.role,
                    users.is_active
                FROM employees
                INNER JOIN users ON users.id = employees.user_id
                WHERE employees.id = :id
                  AND employees.department = :department
                  AND users.role = :role
                LIMIT 1
            ");
            $stmt->execute([
                'id'         => $employeeId,
                'department' => 'HRMO',
                'role'       => ROLE_EMPLOYEE,
            ]);
            $row = $stmt->fetch();

            return $row ?: null;
        } catch (Exception) {
            return null;
        }
    }

    /**
     * Employee profile linked to a user account (portal identity).
     *
     * @return array<string, mixed>|null
     */
    public function findByUserId(int $userId): ?array
    {
        if ($userId <= 0) {
            return null;
        }

        try {
            $stmt = $this->db->prepare('
                SELECT
                    employees.*,
                    users.email,
                    users.role,
                    users.is_active
                FROM employees
                INNER JOIN users ON users.id = employees.user_id
                WHERE employees.user_id = :user_id
                LIMIT 1
            ');
            $stmt->execute(['user_id' => $userId]);
            $row = $stmt->fetch();

            return $row ?: null;
        } catch (Exception) {
            // Older DBs may lack optional columns — fall back to core fields.
            $stmt = $this->db->prepare('
                SELECT
                    employees.id,
                    employees.user_id,
                    employees.employee_number,
                    employees.first_name,
                    employees.middle_name,
                    employees.last_name,
                    employees.department,
                    employees.position,
                    employees.date_hired,
                    employees.profile_photo,
                    employees.created_at,
                    employees.updated_at,
                    users.email,
                    users.role,
                    users.is_active
                FROM employees
                INNER JOIN users ON users.id = employees.user_id
                WHERE employees.user_id = :user_id
                LIMIT 1
            ');
            $stmt->execute(['user_id' => $userId]);
            $row = $stmt->fetch();

            return $row ?: null;
        }
    }

    /**
     * Employee self-service update (contact + address only).
     */
    public function updateSelfContact(int $employeeId, ?string $contactNumber, ?string $address): bool
    {
        if ($employeeId <= 0) {
            return false;
        }

        $contactNumber = $contactNumber !== null ? trim($contactNumber) : null;
        $address = $address !== null ? trim($address) : null;
        if ($contactNumber === '') {
            $contactNumber = null;
        }
        if ($address === '') {
            $address = null;
        }

        try {
            $stmt = $this->db->prepare('
                UPDATE employees
                SET
                    contact_number = :contact_number,
                    address = :address,
                    updated_at = NOW()
                WHERE id = :id
            ');
            $stmt->execute([
                'contact_number' => $contactNumber,
                'address'        => $address,
                'id'             => $employeeId,
            ]);

            return true;
        } catch (Exception) {
            return false;
        }
    }

    /**
     * Store relative path to profile photo for an employee.
     */
    public function updateProfilePhoto(int $employeeId, ?string $relativePath): bool
    {
        if ($employeeId <= 0) {
            return false;
        }

        $relativePath = $relativePath !== null ? trim($relativePath) : null;
        if ($relativePath === '') {
            $relativePath = null;
        }

        try {
            $stmt = $this->db->prepare('
                UPDATE employees
                SET profile_photo = :profile_photo,
                    updated_at = NOW()
                WHERE id = :id
            ');
            $stmt->execute([
                'profile_photo' => $relativePath,
                'id'            => $employeeId,
            ]);

            return true;
        } catch (Exception) {
            return false;
        }
    }

    /**
     * Display name helper for portal UI.
     *
     * @param array<string, mixed> $employee
     */
    public static function fullName(array $employee): string
    {
        $parts = array_filter([
            trim((string) ($employee['first_name'] ?? '')),
            trim((string) ($employee['middle_name'] ?? '')),
            trim((string) ($employee['last_name'] ?? '')),
        ], static fn ($p) => $p !== '');

        $name = implode(' ', $parts);

        return $name !== '' ? $name : 'Employee';
    }
}