<?php
/**
 * Employee list results partial (meta + table + pagination).
 * Includes employees with system roles Administrator (hr) and Employee.
 *
 * @var list<array<string, mixed>> $employees
 * @var array<string, mixed>|null  $pagination
 * @var string                     $search
 * @var string                     $department
 * @var string                     $role
 */
$employees = $employees ?? [];
$search = $search ?? '';
$department = $department ?? '';
$role = $role ?? '';
$hasRows = !empty($employees);
$hasFilters = $search !== '' || $department !== '' || $role !== '';
?>

<?php if (!empty($pagination) && (int) ($pagination['total'] ?? 0) > 0): ?>
    <div class="table-meta" data-employees-meta>
        <span>
            Showing
            <strong><?= (int) $pagination['from'] ?>–<?= (int) $pagination['to'] ?></strong>
            of
            <strong><?= (int) $pagination['total'] ?></strong>
            employees
        </span>
    </div>
<?php else: ?>
    <div class="table-meta is-empty" data-employees-meta hidden></div>
<?php endif; ?>

<div class="table-responsive employee-table-wrap" data-employees-table-wrap>
    <table class="table align-middle employee-table mb-0">
        <thead>
            <tr>
                <th class="employee-col-avatar" scope="col"></th>
                <th scope="col">Employee Name</th>
                <th scope="col">Department</th>
                <th scope="col">Position</th>
                <th scope="col">Role</th>
                <th scope="col">Service</th>
                <th scope="col">Status</th>
                <th class="employee-col-actions" scope="col">Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php if (!$hasRows): ?>
                <tr class="employee-empty-row">
                    <td colspan="8" class="text-center py-5">
                        <div class="employee-empty-icon" aria-hidden="true">
                            <i class="bi bi-people"></i>
                        </div>
                        <?php if ($hasFilters): ?>
                            <h5>No employees match your filters</h5>
                            <small class="text-muted">
                                Try a different department, role, or clear the search to see more results.
                            </small>
                        <?php else: ?>
                            <h5>No Employee Found</h5>
                            <small class="text-muted">
                                Click “Add Employee” to register your first employee.
                            </small>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php else: ?>
                <?php foreach ($employees as $employee): ?>
                    <?php
                        $fullName = trim(
                            ($employee['first_name'] ?? '') . ' ' . ($employee['last_name'] ?? '')
                        );
                        $deleteUrl = url('hr/employees/delete/' . (int) $employee['id']);
                        $systemRole = (string) ($employee['role'] ?? ROLE_EMPLOYEE);
                        $isAdmin = $systemRole === ROLE_HR;
                        $roleLabel = $isAdmin ? 'Administrator' : 'Employee';
                        $email = (string) ($employee['email'] ?? '');
                        $isPrimary = isPrimaryAdministratorEmail($email);
                    ?>
                    <tr class="employee-row-item">
                        <td class="employee-col-avatar" data-label="">
                            <?php
                                $photoUrl = employeeProfilePhotoUrl($employee, 'hr');
                                $initial = strtoupper(substr((string) ($employee['first_name'] ?? '?'), 0, 1));
                            ?>
                            <div class="employee-avatar<?= $photoUrl ? ' has-photo' : '' ?>">
                                <?php if ($photoUrl): ?>
                                    <img src="<?= e($photoUrl) ?>" alt="">
                                <?php else: ?>
                                    <?= e($initial) ?>
                                <?php endif; ?>
                            </div>
                        </td>
                        <td data-label="Employee Name">
                            <strong><?= e($fullName) ?></strong>
                        </td>
                        <td data-label="Department">
                            <?= e($employee['department'] ?? 'N/A') ?>
                        </td>
                        <td data-label="Position">
                            <?= e($employee['position'] ?? 'N/A') ?>
                        </td>
                        <td data-label="Role">
                            <span class="emp-role <?= $isAdmin ? 'emp-role--admin' : 'emp-role--employee' ?>">
                                <?= e($roleLabel) ?>
                            </span>
                        </td>
                        <td data-label="Service">
                            <span class="employee-service">
                                <?= e(formatServiceLength($employee['date_hired'] ?? null)) ?>
                            </span>
                        </td>
                        <td data-label="Status">
                            <?php if (!empty($employee['is_active'])): ?>
                                <span class="emp-status emp-status--active">Active</span>
                            <?php else: ?>
                                <span class="emp-status emp-status--inactive">Inactive</span>
                            <?php endif; ?>
                        </td>
                        <td class="employee-col-actions" data-label="Actions">
                            <div class="employee-actions" role="group" aria-label="Employee actions">
                                <a
                                    href="<?= url('hr/employees/view/' . (int) $employee['id']) ?>"
                                    class="emp-action-btn emp-action-btn--view"
                                    title="View"
                                    aria-label="View <?= e($fullName) ?>">
                                    <i class="bi bi-eye" aria-hidden="true"></i>
                                    <span class="emp-action-label">View</span>
                                </a>
                                <?php if (!$isPrimary): ?>
                                    <a
                                        href="<?= url('hr/employees/edit/' . (int) $employee['id']) ?>"
                                        class="emp-action-btn emp-action-btn--edit"
                                        title="Edit"
                                        aria-label="Edit <?= e($fullName) ?>">
                                        <i class="bi bi-pencil" aria-hidden="true"></i>
                                        <span class="emp-action-label">Edit</span>
                                    </a>
                                    <button
                                        type="button"
                                        class="emp-action-btn emp-action-btn--delete"
                                        title="Delete"
                                        aria-label="Delete <?= e($fullName) ?>"
                                        data-delete-employee
                                        data-delete-url="<?= e($deleteUrl) ?>"
                                        data-delete-name="<?= e($fullName) ?>"
                                        data-delete-email="<?= e($email) ?>">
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

<div data-employees-pagination>
    <?php
    $paginationQuery = array_filter([
        'tab'        => 'employees',
        'search'     => $search,
        'department' => $department,
        'role'       => $role,
    ], static fn ($v) => $v !== null && $v !== '');
    $paginationBase = 'hr/employees';
    $paginationNoun = 'employees';
    require VIEWS_PATH . '/partials/pagination.php';
    ?>
</div>
