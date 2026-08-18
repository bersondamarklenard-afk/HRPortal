<?php

declare(strict_types=1);

/**
 * Employee self-service requests (own records only).
 */
class EmployeeRequestPortalController extends EmployeePortalController
{
    private const PER_PAGE = 10;

    public function index(): void
    {
        $employee = $this->requireEmployeeProfile();
        $employeeId = (int) $employee['id'];

        $search = trim((string) ($_GET['search'] ?? ''));
        $type = trim((string) ($_GET['type'] ?? ''));
        $status = trim((string) ($_GET['status'] ?? ''));
        $sort = trim((string) ($_GET['sort'] ?? 'newest'));
        if ($sort !== 'oldest') {
            $sort = 'newest';
        }
        $page = max(1, (int) ($_GET['page'] ?? 1));

        $result = (new EmployeeRequest())->paginateForEmployee(
            $employeeId,
            $search !== '' ? $search : null,
            $type !== '' ? $type : null,
            $status !== '' ? $status : null,
            $sort,
            $page,
            self::PER_PAGE
        );

        $viewData = [
            'requests'         => $result['items'],
            'pagination'       => $result,
            'search'           => $search,
            'type'             => $type,
            'status'           => $status,
            'sort'             => $sort,
            'requestTypes'     => REQUEST_TYPES,
            'requestStatuses'  => REQUEST_STATUSES,
            'leaveTypes'       => LEAVE_TYPES,
            'csrfToken'        => csrfToken(),
        ];

        if (isset($_GET['partial']) && (string) $_GET['partial'] === '1') {
            view('employee/requests/list', $viewData);
            return;
        }

        $this->renderPortal('employee/requests/index', $employee, array_merge($viewData, [
            'pageTitle' => 'My Requests',
        ]));
    }

    public function store(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            redirect('employee/requests');
        }

        $employee = $this->requireEmployeeProfile();

        // Defense in depth: only the employee workspace may submit requests (HR reviews them).
        if (!isActingAsEmployee()) {
            $wantsJson = strtolower((string) ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '')) === 'xmlhttprequest'
                || str_contains((string) ($_SERVER['HTTP_ACCEPT'] ?? ''), 'application/json');
            if ($wantsJson) {
                $this->json([
                    'ok'      => false,
                    'message' => 'Administrators cannot submit employee requests while in Administrator workspace. Switch to Employee first.',
                ], 403);
            }
            flash('error', 'Administrators cannot submit employee requests while in Administrator workspace. Switch to Employee first.');
            redirect(isActingAsAdministrator() ? 'hr/requests' : 'employee/dashboard');
        }

        if (!validateCsrfToken($_POST['_token'] ?? null)) {
            flash('error', 'Invalid security token. Please try again.');
            redirect('employee/requests');
        }

        $type = trim((string) ($_POST['request_type'] ?? ''));
        $reason = trim((string) ($_POST['reason'] ?? ''));
        $leaveType = trim((string) ($_POST['leave_type'] ?? ''));
        $leaveStart = trim((string) ($_POST['leave_start_date'] ?? ''));
        $leaveEnd = trim((string) ($_POST['leave_end_date'] ?? ''));
        $leaveDays = trim((string) ($_POST['leave_days'] ?? ''));

        $wantsJson = strtolower((string) ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '')) === 'xmlhttprequest'
            || str_contains((string) ($_SERVER['HTTP_ACCEPT'] ?? ''), 'application/json');

        $respond = function (string $message, bool $ok, int $status = 200) use ($wantsJson): never {
            if ($wantsJson) {
                $this->json(['ok' => $ok, 'message' => $message], $ok ? $status : max($status, 400));
            }
            flash($ok ? 'success' : 'error', $message);
            redirect('employee/requests');
        };

        if (!isset(REQUEST_TYPES[$type])) {
            $respond('Please select a valid request type.', false, 422);
        }

        if ($reason === '') {
            $respond('Please provide a reason or notes for your request.', false, 422);
        }

        $data = [
            'employee_id'  => (int) $employee['id'],
            'request_type' => $type,
            'reason'       => $reason,
        ];

        $submitterUserId = (int) (authUserId() ?? 0);
        $ownerUserId = (int) ($employee['user_id'] ?? 0);
        $submitterRole = (string) (authUserRole() ?? '');
        $hrQueueVisible = EmployeeRequest::shouldShowInHrQueue($submitterRole, $ownerUserId, $submitterUserId);

        $data['submitted_by_user_id'] = $submitterUserId > 0 ? $submitterUserId : null;
        $data['hr_queue_visible'] = $hrQueueVisible ? 1 : 0;

        if ($type === REQUEST_TYPE_LEAVE) {
            if ($leaveType === '' || !isset(LEAVE_TYPES[$leaveType])) {
                $respond('Please select a leave type.', false, 422);
            }
            if ($leaveStart === '' || $leaveEnd === '') {
                $respond('Leave start and end dates are required.', false, 422);
            }
            $startTs = strtotime($leaveStart);
            $endTs = strtotime($leaveEnd);
            if ($startTs === false || $endTs === false) {
                $respond('Invalid leave dates provided.', false, 422);
            }

            $startDate = date('Y-m-d', $startTs);
            $endDate = date('Y-m-d', $endTs);
            $today = date('Y-m-d');

            if ($startDate < $today) {
                $respond('The leave start date cannot be earlier than today.', false, 422);
            }
            if ($endDate < $startDate) {
                $respond('Leave end date cannot be earlier than the start date.', false, 422);
            }

            $data['leave_type'] = $leaveType;
            $data['leave_start_date'] = $startDate;
            $data['leave_end_date'] = $endDate;
            if ($leaveDays !== '' && is_numeric($leaveDays)) {
                $data['leave_days'] = (float) $leaveDays;
            } else {
                $data['leave_days'] = max(1, (int) floor((strtotime($endDate) - strtotime($startDate)) / 86400) + 1);
            }
        }

        // Optional supporting attachment
        if (isset($_FILES['attachment']) && is_array($_FILES['attachment'])
            && (int) ($_FILES['attachment']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            $file = $_FILES['attachment'];
            $allowed = array_merge(ALLOWED_DOCUMENT_MIMES, ALLOWED_IMAGE_MIMES);
            $fileErrors = validateUploadedFile($file, $allowed, 5 * 1024 * 1024);
            if ($fileErrors !== []) {
                $respond($fileErrors[0] ?? 'Invalid attachment.', false, 422);
            }

            $dir = ensureUploadDirectory(UPLOAD_REQUEST_FORMS);
            $safeName = generateSafeFilename((string) ($file['name'] ?? 'attachment'));
            $dest = $dir . DIRECTORY_SEPARATOR . $safeName;
            if (!move_uploaded_file((string) $file['tmp_name'], $dest)) {
                $respond('Unable to save the attachment. Please try again.', false, 500);
            }
            $data['attachment_path'] = UPLOAD_REQUEST_FORMS . '/' . $safeName;
            $data['attachment_name'] = (string) ($file['name'] ?? $safeName);
        }

        try {
            $model = new EmployeeRequest();
            $requestId = $model->create($data);
            $request = $model->findById($requestId);
            if ($request !== null && $hrQueueVisible) {
                (new NotificationService())->newEmployeeRequest($employee, $request);
            } elseif ($request === null && $hrQueueVisible) {
                (new NotificationService())->newEmployeeRequest($employee, [
                    'id'           => $requestId,
                    'request_type' => $type,
                ]);
            }
            $respond('Your request was submitted successfully.', true);
        } catch (InvalidArgumentException $e) {
            $respond($e->getMessage() !== '' ? $e->getMessage() : 'Unable to submit your request.', false, 403);
        } catch (Exception) {
            $respond('Unable to submit your request. Please try again.', false, 500);
        }
    }

    public function show(string $id): void
    {
        $employee = $this->requireEmployeeProfile();
        $request = (new EmployeeRequest())->findForEmployee((int) $id, (int) $employee['id']);

        if ($request === null) {
            $this->json(['ok' => false, 'message' => 'Request not found.'], 404);
        }

        $this->json([
            'ok'   => true,
            'data' => $this->formatPayload($request),
        ]);
    }

    public function attachment(string $id): void
    {
        $employee = $this->requireEmployeeProfile();
        $request = (new EmployeeRequest())->findForEmployee((int) $id, (int) $employee['id']);

        if ($request === null) {
            http_response_code(404);
            echo 'Attachment not found.';
            exit;
        }

        $kind = strtolower(trim((string) ($_GET['kind'] ?? 'employee')));
        if ($kind !== 'review') {
            $kind = 'employee';
        }

        $pathKey = $kind === 'review' ? 'review_attachment_path' : 'attachment_path';
        $nameKey = $kind === 'review' ? 'review_attachment_name' : 'attachment_name';
        $allowedFolder = $kind === 'review' ? UPLOAD_REQUEST_REVIEWS : UPLOAD_REQUEST_FORMS;

        $relative = trim((string) ($request[$pathKey] ?? ''));
        if ($relative === '') {
            http_response_code(404);
            echo 'No document available for download.';
            exit;
        }

        $relative = str_replace(['\\', "\0"], ['/', ''], $relative);
        if (str_contains($relative, '..') || !str_starts_with($relative, $allowedFolder . '/')) {
            http_response_code(404);
            echo 'Invalid document path.';
            exit;
        }

        $absolute = ROOT_PATH . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relative);
        if (!is_file($absolute)) {
            http_response_code(404);
            echo 'Document file is missing.';
            exit;
        }

        $downloadName = (string) ($request[$nameKey] ?? basename($relative));
        $downloadName = preg_replace('/[^\w.\- ()]+/u', '_', $downloadName) ?: 'document';

        header('Content-Type: application/octet-stream');
        header('Content-Disposition: attachment; filename="' . $downloadName . '"');
        header('Content-Length: ' . (string) filesize($absolute));
        header('X-Content-Type-Options: nosniff');
        readfile($absolute);
        exit;
    }

    /**
     * @param array<string, mixed> $request
     * @return array<string, mixed>
     */
    private function formatPayload(array $request): array
    {
        $id = (int) ($request['id'] ?? 0);
        $status = (string) ($request['status'] ?? '');
        $hasAttachment = trim((string) ($request['attachment_path'] ?? '')) !== '';
        $hasReviewAttachment = trim((string) ($request['review_attachment_path'] ?? '')) !== '';
        // Download: own supporting file always; HR review doc when present (after decision).
        $canDownload = $hasAttachment;
        $canDownloadReview = $hasReviewAttachment && $status !== REQUEST_STATUS_PENDING;

        return [
            'id'                 => $id,
            'transaction_number' => (string) ($request['transaction_number'] ?? ''),
            'request_type'       => (string) ($request['request_type'] ?? ''),
            'type_label'         => EmployeeRequest::typeLabel((string) ($request['request_type'] ?? '')),
            'status'             => $status,
            'status_label'       => EmployeeRequest::statusLabel($status),
            'reason'             => (string) ($request['reason'] ?? ''),
            'leave_type'         => (string) ($request['leave_type'] ?? ''),
            'leave_type_label'   => EmployeeRequest::leaveTypeLabel($request['leave_type'] ?? null),
            'leave_start_date'   => !empty($request['leave_start_date'])
                ? date('M j, Y', strtotime((string) $request['leave_start_date']))
                : '',
            'leave_end_date'     => !empty($request['leave_end_date'])
                ? date('M j, Y', strtotime((string) $request['leave_end_date']))
                : '',
            'leave_days'         => $request['leave_days'] ?? null,
            'decline_reason'     => (string) ($request['decline_reason'] ?? ''),
            'created_at'         => !empty($request['created_at'])
                ? date('M j, Y · g:i A', strtotime((string) $request['created_at']))
                : '—',
            'updated_at'         => !empty($request['updated_at'])
                ? date('M j, Y · g:i A', strtotime((string) $request['updated_at']))
                : null,
            'reviewed_at'        => !empty($request['reviewed_at'])
                ? date('M j, Y · g:i A', strtotime((string) $request['reviewed_at']))
                : null,
            'attachment_name'    => (string) ($request['attachment_name'] ?? 'Document'),
            'attachment_url'     => $canDownload
                ? url('employee/requests/attachment/' . $id)
                : null,
            'has_attachment'     => $hasAttachment,
            'review_attachment_name' => (string) ($request['review_attachment_name'] ?? 'HR supporting document'),
            'review_attachment_url'  => $canDownloadReview
                ? url('employee/requests/attachment/' . $id . '?kind=review')
                : null,
            'has_review_attachment'  => $canDownloadReview,
            'is_approved'        => $status === REQUEST_STATUS_APPROVED,
        ];
    }
}
