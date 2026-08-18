<?php

declare(strict_types=1);

/**
 * HR administrator — employee requests management.
 */
class HrRequestController extends BaseController
{
    private const PER_PAGE = 10;

    public function index(): void
    {
        $filters = $this->readFilters();
        $model = new EmployeeRequest();
        $result = $model->paginate(
            $filters['search'],
            $filters['type'],
            $filters['status'],
            $filters['sort'],
            $filters['page'],
            self::PER_PAGE
        );

        $viewData = [
            'requests'    => $result['items'],
            'pagination'  => $result,
            'search'      => $filters['search'],
            'type'        => $filters['type'],
            'status'      => $filters['status'],
            'sort'        => $filters['sort'],
            'requestTypes'=> REQUEST_TYPES,
            'requestStatuses' => REQUEST_STATUSES,
            'csrfToken'   => csrfToken(),
        ];

        if (isset($_GET['partial']) && (string) $_GET['partial'] === '1') {
            view('hr/requests/list', $viewData);
            return;
        }

        $this->render(
            'hr/requests/index',
            array_merge($viewData, [
                'pageTitle' => 'Requests',
            ]),
            'layouts/admin'
        );
    }

    /**
     * JSON detail payload for the request modal.
     */
    public function show(string $id): void
    {
        $model = new EmployeeRequest();
        $request = $model->findById((int) $id);
        if ($request === null) {
            $this->json(['ok' => false, 'message' => 'Request not found.'], 404);
        }

        // Notify employee once the first time HR opens a pending request.
        if (
            ($request['status'] ?? '') === REQUEST_STATUS_PENDING
            && $model->markFirstViewed((int) $request['id'])
        ) {
            (new NotificationService())->requestViewedByAdmin($request);
        }

        $this->json([
            'ok'   => true,
            'data' => $this->formatRequestPayload($request),
        ]);
    }

    /**
     * Approve a pending request (POST + CSRF).
     */
    public function approve(string $id): void
    {
        $this->handleReview((int) $id, REQUEST_STATUS_APPROVED);
    }

    /**
     * Decline a pending request (POST + CSRF, optional reason).
     */
    public function decline(string $id): void
    {
        $this->handleReview((int) $id, REQUEST_STATUS_DECLINED);
    }

    /**
     * Permanently delete a request (POST + CSRF + password confirmation).
     */
    public function destroy(string $id): void
    {
        $wantsJson = $this->wantsJson();
        $id = (int) $id;

        if (!validateCsrfToken($_POST['_token'] ?? null)) {
            if ($wantsJson) {
                $this->json(['ok' => false, 'message' => 'Invalid security token. Please refresh and try again.'], 419);
            }
            flash('error', 'Invalid security token. Please try again.');
            redirect('hr/requests');
        }

        $adminId = (int) (authUserId() ?? 0);
        if ($adminId <= 0 || authUserRole() !== ROLE_HR) {
            if ($wantsJson) {
                $this->json(['ok' => false, 'message' => 'Unauthorized.'], 403);
            }
            flash('error', 'Unauthorized.');
            redirect('hr/requests');
        }

        $password = (string) ($_POST['password'] ?? '');
        if ($password === '') {
            if ($wantsJson) {
                $this->json(['ok' => false, 'message' => 'Please enter your account password to confirm deletion.', 'code' => 'password_required'], 422);
            }
            flash('error', 'Please enter your account password to confirm deletion.');
            redirect('hr/requests');
        }

        $admin = (new User())->findById($adminId);
        if ($admin === null || ($admin['role'] ?? '') !== ROLE_HR) {
            if ($wantsJson) {
                $this->json(['ok' => false, 'message' => 'Unauthorized.'], 403);
            }
            flash('error', 'Unauthorized.');
            redirect('hr/requests');
        }

        $hash = (string) ($admin['password_hash'] ?? '');
        if ($hash === '' || !verifyPassword($password, $hash)) {
            if ($wantsJson) {
                $this->json([
                    'ok'      => false,
                    'message' => 'Incorrect password. Please try again.',
                    'code'    => 'password_invalid',
                ], 422);
            }
            flash('error', 'Incorrect password. Please try again.');
            redirect('hr/requests');
        }

        $remark = trim((string) ($_POST['admin_remark'] ?? ''));
        if ($remark !== '') {
            if (function_exists('mb_strlen') && mb_strlen($remark) > 1000) {
                $remark = mb_substr($remark, 0, 1000);
            } elseif (strlen($remark) > 1000) {
                $remark = substr($remark, 0, 1000);
            }
        } else {
            $remark = '';
        }

        $model = new EmployeeRequest();
        $result = $model->deleteByIdDetailed($id);

        if (!$result['ok']) {
            $message = (string) ($result['message'] ?? 'Unable to delete this request.');
            $code = (string) ($result['code'] ?? 'unknown');
            $http = match ($code) {
                'not_found' => 404,
                'invalid_id' => 422,
                default => 500,
            };
            if ($wantsJson) {
                $this->json(['ok' => false, 'message' => $message, 'code' => $code], $http);
            }
            flash('error', $message);
            redirect('hr/requests');
        }

        /** @var array<string, mixed> $deleted */
        $deleted = $result['request'] ?? [];
        $attachmentPath = $result['attachment_path'] ?? null;
        $reviewAttachmentPath = $result['review_attachment_path'] ?? null;

        // Remove attachment files after DB delete succeeds.
        if (is_string($attachmentPath) && $attachmentPath !== '') {
            $this->deleteRequestUploadFile($attachmentPath);
        }
        if (is_string($reviewAttachmentPath) && $reviewAttachmentPath !== '') {
            $this->deleteRequestUploadFile($reviewAttachmentPath);
        }

        $employeeName = trim(
            (string) ($deleted['first_name'] ?? '') . ' ' . (string) ($deleted['last_name'] ?? '')
        );
        if ($employeeName === '') {
            $employeeName = 'Unnamed employee';
        }

        $adminName = trim((string) ($admin['name'] ?? ''));
        if ($adminName === '') {
            $adminName = User::displayName($admin);
        }

        // Audit log (DB + file). Failures must not undo deletion.
        try {
            (new RequestDeletionLog())->create([
                'request_id'         => (int) ($deleted['id'] ?? $id),
                'transaction_number' => (string) ($deleted['transaction_number'] ?? ''),
                'request_type'       => (string) ($deleted['request_type'] ?? ''),
                'employee_id'        => (int) ($deleted['employee_id'] ?? 0),
                'employee_name'      => $employeeName,
                'deleted_by_user_id' => $adminId,
                'deleted_by_name'    => $adminName,
                'admin_remark'       => $remark !== '' ? $remark : null,
            ]);
        } catch (Throwable $e) {
            $this->logRequestDeletionEvent(
                'audit_db_failed',
                $e->getMessage() . ' | request_id=' . $id
            );
        }

        $this->logRequestDeletionEvent(
            'deleted',
            sprintf(
                'admin_id=%d admin_name=%s txn=%s employee=%s type=%s request_id=%d',
                $adminId,
                $adminName,
                (string) ($deleted['transaction_number'] ?? ''),
                $employeeName,
                (string) ($deleted['request_type'] ?? ''),
                (int) ($deleted['id'] ?? $id)
            )
        );

        // In-app notification only (no email).
        try {
            (new NotificationService())->requestDeleted(
                $deleted,
                $remark !== '' ? $remark : null
            );
        } catch (Throwable $e) {
            $this->logRequestDeletionEvent('notify_failed', $e->getMessage());
        }

        $message = 'Request deleted successfully.';
        if ($wantsJson) {
            $this->json([
                'ok'      => true,
                'message' => $message,
                'data'    => [
                    'id'                 => (int) ($deleted['id'] ?? $id),
                    'transaction_number' => (string) ($deleted['transaction_number'] ?? ''),
                ],
            ]);
        }

        flash('success', $message);
        redirect('hr/requests');
    }

    /**
     * Stream a supporting attachment (download or secure inline preview).
     * Only HR administrators (route middleware) may access files.
     * Use ?kind=review for the HR review supporting document.
     */
    public function attachment(string $id): void
    {
        $request = (new EmployeeRequest())->findById((int) $id);
        if ($request === null) {
            http_response_code(404);
            echo 'Attachment not found.';
            exit;
        }

        $kind = strtolower(trim((string) ($_GET['kind'] ?? 'employee')));
        if ($kind !== 'review') {
            $kind = 'employee';
        }

        $file = $this->resolveAttachmentFile($request, $kind);
        if ($file === null) {
            http_response_code(404);
            echo 'No attachment available.';
            exit;
        }

        $nameKey = $kind === 'review' ? 'review_attachment_name' : 'attachment_name';
        $downloadName = (string) ($request[$nameKey] ?? $file['basename']);
        $mime = $file['mime'];
        $inline = isset($_GET['inline']) && (string) $_GET['inline'] === '1';

        // Inline only for browser-safe previewable types.
        if ($inline && !$this->isPreviewableMime($mime)) {
            $inline = false;
        }

        $safeFilename = basename(str_replace(["\r", "\n", '"'], '', $downloadName !== '' ? $downloadName : $file['basename']));
        $disposition = $inline ? 'inline' : 'attachment';

        header('Content-Type: ' . $mime);
        header('Content-Length: ' . (string) $file['size']);
        header('Content-Disposition: ' . $disposition . '; filename="' . $safeFilename . '"');
        header('X-Content-Type-Options: nosniff');
        header('Cache-Control: private, no-store');
        header('Pragma: no-cache');
        readfile($file['absolute']);
        exit;
    }

    /**
     * @return array{search: string, type: string, status: string, sort: string, page: int}
     */
    private function readFilters(): array
    {
        $search = trim((string) ($_GET['search'] ?? ''));
        $type = trim((string) ($_GET['type'] ?? ''));
        $status = trim((string) ($_GET['status'] ?? ''));
        $sort = trim((string) ($_GET['sort'] ?? 'newest'));
        $page = max(1, (int) ($_GET['page'] ?? 1));

        if ($type !== '' && !array_key_exists($type, REQUEST_TYPES)) {
            $type = '';
        }
        if ($status !== '' && !array_key_exists($status, REQUEST_STATUSES)) {
            $status = '';
        }
        if ($sort !== 'oldest') {
            $sort = 'newest';
        }

        return [
            'search' => $search,
            'type'   => $type,
            'status' => $status,
            'sort'   => $sort,
            'page'   => $page,
        ];
    }

    private function handleReview(int $id, string $status): void
    {
        $wantsJson = $this->wantsJson();

        if (!validateCsrfToken($_POST['_token'] ?? null)) {
            if ($wantsJson) {
                $this->json(['ok' => false, 'message' => 'Invalid security token. Please refresh and try again.'], 419);
            }
            flash('error', 'Invalid security token. Please try again.');
            redirect('hr/requests');
        }

        $model = new EmployeeRequest();
        $existing = $model->findById($id);
        if ($existing === null) {
            if ($wantsJson) {
                $this->json(['ok' => false, 'message' => 'Request not found.'], 404);
            }
            flash('error', 'Request not found.');
            redirect('hr/requests');
        }

        if (($existing['status'] ?? '') !== REQUEST_STATUS_PENDING) {
            if ($wantsJson) {
                $this->json(['ok' => false, 'message' => 'This request has already been reviewed.'], 409);
            }
            flash('error', 'This request has already been reviewed.');
            redirect('hr/requests');
        }

        $declineReason = null;
        if ($status === REQUEST_STATUS_DECLINED) {
            $declineReason = trim((string) ($_POST['decline_reason'] ?? ''));
            if (function_exists('mb_strlen') && mb_strlen($declineReason) > 1000) {
                $declineReason = mb_substr($declineReason, 0, 1000);
            } elseif (strlen($declineReason) > 1000) {
                $declineReason = substr($declineReason, 0, 1000);
            }
        }

        $reviewAttachmentPath = null;
        $reviewAttachmentName = null;
        $uploadError = $this->storeOptionalReviewAttachment(
            $reviewAttachmentPath,
            $reviewAttachmentName
        );
        if ($uploadError !== null) {
            if ($wantsJson) {
                $this->json(['ok' => false, 'message' => $uploadError, 'code' => 'upload_error'], 422);
            }
            flash('error', $uploadError);
            redirect('hr/requests');
        }

        $reviewedBy = (int) (authUserId() ?? 0);
        $result = $model->reviewDetailed(
            $id,
            $status,
            $reviewedBy,
            $declineReason,
            $reviewAttachmentPath,
            $reviewAttachmentName
        );

        if (!$result['ok']) {
            // Roll back orphaned upload if the review did not apply.
            if (is_string($reviewAttachmentPath) && $reviewAttachmentPath !== '') {
                $this->deleteRequestUploadFile($reviewAttachmentPath);
            }

            $message = (string) ($result['message'] ?? 'Unable to update request status.');
            $code = (string) ($result['code'] ?? 'unknown');
            $http = match ($code) {
                'not_found'         => 404,
                'already_reviewed'  => 409,
                'invalid_id',
                'invalid_status'    => 422,
                default             => 500,
            };

            if ($wantsJson) {
                $payload = [
                    'ok'      => false,
                    'message' => $message,
                    'code'    => $code,
                ];
                // Expose technical detail only when app debug is on.
                global $appConfig;
                if (!empty($appConfig['debug']) && !empty($result['error'])) {
                    $payload['error'] = (string) $result['error'];
                }
                $this->json($payload, $http);
            }
            flash('error', $message);
            redirect('hr/requests');
        }

        $updated = $model->findById($id);

        // Notifications must never block a successful review response.
        if ($updated !== null) {
            try {
                $notifier = new NotificationService();
                if ($status === REQUEST_STATUS_APPROVED) {
                    $notifier->requestApproved($updated);
                } else {
                    $notifier->requestDeclined($updated);
                }
            } catch (Throwable $e) {
                try {
                    $dir = ROOT_PATH . '/storage/logs';
                    if (!is_dir($dir)) {
                        @mkdir($dir, 0755, true);
                    }
                    @file_put_contents(
                        $dir . '/request-review.log',
                        '[' . date('Y-m-d H:i:s') . '] notify_failed: ' . $e->getMessage() . PHP_EOL,
                        FILE_APPEND | LOCK_EX
                    );
                } catch (Throwable) {
                    // ignore
                }
            }
        }

        $message = $status === REQUEST_STATUS_APPROVED
            ? 'Request approved successfully.'
            : 'Request declined successfully.';

        if ($wantsJson) {
            $this->json([
                'ok'      => true,
                'message' => $message,
                'data'    => $updated ? $this->formatRequestPayload($updated) : null,
            ]);
        }

        flash('success', $message);
        redirect('hr/requests');
    }

    /**
     * @param array<string, mixed> $row
     * @return array<string, mixed>
     */
    private function formatRequestPayload(array $row): array
    {
        $first = trim((string) ($row['first_name'] ?? ''));
        $last = trim((string) ($row['last_name'] ?? ''));
        $fullName = trim($first . ' ' . $last);
        $type = (string) ($row['request_type'] ?? '');
        $status = (string) ($row['status'] ?? '');
        $isLeave = $type === REQUEST_TYPE_LEAVE;
        $attachmentMeta = $this->buildAttachmentMeta($row, 'employee');
        $reviewAttachmentMeta = $this->buildAttachmentMeta($row, 'review');

        $leaveDays = $row['leave_days'] ?? null;
        if ($leaveDays !== null && $leaveDays !== '') {
            $leaveDays = (float) $leaveDays;
            $leaveDays = fmod($leaveDays, 1.0) === 0.0
                ? (string) (int) $leaveDays
                : rtrim(rtrim(number_format($leaveDays, 1, '.', ''), '0'), '.');
        } else {
            $leaveDays = null;
        }

        return array_merge([
            'id'                   => (int) $row['id'],
            'transaction_number'   => (string) ($row['transaction_number'] ?? ''),
            'employee_name'        => $fullName !== '' ? $fullName : 'Unnamed employee',
            'employee_number'      => (string) ($row['employee_number'] ?? ''),
            'department'           => (string) ($row['department'] ?? '—'),
            'position'             => (string) ($row['position'] ?? '—'),
            'request_type'         => $type,
            'request_type_label'   => EmployeeRequest::typeLabel($type),
            'status'               => $status,
            'status_label'         => EmployeeRequest::statusLabel($status),
            'reason'               => (string) ($row['reason'] ?? ''),
            'leave_type'           => (string) ($row['leave_type'] ?? ''),
            'leave_type_label'     => EmployeeRequest::leaveTypeLabel(
                isset($row['leave_type']) ? (string) $row['leave_type'] : null
            ),
            'leave_start_date'     => $this->formatDate($row['leave_start_date'] ?? null),
            'leave_end_date'       => $this->formatDate($row['leave_end_date'] ?? null),
            'leave_days'           => $leaveDays,
            'is_leave'             => $isLeave,
            'date_submitted'       => $this->formatDateTime($row['created_at'] ?? null),
            'date_submitted_iso'   => (string) ($row['created_at'] ?? ''),
            'decline_reason'       => (string) ($row['decline_reason'] ?? ''),
            'reviewed_at'          => $this->formatDateTime($row['reviewed_at'] ?? null),
            'is_pending'           => $status === REQUEST_STATUS_PENDING,
            'has_review_attachment'          => $reviewAttachmentMeta['has_attachment'],
            'review_attachment_name'         => $reviewAttachmentMeta['attachment_name'],
            'review_attachment_url'          => $reviewAttachmentMeta['attachment_url'],
            'review_attachment_preview_url'  => $reviewAttachmentMeta['attachment_preview_url'],
            'review_attachment_mime'         => $reviewAttachmentMeta['attachment_mime'],
            'review_attachment_type_label'   => $reviewAttachmentMeta['attachment_type_label'],
            'review_attachment_size'         => $reviewAttachmentMeta['attachment_size'],
            'review_attachment_size_label'   => $reviewAttachmentMeta['attachment_size_label'],
            'review_attachment_previewable'  => $reviewAttachmentMeta['attachment_previewable'],
            'review_attachment_preview_kind' => $reviewAttachmentMeta['attachment_preview_kind'],
        ], $attachmentMeta);
    }

    /**
     * Optional supporting document uploaded during approve/decline.
     *
     * @param-out ?string $path
     * @param-out ?string $name
     */
    private function storeOptionalReviewAttachment(?string &$path, ?string &$name): ?string
    {
        $path = null;
        $name = null;

        if (
            !isset($_FILES['review_attachment'])
            || !is_array($_FILES['review_attachment'])
            || (int) ($_FILES['review_attachment']['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE
        ) {
            return null;
        }

        $file = $_FILES['review_attachment'];
        $allowed = array_merge(ALLOWED_DOCUMENT_MIMES, ALLOWED_IMAGE_MIMES);
        $fileErrors = validateUploadedFile($file, $allowed, 5 * 1024 * 1024);
        if ($fileErrors !== []) {
            return $fileErrors[0] ?? 'Invalid supporting document.';
        }

        $dir = ensureUploadDirectory(UPLOAD_REQUEST_REVIEWS);
        $safeName = generateSafeFilename((string) ($file['name'] ?? 'review-attachment'));
        $dest = $dir . DIRECTORY_SEPARATOR . $safeName;
        if (!move_uploaded_file((string) $file['tmp_name'], $dest)) {
            return 'Unable to save the supporting document. Please try again.';
        }

        $path = UPLOAD_REQUEST_REVIEWS . '/' . $safeName;
        $name = (string) ($file['name'] ?? $safeName);

        return null;
    }

    /**
     * @param array<string, mixed> $row
     * @return array{
     *   has_attachment: bool,
     *   attachment_name: string,
     *   attachment_url: ?string,
     *   attachment_preview_url: ?string,
     *   attachment_mime: ?string,
     *   attachment_type_label: ?string,
     *   attachment_size: ?int,
     *   attachment_size_label: ?string,
     *   attachment_previewable: bool,
     *   attachment_preview_kind: ?string
     * }
     */
    private function buildAttachmentMeta(array $row, string $kind = 'employee'): array
    {
        $empty = [
            'has_attachment'          => false,
            'attachment_name'         => $kind === 'review' ? 'HR supporting document' : 'Supporting document',
            'attachment_url'          => null,
            'attachment_preview_url'  => null,
            'attachment_mime'         => null,
            'attachment_type_label'   => null,
            'attachment_size'         => null,
            'attachment_size_label'   => null,
            'attachment_previewable'  => false,
            'attachment_preview_kind' => null,
        ];

        $pathKey = $kind === 'review' ? 'review_attachment_path' : 'attachment_path';
        $nameKey = $kind === 'review' ? 'review_attachment_name' : 'attachment_name';

        if (trim((string) ($row[$pathKey] ?? '')) === '') {
            return $empty;
        }

        $id = (int) ($row['id'] ?? 0);
        $name = trim((string) ($row[$nameKey] ?? ''));
        if ($name === '') {
            $name = $empty['attachment_name'];
        }

        $file = $this->resolveAttachmentFile($row, $kind);
        $mime = $file['mime'] ?? $this->guessMimeFromName($name);
        $size = $file['size'] ?? null;
        $previewable = $this->isPreviewableMime($mime);
        $previewKind = $this->previewKindForMime($mime);

        $downloadUrl = null;
        if ($id > 0) {
            $downloadUrl = url('hr/requests/attachment/' . $id);
            if ($kind === 'review') {
                $downloadUrl .= (str_contains($downloadUrl, '?') ? '&' : '?') . 'kind=review';
            }
        }
        $previewUrl = ($previewable && $downloadUrl !== null)
            ? $downloadUrl . (str_contains($downloadUrl, '?') ? '&' : '?') . 'inline=1'
            : null;

        return [
            'has_attachment'          => true,
            'attachment_name'         => $name,
            'attachment_url'          => $downloadUrl,
            'attachment_preview_url'  => $previewUrl,
            'attachment_mime'         => $mime,
            'attachment_type_label'   => $this->typeLabelForAttachment($name, $mime),
            'attachment_size'         => $size,
            'attachment_size_label'   => $size !== null ? $this->formatFileSize($size) : null,
            'attachment_previewable'  => $previewable,
            'attachment_preview_kind' => $previewKind,
        ];
    }

    /**
     * @param array<string, mixed> $row
     * @return array{absolute: string, basename: string, mime: string, size: int}|null
     */
    private function resolveAttachmentFile(array $row, string $kind = 'employee'): ?array
    {
        $pathKey = $kind === 'review' ? 'review_attachment_path' : 'attachment_path';
        $nameKey = $kind === 'review' ? 'review_attachment_name' : 'attachment_name';
        $relative = trim((string) ($row[$pathKey] ?? ''));
        if ($relative === '') {
            return null;
        }

        $normalized = ltrim(str_replace(['\\', "\0"], ['/', ''], $relative), '/');
        // Block directory traversal
        if ($normalized === '' || str_contains($normalized, '..')) {
            return null;
        }

        $allowedPrefix = $kind === 'review' ? UPLOAD_REQUEST_REVIEWS . '/' : UPLOAD_REQUEST_FORMS . '/';
        if (!str_starts_with($normalized, $allowedPrefix) && !str_starts_with($normalized, ltrim($allowedPrefix, '/'))) {
            // Accept either "storage/..." or absolute-relative under root without forcing prefix if path is already safe.
            // Still require the known upload folder segment.
            $segment = $kind === 'review' ? 'request_reviews/' : 'request_forms/';
            if (!str_contains($normalized, $segment)) {
                return null;
            }
        }

        $absolute = ROOT_PATH . '/' . $normalized;
        $realBase = realpath(ROOT_PATH);
        $realFile = realpath($absolute);

        if (
            $realBase === false
            || $realFile === false
            || !is_file($realFile)
            || !str_starts_with($realFile, $realBase)
        ) {
            return null;
        }

        $mime = mime_content_type($realFile) ?: $this->guessMimeFromName((string) ($row[$nameKey] ?? basename($realFile)));
        $size = (int) filesize($realFile);

        return [
            'absolute' => $realFile,
            'basename' => basename($realFile),
            'mime'     => $mime ?: 'application/octet-stream',
            'size'     => max(0, $size),
        ];
    }

    private function isPreviewableMime(?string $mime): bool
    {
        $mime = strtolower(trim((string) $mime));
        if ($mime === '') {
            return false;
        }

        return in_array($mime, [
            'application/pdf',
            'image/jpeg',
            'image/jpg',
            'image/png',
            'image/webp',
            'image/gif',
        ], true);
    }

    private function previewKindForMime(?string $mime): ?string
    {
        $mime = strtolower(trim((string) $mime));
        if ($mime === 'application/pdf') {
            return 'pdf';
        }
        if (str_starts_with($mime, 'image/')) {
            return 'image';
        }

        return null;
    }

    private function typeLabelForAttachment(string $name, ?string $mime): string
    {
        $ext = strtoupper(pathinfo($name, PATHINFO_EXTENSION));
        if ($ext !== '') {
            return $ext;
        }

        $mime = strtolower(trim((string) $mime));
        return match (true) {
            $mime === 'application/pdf' => 'PDF',
            $mime === 'image/jpeg', $mime === 'image/jpg' => 'JPG',
            $mime === 'image/png' => 'PNG',
            $mime === 'image/webp' => 'WEBP',
            $mime === 'image/gif' => 'GIF',
            default => 'File',
        };
    }

    private function guessMimeFromName(string $name): string
    {
        $ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));

        return match ($ext) {
            'pdf'  => 'application/pdf',
            'jpg', 'jpeg' => 'image/jpeg',
            'png'  => 'image/png',
            'webp' => 'image/webp',
            'gif'  => 'image/gif',
            'doc'  => 'application/msword',
            'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            'xls'  => 'application/vnd.ms-excel',
            'xlsx' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'zip'  => 'application/zip',
            default => 'application/octet-stream',
        };
    }

    private function formatFileSize(int $bytes): string
    {
        if ($bytes < 1024) {
            return $bytes . ' B';
        }
        if ($bytes < 1024 * 1024) {
            return rtrim(rtrim(number_format($bytes / 1024, 1, '.', ''), '0'), '.') . ' KB';
        }

        return rtrim(rtrim(number_format($bytes / (1024 * 1024), 1, '.', ''), '0'), '.') . ' MB';
    }

    private function formatDate(mixed $value): string
    {
        if ($value === null || $value === '') {
            return '';
        }
        $ts = strtotime((string) $value);

        return $ts ? date('M j, Y', $ts) : '';
    }

    private function formatDateTime(mixed $value): string
    {
        if ($value === null || $value === '') {
            return '';
        }
        $ts = strtotime((string) $value);

        return $ts ? date('M j, Y g:i A', $ts) : '';
    }

    private function wantsJson(): bool
    {
        $accept = (string) ($_SERVER['HTTP_ACCEPT'] ?? '');
        $xhr = strtolower((string) ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '')) === 'xmlhttprequest';

        return $xhr || str_contains($accept, 'application/json');
    }

    private function deleteRequestUploadFile(string $relativePath): void
    {
        $relative = str_replace(['\\', "\0"], ['/', ''], trim($relativePath));
        if (
            $relative === ''
            || str_contains($relative, '..')
        ) {
            return;
        }

        $absolute = ROOT_PATH . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relative);
        if (is_file($absolute)) {
            @unlink($absolute);
        }
    }

    private function logRequestDeletionEvent(string $phase, string $detail): void
    {
        try {
            $dir = ROOT_PATH . '/storage/logs';
            if (!is_dir($dir)) {
                @mkdir($dir, 0755, true);
            }
            @file_put_contents(
                $dir . '/request-deletions.log',
                '[' . date('Y-m-d H:i:s') . "] {$phase}: {$detail}" . PHP_EOL,
                FILE_APPEND | LOCK_EX
            );
        } catch (Throwable) {
            // ignore
        }
    }
}
