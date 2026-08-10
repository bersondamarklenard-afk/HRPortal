<?php
/**
 * Requests list results partial (meta + table + pagination).
 *
 * @var list<array<string, mixed>> $requests
 * @var array<string, mixed>|null  $pagination
 * @var string                     $search
 * @var string                     $type
 * @var string                     $status
 * @var string                     $sort
 */
$requests = $requests ?? [];
$search = $search ?? '';
$type = $type ?? '';
$status = $status ?? '';
$sort = $sort ?? 'newest';
$hasRows = !empty($requests);
$hasFilters = $search !== '' || $type !== '' || $status !== '';
?>

<?php if (!empty($pagination) && (int) ($pagination['total'] ?? 0) > 0): ?>
    <div class="table-meta" data-requests-meta>
        <span>
            Showing
            <strong><?= (int) $pagination['from'] ?>–<?= (int) $pagination['to'] ?></strong>
            of
            <strong><?= (int) $pagination['total'] ?></strong>
            requests
        </span>
    </div>
<?php else: ?>
    <div class="table-meta is-empty" data-requests-meta hidden></div>
<?php endif; ?>

<div class="table-responsive employee-table-wrap request-table-wrap" data-requests-table-wrap>
    <table class="table align-middle employee-table request-table mb-0">
        <thead>
            <tr>
                <th scope="col">Transaction No.</th>
                <th scope="col">Employee Name</th>
                <th scope="col">Department</th>
                <th scope="col">Request Type</th>
                <th scope="col">Date Submitted</th>
                <th scope="col">Status</th>
                <th class="employee-col-actions" scope="col">Action</th>
            </tr>
        </thead>
        <tbody>
            <?php if (!$hasRows): ?>
                <tr class="employee-empty-row">
                    <td colspan="7" class="text-center py-5">
                        <div class="employee-empty-icon" aria-hidden="true">
                            <i class="bi bi-file-earmark-text"></i>
                        </div>
                        <?php if ($hasFilters): ?>
                            <h5>No requests match your filters</h5>
                            <small class="text-muted">
                                Try a different search, type, or status.
                            </small>
                        <?php else: ?>
                            <h5>No employee requests have been submitted.</h5>
                            <small class="text-muted">
                                Requests submitted by employees will appear here for review.
                            </small>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php else: ?>
                <?php foreach ($requests as $item): ?>
                    <?php
                        $fullName = trim(($item['first_name'] ?? '') . ' ' . ($item['last_name'] ?? ''));
                        $reqId = (int) ($item['id'] ?? 0);
                        $txn = trim((string) ($item['transaction_number'] ?? ''));
                        if ($txn === '') {
                            $txn = '—';
                        }
                        $reqType = (string) ($item['request_type'] ?? '');
                        $reqStatus = (string) ($item['status'] ?? '');
                        $statusClass = match ($reqStatus) {
                            REQUEST_STATUS_APPROVED => 'request-status--approved',
                            REQUEST_STATUS_DECLINED => 'request-status--declined',
                            default => 'request-status--pending',
                        };
                        $submitted = !empty($item['created_at'])
                            ? date('M j, Y', strtotime((string) $item['created_at']))
                            : '—';
                    ?>
                    <tr class="employee-row-item" data-request-row data-request-id="<?= $reqId ?>">
                        <td data-label="Transaction No.">
                            <span class="request-txn" title="<?= e($txn) ?>"><?= e($txn) ?></span>
                        </td>
                        <td data-label="Employee Name">
                            <strong><?= e($fullName !== '' ? $fullName : 'Unnamed') ?></strong>
                        </td>
                        <td data-label="Department">
                            <?= e((string) ($item['department'] ?? '—')) ?>
                        </td>
                        <td data-label="Request Type">
                            <?= e(EmployeeRequest::typeLabel($reqType)) ?>
                        </td>
                        <td data-label="Date Submitted">
                            <?= e($submitted) ?>
                        </td>
                        <td data-label="Status">
                            <span class="request-status <?= e($statusClass) ?>">
                                <?= e(EmployeeRequest::statusLabel($reqStatus)) ?>
                            </span>
                        </td>
                        <td class="employee-col-actions" data-label="Action">
                            <div class="employee-actions" role="group" aria-label="Request actions">
                                <button
                                    type="button"
                                    class="emp-action-btn emp-action-btn--view"
                                    title="View details"
                                    aria-label="View request <?= e($txn) ?>"
                                    data-request-view
                                    data-request-id="<?= $reqId ?>">
                                    <i class="bi bi-eye" aria-hidden="true"></i>
                                    <span class="emp-action-label">View</span>
                                </button>
                                <button
                                    type="button"
                                    class="emp-action-btn emp-action-btn--delete"
                                    title="Delete request"
                                    aria-label="Delete request <?= e($txn) ?>"
                                    data-request-delete
                                    data-request-id="<?= $reqId ?>"
                                    data-request-txn="<?= e($txn) ?>"
                                    data-request-employee="<?= e($fullName !== '' ? $fullName : 'Unnamed') ?>"
                                    data-request-type="<?= e(EmployeeRequest::typeLabel($reqType)) ?>"
                                    data-request-label="<?= e(($txn !== '—' ? $txn . ' · ' : '') . ($fullName !== '' ? $fullName : 'Unnamed')) ?>">
                                    <i class="bi bi-trash" aria-hidden="true"></i>
                                    <span class="emp-action-label">Delete</span>
                                </button>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<div data-requests-pagination>
    <?php
    $paginationQuery = array_filter([
        'search' => $search,
        'type'   => $type,
        'status' => $status,
        'sort'   => $sort !== 'newest' ? $sort : '',
    ], static fn ($v) => $v !== null && $v !== '');
    $paginationBase = 'hr/requests';
    $paginationNoun = 'requests';
    require VIEWS_PATH . '/partials/pagination.php';
    ?>
</div>
