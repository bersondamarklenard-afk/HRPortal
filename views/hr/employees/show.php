<?php
/**
 * HR Employee View — compact read-only profile.
 *
 * @var array<string, mixed> $employee
 */
$employee = $employee ?? [];
$employeeId = (int) ($employee['id'] ?? 0);
$fullName = trim(
    ($employee['first_name'] ?? '') . ' ' .
    ($employee['middle_name'] ?? '') . ' ' .
    ($employee['last_name'] ?? '')
);
$displayName = trim(($employee['first_name'] ?? '') . ' ' . ($employee['last_name'] ?? ''));
if ($displayName === '') {
    $displayName = 'Unnamed employee';
}
$photoUrl = employeeProfilePhotoUrl($employee, 'hr');
$initial = strtoupper(substr((string) ($employee['first_name'] ?? ''), 0, 1));
if ($initial === '') {
    $initial = 'E';
}
$isActive = !empty($employee['is_active']);
$hiredLabel = formatDateHiredMonthYear($employee['date_hired'] ?? null);
$regLabel = ((string) ($employee['registration_method'] ?? '') === REGISTRATION_METHOD_SELF)
    ? 'Email Registration'
    : 'Full HR Registration';
$sent = (string) ($employee['invitation_sent_at'] ?? '');
$act = (string) ($employee['invitation_activated_at'] ?? '');
$contact = trim((string) ($employee['contact_number'] ?? ''));
$address = trim((string) ($employee['address'] ?? ''));
?>

<div class="employee-view">

    <div class="employee-view-header page-header">
        <div>
            <h2>Employee Profile</h2>
            <p>View detailed employee information and account status.</p>
        </div>
        <div class="page-header-actions">
            <a href="<?= url('hr/employees') ?>" class="btn profile-btn-secondary">
                <i class="bi bi-arrow-left" aria-hidden="true"></i>
                <span>Back</span>
            </a>
            <?php if (empty($employee['invitation_activated_at'])): ?>
                <form
                    method="POST"
                    action="<?= e(url('hr/employees/resend-invitation/' . $employeeId)) ?>"
                    class="d-inline">
                    <input type="hidden" name="_token" value="<?= e(csrfToken()) ?>">
                    <button type="submit" class="btn profile-btn-secondary">
                        <i class="bi bi-envelope-arrow-up" aria-hidden="true"></i>
                        <span>Resend Invitation</span>
                    </button>
                </form>
            <?php endif; ?>
            <a href="<?= url('hr/employees/edit/' . $employeeId) ?>" class="btn profile-btn-primary">
                <i class="bi bi-pencil" aria-hidden="true"></i>
                <span>Edit Employee</span>
            </a>
        </div>
    </div>

    <!-- Identity strip -->
    <section class="employee-view-identity" aria-label="Employee summary">
        <div class="employee-view-identity-main">
            <div class="employee-view-avatar employee-avatar<?= $photoUrl ? ' has-photo' : '' ?>">
                <?php if ($photoUrl): ?>
                    <img src="<?= e($photoUrl) ?>" alt="Profile photo of <?= e($displayName) ?>">
                <?php else: ?>
                    <?= e($initial) ?>
                <?php endif; ?>
            </div>
            <div class="employee-view-identity-text">
                <div class="employee-view-identity-title-row">
                    <h3 class="employee-view-name"><?= e($displayName) ?></h3>
                    <?php if ($isActive): ?>
                        <span class="profile-status profile-status--active">Active</span>
                    <?php else: ?>
                        <span class="profile-status profile-status--inactive">Inactive</span>
                    <?php endif; ?>
                </div>
                <p class="employee-view-role"><?= e($employee['position'] ?? 'N/A') ?></p>
                <div class="employee-view-identity-chips">
                    <?php if (!empty($employee['employee_number'])): ?>
                        <span class="employee-view-chip">
                            <i class="bi bi-hash" aria-hidden="true"></i>
                            <?= e((string) $employee['employee_number']) ?>
                        </span>
                    <?php endif; ?>
                    <span class="employee-view-chip">
                        <i class="bi bi-building" aria-hidden="true"></i>
                        <?= e($employee['department'] ?? 'N/A') ?>
                    </span>
                    <span class="employee-view-chip">
                        <i class="bi bi-envelope" aria-hidden="true"></i>
                        <?= e($employee['email'] ?? 'N/A') ?>
                    </span>
                </div>
            </div>
        </div>
    </section>

    <!-- Info cards -->
    <div class="employee-view-grid">

        <section class="employee-view-card" aria-labelledby="empViewPersonal">
            <header class="employee-view-card-head">
                <span class="employee-view-card-icon" aria-hidden="true"><i class="bi bi-person"></i></span>
                <h4 id="empViewPersonal">Personal Information</h4>
            </header>
            <dl class="employee-view-fields">
                <div class="employee-view-field employee-view-field--full">
                    <dt>Full Name</dt>
                    <dd><?= e($fullName !== '' ? $fullName : 'N/A') ?></dd>
                </div>
                <div class="employee-view-field">
                    <dt>First Name</dt>
                    <dd><?= e($employee['first_name'] ?? 'N/A') ?></dd>
                </div>
                <div class="employee-view-field">
                    <dt>Middle Name</dt>
                    <dd><?= e(($employee['middle_name'] ?? '') !== '' ? (string) $employee['middle_name'] : '—') ?></dd>
                </div>
                <div class="employee-view-field">
                    <dt>Last Name</dt>
                    <dd><?= e($employee['last_name'] ?? 'N/A') ?></dd>
                </div>
            </dl>
        </section>

        <section class="employee-view-card" aria-labelledby="empViewEmployment">
            <header class="employee-view-card-head">
                <span class="employee-view-card-icon" aria-hidden="true"><i class="bi bi-briefcase"></i></span>
                <h4 id="empViewEmployment">Employment Information</h4>
            </header>
            <dl class="employee-view-fields">
                <div class="employee-view-field">
                    <dt>Employee Number</dt>
                    <dd><?= e(($employee['employee_number'] ?? '') !== '' ? (string) $employee['employee_number'] : '—') ?></dd>
                </div>
                <div class="employee-view-field">
                    <dt>Department</dt>
                    <dd><?= e($employee['department'] ?? 'N/A') ?></dd>
                </div>
                <div class="employee-view-field">
                    <dt>Position</dt>
                    <dd><?= e($employee['position'] ?? 'N/A') ?></dd>
                </div>
                <div class="employee-view-field">
                    <dt>Date Hired</dt>
                    <dd><?= e($hiredLabel !== '' ? $hiredLabel : 'N/A') ?></dd>
                </div>
            </dl>
        </section>

        <section class="employee-view-card" aria-labelledby="empViewContact">
            <header class="employee-view-card-head">
                <span class="employee-view-card-icon" aria-hidden="true"><i class="bi bi-telephone"></i></span>
                <h4 id="empViewContact">Contact Information</h4>
            </header>
            <dl class="employee-view-fields">
                <div class="employee-view-field employee-view-field--full">
                    <dt>Email Address</dt>
                    <dd>
                        <?php if (!empty($employee['email'])): ?>
                            <a href="mailto:<?= e((string) $employee['email']) ?>" class="employee-view-link">
                                <?= e((string) $employee['email']) ?>
                            </a>
                        <?php else: ?>
                            N/A
                        <?php endif; ?>
                    </dd>
                </div>
                <div class="employee-view-field">
                    <dt>Contact Number</dt>
                    <dd><?= e($contact !== '' ? $contact : '—') ?></dd>
                </div>
                <div class="employee-view-field employee-view-field--full">
                    <dt>Address</dt>
                    <dd><?= e($address !== '' ? $address : '—') ?></dd>
                </div>
            </dl>
        </section>

        <section class="employee-view-card employee-view-card--wide" aria-labelledby="empViewAccount">
            <header class="employee-view-card-head">
                <span class="employee-view-card-icon" aria-hidden="true"><i class="bi bi-shield-check"></i></span>
                <h4 id="empViewAccount">Account Information</h4>
            </header>
            <dl class="employee-view-fields employee-view-fields--account">
                <div class="employee-view-field">
                    <dt>Account Role</dt>
                    <dd><?= e(ucfirst((string) ($employee['role'] ?? 'employee'))) ?></dd>
                </div>
                <div class="employee-view-field">
                    <dt>Account Status</dt>
                    <dd>
                        <?php if ($isActive): ?>
                            <span class="profile-status profile-status--active profile-status--inline">Active</span>
                        <?php else: ?>
                            <span class="profile-status profile-status--inactive profile-status--inline">Inactive</span>
                        <?php endif; ?>
                    </dd>
                </div>
                <div class="employee-view-field">
                    <dt>Registration Method</dt>
                    <dd><?= e($regLabel) ?></dd>
                </div>
                <div class="employee-view-field">
                    <dt>Invitation Status</dt>
                    <dd><?= e(Employee::invitationStatusLabel($employee)) ?></dd>
                </div>
                <div class="employee-view-field">
                    <dt>Last Invitation Sent</dt>
                    <dd><?= e($sent !== '' ? date('M j, Y g:i A', strtotime($sent)) : '—') ?></dd>
                </div>
                <div class="employee-view-field">
                    <dt>Activated</dt>
                    <dd><?= e($act !== '' ? date('M j, Y g:i A', strtotime($act)) : '—') ?></dd>
                </div>
            </dl>
        </section>

    </div>
</div>
