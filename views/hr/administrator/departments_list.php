<?php
/**
 * @var list<array<string, mixed>> $departments
 * @var array<string, mixed>|null $pagination
 * @var string $deptSearch
 */
$departments = $departments ?? [];
$deptSearch = $deptSearch ?? '';
$hasRows = !empty($departments);
?>

<?php if (!empty($pagination) && (int) ($pagination['total'] ?? 0) > 0): ?>
    <div class="table-meta">
        <span>
            Showing
            <strong><?= (int) $pagination['from'] ?>–<?= (int) $pagination['to'] ?></strong>
            of
            <strong><?= (int) $pagination['total'] ?></strong>
            departments
        </span>
    </div>
<?php else: ?>
    <div class="table-meta is-empty" hidden></div>
<?php endif; ?>

<div class="table-responsive employee-table-wrap">
    <table class="table align-middle employee-table mb-0">
        <thead>
            <tr>
                <th scope="col">Department Name</th>
                <th scope="col">Code</th>
                <th scope="col">Employees</th>
                <th scope="col">Date Created</th>
                <th class="employee-col-actions" scope="col">Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php if (!$hasRows): ?>
                <tr class="employee-empty-row">
                    <td colspan="5" class="text-center py-5">
                        <div class="employee-empty-icon" aria-hidden="true">
                            <i class="bi bi-building"></i>
                        </div>
                        <?php if ($deptSearch !== ''): ?>
                            <h5>No departments match your search</h5>
                            <small class="text-muted">Try another name or code.</small>
                        <?php else: ?>
                            <h5>No departments found</h5>
                            <small class="text-muted">Click “Add Department” to create one.</small>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php else: ?>
                <?php foreach ($departments as $dept): ?>
                    <?php
                        $id = (int) ($dept['id'] ?? 0);
                        $name = (string) ($dept['name'] ?? '');
                        $code = trim((string) ($dept['code'] ?? ''));
                        $empCount = (int) ($dept['employee_count'] ?? 0);
                        $created = !empty($dept['created_at'])
                            ? date('M j, Y', strtotime((string) $dept['created_at']))
                            : '—';
                    ?>
                    <tr class="employee-row-item">
                        <td data-label="Department Name">
                            <strong><?= e($name) ?></strong>
                        </td>
                        <td data-label="Code">
                            <?= $code !== '' ? e($code) : '—' ?>
                        </td>
                        <td data-label="Employees"><?= $empCount ?></td>
                        <td data-label="Date Created"><?= e($created) ?></td>
                        <td class="employee-col-actions" data-label="Actions">
                            <div class="employee-actions" role="group" aria-label="Department actions">
                                <button
                                    type="button"
                                    class="emp-action-btn emp-action-btn--edit"
                                    title="Edit"
                                    aria-label="Edit <?= e($name) ?>"
                                    data-dept-edit
                                    data-id="<?= $id ?>"
                                    data-name="<?= e($name) ?>"
                                    data-code="<?= e($code) ?>">
                                    <i class="bi bi-pencil" aria-hidden="true"></i>
                                    <span class="emp-action-label">Edit</span>
                                </button>
                                <button
                                    type="button"
                                    class="emp-action-btn emp-action-btn--delete"
                                    title="Delete"
                                    aria-label="Delete <?= e($name) ?>"
                                    data-dept-delete
                                    data-id="<?= $id ?>"
                                    data-name="<?= e($name) ?>"
                                    data-employees="<?= $empCount ?>">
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

<div data-depts-pagination>
    <?php
    $paginationQuery = array_filter([
        'tab'         => 'departments',
        'dept_search' => $deptSearch,
    ], static fn ($v) => $v !== null && $v !== '');
    $paginationBase = 'hr/administrator';
    $paginationNoun = 'departments';
    require VIEWS_PATH . '/partials/pagination.php';
    ?>
</div>
