<?php

declare(strict_types=1);

/**
 * Domain helpers that create role-scoped notifications and optional emails.
 * Safe no-ops when the notifications table is missing.
 * Email failures never interrupt in-app notifications or business actions.
 */
class NotificationService
{
    private Notification $notifications;
    private User $users;
    private NotificationMailer $mailer;

    public function __construct(
        ?Notification $notifications = null,
        ?User $users = null,
        ?NotificationMailer $mailer = null
    ) {
        $this->notifications = $notifications ?? new Notification();
        $this->users = $users ?? new User();
        $this->mailer = $mailer ?? new NotificationMailer();
    }

    /**
     * HR granted Administrator access to an HRMO employee (same login remains).
     * In-app + email to that employee only — only after DB promote succeeds.
     *
     * @param array<string, mixed> $employee Join row with email when available
     */
    public function administratorAccessGranted(array $employee, int $userId): void
    {
        if ($userId <= 0) {
            return;
        }

        $name = $this->employeeDisplayName($employee);
        $email = strtolower(trim((string) ($employee['email'] ?? '')));
        if ($email === '') {
            try {
                $user = $this->users->findById($userId);
                $email = strtolower(trim((string) ($user['email'] ?? '')));
                if ($name === '' || strcasecmp($name, 'Employee') === 0) {
                    $name = $user !== null ? User::displayName($user) : $name;
                }
            } catch (Throwable) {
                // keep existing name/email
            }
        }

        $title = 'Administrator Access Granted';
        $message = 'You have been granted Administrator access to the HR Management System. '
            . 'You can now switch between Employee and Administrator modes using the Workspace Switch in the sidebar.';

        // Visible in both workspaces (lists are role-scoped).
        try {
            if (!$this->notifications->existsRecent(
                $userId,
                NOTIFICATION_ADMIN_ACCESS_GRANTED,
                'user',
                $userId,
                7 * 86400
            )) {
                $this->notifications->createMany(
                    [
                        ['user_id' => $userId, 'role' => ROLE_HR],
                        ['user_id' => $userId, 'role' => ROLE_EMPLOYEE],
                    ],
                    [
                        'type'         => NOTIFICATION_ADMIN_ACCESS_GRANTED,
                        'title'        => $title,
                        'message'      => $message,
                        'action_url'   => 'hr/dashboard',
                        'related_type' => 'user',
                        'related_id'   => $userId,
                    ]
                );
            }
        } catch (Throwable) {
            // Table missing — email may still be sent below.
        }

        $org = defined('ORGANIZATION_LOCATION_DEFAULT')
            ? ORGANIZATION_LOCATION_DEFAULT
            : 'General Emilio Aguinaldo, Cavite';

        $this->safeEmail(
            $email,
            $name !== '' ? $name : 'there',
            'You Have Been Granted Administrator Access',
            'You Have Been Granted Administrator Access',
            [
                'You have been granted Administrator access to the Human Resource Management System '
                . 'by an authorized HR Administrator.',
                'You can now access both the Employee Portal and the Administrator Portal '
                . 'using your existing account. You do not need to create another account or use a different email address.',
                'Switch between Employee Mode and Administrator Mode anytime using the Workspace Switch '
                . 'in the sidebar — no need to log out.',
                'Human Resource Management Office',
                $org,
            ],
            'Access HR Portal',
            'hr/dashboard'
        );
    }

    /**
     * Employee finished onboarding (profile complete and/or activation).
     * In-app + email to **all** active HR administrators (not only the first / current user).
     */
    public function employeeRegistrationCompleted(array $employee): void
    {
        $name = $this->employeeDisplayName($employee);
        $employeeId = (int) ($employee['id'] ?? 0);
        $title = 'Registration completed';
        $message = $name . ' has successfully completed their account registration.';
        $actionUrl = $employeeId > 0 ? 'hr/employees/view/' . $employeeId : 'hr/employees';

        $recipients = $this->notifyHrAdmins(
            NOTIFICATION_EMPLOYEE_REGISTRATION_COMPLETED,
            $title,
            $message,
            $actionUrl,
            'employee',
            $employeeId > 0 ? $employeeId : null,
            7 * 86400
        );

        // Companion email to each administrator who received (or should receive) the in-app alert.
        foreach ($recipients as $row) {
            if ((string) ($row['role'] ?? '') !== ROLE_HR) {
                continue;
            }
            $this->safeEmail(
                (string) ($row['email'] ?? ''),
                $this->userGreetingName($row),
                'Employee Registration Completed',
                'Employee Registration Completed',
                [
                    'Employee ' . $name . ' has successfully completed their account registration '
                    . 'and is now an active employee in the Human Resource Management System.',
                ],
                'View Employee Profile',
                $actionUrl
            );
        }
    }

    /**
     * New employee request submitted.
     * In-app + email to **all** active HR administrators (not only the first / current user).
     *
     * @param array<string, mixed> $employee
     * @param array<string, mixed> $request
     */
    public function newEmployeeRequest(array $employee, array $request): void
    {
        $typeLabel = $this->requestTypeLabel($request);
        $requestId = (int) ($request['id'] ?? 0);
        $name = $this->employeeDisplayName($employee);

        $title = 'New employee request';
        $message = $name . ' submitted a ' . $typeLabel . '.';
        $actionUrl = $requestId > 0
            ? 'hr/requests?request=' . $requestId
            : 'hr/requests';

        $recipients = $this->notifyHrAdmins(
            NOTIFICATION_NEW_REQUEST,
            $title,
            $message,
            $actionUrl,
            'request',
            $requestId > 0 ? $requestId : null,
            300
        );

        $emailSubject = 'New Employee Request – ' . $typeLabel;
        $detailLines = $this->buildRequestDetailLines($request, $employee);
        $paragraphs = array_merge(
            [
                $name . ' has submitted a new ' . $typeLabel . ' request that requires HR review.',
            ],
            $detailLines,
            [
                'Please log in to the HR Management System to review and process this request.',
            ]
        );

        foreach ($recipients as $row) {
            if ((string) ($row['role'] ?? '') !== ROLE_HR) {
                continue;
            }
            $this->safeEmail(
                (string) ($row['email'] ?? ''),
                $this->userGreetingName($row),
                $emailSubject,
                $emailSubject,
                $paragraphs,
                'View Request',
                $actionUrl
            );
        }
    }

    /**
     * Admin opens a pending request for the first time.
     * In-app only — no email (views are not significant enough for inbox delivery).
     *
     * @param array<string, mixed> $request Join row with employee names optional
     */
    public function requestViewedByAdmin(array $request): void
    {
        $employeeUserId = $this->resolveRequestOwnerUserId($request);
        if ($employeeUserId <= 0) {
            return;
        }

        if ($this->isCurrentActor($employeeUserId)) {
            return;
        }

        $typeLabel = EmployeeRequest::typeLabel((string) ($request['request_type'] ?? ''));
        $requestId = (int) ($request['id'] ?? 0);

        $actionUrl = $requestId > 0
            ? 'employee/requests?request=' . $requestId
            : 'employee/requests';

        $this->notifyUser(
            $employeeUserId,
            ROLE_EMPLOYEE,
            NOTIFICATION_REQUEST_VIEWED,
            'Request under review',
            'Your ' . $typeLabel . ' has been viewed by the HR Administrator.',
            $actionUrl,
            'request',
            $requestId > 0 ? $requestId : null,
            30 * 86400
        );
    }

    /**
     * Request permanently removed by HR — in-app only (no email).
     *
     * @param array<string, mixed> $request Snapshot before delete
     * @param string|null $adminRemark Optional short remark from administrator
     */
    public function requestDeleted(array $request, ?string $adminRemark = null): void
    {
        $employeeUserId = $this->resolveRequestOwnerUserId($request);
        if ($employeeUserId <= 0) {
            return;
        }

        if ($this->isCurrentActor($employeeUserId)) {
            return;
        }

        $typeLabel = EmployeeRequest::typeLabel((string) ($request['request_type'] ?? ''));
        $requestId = (int) ($request['id'] ?? 0);
        $remark = trim((string) ($adminRemark ?? ''));

        $message = 'Your ' . $typeLabel . ' request has been removed by the HR Administrator.';
        if ($remark !== '') {
            $message .= ' Remarks: ' . $remark;
        }

        // Use a distinct related id; request row is gone so link goes to general requests list.
        $this->notifyUser(
            $employeeUserId,
            ROLE_EMPLOYEE,
            NOTIFICATION_REQUEST_DELETED,
            'Request removed',
            $message,
            'employee/requests',
            'request',
            $requestId > 0 ? $requestId : null,
            86400
        );
    }

    /**
     * @param array<string, mixed> $request
     */
    public function requestApproved(array $request): void
    {
        $this->notifyRequestOutcome($request, true);
    }

    /**
     * @param array<string, mixed> $request
     */
    public function requestDeclined(array $request): void
    {
        $this->notifyRequestOutcome($request, false);
    }

    /**
     * Published announcement → all active employees (in-app + public email).
     * Email points to the public announcements site (no login required).
     * In-app notification still uses the employee portal deep link.
     */
    public function announcementPublished(int $announcementId, string $title = ''): void
    {
        if ($announcementId <= 0) {
            return;
        }

        $record = null;
        try {
            $record = (new Announcement())->findById($announcementId);
        } catch (Throwable) {
            $record = null;
        }

        if ($record !== null) {
            if ($title === '') {
                $title = trim((string) ($record['title'] ?? ''));
            }
        }

        $recipients = $this->users->getActiveEmployeeNotificationRecipients();
        if ($recipients === []) {
            return;
        }

        $message = $title !== ''
            ? 'A new announcement has been posted by HR: ' . $title . '.'
            : 'A new announcement has been posted by HR.';

        // In-app: remaining employee portal deep link (signed-in experience unchanged).
        $inAppActionUrl = 'employee/announcements?open=' . $announcementId;

        // Email CTA: public page — no login required (APP_URL + route via url()).
        $publicActionPath = 'announcements/view/' . $announcementId;

        $excerpt = $this->announcementExcerpt(
            (string) ($record['content'] ?? ''),
            $title
        );
        $publishedLabel = $this->formatAnnouncementDate(
            (string) ($record['published_at'] ?? date('Y-m-d H:i:s'))
        );

        $actorUserId = $this->currentActorUserId();
        $mapped = [];
        $emailed = [];

        foreach ($recipients as $row) {
            $uid = (int) ($row['id'] ?? 0);
            if ($uid <= 0) {
                continue;
            }
            // Do not notify the publishing administrator as an employee of their own post.
            if ($actorUserId > 0 && $uid === $actorUserId) {
                continue;
            }
            // One announcement → one in-app + email fan-out (dedupe by type + related id).
            if ($this->notifications->existsRecent(
                $uid,
                NOTIFICATION_NEW_ANNOUNCEMENT,
                'announcement',
                $announcementId,
                7 * 86400
            )) {
                continue;
            }
            $mapped[] = [
                'user_id' => $uid,
                'role'    => ROLE_EMPLOYEE,
            ];
            $emailed[] = $row;
        }

        if ($mapped !== []) {
            try {
                $this->notifications->createMany($mapped, [
                    'type'         => NOTIFICATION_NEW_ANNOUNCEMENT,
                    'title'        => 'New announcement',
                    'message'      => $message,
                    'action_url'   => $inAppActionUrl,
                    'related_type' => 'announcement',
                    'related_id'   => $announcementId,
                ]);
            } catch (Throwable) {
                // Table missing — still send emails below.
            }
        }

        $emailParagraphs = [
            'A new announcement has been published by the Human Resource Office. '
            . 'You can view it by visiting the Human Resource Management System website.',
            $title !== '' ? ('Title: ' . $title) : '',
            $publishedLabel !== '' ? ('Published: ' . $publishedLabel) : '',
            $excerpt !== '' ? ('Preview: ' . $excerpt) : '',
        ];

        foreach ($emailed as $row) {
            $this->safeEmail(
                (string) ($row['email'] ?? ''),
                $this->userGreetingName($row),
                'New HR Announcement',
                'New HR Announcement',
                $emailParagraphs,
                'View Announcement',
                $publicActionPath
            );
        }
    }

    /**
     * Plain-text preview for email bodies (HTML stripped, length-limited).
     */
    private function announcementExcerpt(string $content, string $fallbackTitle = ''): string
    {
        $text = trim(preg_replace('/\s+/u', ' ', strip_tags($content)) ?? '');
        if ($text === '') {
            $text = trim($fallbackTitle);
        }
        if ($text === '') {
            return '';
        }

        $max = 220;
        if (function_exists('mb_strlen') && function_exists('mb_substr')) {
            if (mb_strlen($text) > $max) {
                return rtrim(mb_substr($text, 0, $max - 3)) . '...';
            }

            return $text;
        }

        if (strlen($text) > $max) {
            return rtrim(substr($text, 0, $max - 3)) . '...';
        }

        return $text;
    }

    private function formatAnnouncementDate(string $raw): string
    {
        $raw = trim($raw);
        if ($raw === '') {
            return date('F j, Y');
        }

        $ts = strtotime($raw);
        if ($ts === false) {
            return $raw;
        }

        return date('F j, Y', $ts);
    }

    /**
     * @param array<string, mixed> $request
     */
    private function notifyRequestOutcome(array $request, bool $approved): void
    {
        $employeeUserId = $this->resolveRequestOwnerUserId($request);
        if ($employeeUserId <= 0) {
            return;
        }

        // No self-notify when approving/declining your own request as admin.
        if ($this->isCurrentActor($employeeUserId)) {
            return;
        }

        $typeLabel = $this->requestTypeLabel($request);
        $requestId = (int) ($request['id'] ?? 0);
        $remarks = trim((string) ($request['decline_reason'] ?? ''));
        $employeeProfile = $this->resolveRequestEmployeeProfile($request);

        if ($approved) {
            $title = 'Request approved';
            $message = 'Your ' . $typeLabel . ' has been approved.';
            $type = NOTIFICATION_REQUEST_APPROVED;
            $emailSubject = 'Request Approved – ' . $typeLabel;
            $statusLabel = 'Approved';
            $intro = 'Your ' . $typeLabel . ' request has been approved by the HR Administrator.';
        } else {
            $title = 'Request declined';
            $message = 'Your ' . $typeLabel . ' has been declined.';
            if ($remarks !== '') {
                $message .= ' Remarks: ' . $remarks;
            }
            $type = NOTIFICATION_REQUEST_DECLINED;
            $emailSubject = 'Request Rejected – ' . $typeLabel;
            $statusLabel = 'Rejected';
            $intro = 'Your ' . $typeLabel . ' request has been rejected by the HR Administrator.';
        }

        $actionUrl = $requestId > 0
            ? 'employee/requests?request=' . $requestId
            : 'employee/requests';

        // Dedupe in-app + email for the same outcome event (prevents double-click / retry duplicates).
        $isDuplicate = false;
        if ($requestId > 0) {
            try {
                $isDuplicate = $this->notifications->existsRecent(
                    $employeeUserId,
                    $type,
                    'request',
                    $requestId,
                    86400
                );
            } catch (Throwable) {
                $isDuplicate = false;
            }
        }

        if ($isDuplicate) {
            return;
        }

        $this->notifyUser(
            $employeeUserId,
            ROLE_EMPLOYEE,
            $type,
            $title,
            $message,
            $actionUrl,
            'request',
            $requestId > 0 ? $requestId : null,
            86400
        );

        $detailLines = $this->buildRequestDetailLines(
            $request,
            $employeeProfile,
            $statusLabel,
            $approved ? null : $remarks
        );
        $paragraphs = array_merge([$intro], $detailLines);
        if ($approved) {
            $paragraphs[] = 'If a downloadable document is available for this request, '
                . 'you can access it after logging in to the Employee Portal.';
        } else {
            $paragraphs[] = 'Please log in to the Employee Portal for more information about this decision.';
        }

        $user = $this->users->findById($employeeUserId);
        if ($user !== null) {
            $this->safeEmail(
                (string) ($user['email'] ?? ''),
                $this->userGreetingName($user),
                $emailSubject,
                $emailSubject,
                $paragraphs,
                'View Request',
                $actionUrl
            );
        }
    }

    /**
     * Deliver the same in-app notification to **every** active HR Administrator.
     *
     * Recipients are loaded fresh from the database on each call:
     * - New administrators (Administrator Management) receive events automatically.
     * - Deactivated / demoted / non-HR accounts never receive these events.
     * - Employees are never included.
     *
     * Failures for one admin do not prevent delivery to the others.
     *
     * @return list<array{id: int, email: string, role: string, name: ?string, is_active?: int}>
     *         Administrators that should also receive the companion email for this event.
     */
    private function notifyHrAdmins(
        string $type,
        string $title,
        string $message,
        ?string $actionUrl,
        ?string $relatedType,
        ?int $relatedId,
        int $dedupeSeconds = 300
    ): array {
        // Always re-query the full active administrator set (no LIMIT, no "first admin only").
        $recipients = $this->users->getActiveAdministrators();
        if ($recipients === []) {
            return [];
        }

        $notified = [];

        foreach ($recipients as $row) {
            $uid = (int) ($row['id'] ?? 0);
            $role = (string) ($row['role'] ?? '');

            // Role guard: administrator events are HR-only.
            if ($uid <= 0 || $role !== ROLE_HR) {
                continue;
            }
            if ((int) ($row['is_active'] ?? 1) !== 1) {
                continue;
            }
            // Avoid self-fanout noise for dual-role staff actions mirrored as admin traffic.
            if ($this->isCurrentActor($uid)) {
                continue;
            }

            if (
                $relatedId !== null
                && $this->notifications->existsRecent($uid, $type, $relatedType, $relatedId, $dedupeSeconds)
            ) {
                // Already delivered for this event (in-app + email) — skip to avoid duplicates.
                continue;
            }

            // Create one in-app row per administrator so each sees it in their own bell.
            try {
                $this->notifications->create([
                    'user_id'      => $uid,
                    'role'         => ROLE_HR,
                    'type'         => $type,
                    'title'        => $title,
                    'message'      => $message,
                    'action_url'   => $actionUrl,
                    'related_type' => $relatedType,
                    'related_id'   => $relatedId,
                ]);
            } catch (Throwable $e) {
                $this->logAdminFanoutError(
                    'in_app_failed',
                    $uid,
                    $type,
                    $e->getMessage()
                );
                // Still include for email when in-app insert fails so the admin is not left dark.
            }

            $notified[] = $row;
        }

        return $notified;
    }

    private function logAdminFanoutError(string $phase, int $userId, string $type, string $detail): void
    {
        try {
            $dir = ROOT_PATH . '/storage/logs';
            if (!is_dir($dir)) {
                @mkdir($dir, 0755, true);
            }
            @file_put_contents(
                $dir . '/notifications.log',
                '[' . date('Y-m-d H:i:s') . "] admin_fanout {$phase} user_id={$userId} type={$type}: {$detail}"
                . PHP_EOL,
                FILE_APPEND | LOCK_EX
            );
        } catch (Throwable) {
            // ignore logging failures
        }
    }

    private function notifyUser(
        int $userId,
        string $role,
        string $type,
        string $title,
        string $message,
        ?string $actionUrl,
        ?string $relatedType,
        ?int $relatedId,
        int $dedupeSeconds = 300
    ): void {
        if ($userId <= 0) {
            return;
        }

        try {
            if (
                $relatedId !== null
                && $this->notifications->existsRecent($userId, $type, $relatedType, $relatedId, $dedupeSeconds)
            ) {
                return;
            }

            $this->notifications->create([
                'user_id'      => $userId,
                'role'         => $role,
                'type'         => $type,
                'title'        => $title,
                'message'      => $message,
                'action_url'   => $actionUrl,
                'related_type' => $relatedType,
                'related_id'   => $relatedId,
            ]);
        } catch (Throwable) {
            // Table missing or insert failed — email may still be sent by the caller.
        }
    }

    /**
     * @param list<string> $paragraphs
     */
    private function safeEmail(
        string $to,
        string $greetingName,
        string $subject,
        string $headline,
        array $paragraphs,
        string $ctaLabel,
        string $actionPath
    ): void {
        $to = strtolower(trim($to));
        if ($to === '') {
            return;
        }

        // Drop empty paragraphs cleaned by the mailer
        $clean = [];
        foreach ($paragraphs as $p) {
            $p = trim($p);
            if ($p !== '') {
                $clean[] = $p;
            }
        }

        try {
            $this->mailer->send(
                $to,
                $greetingName,
                $subject,
                $headline,
                $clean,
                $ctaLabel,
                url($actionPath)
            );
        } catch (Throwable $e) {
            try {
                $dir = ROOT_PATH . '/storage/logs';
                if (!is_dir($dir)) {
                    @mkdir($dir, 0755, true);
                }
                @file_put_contents(
                    $dir . '/mail-error.log',
                    '[' . date('Y-m-d H:i:s') . '] notification_email_exception: '
                    . $e->getMessage() . ' | TO: ' . $to . ' | SUBJECT: ' . $subject . PHP_EOL,
                    FILE_APPEND | LOCK_EX
                );
            } catch (Throwable) {
                // ignore
            }
        }
    }

    /**
     * @param array<string, mixed> $request
     */
    private function resolveRequestOwnerUserId(array $request): int
    {
        $employeeUserId = (int) ($request['owner_user_id'] ?? $request['user_id'] ?? 0);
        if ($employeeUserId > 0) {
            return $employeeUserId;
        }

        $employeeId = (int) ($request['employee_id'] ?? 0);
        if ($employeeId <= 0) {
            return 0;
        }

        $profile = (new Employee())->findById($employeeId);

        return (int) ($profile['user_id'] ?? 0);
    }

    private function currentActorUserId(): int
    {
        return (int) (authUserId() ?? 0);
    }

    private function isCurrentActor(int $userId): bool
    {
        $actor = $this->currentActorUserId();

        return $actor > 0 && $userId > 0 && $actor === $userId;
    }

    /**
     * @param array<string, mixed> $user
     */
    private function userGreetingName(array $user): string
    {
        $name = trim((string) ($user['name'] ?? ''));
        if ($name !== '') {
            $parts = preg_split('/\s+/', $name) ?: [];
            $first = $parts[0] ?? $name;

            return $first !== '' ? $first : 'there';
        }

        $email = trim((string) ($user['email'] ?? ''));
        if ($email !== '') {
            $local = strstr($email, '@', true);

            return $local !== false && $local !== '' ? $local : 'there';
        }

        return 'there';
    }

    /**
     * @param array<string, mixed> $employee
     */
    private function employeeDisplayName(array $employee): string
    {
        $first = trim((string) ($employee['first_name'] ?? ''));
        $last = trim((string) ($employee['last_name'] ?? ''));
        $name = trim($first . ' ' . $last);
        if (
            $name === ''
            || (strcasecmp($first, 'Pending') === 0 && strcasecmp($last, 'Registration') === 0)
        ) {
            $email = trim((string) ($employee['email'] ?? ''));
            return $email !== '' ? $email : 'An employee';
        }

        return $name;
    }

    /**
     * @param array<string, mixed> $request
     */
    private function requestTypeLabel(array $request): string
    {
        return EmployeeRequest::typeLabel((string) ($request['request_type'] ?? ''));
    }

    /**
     * @param array<string, mixed> $request
     */
    private function requestTransactionNumber(array $request): string
    {
        $txn = trim((string) ($request['transaction_number'] ?? ''));
        if ($txn !== '') {
            return $txn;
        }

        $id = (int) ($request['id'] ?? 0);

        return $id > 0 ? ('#' . $id) : '—';
    }

    /**
     * @param array<string, mixed> $request
     */
    private function formatRequestSubmittedAt(array $request): string
    {
        $raw = $request['created_at'] ?? null;
        if ($raw === null || $raw === '') {
            return date('F j, Y g:i A');
        }

        $ts = strtotime((string) $raw);

        return $ts !== false ? date('F j, Y g:i A', $ts) : (string) $raw;
    }

    /**
     * Merge employee + request join rows for notification context.
     *
     * @param array<string, mixed> $request
     * @return array<string, mixed>
     */
    private function resolveRequestEmployeeProfile(array $request): array
    {
        $merged = $request;
        $employeeId = (int) ($request['employee_id'] ?? 0);
        if ($employeeId <= 0) {
            return $merged;
        }

        try {
            $profile = (new Employee())->findById($employeeId);
            if ($profile !== null) {
                $merged = array_merge($profile, $request);
            }
        } catch (Throwable) {
            // use request join fields only
        }

        return $merged;
    }

    /**
     * Human-readable request summary lines for email bodies (all request types).
     *
     * @param array<string, mixed> $request
     * @param array<string, mixed> $employee
     * @return list<string>
     */
    private function buildRequestDetailLines(
        array $request,
        array $employee,
        ?string $statusLabel = null,
        ?string $remarks = null
    ): array {
        $name = $this->employeeDisplayName($employee);
        $department = trim((string) ($employee['department'] ?? $request['department'] ?? ''));
        if ($department === '') {
            $department = '—';
        }

        $lines = [
            'Employee: ' . $name,
            'Department: ' . $department,
            'Request type: ' . $this->requestTypeLabel($request),
            'Transaction no.: ' . $this->requestTransactionNumber($request),
            'Date submitted: ' . $this->formatRequestSubmittedAt($request),
        ];

        if ($statusLabel !== null && $statusLabel !== '') {
            $lines[] = 'Status: ' . $statusLabel;
        }

        $remarks = $remarks !== null ? trim($remarks) : '';
        if ($remarks !== '') {
            $lines[] = 'HR remarks: ' . $remarks;
        }

        return $lines;
    }
}
