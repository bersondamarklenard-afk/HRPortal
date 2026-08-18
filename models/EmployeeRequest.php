<?php

declare(strict_types=1);

/**
 * Employee document and leave requests (HR review workflow).
 */
class EmployeeRequest extends BaseModel
{
    private const ALLOWED_TYPES = [
        REQUEST_TYPE_COE,
        REQUEST_TYPE_SERVICE_RECORD,
        REQUEST_TYPE_LEAVE,
    ];

    private const ALLOWED_STATUSES = [
        REQUEST_STATUS_PENDING,
        REQUEST_STATUS_APPROVED,
        REQUEST_STATUS_DECLINED,
    ];

    /**
     * Human-readable label for a request type slug.
     */
    public static function typeLabel(string $type): string
    {
        return REQUEST_TYPES[$type] ?? ucwords(str_replace('_', ' ', $type));
    }

    /**
     * Human-readable label for a status slug.
     */
    public static function statusLabel(string $status): string
    {
        return REQUEST_STATUSES[$status] ?? ucfirst($status);
    }

    /**
     * Human-readable leave type label.
     */
    public static function leaveTypeLabel(?string $leaveType): string
    {
        if ($leaveType === null || $leaveType === '') {
            return '—';
        }

        return LEAVE_TYPES[$leaveType] ?? ucwords(str_replace('_', ' ', $leaveType));
    }

    /**
     * Build a unique professional transaction number: REQ-YYYYMMDD-XXXXX.
     * Generated once on create and never changed thereafter.
     */
    public function generateTransactionNumber(?string $forDate = null): string
    {
        $datePart = $forDate !== null && $forDate !== ''
            ? date('Ymd', strtotime($forDate))
            : date('Ymd');

        if ($datePart === false || $datePart === '') {
            $datePart = date('Ymd');
        }

        // Ambiguous characters (0/O, 1/I) excluded for clarity when reading aloud.
        $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
        $check = $this->db->prepare('
            SELECT 1
            FROM employee_requests
            WHERE transaction_number = :tn
            LIMIT 1
        ');

        for ($attempt = 0; $attempt < 40; $attempt++) {
            $suffix = '';
            for ($i = 0; $i < 5; $i++) {
                $suffix .= $alphabet[random_int(0, strlen($alphabet) - 1)];
            }

            $candidate = 'REQ-' . $datePart . '-' . $suffix;
            $check->execute(['tn' => $candidate]);
            if (!$check->fetchColumn()) {
                return $candidate;
            }
        }

        return 'REQ-' . $datePart . '-' . strtoupper(bin2hex(random_bytes(3)));
    }

    /**
     * Whether a newly submitted request should appear in the HR processing queue.
     * All employee-portal submissions use Employee workspace and are HR-actionable.
     */
    public static function shouldShowInHrQueue(string $submitterRole, int $ownerUserId, int $submitterUserId): bool
    {
        unset($submitterRole, $ownerUserId, $submitterUserId);

        return true;
    }

    /**
     * Efficient pending-request count for HR dashboards (employee requesters only).
     */
    public function countPending(): int
    {
        try {
            $stmt = $this->db->prepare('
                SELECT COUNT(*) AS total
                FROM employee_requests
                WHERE employee_requests.status = :status
                  AND employee_requests.hr_queue_visible = 1
            ');
            $stmt->execute([
                'status' => REQUEST_STATUS_PENDING,
            ]);
            $row = $stmt->fetch();

            return (int) ($row['total'] ?? 0);
        } catch (Exception) {
            return 0;
        }
    }

    /**
     * Compact fingerprint for realtime polling.
     *
     * @return array{
     *   version: string,
     *   total_count: int,
     *   pending_count: int,
     *   latest_id: int,
     *   latest_updated: string|null,
     *   status_sig: string
     * }
     */
    public function getRealtimeSnapshot(?int $employeeId = null): array
    {
        $total = 0;
        $pending = 0;
        $latestId = 0;
        $latestUpdated = null;
        $statusSig = '';

        try {
            if ($employeeId !== null && $employeeId > 0) {
                $stmt = $this->db->prepare("
                    SELECT
                        COUNT(*) AS total,
                        SUM(CASE WHEN status = :pending THEN 1 ELSE 0 END) AS pending_count,
                        MAX(id) AS max_id,
                        MAX(updated_at) AS max_updated,
                        GROUP_CONCAT(
                            CONCAT(id, ':', status, ':', COALESCE(UNIX_TIMESTAMP(updated_at), 0))
                            ORDER BY id SEPARATOR ','
                        ) AS status_sig
                    FROM employee_requests
                    WHERE employee_id = :employee_id
                ");
                $stmt->execute([
                    'pending'     => REQUEST_STATUS_PENDING,
                    'employee_id' => $employeeId,
                ]);
            } else {
                // HR portal: only requests intended for HRMO processing.
                $stmt = $this->db->prepare("
                    SELECT
                        COUNT(*) AS total,
                        SUM(CASE WHEN employee_requests.status = :pending THEN 1 ELSE 0 END) AS pending_count,
                        MAX(employee_requests.id) AS max_id,
                        MAX(employee_requests.updated_at) AS max_updated,
                        CONCAT(
                            COALESCE(MAX(employee_requests.id), 0), ':',
                            COALESCE(UNIX_TIMESTAMP(MAX(employee_requests.updated_at)), 0), ':',
                            COUNT(*), ':',
                            SUM(CASE WHEN employee_requests.status = :pending2 THEN 1 ELSE 0 END)
                        ) AS status_sig
                    FROM employee_requests
                    WHERE employee_requests.hr_queue_visible = 1
                ");
                $stmt->execute([
                    'pending'  => REQUEST_STATUS_PENDING,
                    'pending2' => REQUEST_STATUS_PENDING,
                ]);
            }

            $row = $stmt->fetch() ?: [];
            $total = (int) ($row['total'] ?? 0);
            $pending = (int) ($row['pending_count'] ?? 0);
            $latestId = (int) ($row['max_id'] ?? 0);
            $latestUpdated = $row['max_updated'] ?? null;
            $statusSig = (string) ($row['status_sig'] ?? '');
        } catch (Exception) {
            // keep defaults
        }

        $version = hash(
            'sha256',
            implode('|', [
                (string) ($employeeId ?? 0),
                $total,
                $pending,
                $latestId,
                (string) $latestUpdated,
                $statusSig,
            ])
        );

        return [
            'version'        => $version,
            'total_count'    => $total,
            'pending_count'  => $pending,
            'latest_id'      => $latestId,
            'latest_updated' => $latestUpdated !== null ? (string) $latestUpdated : null,
            'status_sig'     => substr(hash('sha256', $statusSig), 0, 16),
        ];
    }

    /**
     * Paginated HR requests list with search, type, status, and sort.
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
        ?string $search = null,
        ?string $type = null,
        ?string $status = null,
        string $sort = 'newest',
        int $page = 1,
        int $perPage = 10
    ): array {
        $perPage = max(5, min(50, $perPage));
        $page = max(1, $page);
        $sort = $sort === 'oldest' ? 'oldest' : 'newest';

        $where = [];
        $params = [];

        // HR list: requests flagged for HRMO processing at submission time.
        $where[] = 'employee_requests.hr_queue_visible = 1';

        $search = $search !== null ? trim($search) : '';
        $type = $type !== null ? trim($type) : '';
        $status = $status !== null ? trim($status) : '';

        if ($search !== '') {
            $where[] = '(
                employees.first_name LIKE :q_first
                OR employees.last_name LIKE :q_last
                OR employees.middle_name LIKE :q_middle
                OR employees.employee_number LIKE :q_number
                OR CONCAT(employees.first_name, " ", employees.last_name) LIKE :q_full
                OR employee_requests.transaction_number LIKE :q_txn
            )';
            $like = '%' . $search . '%';
            $params['q_first'] = $like;
            $params['q_last'] = $like;
            $params['q_middle'] = $like;
            $params['q_number'] = $like;
            $params['q_full'] = $like;
            $params['q_txn'] = $like;
        }

        if ($type !== '' && in_array($type, self::ALLOWED_TYPES, true)) {
            $where[] = 'employee_requests.request_type = :request_type';
            $params['request_type'] = $type;
        }

        if ($status !== '' && in_array($status, self::ALLOWED_STATUSES, true)) {
            $where[] = 'employee_requests.status = :status';
            $params['status'] = $status;
        }

        $whereSql = $where === [] ? '' : ('WHERE ' . implode(' AND ', $where));
        $orderSql = $sort === 'oldest'
            ? 'employee_requests.created_at ASC, employee_requests.id ASC'
            : 'employee_requests.created_at DESC, employee_requests.id DESC';

        try {
            $countSql = "
                SELECT COUNT(*) AS total
                FROM employee_requests
                INNER JOIN employees ON employees.id = employee_requests.employee_id
                {$whereSql}
            ";
            $countStmt = $this->db->prepare($countSql);
            $countStmt->execute($params);
            $total = (int) ($countStmt->fetch()['total'] ?? 0);
        } catch (Exception) {
            return $this->emptyPage($page, $perPage);
        }

        $totalPages = max(1, (int) ceil($total / $perPage));
        if ($page > $totalPages) {
            $page = $totalPages;
        }

        $offset = ($page - 1) * $perPage;

        $listSql = "
            SELECT
                employee_requests.id,
                employee_requests.transaction_number,
                employee_requests.employee_id,
                employee_requests.request_type,
                employee_requests.status,
                employee_requests.reason,
                employee_requests.leave_type,
                employee_requests.leave_start_date,
                employee_requests.leave_end_date,
                employee_requests.leave_days,
                employee_requests.attachment_path,
                employee_requests.attachment_name,
                employee_requests.reviewed_at,
                employee_requests.decline_reason,
                employee_requests.created_at,
                employees.employee_number,
                employees.first_name,
                employees.middle_name,
                employees.last_name,
                employees.department,
                employees.position
            FROM employee_requests
            INNER JOIN employees ON employees.id = employee_requests.employee_id
            {$whereSql}
            ORDER BY {$orderSql}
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
     * Full request payload for detail modal / API.
     *
     * @return array<string, mixed>|null
     */
    public function findById(int $id): ?array
    {
        if ($id <= 0) {
            return null;
        }

        try {
            $stmt = $this->db->prepare('
                SELECT
                    employee_requests.*,
                    employees.user_id AS owner_user_id,
                    employees.employee_number,
                    employees.first_name,
                    employees.middle_name,
                    employees.last_name,
                    employees.department,
                    employees.position
                FROM employee_requests
                INNER JOIN employees ON employees.id = employee_requests.employee_id
                WHERE employee_requests.id = :id
                LIMIT 1
            ');
            $stmt->execute(['id' => $id]);
            $row = $stmt->fetch();

            return $row ?: null;
        } catch (Exception) {
            return null;
        }
    }

    /**
     * Mark first HR/admin view (for "request viewed" notification).
     * Returns true only on the first successful mark.
     */
    public function markFirstViewed(int $id): bool
    {
        if ($id <= 0) {
            return false;
        }

        try {
            $stmt = $this->db->prepare('
                UPDATE employee_requests
                SET first_viewed_at = NOW()
                WHERE id = :id
                  AND first_viewed_at IS NULL
                  AND status = :pending
            ');
            $stmt->execute([
                'id'      => $id,
                'pending' => REQUEST_STATUS_PENDING,
            ]);

            return $stmt->rowCount() > 0;
        } catch (Exception) {
            return false;
        }
    }

    /**
     * Approve or decline a pending request.
     * Returns false if not found, already decided, or a database error occurs.
     */
    public function review(int $id, string $status, int $reviewedBy, ?string $declineReason = null): bool
    {
        return $this->reviewDetailed($id, $status, $reviewedBy, $declineReason)['ok'];
    }

    /**
     * Same as review() with structured result for controllers/logging.
     *
     * @return array{ok: bool, message: string, error?: string, code?: string}
     */
    public function reviewDetailed(
        int $id,
        string $status,
        int $reviewedBy,
        ?string $declineReason = null,
        ?string $reviewAttachmentPath = null,
        ?string $reviewAttachmentName = null
    ): array {
        if ($id <= 0) {
            return [
                'ok'      => false,
                'message' => 'Invalid request identifier.',
                'code'    => 'invalid_id',
            ];
        }

        if (!in_array($status, [REQUEST_STATUS_APPROVED, REQUEST_STATUS_DECLINED], true)) {
            return [
                'ok'      => false,
                'message' => 'Invalid review status.',
                'code'    => 'invalid_status',
            ];
        }

        $declineReason = $declineReason !== null ? trim($declineReason) : null;
        if ($status === REQUEST_STATUS_DECLINED && $declineReason === '') {
            $declineReason = null;
        }
        if ($status === REQUEST_STATUS_APPROVED) {
            $declineReason = null;
        }

        $reviewPath = $reviewAttachmentPath !== null ? trim($reviewAttachmentPath) : '';
        $reviewName = $reviewAttachmentName !== null ? trim($reviewAttachmentName) : '';
        $hasReviewAttachment = $reviewPath !== '';

        // Prefer a valid reviewer FK; never fail the whole review if the user id is missing.
        $reviewerId = null;
        if ($reviewedBy > 0) {
            try {
                $check = $this->db->prepare('SELECT id FROM users WHERE id = ? LIMIT 1');
                $check->execute([$reviewedBy]);
                if ($check->fetch()) {
                    $reviewerId = $reviewedBy;
                }
            } catch (Throwable) {
                $reviewerId = null;
            }
        }

        try {
            if ($hasReviewAttachment) {
                $stmt = $this->db->prepare('
                    UPDATE employee_requests
                    SET
                        status = ?,
                        reviewed_by = ?,
                        reviewed_at = NOW(),
                        decline_reason = ?,
                        review_attachment_path = ?,
                        review_attachment_name = ?,
                        updated_at = NOW()
                    WHERE id = ?
                      AND status = ?
                ');

                $stmt->execute([
                    $status,
                    $reviewerId,
                    $declineReason,
                    $reviewPath,
                    $reviewName !== '' ? $reviewName : null,
                    $id,
                    REQUEST_STATUS_PENDING,
                ]);
            } else {
                $stmt = $this->db->prepare('
                    UPDATE employee_requests
                    SET
                        status = ?,
                        reviewed_by = ?,
                        reviewed_at = NOW(),
                        decline_reason = ?,
                        updated_at = NOW()
                    WHERE id = ?
                      AND status = ?
                ');

                $stmt->execute([
                    $status,
                    $reviewerId,
                    $declineReason,
                    $id,
                    REQUEST_STATUS_PENDING,
                ]);
            }

            // Do not rely only on rowCount() — MariaDB/PDO can return 0 in some drivers.
            $verify = $this->db->prepare('
                SELECT status
                FROM employee_requests
                WHERE id = ?
                LIMIT 1
            ');
            $verify->execute([$id]);
            $row = $verify->fetch();

            if (!$row) {
                return [
                    'ok'      => false,
                    'message' => 'Request not found.',
                    'code'    => 'not_found',
                ];
            }

            $current = (string) ($row['status'] ?? '');
            if ($current === $status) {
                return [
                    'ok'      => true,
                    'message' => 'Request updated.',
                    'code'    => 'ok',
                ];
            }

            if ($current !== REQUEST_STATUS_PENDING) {
                return [
                    'ok'      => false,
                    'message' => 'This request has already been reviewed.',
                    'code'    => 'already_reviewed',
                ];
            }

            $this->logReviewError('Status remained pending after UPDATE.', [
                'id'     => $id,
                'status' => $status,
                'rows'   => $stmt->rowCount(),
            ]);

            return [
                'ok'      => false,
                'message' => 'Unable to update request status. The database did not apply the change.',
                'code'    => 'not_applied',
            ];
        } catch (Throwable $e) {
            $this->logReviewError($e->getMessage(), [
                'id'     => $id,
                'status' => $status,
                'file'   => $e->getFile(),
                'line'   => $e->getLine(),
            ]);

            return [
                'ok'      => false,
                'message' => 'Unable to update request status due to a database error.',
                'code'    => 'db_error',
                'error'   => $e->getMessage(),
            ];
        }
    }

    /**
     * @param array<string, mixed> $context
     */
    private function logReviewError(string $message, array $context = []): void
    {
        try {
            $dir = ROOT_PATH . '/storage/logs';
            if (!is_dir($dir)) {
                @mkdir($dir, 0755, true);
            }
            $line = '[' . date('Y-m-d H:i:s') . '] request_review: ' . $message;
            if ($context !== []) {
                $line .= ' ' . json_encode($context, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            }
            $line .= PHP_EOL;
            @file_put_contents($dir . '/request-review.log', $line, FILE_APPEND | LOCK_EX);
        } catch (Throwable) {
            // ignore logging failures
        }
    }

    /**
     * Count requests for one employee, optionally by status.
     */
    public function countForEmployee(int $employeeId, ?string $status = null): int
    {
        if ($employeeId <= 0) {
            return 0;
        }

        try {
            if ($status !== null && $status !== '' && in_array($status, self::ALLOWED_STATUSES, true)) {
                $stmt = $this->db->prepare('
                    SELECT COUNT(*) AS total
                    FROM employee_requests
                    WHERE employee_id = :employee_id
                      AND status = :status
                ');
                $stmt->execute([
                    'employee_id' => $employeeId,
                    'status'      => $status,
                ]);
            } else {
                $stmt = $this->db->prepare('
                    SELECT COUNT(*) AS total
                    FROM employee_requests
                    WHERE employee_id = :employee_id
                ');
                $stmt->execute(['employee_id' => $employeeId]);
            }

            return (int) ($stmt->fetch()['total'] ?? 0);
        } catch (Exception) {
            return 0;
        }
    }

    /**
     * Recent requests for employee dashboard preview.
     *
     * @return list<array<string, mixed>>
     */
    public function getRecentForEmployee(int $employeeId, int $limit = 4): array
    {
        if ($employeeId <= 0) {
            return [];
        }

        $limit = max(1, min(20, $limit));

        try {
            $stmt = $this->db->prepare("
                SELECT
                    id,
                    transaction_number,
                    request_type,
                    status,
                    reason,
                    decline_reason,
                    created_at,
                    reviewed_at
                FROM employee_requests
                WHERE employee_id = :employee_id
                ORDER BY created_at DESC, id DESC
                LIMIT {$limit}
            ");
            $stmt->execute(['employee_id' => $employeeId]);

            return $stmt->fetchAll() ?: [];
        } catch (Exception) {
            return [];
        }
    }

    /**
     * Paginated list scoped to a single employee.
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
    public function paginateForEmployee(
        int $employeeId,
        ?string $search = null,
        ?string $type = null,
        ?string $status = null,
        string $sort = 'newest',
        int $page = 1,
        int $perPage = 10
    ): array {
        if ($employeeId <= 0) {
            return $this->emptyPage($page, $perPage);
        }

        $perPage = max(5, min(50, $perPage));
        $page = max(1, $page);
        $sort = $sort === 'oldest' ? 'oldest' : 'newest';

        $where = ['employee_requests.employee_id = :employee_id'];
        $params = ['employee_id' => $employeeId];

        $search = $search !== null ? trim($search) : '';
        $type = $type !== null ? trim($type) : '';
        $status = $status !== null ? trim($status) : '';

        if ($search !== '') {
            $where[] = '(
                employee_requests.transaction_number LIKE :q_txn
                OR employee_requests.reason LIKE :q_reason
            )';
            $like = '%' . $search . '%';
            $params['q_txn'] = $like;
            $params['q_reason'] = $like;
        }

        if ($type !== '' && in_array($type, self::ALLOWED_TYPES, true)) {
            $where[] = 'employee_requests.request_type = :request_type';
            $params['request_type'] = $type;
        }

        if ($status !== '' && in_array($status, self::ALLOWED_STATUSES, true)) {
            $where[] = 'employee_requests.status = :status';
            $params['status'] = $status;
        }

        $whereSql = 'WHERE ' . implode(' AND ', $where);
        $orderSql = $sort === 'oldest'
            ? 'employee_requests.created_at ASC, employee_requests.id ASC'
            : 'employee_requests.created_at DESC, employee_requests.id DESC';

        try {
            $countStmt = $this->db->prepare("
                SELECT COUNT(*) AS total
                FROM employee_requests
                {$whereSql}
            ");
            $countStmt->execute($params);
            $total = (int) ($countStmt->fetch()['total'] ?? 0);
        } catch (Exception) {
            return $this->emptyPage($page, $perPage);
        }

        $totalPages = max(1, (int) ceil($total / $perPage));
        if ($page > $totalPages) {
            $page = $totalPages;
        }
        $offset = ($page - 1) * $perPage;

        try {
            $listStmt = $this->db->prepare("
                SELECT
                    employee_requests.id,
                    employee_requests.transaction_number,
                    employee_requests.employee_id,
                    employee_requests.request_type,
                    employee_requests.status,
                    employee_requests.reason,
                    employee_requests.leave_type,
                    employee_requests.leave_start_date,
                    employee_requests.leave_end_date,
                    employee_requests.leave_days,
                    employee_requests.attachment_path,
                    employee_requests.attachment_name,
                    employee_requests.reviewed_at,
                    employee_requests.decline_reason,
                    employee_requests.created_at,
                    employee_requests.updated_at
                FROM employee_requests
                {$whereSql}
                ORDER BY {$orderSql}
                LIMIT {$perPage} OFFSET {$offset}
            ");
            $listStmt->execute($params);
            $items = $listStmt->fetchAll() ?: [];
        } catch (Exception) {
            return $this->emptyPage($page, $perPage);
        }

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
     * Find a request owned by a specific employee.
     *
     * @return array<string, mixed>|null
     */
    public function findForEmployee(int $id, int $employeeId): ?array
    {
        if ($id <= 0 || $employeeId <= 0) {
            return null;
        }

        $row = $this->findById($id);
        if ($row === null) {
            return null;
        }

        if ((int) ($row['employee_id'] ?? 0) !== $employeeId) {
            return null;
        }

        return $row;
    }

    /**
     * Create a new employee request (foundation for employee self-service).
     * Only accounts with the employee role may own a request.
     *
     * @param array<string, mixed> $data
     */
    public function create(array $data): int
    {
        $type = (string) ($data['request_type'] ?? '');
        if (!in_array($type, self::ALLOWED_TYPES, true)) {
            throw new InvalidArgumentException('Invalid request type.');
        }

        $employeeId = (int) ($data['employee_id'] ?? 0);
        if ($employeeId <= 0) {
            throw new InvalidArgumentException('Invalid employee.');
        }

        if (!$this->employeeMaySubmitRequests($employeeId)) {
            throw new InvalidArgumentException(
                'Only employee accounts can submit requests. Administrators cannot act as requesters.'
            );
        }

        $submitterUserId = isset($data['submitted_by_user_id'])
            ? (int) $data['submitted_by_user_id']
            : 0;
        $submitterUserId = $submitterUserId > 0 ? $submitterUserId : null;
        $hrQueueVisible = array_key_exists('hr_queue_visible', $data)
            ? ((int) (bool) $data['hr_queue_visible'])
            : 1;

        $stmt = $this->db->prepare('
            INSERT INTO employee_requests (
                transaction_number,
                employee_id,
                submitted_by_user_id,
                hr_queue_visible,
                request_type,
                status,
                reason,
                leave_type,
                leave_start_date,
                leave_end_date,
                leave_days,
                attachment_path,
                attachment_name
            ) VALUES (
                :transaction_number,
                :employee_id,
                :submitted_by_user_id,
                :hr_queue_visible,
                :request_type,
                :status,
                :reason,
                :leave_type,
                :leave_start_date,
                :leave_end_date,
                :leave_days,
                :attachment_path,
                :attachment_name
            )
        ');

        $transactionNumber = trim((string) ($data['transaction_number'] ?? ''));
        if ($transactionNumber === '') {
            $transactionNumber = $this->generateTransactionNumber();
        }

        $stmt->execute([
            'transaction_number'   => $transactionNumber,
            'employee_id'          => $employeeId,
            'submitted_by_user_id' => $submitterUserId,
            'hr_queue_visible'     => $hrQueueVisible,
            'request_type'         => $type,
            'status'               => REQUEST_STATUS_PENDING,
            'reason'               => ($data['reason'] ?? '') !== '' ? (string) $data['reason'] : null,
            'leave_type'           => ($data['leave_type'] ?? '') !== '' ? (string) $data['leave_type'] : null,
            'leave_start_date'     => ($data['leave_start_date'] ?? '') !== '' ? (string) $data['leave_start_date'] : null,
            'leave_end_date'       => ($data['leave_end_date'] ?? '') !== '' ? (string) $data['leave_end_date'] : null,
            'leave_days'           => isset($data['leave_days']) && $data['leave_days'] !== ''
                ? (float) $data['leave_days']
                : null,
            'attachment_path'      => ($data['attachment_path'] ?? '') !== '' ? (string) $data['attachment_path'] : null,
            'attachment_name'      => ($data['attachment_name'] ?? '') !== '' ? (string) $data['attachment_name'] : null,
        ]);

        return (int) $this->db->lastInsertId();
    }

    /**
     * Permanently delete a request (and return a snapshot for notifications / audit).
     *
     * @return array{
     *   ok: bool,
     *   message: string,
     *   code?: string,
     *   request?: array<string, mixed>,
     *   attachment_path?: ?string,
     *   review_attachment_path?: ?string,
     *   error?: string
     * }
     */
    public function deleteByIdDetailed(int $id): array
    {
        if ($id <= 0) {
            return [
                'ok'      => false,
                'message' => 'Invalid request.',
                'code'    => 'invalid_id',
            ];
        }

        $row = $this->findById($id);
        if ($row === null) {
            return [
                'ok'      => false,
                'message' => 'Request not found.',
                'code'    => 'not_found',
            ];
        }

        $attachmentPath = trim((string) ($row['attachment_path'] ?? ''));
        $attachmentPath = $attachmentPath !== '' ? $attachmentPath : null;
        $reviewAttachmentPath = trim((string) ($row['review_attachment_path'] ?? ''));
        $reviewAttachmentPath = $reviewAttachmentPath !== '' ? $reviewAttachmentPath : null;

        try {
            $stmt = $this->db->prepare('
                DELETE FROM employee_requests
                WHERE id = :id
                LIMIT 1
            ');
            $stmt->execute(['id' => $id]);

            if ($stmt->rowCount() <= 0) {
                $still = $this->findById($id);
                if ($still !== null) {
                    return [
                        'ok'      => false,
                        'message' => 'Unable to delete this request. Please try again.',
                        'code'    => 'delete_failed',
                    ];
                }
            }

            return [
                'ok'                     => true,
                'message'                => 'Request deleted successfully.',
                'request'                => $row,
                'attachment_path'        => $attachmentPath,
                'review_attachment_path' => $reviewAttachmentPath,
            ];
        } catch (Exception $e) {
            return [
                'ok'      => false,
                'message' => 'Unable to delete this request. Please try again.',
                'code'    => 'db_error',
                'error'   => $e->getMessage(),
            ];
        }
    }

    /**
     * Whether the employee profile is owned by a regular employee account (not HR).
     */
    public function employeeMaySubmitRequests(int $employeeId): bool
    {
        if ($employeeId <= 0) {
            return false;
        }

        try {
            $stmt = $this->db->prepare('
                SELECT users.role
                FROM employees
                INNER JOIN users ON users.id = employees.user_id
                WHERE employees.id = :id
                LIMIT 1
            ');
            $stmt->execute(['id' => $employeeId]);
            $role = (string) ($stmt->fetch()['role'] ?? '');

            // Dual-role administrators (role=hr with linked staff profile) may submit in Employee workspace.
            return $role === ROLE_EMPLOYEE || $role === ROLE_HR;
        } catch (Exception) {
            return false;
        }
    }

    /**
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
    private function emptyPage(int $page, int $perPage): array
    {
        return [
            'items'       => [],
            'total'       => 0,
            'page'        => max(1, $page),
            'per_page'    => $perPage,
            'total_pages' => 1,
            'from'        => 0,
            'to'          => 0,
        ];
    }
}
