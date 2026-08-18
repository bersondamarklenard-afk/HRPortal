<?php
/**
 * Pending email-only registrations partial.
 *
 * @var list<array<string, mixed>> $pending
 * @var array<string, mixed>|null  $pagination
 * @var string                     $search
 */
$pending = $pending ?? [];
$search = $search ?? '';
$hasRows = !empty($pending);
$hasFilters = $search !== '';
$csrfToken = csrfToken();
?>

<?php if (!empty($pagination) && (int) ($pagination['total'] ?? 0) > 0): ?>
    <div class="table-meta" data-employees-meta>
        <span>
            Showing
            <strong><?= (int) $pagination['from'] ?>–<?= (int) $pagination['to'] ?></strong>
            of
            <strong><?= (int) $pagination['total'] ?></strong>
            pending registration<?= (int) $pagination['total'] === 1 ? '' : 's' ?>
        </span>
    </div>
<?php else: ?>
    <div class="table-meta is-empty" data-employees-meta hidden></div>
<?php endif; ?>

<div class="table-responsive employee-table-wrap" data-employees-table-wrap>
    <table class="table align-middle employee-table mb-0">
        <thead>
            <tr>
                <th scope="col">Registered Email</th>
                <th scope="col">Registration Date</th>
                <th scope="col">Last Sent</th>
                <th scope="col">Registration Status</th>
                <th scope="col">Invitation Status</th>
                <th class="employee-col-actions" scope="col">Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php if (!$hasRows): ?>
                <tr class="employee-empty-row">
                    <td colspan="6" class="text-center py-5">
                        <div class="employee-empty-icon" aria-hidden="true">
                            <i class="bi bi-envelope-open"></i>
                        </div>
                        <?php if ($hasFilters): ?>
                            <h5>No pending registrations match your search</h5>
                            <small class="text-muted">Try a different email or clear the search.</small>
                        <?php else: ?>
                            <h5>No Pending Registrations</h5>
                            <small class="text-muted">
                                Email-only registrations appear here until employees complete their profiles.
                            </small>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php else: ?>
                <?php foreach ($pending as $row): ?>
                    <?php
                        $email = (string) ($row['email'] ?? '');
                        $created = (string) ($row['created_at'] ?? '');
                        $createdLabel = $created !== ''
                            ? date('M j, Y g:i A', strtotime($created))
                            : '—';
                        $sentAt = (string) ($row['invitation_sent_at'] ?? '');
                        $sentLabel = $sentAt !== ''
                            ? date('M j, Y g:i A', strtotime($sentAt))
                            : '—';
                        $inviteStatus = Employee::invitationDisplayStatus($row);
                        $inviteLabel = Employee::invitationStatusLabel($row);
                        $canResend = $inviteStatus !== INVITATION_STATUS_ACTIVATED;
                        $isPrimary = isPrimaryAdministratorEmail($email);
                        $deleteUrl = url('hr/employees/delete/' . (int) $row['id']);
                        $resendUrl = url('hr/employees/resend-invitation/' . (int) $row['id']);
                        $inviteClass = match ($inviteStatus) {
                            INVITATION_STATUS_SENT      => 'emp-invite--sent',
                            INVITATION_STATUS_ACTIVATED => 'emp-invite--done',
                            INVITATION_STATUS_EXPIRED   => 'emp-invite--expired',
                            default                     => 'emp-invite--wait',
                        };
                    ?>
                    <tr class="employee-row-item">
                        <td data-label="Registered Email">
                            <strong><?= e($email) ?></strong>
                            <div class="text-muted small"><?= e((string) ($row['employee_number'] ?? '')) ?></div>
                        </td>
                        <td data-label="Registration Date">
                            <?= e($createdLabel) ?>
                        </td>
                        <td data-label="Last Sent">
                            <?= e($sentLabel) ?>
                        </td>
                        <td data-label="Registration Status">
                            <span class="emp-status emp-status--pending">Awaiting profile</span>
                        </td>
                        <td data-label="Invitation Status">
                            <span class="emp-invite <?= e($inviteClass) ?>">
                                <?= e($inviteLabel) ?>
                            </span>
                            <?php if (!empty($row['invitation_last_error']) && $canResend): ?>
                                <div class="text-danger small mt-1" title="<?= e((string) $row['invitation_last_error']) ?>">
                                    Delivery issue
                                </div>
                            <?php endif; ?>
                        </td>
                        <td class="employee-col-actions" data-label="Actions">
                            <div class="employee-actions" role="group" aria-label="Pending registration actions">
                                <?php if (!$isPrimary): ?>
                                    <?php if ($canResend): ?>
                                        <form
                                            method="POST"
                                            action="<?= e($resendUrl) ?>"
                                            class="emp-inline-form"
                                            data-resend-invite>
                                            <input type="hidden" name="_token" value="<?= e($csrfToken) ?>">
                                            <button
                                                type="submit"
                                                class="emp-action-btn emp-action-btn--view"
                                                title="Resend invitation"
                                                aria-label="Resend invitation to <?= e($email) ?>">
                                                <i class="bi bi-envelope-arrow-up" aria-hidden="true"></i>
                                                <span class="emp-action-label">Resend</span>
                                            </button>
                                        </form>
                                    <?php endif; ?>
                                    <button
                                        type="button"
                                        class="emp-action-btn emp-action-btn--delete"
                                        title="Remove registration"
                                        aria-label="Remove <?= e($email) ?>"
                                        data-delete-employee
                                        data-delete-url="<?= e($deleteUrl) ?>"
                                        data-delete-name="<?= e($email) ?>"
                                        data-delete-email="<?= e($email) ?>">
                                        <i class="bi bi-trash" aria-hidden="true"></i>
                                        <span class="emp-action-label">Remove</span>
                                    </button>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<div data-employees-pagination>
    <?php
    $paginationQuery = array_filter([
        'tab'    => 'pending',
        'search' => $search,
    ], static fn ($v) => $v !== null && $v !== '');
    $paginationBase = 'hr/employees';
    $paginationNoun = 'registrations';
    require VIEWS_PATH . '/partials/pagination.php';
    ?>
</div>
