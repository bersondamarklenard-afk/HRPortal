<div class="page-header">
    <div>
        <h2>Employee Management</h2>
        <p>Manage employees and track pending email registrations.</p>
    </div>
    <button
        type="button"
        class="btn btn-primary add-btn"
        data-add-employee-open>
        <i class="bi bi-plus-circle me-2"></i>
        <span>Add Employee</span>
    </button>
</div>

<?php
$tab = ($tab ?? 'employees') === 'pending' ? 'pending' : 'employees';
$pendingCount = (int) ($pendingCount ?? 0);
?>

<div
    class="table-container emp-manage"
    data-employees-root
    data-active-tab="<?= e($tab) ?>"
    data-partial-url="<?= e(url('hr/employees')) ?>"
    data-realtime-url="<?= e(url('hr/realtime/employees')) ?>"
    data-csrf="<?= e(csrfToken()) ?>">

    <div class="admin-manage-tabs" role="tablist" aria-label="Employee management sections">
        <a
            href="<?= e(url('hr/employees')) ?>"
            class="admin-manage-tab<?= $tab === 'employees' ? ' is-active' : '' ?>"
            role="tab"
            aria-selected="<?= $tab === 'employees' ? 'true' : 'false' ?>"
            data-employees-tab="employees">
            <i class="bi bi-people" aria-hidden="true"></i>
            Employees
        </a>
        <a
            href="<?= e(url('hr/employees?tab=pending')) ?>"
            class="admin-manage-tab<?= $tab === 'pending' ? ' is-active' : '' ?>"
            role="tab"
            aria-selected="<?= $tab === 'pending' ? 'true' : 'false' ?>"
            data-employees-tab="pending">
            <i class="bi bi-hourglass-split" aria-hidden="true"></i>
            Pending Registrations
            <span
                class="emp-pending-badge<?= $pendingCount > 0 ? '' : ' is-empty' ?>"
                data-pending-count-badge
                <?= $pendingCount > 0 ? '' : ' hidden' ?>
                aria-label="<?= $pendingCount ?> pending">
                <?= $pendingCount ?>
            </span>
        </a>
    </div>

    <?php if ($tab === 'employees'): ?>
        <div class="admin-filter-panel" aria-label="Search and filter employees" data-employees-filters>
            <div class="admin-filter-row">
                <div class="search-wrapper admin-search-wrap">
                    <i class="bi bi-search" aria-hidden="true"></i>
                    <form
                        method="GET"
                        action="<?= url('hr/employees') ?>"
                        data-employees-search-form>
                        <input type="hidden" name="tab" value="employees">
                        <input type="hidden" name="department" value="<?= e($department ?? '') ?>" data-search-department>
                        <input type="hidden" name="role" value="<?= e($role ?? '') ?>" data-search-role>
                        <input
                            type="search"
                            name="search"
                            class="form-control"
                            placeholder="Search employee..."
                            value="<?= e($search ?? '') ?>"
                            aria-label="Search employees"
                            autocomplete="off"
                            data-employees-search>
                    </form>
                </div>

                <select
                    class="form-select filter-select admin-filter-select admin-filter-select--dept"
                    name="department"
                    aria-label="Filter by department"
                    data-employees-department-filter>
                    <option value="" <?= ($department ?? '') === '' ? 'selected' : '' ?>>All Departments</option>
                    <?php foreach ($departments as $dept): ?>
                        <option value="<?= e($dept) ?>" <?= ($department ?? '') === $dept ? 'selected' : '' ?>>
                            <?= e($dept) ?>
                        </option>
                    <?php endforeach; ?>
                </select>

                <select
                    class="form-select filter-select admin-filter-select"
                    name="role"
                    aria-label="Filter by system role"
                    data-employees-role-filter>
                    <option value="" <?= ($role ?? '') === '' ? 'selected' : '' ?>>All roles</option>
                    <option value="<?= e(ROLE_HR) ?>" <?= ($role ?? '') === ROLE_HR ? 'selected' : '' ?>>Administrator</option>
                    <option value="<?= e(ROLE_EMPLOYEE) ?>" <?= ($role ?? '') === ROLE_EMPLOYEE ? 'selected' : '' ?>>Employee</option>
                </select>
            </div>
        </div>

        <div class="employee-results" data-employees-results>
            <?php require VIEWS_PATH . '/hr/employees/list.php'; ?>
        </div>
    <?php else: ?>
        <div class="admin-filter-panel" aria-label="Search pending registrations" data-employees-filters>
            <div class="admin-filter-row">
                <div class="search-wrapper admin-search-wrap">
                    <i class="bi bi-search" aria-hidden="true"></i>
                    <form
                        method="GET"
                        action="<?= url('hr/employees') ?>"
                        data-employees-search-form>
                        <input type="hidden" name="tab" value="pending">
                        <input
                            type="search"
                            name="search"
                            class="form-control"
                            placeholder="Search by email..."
                            value="<?= e($search ?? '') ?>"
                            aria-label="Search pending registrations"
                            autocomplete="off"
                            data-employees-search>
                    </form>
                </div>
            </div>
        </div>

        <div class="employee-results" data-employees-results>
            <?php
            $pending = $pending ?? [];
            require VIEWS_PATH . '/hr/employees/pending_list.php';
            ?>
        </div>
    <?php endif; ?>

    <!-- Registration method chooser -->
    <div
        class="admin-form-modal"
        id="hrEmployeeMethodModal"
        hidden
        aria-hidden="true"
        data-employee-method-modal>
        <div class="admin-form-backdrop" data-method-modal-close tabindex="-1"></div>
        <div
            class="admin-form-dialog admin-form-dialog--method"
            role="dialog"
            aria-modal="true"
            aria-labelledby="hrEmployeeMethodTitle"
            tabindex="-1">
            <button
                type="button"
                class="admin-form-close"
                data-method-modal-close
                aria-label="Close">
                <i class="bi bi-x-lg" aria-hidden="true"></i>
            </button>
            <h2 class="admin-form-title" id="hrEmployeeMethodTitle">Add Employee</h2>
            <p class="emp-method-lead">
                Choose how you want to register this employee.
            </p>
            <div class="emp-method-options">
                <a
                    href="<?= e(url('hr/employees/create?method=email')) ?>"
                    class="emp-method-card emp-method-card--recommended">
                    <span class="emp-method-badge">Recommended</span>
                    <span class="emp-method-icon" aria-hidden="true">
                        <i class="bi bi-envelope-at"></i>
                    </span>
                    <span class="emp-method-title">Register by Email</span>
                    <span class="emp-method-desc">
                        Enter only the employee’s email. They complete their profile on first login.
                    </span>
                </a>
                <a
                    href="<?= e(url('hr/employees/create?method=full')) ?>"
                    class="emp-method-card">
                    <span class="emp-method-icon" aria-hidden="true">
                        <i class="bi bi-person-vcard"></i>
                    </span>
                    <span class="emp-method-title">Full HR Registration</span>
                    <span class="emp-method-desc">
                        Enter the complete profile on behalf of the employee. Best for those less comfortable with technology.
                    </span>
                </a>
            </div>
            <div class="admin-form-actions" style="margin-top: 1rem;">
                <button type="button" class="btn btn-light border" data-method-modal-close>
                    Cancel
                </button>
            </div>
        </div>
    </div>

    <!-- Delete confirmation modal -->
    <div
        class="confirm-modal"
        id="hrEmployeeDeleteModal"
        hidden
        aria-hidden="true"
        data-employee-delete-modal>
        <div class="confirm-modal-backdrop" data-delete-confirm-close tabindex="-1"></div>
        <div
            class="confirm-modal-dialog"
            role="alertdialog"
            aria-modal="true"
            aria-labelledby="hrEmployeeDeleteTitle"
            aria-describedby="hrEmployeeDeleteMessage"
            tabindex="-1">
            <button
                type="button"
                class="confirm-modal-x"
                data-delete-confirm-close
                aria-label="Close">
                <i class="bi bi-x-lg" aria-hidden="true"></i>
            </button>
            <div class="confirm-modal-icon" aria-hidden="true">
                <i class="bi bi-exclamation-triangle"></i>
            </div>
            <h2 class="confirm-modal-title" id="hrEmployeeDeleteTitle">Delete Employee?</h2>
            <p class="confirm-modal-message" id="hrEmployeeDeleteMessage">
                This employee record will be permanently deleted. This action cannot be undone.
            </p>
            <dl class="request-delete-summary" data-delete-confirm-summary>
                <div>
                    <dt>Employee Name</dt>
                    <dd data-delete-confirm-name>—</dd>
                </div>
                <div>
                    <dt>Email Address</dt>
                    <dd data-delete-confirm-email>—</dd>
                </div>
            </dl>
            <p class="admin-delete-warning" data-delete-confirm-warning>
                <strong>This action cannot be undone.</strong>
                Deleting this employee will permanently remove their profile and login access.
            </p>
            <p class="request-delete-password-error text-danger" data-delete-confirm-error hidden></p>
            <div class="confirm-modal-actions">
                <button
                    type="button"
                    class="btn confirm-btn-cancel"
                    data-delete-confirm-close>
                    Cancel
                </button>
                <button
                    type="button"
                    class="btn confirm-btn-danger"
                    data-delete-confirm-submit>
                    <span class="confirm-btn-label" data-delete-confirm-label>
                        <i class="bi bi-trash" aria-hidden="true"></i>
                        Confirm Delete
                    </span>
                    <span class="confirm-btn-loading" data-delete-confirm-loading hidden>
                        <span class="confirm-spinner" aria-hidden="true"></span>
                        Deleting…
                    </span>
                </button>
            </div>
        </div>
    </div>
</div>

<div class="request-toast" data-employees-toast hidden role="status" aria-live="polite"></div>

<script src="<?= asset('js/realtime.js') ?>"></script>
<script src="<?= asset('js/hr-employees.js') ?>"></script>
