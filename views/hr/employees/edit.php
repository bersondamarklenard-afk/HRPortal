<?php
/**
 * Edit Employee — same shell layout as Create Employee.
 *
 * @var array<string, mixed> $employee
 * @var list<string>         $departments
 * @var string|null          $error
 */
$employee = $employee ?? [];
$departments = $departments ?? [];
$error = $error ?? null;
$employeeId = (int) ($employee['id'] ?? 0);

$fieldErrors = [];
if (is_string($error) && $error !== '') {
    $lower = strtolower($error);
    if (str_contains($lower, 'email already') || str_contains($lower, 'email exists')) {
        $fieldErrors['email'] = $error;
    } elseif (str_contains($lower, 'department')) {
        $fieldErrors['department'] = $error;
    } elseif (str_contains($lower, 'required')) {
        if (($employee['email'] ?? '') === '') {
            $fieldErrors['email'] = 'Email address is required.';
        }
        if (($employee['first_name'] ?? '') === '') {
            $fieldErrors['first_name'] = 'First name is required.';
        }
        if (($employee['last_name'] ?? '') === '') {
            $fieldErrors['last_name'] = 'Last name is required.';
        }
        if ($fieldErrors === []) {
            $fieldErrors['_form'] = $error;
        }
    } else {
        $fieldErrors['_form'] = $error;
    }
}

$fieldClass = static function (string $name, array $fieldErrors, string $base = 'form-control'): string {
    return $base . (isset($fieldErrors[$name]) ? ' is-invalid' : '');
};

// Normalize date_hired for month/year selectors
$dateHired = (string) ($employee['date_hired'] ?? '');
if ($dateHired !== '' && str_contains($dateHired, ' ')) {
    $dateHired = substr($dateHired, 0, 10);
}
$hireParts = monthYearFromDateHired($dateHired);
$hireMonth = (string) ($employee['hire_month'] ?? $hireParts['month']);
$hireYear = (string) ($employee['hire_year'] ?? $hireParts['year']);
$hireMonths = hireMonthOptions();
$hireYears = hireYearOptions();
// Include saved year if outside the default option range
if ($hireYear !== '' && !in_array((int) $hireYear, $hireYears, true)) {
    $hireYears[] = (int) $hireYear;
    rsort($hireYears, SORT_NUMERIC);
}
?>

<div class="page-header employee-form-header">
    <div>
        <h2>Edit Employee</h2>
        <p>Update employee profile details and portal account information.</p>
    </div>
    <a href="<?= url('hr/employees') ?>" class="btn btn-outline-secondary employee-form-back">
        <i class="bi bi-arrow-left" aria-hidden="true"></i>
        Back
    </a>
</div>

<?php if (isset($fieldErrors['_form'])): ?>
    <div class="alert alert-danger employee-form-alert" role="alert">
        <?= e($fieldErrors['_form']) ?>
    </div>
<?php endif; ?>

<form
    action="<?= url('hr/employees/update/' . $employeeId) ?>"
    method="POST"
    class="employee-form employee-form-shell"
    novalidate>

    <input type="hidden" name="_token" value="<?= e(csrfToken()) ?>">

    <div class="employee-form-card">
        <section class="employee-form-section" aria-labelledby="empPersonalHeading">
            <div class="employee-form-section-head">
                <div class="employee-form-section-icon" aria-hidden="true">
                    <i class="bi bi-person"></i>
                </div>
                <div>
                    <h3 id="empPersonalHeading">Personal Information</h3>
                    <p>Legal name used on official documents and the employee roster.</p>
                </div>
            </div>

            <div class="employee-form-grid employee-form-grid--3">
                <div class="employee-form-field">
                    <label class="form-label" for="first_name">
                        First Name
                        <span class="required-mark" aria-hidden="true">*</span>
                    </label>
                    <input
                        type="text"
                        id="first_name"
                        name="first_name"
                        class="<?= e($fieldClass('first_name', $fieldErrors)) ?>"
                        value="<?= e((string) ($employee['first_name'] ?? '')) ?>"
                        autocomplete="given-name"
                        required
                        aria-required="true"
                        <?= isset($fieldErrors['first_name']) ? 'aria-invalid="true" aria-describedby="first_name_error"' : '' ?>>
                    <?php if (isset($fieldErrors['first_name'])): ?>
                        <div class="invalid-feedback d-block" id="first_name_error">
                            <?= e($fieldErrors['first_name']) ?>
                        </div>
                    <?php endif; ?>
                </div>

                <div class="employee-form-field">
                    <label class="form-label" for="middle_name">
                        Middle Name
                        <span class="optional-mark">Optional</span>
                    </label>
                    <input
                        type="text"
                        id="middle_name"
                        name="middle_name"
                        class="form-control"
                        value="<?= e((string) ($employee['middle_name'] ?? '')) ?>"
                        autocomplete="additional-name">
                </div>

                <div class="employee-form-field">
                    <label class="form-label" for="last_name">
                        Last Name
                        <span class="required-mark" aria-hidden="true">*</span>
                    </label>
                    <input
                        type="text"
                        id="last_name"
                        name="last_name"
                        class="<?= e($fieldClass('last_name', $fieldErrors)) ?>"
                        value="<?= e((string) ($employee['last_name'] ?? '')) ?>"
                        autocomplete="family-name"
                        required
                        aria-required="true"
                        <?= isset($fieldErrors['last_name']) ? 'aria-invalid="true" aria-describedby="last_name_error"' : '' ?>>
                    <?php if (isset($fieldErrors['last_name'])): ?>
                        <div class="invalid-feedback d-block" id="last_name_error">
                            <?= e($fieldErrors['last_name']) ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </section>

        <section class="employee-form-section" aria-labelledby="empEmploymentHeading">
            <div class="employee-form-section-head">
                <div class="employee-form-section-icon" aria-hidden="true">
                    <i class="bi bi-briefcase"></i>
                </div>
                <div>
                    <h3 id="empEmploymentHeading">Employment Information</h3>
                    <p>Role details used for assignment and organization charts.</p>
                </div>
            </div>

            <div class="employee-form-grid employee-form-grid--3">
                <div class="employee-form-field">
                    <label class="form-label" for="department">Department</label>
                    <select
                        id="department"
                        name="department"
                        class="<?= e($fieldClass('department', $fieldErrors, 'form-select')) ?>"
                        <?= isset($fieldErrors['department']) ? 'aria-invalid="true" aria-describedby="department_error"' : '' ?>>
                        <option value="">Select department</option>
                        <?php foreach ($departments as $dept): ?>
                            <option
                                value="<?= e($dept) ?>"
                                <?= ((string) ($employee['department'] ?? '') === $dept) ? 'selected' : '' ?>>
                                <?= e($dept) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <?php if (isset($fieldErrors['department'])): ?>
                        <div class="invalid-feedback d-block" id="department_error">
                            <?= e($fieldErrors['department']) ?>
                        </div>
                    <?php endif; ?>
                </div>

                <div class="employee-form-field">
                    <label class="form-label" for="position">Position</label>
                    <input
                        type="text"
                        id="position"
                        name="position"
                        class="form-control"
                        value="<?= e((string) ($employee['position'] ?? '')) ?>"
                        placeholder="e.g. HR Officer"
                        autocomplete="organization-title">
                </div>

                <div class="employee-form-field">
                    <label class="form-label" id="date_hired_label">
                        Date Hired
                        <span class="required-mark" aria-hidden="true">*</span>
                    </label>
                    <div class="employee-hire-period" role="group" aria-labelledby="date_hired_label">
                        <select
                            id="hire_month"
                            name="hire_month"
                            class="<?= e($fieldClass('hire_month', $fieldErrors, 'form-select employee-hire-select')) ?>"
                            required
                            aria-label="Month hired"
                            aria-invalid="<?= isset($fieldErrors['hire_month']) || isset($fieldErrors['date_hired']) ? 'true' : 'false' ?>">
                            <option value="">Month</option>
                            <?php foreach ($hireMonths as $value => $label): ?>
                                <option value="<?= e($value) ?>" <?= $hireMonth === $value ? 'selected' : '' ?>>
                                    <?= e($label) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <select
                            id="hire_year"
                            name="hire_year"
                            class="<?= e($fieldClass('hire_year', $fieldErrors, 'form-select employee-hire-select')) ?>"
                            required
                            aria-label="Year hired"
                            aria-invalid="<?= isset($fieldErrors['hire_year']) || isset($fieldErrors['date_hired']) ? 'true' : 'false' ?>">
                            <option value="">Year</option>
                            <?php foreach ($hireYears as $year): ?>
                                <?php $y = (string) $year; ?>
                                <option value="<?= e($y) ?>" <?= $hireYear === $y ? 'selected' : '' ?>>
                                    <?= e($y) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <?php if (isset($fieldErrors['date_hired'])): ?>
                        <div class="invalid-feedback d-block"><?= e($fieldErrors['date_hired']) ?></div>
                    <?php endif; ?>
                    <small class="employee-form-hint">Select the month and year only (e.g. August 2026).</small>
                </div>

                <div class="employee-form-field">
                    <label class="form-label" for="status">
                        Employee Status
                        <span class="required-mark" aria-hidden="true">*</span>
                    </label>
                    <?php
                        $currentStatus = !empty($employee['is_active']) ? 'active' : 'inactive';
                        if (isset($employee['status']) && in_array($employee['status'], ['active', 'inactive'], true)) {
                            $currentStatus = (string) $employee['status'];
                        }
                    ?>
                    <select
                        id="status"
                        name="status"
                        class="<?= e($fieldClass('status', $fieldErrors, 'form-select')) ?>"
                        required
                        aria-required="true"
                        aria-invalid="<?= isset($fieldErrors['status']) ? 'true' : 'false' ?>"
                        <?= isset($fieldErrors['status']) ? 'aria-describedby="status_error"' : '' ?>>
                        <option value="active" <?= $currentStatus === 'active' ? 'selected' : '' ?>>Active</option>
                        <option value="inactive" <?= $currentStatus === 'inactive' ? 'selected' : '' ?>>Inactive</option>
                    </select>
                    <?php if (isset($fieldErrors['status'])): ?>
                        <div class="invalid-feedback d-block" id="status_error">
                            <?= e($fieldErrors['status']) ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </section>

        <section class="employee-form-section employee-form-section--last" aria-labelledby="empAccountHeading">
            <div class="employee-form-section-head">
                <div class="employee-form-section-icon" aria-hidden="true">
                    <i class="bi bi-envelope-at"></i>
                </div>
                <div>
                    <h3 id="empAccountHeading">Account Information</h3>
                    <p>Portal login email. Employee number is system-assigned and cannot be changed.</p>
                </div>
            </div>

            <div class="employee-form-grid employee-form-grid--2">
                <div class="employee-form-field">
                    <label class="form-label" for="employee_number">Employee Number</label>
                    <input
                        type="text"
                        id="employee_number"
                        class="form-control employee-form-readonly"
                        value="<?= e((string) ($employee['employee_number'] ?? '')) ?>"
                        readonly
                        disabled
                        aria-readonly="true">
                    <small class="form-text employee-form-hint">
                        Assigned automatically when the employee was created.
                    </small>
                </div>

                <div class="employee-form-field">
                    <label class="form-label" for="email">
                        Email Address
                        <span class="required-mark" aria-hidden="true">*</span>
                    </label>
                    <input
                        type="email"
                        id="email"
                        name="email"
                        class="<?= e($fieldClass('email', $fieldErrors)) ?>"
                        value="<?= e((string) ($employee['email'] ?? '')) ?>"
                        placeholder="name@example.com"
                        autocomplete="email"
                        required
                        aria-required="true"
                        <?= isset($fieldErrors['email']) ? 'aria-invalid="true" aria-describedby="email_error email_hint"' : 'aria-describedby="email_hint"' ?>>
                    <?php if (isset($fieldErrors['email'])): ?>
                        <div class="invalid-feedback d-block" id="email_error">
                            <?= e($fieldErrors['email']) ?>
                        </div>
                    <?php endif; ?>
                    <small class="form-text employee-form-hint" id="email_hint">
                        Used for portal sign-in. Must be unique across all users.
                    </small>
                </div>
            </div>
        </section>

        <div class="employee-form-actions">
            <a href="<?= url('hr/employees') ?>" class="btn btn-light border">Cancel</a>
            <button type="submit" class="btn btn-primary employee-form-submit">
                <i class="bi bi-check-lg" aria-hidden="true"></i>
                Save Changes
            </button>
        </div>
    </div>
</form>
