<?php

declare(strict_types=1);

require_once __DIR__ . '/BaseModel.php';

/**
 * User model — role-based authentication and HR administrator accounts.
 */
class User extends BaseModel
{
    private const USER_SELECT = 'id, email, google_id, name, password_hash, auth_provider, role, is_active,
        email_verified_at, password_changed_at, first_login_completed_at, last_login_at, created_at, updated_at';

    /**
     * Find a user by email address.
     *
     * @return array<string, mixed>|null
     */
    public function findByEmail(string $email): ?array
    {
        $email = strtolower(trim($email));
        if ($email === '') {
            return null;
        }

        // Match case-insensitively; store/compare trimmed lowercase emails everywhere.
        $stmt = $this->db->prepare(
            'SELECT ' . self::USER_SELECT . '
             FROM users
             WHERE LOWER(TRIM(email)) = :email
             LIMIT 1'
        );

        $stmt->execute(['email' => $email]);
        $user = $stmt->fetch();

        return $user ?: null;
    }

    /**
     * Find a user by primary key.
     *
     * @return array<string, mixed>|null
     */
    public function findById(int $id): ?array
    {
        if ($id <= 0) {
            return null;
        }

        $stmt = $this->db->prepare(
            'SELECT ' . self::USER_SELECT . '
             FROM users
             WHERE id = :id
             LIMIT 1'
        );

        $stmt->execute(['id' => $id]);
        $user = $stmt->fetch();

        return $user ?: null;
    }

    /**
     * Create a new user with a hashed password.
     * New accounts start with password_changed_at = NULL (force change on first password login).
     */
    public function create(string $email, string $password, string $role, ?string $name = null, bool $isActive = true): int
    {
        if (!in_array($role, [ROLE_HR, ROLE_EMPLOYEE], true)) {
            throw new InvalidArgumentException("Invalid role: {$role}");
        }

        $email = strtolower(trim($email));

        $stmt = $this->db->prepare(
            'INSERT INTO users (email, name, password_hash, role, is_active, password_changed_at)
             VALUES (:email, :name, :password_hash, :role, :is_active, NULL)'
        );

        $stmt->execute([
            'email'         => $email,
            'name'          => ($name !== null && trim($name) !== '') ? trim($name) : null,
            'password_hash' => hashPassword($password),
            'role'          => $role,
            'is_active'     => $isActive ? 1 : 0,
        ]);

        return (int) $this->db->lastInsertId();
    }

    /**
     * Update the last login timestamp and optional provider metadata.
     */
    public function updateLastLogin(int $userId, ?string $authProvider = null): void
    {
        if ($userId <= 0) {
            return;
        }

        if ($authProvider !== null && $authProvider !== '') {
            $stmt = $this->db->prepare('
                UPDATE users
                SET last_login_at = NOW(),
                    auth_provider = :auth_provider,
                    updated_at = NOW()
                WHERE id = :id
            ');
            $stmt->execute([
                'auth_provider' => $authProvider,
                'id'            => $userId,
            ]);
            return;
        }

        $stmt = $this->db->prepare(
            'UPDATE users SET last_login_at = NOW() WHERE id = :id'
        );
        $stmt->execute(['id' => $userId]);
    }

    /**
     * Link Google subject ID and mark email verified after OAuth.
     */
    public function linkGoogleAccount(int $userId, string $googleId, ?string $displayName = null): void
    {
        if ($userId <= 0 || trim($googleId) === '') {
            return;
        }

        $stmt = $this->db->prepare('
            UPDATE users
            SET google_id = :google_id,
                email_verified_at = COALESCE(email_verified_at, NOW()),
                name = COALESCE(NULLIF(name, ""), :name),
                auth_provider = :auth_provider,
                last_login_at = NOW(),
                updated_at = NOW()
            WHERE id = :id
        ');
        $stmt->execute([
            'google_id'     => trim($googleId),
            'name'          => $displayName !== null && trim($displayName) !== '' ? trim($displayName) : null,
            'auth_provider' => AUTH_PROVIDER_GOOGLE,
            'id'            => $userId,
        ]);
    }

    /**
     * Whether the account still needs first-time setup (password change page).
     * Based on first_login_completed_at — not merely “using the default password”.
     *
     * @param array<string, mixed> $user
     */
    public static function needsFirstLoginSetup(array $user): bool
    {
        // Prefer the durable first-login flag when present on the row.
        if (array_key_exists('first_login_completed_at', $user)) {
            return empty($user['first_login_completed_at']);
        }

        // Legacy fallback before migration.
        return empty($user['password_changed_at']);
    }

    /**
     * @deprecated Use needsFirstLoginSetup()
     * @param array<string, mixed> $user
     */
    public static function needsPasswordChange(array $user): bool
    {
        return self::needsFirstLoginSetup($user);
    }

    /**
     * Mark that the user has set a real password.
     */
    public function markPasswordChanged(int $userId): void
    {
        if ($userId <= 0) {
            return;
        }

        try {
            $stmt = $this->db->prepare('
                UPDATE users
                SET password_changed_at = NOW(),
                    first_login_completed_at = COALESCE(first_login_completed_at, NOW()),
                    updated_at = NOW()
                WHERE id = :id
            ');
            $stmt->execute(['id' => $userId]);
        } catch (Throwable) {
            $stmt = $this->db->prepare('
                UPDATE users
                SET password_changed_at = NOW(),
                    updated_at = NOW()
                WHERE id = :id
            ');
            $stmt->execute(['id' => $userId]);
        }
    }

    /**
     * Permanently mark first-time login/setup as completed.
     */
    public function markFirstLoginCompleted(int $userId): void
    {
        if ($userId <= 0) {
            return;
        }

        try {
            $stmt = $this->db->prepare('
                UPDATE users
                SET first_login_completed_at = COALESCE(first_login_completed_at, NOW()),
                    password_changed_at = COALESCE(password_changed_at, NOW()),
                    updated_at = NOW()
                WHERE id = :id
            ');
            $stmt->execute(['id' => $userId]);
        } catch (Throwable) {
            // Column missing before migration — fall back to password_changed_at only.
            $this->markPasswordChanged($userId);
        }
    }

    public function hasCompletedFirstLogin(int $userId): bool
    {
        if ($userId <= 0) {
            return false;
        }

        $user = $this->findById($userId);

        return $user !== null && !self::needsFirstLoginSetup($user);
    }


    /**
     * Check if an email already exists (optionally excluding a user id).
     */
    public function emailExists(string $email, ?int $exceptId = null): bool
    {
        $email = strtolower(trim($email));
        if ($email === '') {
            return false;
        }

        if ($exceptId !== null && $exceptId > 0) {
            $stmt = $this->db->prepare('
                SELECT id
                FROM users
                WHERE email = :email
                  AND id <> :id
                LIMIT 1
            ');
            $stmt->execute([
                'email' => $email,
                'id'    => $exceptId,
            ]);
        } else {
            $stmt = $this->db->prepare('
                SELECT id
                FROM users
                WHERE email = :email
                LIMIT 1
            ');
            $stmt->execute(['email' => $email]);
        }

        return (bool) $stmt->fetch();
    }

    /**
     * Check whether a role value is valid.
     */
    public static function isValidRole(string $role): bool
    {
        return in_array($role, [ROLE_HR, ROLE_EMPLOYEE], true);
    }

    public function updateEmail(int $id, string $email): void
    {
        $stmt = $this->db->prepare('
            UPDATE users
            SET email = :email
            WHERE id = :id
        ');

        $stmt->execute([
            'id'    => $id,
            'email' => strtolower(trim($email)),
        ]);
    }

    /**
     * Replace a user password hash and stamp first-login / password-changed markers.
     * Returns true only when the new password verifies against the stored hash.
     */
    public function updatePassword(int $id, string $newPassword): bool
    {
        if ($id <= 0 || $newPassword === '') {
            return false;
        }

        $hash = hashPassword($newPassword);

        try {
            $stmt = $this->db->prepare('
                UPDATE users
                SET password_hash = :password_hash,
                    password_changed_at = NOW(),
                    first_login_completed_at = COALESCE(first_login_completed_at, NOW()),
                    updated_at = NOW()
                WHERE id = :id
            ');
            $stmt->execute([
                'password_hash' => $hash,
                'id'            => $id,
            ]);
        } catch (Throwable) {
            // Pre-migration schemas without first_login_completed_at.
            $stmt = $this->db->prepare('
                UPDATE users
                SET password_hash = :password_hash,
                    password_changed_at = NOW(),
                    updated_at = NOW()
                WHERE id = :id
            ');
            $stmt->execute([
                'password_hash' => $hash,
                'id'            => $id,
            ]);
        }

        // Never report success unless the row holds a hash that verifies the plain password.
        $user = $this->findById($id);
        if ($user === null) {
            return false;
        }

        return verifyPassword($newPassword, (string) ($user['password_hash'] ?? ''));
    }

    /**
     * Set a temporary password (admin/employee provisioning).
     * Forces first-time setup on next login (password + first_login flags cleared).
     */
    public function setTemporaryPassword(int $id, string $newPassword): bool
    {
        if ($id <= 0 || $newPassword === '') {
            return false;
        }

        $hash = hashPassword($newPassword);

        try {
            $stmt = $this->db->prepare('
                UPDATE users
                SET password_hash = :password_hash,
                    password_changed_at = NULL,
                    first_login_completed_at = NULL,
                    updated_at = NOW()
                WHERE id = :id
            ');
            $stmt->execute([
                'password_hash' => $hash,
                'id'            => $id,
            ]);
        } catch (Throwable) {
            $stmt = $this->db->prepare('
                UPDATE users
                SET password_hash = :password_hash,
                    password_changed_at = NULL,
                    updated_at = NOW()
                WHERE id = :id
            ');
            $stmt->execute([
                'password_hash' => $hash,
                'id'            => $id,
            ]);
        }

        $user = $this->findById($id);
        if ($user === null) {
            return false;
        }

        return verifyPassword($newPassword, (string) ($user['password_hash'] ?? ''));
    }

    /**
     * Paginated list of HR administrator accounts.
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
    public function paginateAdministrators(?string $search = null, int $page = 1, int $perPage = 10): array
    {
        $perPage = max(5, min(50, $perPage));
        $page = max(1, $page);
        $search = $search !== null ? trim($search) : '';

        $where = ["u.role = :role"];
        $params = ['role' => ROLE_HR];

        if ($search !== '') {
            $where[] = '(
                u.email LIKE :q_email
                OR u.name LIKE :q_name
            )';
            $like = '%' . $search . '%';
            $params['q_email'] = $like;
            $params['q_name'] = $like;
        }

        $whereSql = 'WHERE ' . implode(' AND ', $where);
        $primaryEmail = primaryAdminEmail();

        $countStmt = $this->db->prepare("
            SELECT COUNT(*) AS total
            FROM users u
            {$whereSql}
        ");
        $countStmt->execute($params);
        $total = (int) ($countStmt->fetch()['total'] ?? 0);

        $totalPages = max(1, (int) ceil($total / $perPage));
        if ($page > $totalPages) {
            $page = $totalPages;
        }
        $offset = ($page - 1) * $perPage;

        // Primary Administrator first, then newest accounts.
        $listStmt = $this->db->prepare("
            SELECT
                u.id,
                u.email,
                u.name,
                u.role,
                u.is_active,
                u.last_login_at,
                u.created_at,
                e.position AS position
            FROM users u
            LEFT JOIN employees e ON e.user_id = u.id
            {$whereSql}
            ORDER BY
                CASE WHEN LOWER(u.email) = :primary_email THEN 0 ELSE 1 END ASC,
                u.created_at DESC,
                u.id DESC
            LIMIT {$perPage} OFFSET {$offset}
        ");
        $listStmt->execute(array_merge($params, ['primary_email' => $primaryEmail]));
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
     * Update HR administrator profile fields.
     * Refuses changes to the Primary Administrator account.
     */
    public function updateAdministrator(int $id, string $email, ?string $name, bool $isActive, ?string $newPassword = null): bool
    {
        if ($id <= 0) {
            return false;
        }

        $existing = $this->findById($id);
        if ($existing === null || ($existing['role'] ?? '') !== ROLE_HR) {
            return false;
        }
        if (isPrimaryAdministratorEmail((string) ($existing['email'] ?? ''))) {
            return false;
        }

        $email = strtolower(trim($email));
        if (isPrimaryAdministratorEmail($email)) {
            return false;
        }

        $name = $name !== null ? trim($name) : null;
        if ($name === '') {
            $name = null;
        }

        if ($newPassword !== null && $newPassword !== '') {
            $stmt = $this->db->prepare('
                UPDATE users
                SET email = :email,
                    name = :name,
                    is_active = :is_active,
                    password_hash = :password_hash,
                    password_changed_at = NULL,
                    first_login_completed_at = NULL,
                    updated_at = NOW()
                WHERE id = :id
                  AND role = :role
            ');
            $stmt->execute([
                'email'         => $email,
                'name'          => $name,
                'is_active'     => $isActive ? 1 : 0,
                'password_hash' => hashPassword($newPassword),
                'id'            => $id,
                'role'          => ROLE_HR,
            ]);
        } else {
            $stmt = $this->db->prepare('
                UPDATE users
                SET email = :email,
                    name = :name,
                    is_active = :is_active,
                    updated_at = NOW()
                WHERE id = :id
                  AND role = :role
            ');
            $stmt->execute([
                'email'     => $email,
                'name'      => $name,
                'is_active' => $isActive ? 1 : 0,
                'id'        => $id,
                'role'      => ROLE_HR,
            ]);
        }

        return $stmt->rowCount() >= 0;
    }

    /**
     * Promote an existing employee user account to HR administrator.
     * Keeps the same users.id so the employees.user_id link is preserved.
     */
    public function promoteToAdministrator(
        int $userId,
        string $displayName,
        bool $isActive = true,
        ?string $newPassword = null
    ): bool {
        if ($userId <= 0) {
            return false;
        }

        $displayName = trim($displayName);
        if ($displayName === '') {
            $displayName = null;
        }

        if ($newPassword !== null && $newPassword !== '') {
            $stmt = $this->db->prepare('
                UPDATE users
                SET role = :hr_role,
                    name = :name,
                    is_active = :is_active,
                    password_hash = :password_hash,
                    password_changed_at = NULL,
                    first_login_completed_at = NULL,
                    updated_at = NOW()
                WHERE id = :id
                  AND role = :employee_role
            ');
            $stmt->execute([
                'hr_role'       => ROLE_HR,
                'name'          => $displayName,
                'is_active'     => $isActive ? 1 : 0,
                'password_hash' => hashPassword($newPassword),
                'id'            => $userId,
                'employee_role' => ROLE_EMPLOYEE,
            ]);
        } else {
            $stmt = $this->db->prepare('
                UPDATE users
                SET role = :hr_role,
                    name = :name,
                    is_active = :is_active,
                    updated_at = NOW()
                WHERE id = :id
                  AND role = :employee_role
            ');
            $stmt->execute([
                'hr_role'       => ROLE_HR,
                'name'          => $displayName,
                'is_active'     => $isActive ? 1 : 0,
                'id'            => $userId,
                'employee_role' => ROLE_EMPLOYEE,
            ]);
        }

        return $stmt->rowCount() > 0;
    }

    /**
     * Remove HR access while retaining the linked employee user account.
     */
    public function demoteAdministrator(int $id): bool
    {
        if ($id <= 0) {
            return false;
        }

        $existing = $this->findById($id);
        if ($existing === null || ($existing['role'] ?? '') !== ROLE_HR) {
            return false;
        }
        if (isPrimaryAdministratorEmail((string) ($existing['email'] ?? ''))) {
            return false;
        }

        $stmt = $this->db->prepare('
            UPDATE users
            SET role = :employee_role,
                updated_at = NOW()
            WHERE id = :id
              AND role = :hr_role
        ');
        $stmt->execute([
            'employee_role' => ROLE_EMPLOYEE,
            'id'            => $id,
            'hr_role'       => ROLE_HR,
        ]);

        return $stmt->rowCount() > 0;
    }

    /**
     * Permanently delete an HR administrator account (no linked employee).
     */
    public function deleteAdministrator(int $id): bool
    {
        if ($id <= 0) {
            return false;
        }

        $existing = $this->findById($id);
        if ($existing === null || ($existing['role'] ?? '') !== ROLE_HR) {
            return false;
        }
        if (isPrimaryAdministratorEmail((string) ($existing['email'] ?? ''))) {
            return false;
        }

        $stmt = $this->db->prepare('
            DELETE FROM users
            WHERE id = :id
              AND role = :role
        ');
        $stmt->execute([
            'id'   => $id,
            'role' => ROLE_HR,
        ]);

        return $stmt->rowCount() > 0;
    }

    /**
     * Count active HR administrators.
     */
    public function countAdministrators(): int
    {
        $stmt = $this->db->prepare('
            SELECT COUNT(*) AS total
            FROM users
            WHERE role = :role
        ');
        $stmt->execute(['role' => ROLE_HR]);

        return (int) ($stmt->fetch()['total'] ?? 0);
    }

    /**
     * Active users with a given role (for fan-out notifications).
     * No LIMIT — every matching account is returned so multi-recipient
     * notifications stay correct as users are added or deactivated.
     *
     * @return list<array{id: int, email: string, role: string, name: ?string, is_active: int}>
     */
    public function getActiveUsersByRole(string $role): array
    {
        if (!self::isValidRole($role)) {
            return [];
        }

        try {
            $stmt = $this->db->prepare('
                SELECT id, email, role, name, is_active
                FROM users
                WHERE role = :role
                  AND COALESCE(is_active, 0) = 1
                ORDER BY id ASC
            ');
            $stmt->execute(['role' => $role]);

            $rows = $stmt->fetchAll() ?: [];
            $out = [];
            foreach ($rows as $row) {
                $uid = (int) ($row['id'] ?? 0);
                if ($uid <= 0) {
                    continue;
                }
                if ((string) ($row['role'] ?? '') !== $role) {
                    continue;
                }
                if ((int) ($row['is_active'] ?? 0) !== 1) {
                    continue;
                }
                $out[] = [
                    'id'        => $uid,
                    'email'     => (string) ($row['email'] ?? ''),
                    'role'      => (string) $row['role'],
                    'name'      => isset($row['name']) ? (string) $row['name'] : null,
                    'is_active' => 1,
                ];
            }

            return $out;
        } catch (Exception) {
            return [];
        }
    }

    /**
     * Every active HR Administrator account.
     *
     * Used for admin fan-out notifications (registration completed, new requests).
     * Automatically includes admins created later via Administrator Management and
     * excludes deactivated or demoted accounts — no code changes required.
     *
     * @return list<array{id: int, email: string, role: string, name: ?string, is_active: int}>
     */
    public function getActiveAdministrators(): array
    {
        return $this->getActiveUsersByRole(ROLE_HR);
    }

    /**
     * Active staff recipients for employee-facing notifications.
     * Includes role=employee plus dual-role administrators with linked employee profiles.
     *
     * @return list<array{id: int, email: string, role: string, name: ?string, is_active: int}>
     */
    public function getActiveEmployeeNotificationRecipients(): array
    {
        try {
            $stmt = $this->db->query("
                SELECT DISTINCT
                    u.id,
                    u.email,
                    u.role,
                    u.name,
                    u.is_active
                FROM users u
                LEFT JOIN employees e ON e.user_id = u.id
                WHERE COALESCE(u.is_active, 0) = 1
                  AND (
                        u.role = " . $this->db->quote(ROLE_EMPLOYEE) . "
                     OR (
                            u.role = " . $this->db->quote(ROLE_HR) . "
                        AND e.id IS NOT NULL
                     )
                  )
                ORDER BY u.id ASC
            ");

            $rows = $stmt->fetchAll() ?: [];
            $out = [];
            foreach ($rows as $row) {
                $uid = (int) ($row['id'] ?? 0);
                if ($uid <= 0) {
                    continue;
                }
                // Dual-role HR must still have a complete employee profile for inbox delivery.
                if ((string) ($row['role'] ?? '') === ROLE_HR
                    && !userHasSwitchableEmployeeProfile($uid)
                ) {
                    continue;
                }
                $out[] = [
                    'id'        => $uid,
                    'email'     => (string) ($row['email'] ?? ''),
                    'role'      => (string) ($row['role'] ?? ROLE_EMPLOYEE),
                    'name'      => isset($row['name']) ? (string) $row['name'] : null,
                    'is_active' => 1,
                ];
            }

            return $out;
        } catch (Exception) {
            return $this->getActiveUsersByRole(ROLE_EMPLOYEE);
        }
    }

    /**
     * Human display label for an admin user row.
     *
     * @param array<string, mixed> $user
     */
    public static function displayName(array $user): string
    {
        $name = trim((string) ($user['name'] ?? ''));
        if ($name !== '') {
            return $name;
        }

        $email = trim((string) ($user['email'] ?? ''));
        if ($email !== '') {
            $local = strstr($email, '@', true);

            return $local !== false ? $local : $email;
        }

        return 'Administrator';
    }
}
