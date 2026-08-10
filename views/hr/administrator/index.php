<?php
/**
 * @var string $tab
 * @var list<array<string, mixed>> $admins
 * @var array<string, mixed> $adminPagination
 * @var string $adminSearch
 * @var list<array<string, mixed>> $departments
 * @var array<string, mixed> $deptPagination
 * @var string $deptSearch
 * @var int $currentUserId
 * @var string $csrfToken
 * @var list<array<string, mixed>> $hrmoCandidates
 */
$tab = ($tab ?? 'admins') === 'departments' ? 'departments' : 'admins';
$hrmoCandidatesJson = json_encode(
    $hrmoCandidates ?? [],
    JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE
);
if ($hrmoCandidatesJson === false) {
    $hrmoCandidatesJson = '[]';
}
?>

<div class="page-header">
    <div>
        <h2>Administrator Management</h2>
        <p>Manage administrator accounts and organizational departments.</p>
    </div>
</div>

<div
    class="admin-manage"
    data-admin-root
    data-csrf="<?= e($csrfToken ?? csrfToken()) ?>"
    data-base-url="<?= e(url('hr/administrator')) ?>"
    data-store-admin-url="<?= e(url('hr/administrator/admins/store')) ?>"
    data-update-admin-url="<?= e(url('hr/administrator/admins/update')) ?>"
    data-delete-admin-url="<?= e(url('hr/administrator/admins/delete')) ?>"
    data-store-dept-url="<?= e(url('hr/administrator/departments/store')) ?>"
    data-update-dept-url="<?= e(url('hr/administrator/departments/update')) ?>"
    data-delete-dept-url="<?= e(url('hr/administrator/departments/delete')) ?>"
    data-hrmo-candidates-url="<?= e(url('hr/administrator/hrmo-candidates')) ?>"
    data-hrmo-candidates="<?= e($hrmoCandidatesJson) ?>">

    <div class="admin-manage-tabs" role="tablist" aria-label="Administrator sections">
        <button
            type="button"
            class="admin-manage-tab<?= $tab === 'admins' ? ' is-active' : '' ?>"
            role="tab"
            aria-selected="<?= $tab === 'admins' ? 'true' : 'false' ?>"
            data-admin-tab="admins">
            <i class="bi bi-shield-lock" aria-hidden="true"></i>
            Administrators
        </button>
        <button
            type="button"
            class="admin-manage-tab<?= $tab === 'departments' ? ' is-active' : '' ?>"
            role="tab"
            aria-selected="<?= $tab === 'departments' ? 'true' : 'false' ?>"
            data-admin-tab="departments">
            <i class="bi bi-building" aria-hidden="true"></i>
            Departments
        </button>
    </div>

    <!-- Administrators panel -->
    <section
        class="table-container admin-manage-panel<?= $tab === 'admins' ? ' is-active' : '' ?>"
        data-admin-panel="admins"
        <?= $tab !== 'admins' ? 'hidden' : '' ?>>

        <div class="admin-manage-panel-header">
            <div>
                <h3>Administrator Accounts</h3>
                <p>Grant administrator access to existing HRMO employees and manage their accounts.</p>
            </div>
            <button type="button" class="btn btn-primary add-btn" data-admin-open-create>
                <i class="bi bi-plus-circle me-2" aria-hidden="true"></i>
                <span>Add Administrator</span>
            </button>
        </div>

        <div class="admin-filter-panel">
            <div class="admin-filter-row">
                <div class="search-wrapper admin-search-wrap">
                    <i class="bi bi-search" aria-hidden="true"></i>
                    <form method="GET" action="<?= url('hr/administrator') ?>" data-admin-search-form>
                        <input type="hidden" name="tab" value="admins">
                        <input
                            type="search"
                            name="admin_search"
                            class="form-control"
                            placeholder="Search name or email…"
                            value="<?= e($adminSearch ?? '') ?>"
                            aria-label="Search administrators"
                            autocomplete="off"
                            data-admin-search>
                    </form>
                </div>
            </div>
        </div>

        <div class="employee-results" data-admins-results>
            <?php
            $admins = $admins ?? [];
            $pagination = $adminPagination ?? null;
            $adminSearch = $adminSearch ?? '';
            $currentUserId = (int) ($currentUserId ?? 0);
            require VIEWS_PATH . '/hr/administrator/admins_list.php';
            ?>
        </div>
    </section>

    <!-- Departments panel -->
    <section
        class="table-container admin-manage-panel<?= $tab === 'departments' ? ' is-active' : '' ?>"
        data-admin-panel="departments"
        <?= $tab !== 'departments' ? 'hidden' : '' ?>>

        <div class="admin-manage-panel-header">
            <div>
                <h3>Departments</h3>
                <p>Maintain the list of departments used across employee records.</p>
            </div>
            <button type="button" class="btn btn-primary add-btn" data-dept-open-create>
                <i class="bi bi-plus-circle me-2" aria-hidden="true"></i>
                <span>Add Department</span>
            </button>
        </div>

        <div class="admin-filter-panel">
            <div class="admin-filter-row">
                <div class="search-wrapper admin-search-wrap">
                    <i class="bi bi-search" aria-hidden="true"></i>
                    <form method="GET" action="<?= url('hr/administrator') ?>" data-dept-search-form>
                        <input type="hidden" name="tab" value="departments">
                        <input
                            type="search"
                            name="dept_search"
                            class="form-control"
                            placeholder="Search department name or code…"
                            value="<?= e($deptSearch ?? '') ?>"
                            aria-label="Search departments"
                            autocomplete="off"
                            data-dept-search>
                    </form>
                </div>
            </div>
        </div>

        <div class="employee-results" data-depts-results>
            <?php
            $departments = $departments ?? [];
            $pagination = $deptPagination ?? null;
            $deptSearch = $deptSearch ?? '';
            require VIEWS_PATH . '/hr/administrator/departments_list.php';
            ?>
        </div>
    </section>

    <!-- Admin form modal -->
    <div class="admin-form-modal" id="hrAdminFormModal" hidden aria-hidden="true" data-admin-form-modal>
        <div class="admin-form-backdrop" data-admin-form-close tabindex="-1"></div>
        <div class="admin-form-dialog admin-form-dialog--admin" role="dialog" aria-modal="true" aria-labelledby="hrAdminFormTitle" tabindex="-1">
            <button type="button" class="admin-form-close" data-admin-form-close aria-label="Close">
                <i class="bi bi-x-lg" aria-hidden="true"></i>
            </button>
            <h2 class="admin-form-title" id="hrAdminFormTitle" data-admin-form-title>Add Administrator</h2>
            <form data-admin-form autocomplete="off">
                <input type="hidden" name="id" value="" data-admin-field-id>
                <input type="hidden" name="employee_id" value="" data-admin-field-employee-id>

                <!-- Create: select linked HRMO employee -->
                <div class="admin-form-grid" data-admin-create-section>
                    <div class="admin-form-field admin-form-full" data-admin-employee-picker>
                        <label for="adminEmployeeSearch">HRMO Employee <span class="text-danger">*</span></label>
                        <div class="admin-employee-picker">
                            <div class="admin-employee-picker-control">
                                <i class="bi bi-search" aria-hidden="true"></i>
                                <input
                                    type="search"
                                    id="adminEmployeeSearch"
                                    class="form-control"
                                    placeholder="Search by name, email, or employee ID…"
                                    autocomplete="off"
                                    aria-autocomplete="list"
                                    aria-controls="adminEmployeeListbox"
                                    aria-expanded="false"
                                    data-admin-employee-search>
                            </div>
                            <ul
                                class="admin-employee-picker-list"
                                id="adminEmployeeListbox"
                                role="listbox"
                                hidden
                                data-admin-employee-list></ul>
                        </div>
                        <p class="admin-form-empty" data-admin-employee-empty hidden>
                            No eligible HRMO employees are available. Only staff in the HRMO department who are not already administrators can be added.
                        </p>
                        <p class="admin-form-hint" data-admin-employee-hint>
                            Select an existing HRMO employee. Their account will be granted administrator access and remain linked to their employee record.
                        </p>
                    </div>

                    <div class="admin-form-field admin-form-full" data-admin-preview-fields hidden>
                        <label for="adminNamePreview">Full Name</label>
                        <input
                            type="text"
                            id="adminNamePreview"
                            class="form-control admin-form-readonly"
                            readonly
                            tabindex="-1"
                            aria-readonly="true"
                            data-admin-field-name-preview>
                    </div>
                    <div class="admin-form-field admin-form-full" data-admin-preview-fields hidden>
                        <label for="adminEmailPreview">Email Address</label>
                        <input
                            type="email"
                            id="adminEmailPreview"
                            class="form-control admin-form-readonly"
                            readonly
                            tabindex="-1"
                            aria-readonly="true"
                            data-admin-field-email-preview>
                    </div>
                    <div class="admin-form-field admin-form-full" data-admin-preview-fields hidden>
                        <label for="adminEmployeeNumberPreview">Employee ID</label>
                        <input
                            type="text"
                            id="adminEmployeeNumberPreview"
                            class="form-control admin-form-readonly"
                            readonly
                            tabindex="-1"
                            aria-readonly="true"
                            data-admin-field-employee-number>
                    </div>
                    <div class="admin-form-field admin-form-full" data-admin-create-extra>
                        <label for="adminPasswordCreate">
                            New Password
                            <small class="text-muted">(optional — leave blank to keep existing login password)</small>
                        </label>
                        <input
                            type="password"
                            id="adminPasswordCreate"
                            name="password_create"
                            class="form-control"
                            minlength="8"
                            autocomplete="new-password"
                            data-admin-field-password-create>
                    </div>
                    <div class="admin-form-field admin-form-full" data-admin-create-extra>
                        <label class="admin-form-check">
                            <input type="checkbox" name="is_active_create" value="1" checked data-admin-field-active-create>
                            <span>Active administrator account</span>
                        </label>
                    </div>
                </div>

                <!-- Edit: standard fields -->
                <div class="admin-form-grid" data-admin-edit-section hidden>
                    <div class="admin-form-field admin-form-full">
                        <label for="adminName">Full Name <span class="text-danger">*</span></label>
                        <input type="text" id="adminName" name="name" class="form-control" maxlength="100" data-admin-field-name>
                    </div>
                    <div class="admin-form-field admin-form-full">
                        <label for="adminEmail">Email Address <span class="text-danger">*</span></label>
                        <input type="email" id="adminEmail" name="email" class="form-control" maxlength="255" data-admin-field-email>
                    </div>
                    <div class="admin-form-field admin-form-full">
                        <label for="adminPassword">
                            Password
                            <small class="text-muted" data-admin-password-hint>(leave blank to keep current)</small>
                        </label>
                        <input type="password" id="adminPassword" name="password" class="form-control" minlength="8" autocomplete="new-password" data-admin-field-password>
                    </div>
                    <div class="admin-form-field admin-form-full">
                        <label class="admin-form-check">
                            <input type="checkbox" name="is_active" value="1" checked data-admin-field-active>
                            <span>Active account</span>
                        </label>
                    </div>
                </div>

                <p class="admin-form-error" data-admin-form-error hidden></p>
                <div class="admin-form-actions">
                    <button type="button" class="btn confirm-btn-cancel" data-admin-form-close>Cancel</button>
                    <button type="submit" class="btn btn-primary" data-admin-form-submit>
                        <span data-admin-form-submit-label>Save Administrator</span>
                    </button>
                </div>
            </form>
        </div>
    </div>
    <!-- Department form modal -->
    <div class="admin-form-modal" id="hrDeptFormModal" hidden aria-hidden="true" data-dept-form-modal>
        <div class="admin-form-backdrop" data-dept-form-close tabindex="-1"></div>
        <div class="admin-form-dialog" role="dialog" aria-modal="true" aria-labelledby="hrDeptFormTitle" tabindex="-1">
            <button type="button" class="admin-form-close" data-dept-form-close aria-label="Close">
                <i class="bi bi-x-lg" aria-hidden="true"></i>
            </button>
            <h2 class="admin-form-title" id="hrDeptFormTitle" data-dept-form-title>Add Department</h2>
            <form data-dept-form autocomplete="off">
                <input type="hidden" name="id" value="" data-dept-field-id>
                <div class="admin-form-grid">
                    <div class="admin-form-field admin-form-full">
                        <label for="deptName">Department Name <span class="text-danger">*</span></label>
                        <input type="text" id="deptName" name="name" class="form-control" required maxlength="100" data-dept-field-name>
                    </div>
                    <div class="admin-form-field admin-form-full">
                        <label for="deptCode">Department Code <span class="text-muted">(optional)</span></label>
                        <input type="text" id="deptCode" name="code" class="form-control" maxlength="20" placeholder="e.g. HRMO" data-dept-field-code>
                    </div>
                </div>
                <p class="admin-form-error" data-dept-form-error hidden></p>
                <div class="admin-form-actions">
                    <button type="button" class="btn confirm-btn-cancel" data-dept-form-close>Cancel</button>
                    <button type="submit" class="btn btn-primary" data-dept-form-submit>
                        <span data-dept-form-submit-label>Save Department</span>
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Delete confirmation -->
    <div class="confirm-modal admin-delete-modal" id="hrAdminDeleteModal" hidden aria-hidden="true" data-admin-delete-modal>
        <div class="confirm-modal-backdrop" data-admin-delete-close tabindex="-1"></div>
        <div
            class="confirm-modal-dialog"
            role="alertdialog"
            aria-modal="true"
            aria-labelledby="hrAdminDeleteTitle"
            aria-describedby="hrAdminDeleteMessage"
            tabindex="-1">
            <button type="button" class="confirm-modal-x" data-admin-delete-close aria-label="Close">
                <i class="bi bi-x-lg" aria-hidden="true"></i>
            </button>
            <div class="confirm-modal-icon confirm-modal-icon--danger" aria-hidden="true">
                <i class="bi bi-exclamation-triangle"></i>
            </div>
            <h2 class="confirm-modal-title" id="hrAdminDeleteTitle" data-admin-delete-title>Delete?</h2>
            <p class="confirm-modal-message" id="hrAdminDeleteMessage" data-admin-delete-message>
                Administrator access will be removed. If this account is linked to an employee record, the employee profile is retained.
            </p>

            <!-- Admin delete details -->
            <div data-admin-delete-details hidden>
                <dl class="request-delete-summary">
                    <div>
                        <dt>Administrator Name</dt>
                        <dd data-admin-delete-name>—</dd>
                    </div>
                    <div>
                        <dt>Email Address</dt>
                        <dd data-admin-delete-email>—</dd>
                    </div>
                    <div data-admin-delete-position-row>
                        <dt>Position</dt>
                        <dd data-admin-delete-position>—</dd>
                    </div>
                </dl>
                <p class="admin-delete-warning">
                    <strong>This action cannot be undone.</strong>
                    Deleting this administrator will permanently remove their Administrator access.
                </p>
                <div class="request-decline-field">
                    <label for="hrAdminDeletePassword">Your HR Portal password</label>
                    <input
                        type="password"
                        id="hrAdminDeletePassword"
                        class="form-control"
                        name="confirm_portal_password"
                        autocomplete="current-password"
                        placeholder="Portal password (not your Google password)"
                        data-admin-delete-password>
                    <p class="admin-delete-hint">
                        Use the password for logging into this portal with email.
                        If you only use <strong>Continue with Google</strong>, Google’s password will not work here — type your account email below instead.
                    </p>
                </div>
                <div class="request-decline-field">
                    <label for="hrAdminDeleteConfirmEmail">Or type your account email to confirm</label>
                    <input
                        type="email"
                        id="hrAdminDeleteConfirmEmail"
                        class="form-control"
                        name="confirm_email"
                        autocomplete="off"
                        placeholder="Your login email (e.g. lgugea.hrmo@gmail.com)"
                        data-admin-delete-confirm-email>
                    <p class="request-delete-password-error text-danger" data-admin-delete-password-error hidden></p>
                </div>
            </div>

            <!-- Department (and simple) subject line -->
            <p class="confirm-modal-subject" data-admin-delete-subject hidden></p>

            <div class="confirm-modal-actions">
                <button type="button" class="btn confirm-btn-cancel" data-admin-delete-close>Cancel</button>
                <button type="button" class="btn confirm-btn-danger" data-admin-delete-submit>
                    <span class="confirm-btn-label" data-admin-delete-label>
                        <i class="bi bi-trash" aria-hidden="true"></i>
                        Delete
                    </span>
                    <span class="confirm-btn-loading" data-admin-delete-loading hidden>
                        <span class="confirm-spinner" aria-hidden="true"></span>
                        Deleting…
                    </span>
                </button>
            </div>
        </div>
    </div>

    <div class="request-toast" data-admin-toast hidden role="status" aria-live="polite"></div>
</div>

<script src="<?= asset('js/hr-administrator.js') ?>"></script>
