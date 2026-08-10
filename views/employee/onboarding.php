<?php
/**
 * Complete profile — forced after first login for self-registrations.
 *
 * @var array<string, mixed>  $portalEmployee
 * @var array<string, string> $old
 * @var list<string>          $departments
 * @var string|null           $error
 * @var string                $csrfToken
 */
$emp = $portalEmployee ?? [];
$old = $old ?? [];
$departments = $departments ?? [];
$error = $error ?? null;
$email = (string) ($emp['email'] ?? '');

$fieldErrors = [];
if (is_string($error) && $error !== '') {
    $lower = strtolower($error);
    if (str_contains($lower, 'department')) {
        $fieldErrors['department'] = $error;
    } elseif (str_contains($lower, 'date hired') || str_contains($lower, 'month and year')) {
        $fieldErrors['date_hired'] = $error;
    } elseif (str_contains($lower, 'required')) {
        if (($old['first_name'] ?? '') === '') {
            $fieldErrors['first_name'] = 'First name is required.';
        }
        if (($old['last_name'] ?? '') === '') {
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
?>

<div class="emp-onboarding">
    <div class="page-header employee-form-header">
        <div>
            <h2>Complete Your Profile</h2>
            <p>Finish your personal and employment details to access the Employee Portal.</p>
        </div>
    </div>

    <?php if (isset($fieldErrors['_form'])): ?>
        <div class="alert alert-danger employee-form-alert" role="alert">
            <?= e($fieldErrors['_form']) ?>
        </div>
    <?php endif; ?>

    <form
        action="<?= url('employee/onboarding') ?>"
        method="POST"
        class="employee-form employee-form-shell"
        novalidate>

        <input type="hidden" name="_token" value="<?= e($csrfToken ?? csrfToken()) ?>">

        <div class="employee-form-card">
            <section class="employee-form-section" aria-labelledby="onbAccountHeading">
                <div class="employee-form-section-head">
                    <div class="employee-form-section-icon" aria-hidden="true">
                        <i class="bi bi-envelope-check"></i>
                    </div>
                    <div>
                        <h3 id="onbAccountHeading">Verified Account</h3>
                        <p>You are signed in with the email registered by HR.</p>
                    </div>
                </div>
                <div class="employee-form-grid">
                    <div class="employee-form-field employee-form-field--wide">
                        <label class="form-label" for="verified_email">Email Address</label>
                        <input
                            type="email"
                            id="verified_email"
                            class="form-control"
                            value="<?= e($email) ?>"
                            readonly
                            disabled>
                    </div>
                </div>
            </section>

            <section class="employee-form-section" aria-labelledby="onbPersonalHeading">
                <div class="employee-form-section-head">
                    <div class="employee-form-section-icon" aria-hidden="true">
                        <i class="bi bi-person"></i>
                    </div>
                    <div>
                        <h3 id="onbPersonalHeading">Personal Information</h3>
                        <p>Legal name used on official records and the employee roster.</p>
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
                            value="<?= e($old['first_name'] ?? '') ?>"
                            autocomplete="given-name"
                            required>
                        <?php if (isset($fieldErrors['first_name'])): ?>
                            <div class="invalid-feedback d-block"><?= e($fieldErrors['first_name']) ?></div>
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
                            value="<?= e($old['middle_name'] ?? '') ?>"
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
                            value="<?= e($old['last_name'] ?? '') ?>"
                            autocomplete="family-name"
                            required>
                        <?php if (isset($fieldErrors['last_name'])): ?>
                            <div class="invalid-feedback d-block"><?= e($fieldErrors['last_name']) ?></div>
                        <?php endif; ?>
                    </div>

                    <div class="employee-form-field">
                        <label class="form-label" for="contact_number">
                            Contact Number
                            <span class="optional-mark">Optional</span>
                        </label>
                        <input
                            type="text"
                            id="contact_number"
                            name="contact_number"
                            class="form-control"
                            value="<?= e($old['contact_number'] ?? '') ?>"
                            autocomplete="tel">
                    </div>

                    <div class="employee-form-field employee-form-field--wide">
                        <label class="form-label" for="address">
                            Address
                            <span class="optional-mark">Optional</span>
                        </label>
                        <textarea
                            id="address"
                            name="address"
                            class="form-control"
                            rows="2"><?= e($old['address'] ?? '') ?></textarea>
                    </div>
                </div>
            </section>

            <section class="employee-form-section employee-form-section--last" aria-labelledby="onbEmploymentHeading">
                <div class="employee-form-section-head">
                    <div class="employee-form-section-icon" aria-hidden="true">
                        <i class="bi bi-briefcase"></i>
                    </div>
                    <div>
                        <h3 id="onbEmploymentHeading">Employment Information</h3>
                        <p>Role details for your department assignment.</p>
                    </div>
                </div>

                <div class="employee-form-grid employee-form-grid--3">
                    <div class="employee-form-field">
                        <label class="form-label" for="department">Department</label>
                        <select
                            id="department"
                            name="department"
                            class="<?= e($fieldClass('department', $fieldErrors, 'form-select')) ?>">
                            <option value="">Select department</option>
                            <?php foreach ($departments as $dept): ?>
                                <option
                                    value="<?= e($dept) ?>"
                                    <?= (($old['department'] ?? '') === $dept) ? 'selected' : '' ?>>
                                    <?= e($dept) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <?php if (isset($fieldErrors['department'])): ?>
                            <div class="invalid-feedback d-block"><?= e($fieldErrors['department']) ?></div>
                        <?php endif; ?>
                    </div>

                    <div class="employee-form-field">
                        <label class="form-label" for="position">Position</label>
                        <input
                            type="text"
                            id="position"
                            name="position"
                            class="form-control"
                            value="<?= e($old['position'] ?? '') ?>"
                            placeholder="e.g. HR Officer"
                            autocomplete="organization-title">
                    </div>

                    <div class="employee-form-field">
                        <label class="form-label" id="date_hired_label">
                            Date Hired
                            <span class="required-mark" aria-hidden="true">*</span>
                        </label>
                        <?php
                            $hireParts = monthYearFromDateHired($old['date_hired'] ?? '');
                            $hireMonth = (string) ($old['hire_month'] ?? $hireParts['month']);
                            $hireYear = (string) ($old['hire_year'] ?? $hireParts['year']);
                            $hireMonths = hireMonthOptions();
                            $hireYears = hireYearOptions();
                        ?>
                        <div class="employee-hire-period" role="group" aria-labelledby="date_hired_label">
                            <select
                                id="hire_month"
                                name="hire_month"
                                class="form-select employee-hire-select<?= isset($fieldErrors['date_hired']) ? ' is-invalid' : '' ?>"
                                required
                                aria-label="Month hired">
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
                                class="form-select employee-hire-select<?= isset($fieldErrors['date_hired']) ? ' is-invalid' : '' ?>"
                                required
                                aria-label="Year hired">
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
                    </div>
                </div>
            </section>

            <div class="employee-form-actions">
                <button type="submit" class="btn btn-primary employee-form-submit">
                    <i class="bi bi-check-lg" aria-hidden="true"></i>
                    Save and Continue
                </button>
            </div>
        </div>
    </form>
</div>
