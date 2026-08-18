<?php
/**
 * @var list<array<string, mixed>> $admins
 * @var array<string, mixed>|null $pagination
 * @var string $adminSearch
 * @var int $currentUserId
 */
$admins = $admins ?? [];
$adminSearch = $adminSearch ?? '';
$currentUserId = (int) ($currentUserId ?? 0);
$hasRows = !empty($admins);
?>

<?php if (!empty($pagination) && (int) ($pagination['total'] ?? 0) > 0): ?>
    <div class="table-meta">
        <span>
            Showing
            <strong><?= (int) $pagination['from'] ?>–<?= (int) $pagination['to'] ?></strong>
            of
            <strong><?= (int) $pagination['total'] ?></strong>
            administrators
        </span>
    </div>
<?php else: ?>
    <div class="table-meta is-empty" hidden></div>
<?php endif; ?>

<div class="table-responsive employee-table-wrap">
    <table class="table align-middle employee-table mb-0">
        <thead>
            <tr>
                <th scope="col">Administrator Name</th>
                <th scope="col">Email Address</th>
                <th scope="col">Role</th>
                <th scope="col">Status</th>
                <th scope="col">Date Created</th>
                <th class="employee-col-actions" scope="col">Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php if (!$hasRows): ?>
                <tr class="employee-empty-row">
                    <td colspan="6" class="text-center py-5">
                        <div class="employee-empty-icon" aria-hidden="true">
                            <i class="bi bi-shield-lock"></i>
                        </div>
                        <?php if ($adminSearch !== ''): ?>
                            <h5>No administrators match your search</h5>
                            <small class="text-muted">Try a different name or email.</small>
                        <?php else: ?>
                            <h5>No administrator accounts found</h5>
                            <small class="text-muted">Click “Add Administrator” to create one.</small>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php else: ?>
                <?php foreach ($admins as $admin): ?>
                    <?php
                        $id = (int) ($admin['id'] ?? 0);
                        $name = User::displayName($admin);
                        $email = (string) ($admin['email'] ?? '');
                        $position = trim((string) ($admin['position'] ?? ''));
                        $isActive = !empty($admin['is_active']);
                        $created = !empty($admin['created_at'])
                            ? date('M j, Y', strtotime((string) $admin['created_at']))
                            : '—';
                        $isSelf = $id === $currentUserId;
                        $isPrimary = isPrimaryAdministratorEmail($email);
                    ?>
                    <tr class="employee-row-item<?= $isPrimary ? ' is-primary-admin' : '' ?>" data-admin-row="<?= $id ?>">
                        <td data-label="Administrator Name">
                            <strong><?= e($name) ?></strong>
                            <?php if ($isPrimary): ?>
                                <span class="admin-primary-badge" title="System-protected account">Primary Administrator</span>
                            <?php elseif ($isSelf): ?>
                                <span class="admin-you-badge">You</span>
                            <?php endif; ?>
                        </td>
                        <td data-label="Email Address"><?= e($email) ?></td>
                        <td data-label="Role">
                            <?php if ($isPrimary): ?>
                                <span class="admin-role-badge admin-role-badge--primary">Primary Administrator</span>
                            <?php else: ?>
                                <span class="admin-role-badge">HR Administrator</span>
                            <?php endif; ?>
                        </td>
                        <td data-label="Status">
                            <?php if ($isActive): ?>
                                <span class="emp-status emp-status--active">Active</span>
                            <?php else: ?>
                                <span class="emp-status emp-status--inactive">Inactive</span>
                            <?php endif; ?>
                        </td>
                        <td data-label="Date Created"><?= e($created) ?></td>
                        <td class="employee-col-actions" data-label="Actions">
                            <div class="employee-actions" role="group" aria-label="Administrator actions">
                                <?php if ($isPrimary): ?>
                                    <button
                                        type="button"
                                        class="emp-action-btn emp-action-btn--edit is-disabled"
                                        title="The Primary Administrator account cannot be modified"
                                        aria-label="Edit unavailable for Primary Administrator"
                                        disabled
                                        data-admin-edit-locked>
                                        <i class="bi bi-shield-lock" aria-hidden="true"></i>
                                        <span class="emp-action-label">Protected</span>
                                    </button>
                                <?php else: ?>
                                    <button
                                        type="button"
                                        class="emp-action-btn emp-action-btn--edit"
                                        title="Edit"
                                        aria-label="Edit <?= e($name) ?>"
                                        data-admin-edit
                                        data-id="<?= $id ?>"
                                        data-name="<?= e($name) ?>"
                                        data-email="<?= e($email) ?>"
                                        data-active="<?= $isActive ? '1' : '0' ?>"
                                        data-is-self="<?= $isSelf ? '1' : '0' ?>"
                                        data-is-primary="0">
                                        <i class="bi bi-pencil" aria-hidden="true"></i>
                                        <span class="emp-action-label">Edit</span>
                                    </button>
                                <?php endif; ?>
                                <?php if ($isPrimary): ?>
                                    <span class="admin-action-protected-note" title="System-protected account">
                                        <i class="bi bi-info-circle" aria-hidden="true"></i>
                                        Protected account
                                    </span>
                                <?php elseif (!$isSelf): ?>
                                    <button
                                        type="button"
                                        class="emp-action-btn emp-action-btn--delete"
                                        title="Delete"
                                        aria-label="Delete <?= e($name) ?>"
                                        data-admin-delete
                                        data-id="<?= $id ?>"
                                        data-name="<?= e($name) ?>"
                                        data-email="<?= e($email) ?>"
                                        data-position="<?= e($position) ?>">
                                        <i class="bi bi-trash" aria-hidden="true"></i>
                                        <span class="emp-action-label">Delete</span>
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

<div data-admins-pagination>
    <?php
    $paginationQuery = array_filter([
        'tab'          => 'admins',
        'admin_search' => $adminSearch,
    ], static fn ($v) => $v !== null && $v !== '');
    $paginationBase = 'hr/administrator';
    $paginationNoun = 'administrators';
    require VIEWS_PATH . '/partials/pagination.php';
    ?>
</div>
