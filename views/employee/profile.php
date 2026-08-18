<?php
/**
 * Employee self-service profile — compact layout with confirmed photo upload.
 *
 * @var array<string, mixed> $portalEmployee
 * @var string $serviceLabel
 * @var array<string, string> $fieldErrors
 * @var array{contact_number: string, address: string} $form
 * @var string $portalFullName
 * @var string $portalInitial
 * @var bool $portalHasPhoto
 * @var string $csrfToken
 */
$emp = $portalEmployee ?? [];
$fullName = $portalFullName ?? Employee::fullName($emp);
$fieldErrors = $fieldErrors ?? [];
$form = $form ?? [
    'contact_number' => (string) ($emp['contact_number'] ?? ''),
    'address'        => (string) ($emp['address'] ?? ''),
];
$hireLabel = !empty($emp['date_hired'])
    ? formatDateHiredMonthYear((string) $emp['date_hired'])
    : '—';
$statusLabel = !empty($emp['is_active']) ? 'Active' : 'Inactive';
$employmentStatus = trim((string) ($emp['employment_status'] ?? ''));
if ($employmentStatus === '') {
    $employmentStatus = '—';
}
$photoUrl = employeeProfilePhotoUrl($emp, 'self');
$hasPhoto = $photoUrl !== null;
$initial = $portalInitial ?? 'E';
?>
<div
    class="emp-profile"
    data-emp-profile
    data-current-photo="<?= e($photoUrl ?? '') ?>"
    data-initial="<?= e($initial) ?>">

    <div class="page-header emp-profile-header">
        <div>
            <h2>My Profile</h2>
            <p>Review employment details and update your contact info or password.</p>
        </div>
    </div>

    <div class="emp-profile-grid">
        <!-- Identity + photo -->
        <aside class="dashboard-panel emp-profile-card emp-profile-identity">
            <div
                class="emp-profile-avatar employee-avatar<?= $hasPhoto ? ' has-photo' : '' ?>"
                data-photo-preview>
                <?php if ($hasPhoto): ?>
                    <img src="<?= e($photoUrl) ?>" alt="Profile photo" data-photo-img>
                <?php else: ?>
                    <span data-photo-initial><?= e($initial) ?></span>
                <?php endif; ?>
            </div>

            <h3 class="emp-profile-name"><?= e($fullName) ?></h3>
            <p class="emp-profile-role"><?= e((string) ($emp['position'] ?? 'Employee')) ?></p>

            <?php if (!empty($emp['is_active'])): ?>
                <span class="profile-status profile-status--active">Active</span>
            <?php else: ?>
                <span class="profile-status profile-status--inactive">Inactive</span>
            <?php endif; ?>

            <dl class="emp-profile-meta">
                <div>
                    <dt>Department</dt>
                    <dd><?= e((string) ($emp['department'] ?? '—')) ?></dd>
                </div>
            </dl>

            <form
                action="<?= url('employee/profile/photo') ?>"
                method="POST"
                enctype="multipart/form-data"
                class="emp-photo-form"
                data-photo-form>
                <input type="hidden" name="_token" value="<?= e($csrfToken) ?>">

                <input
                    type="file"
                    id="profilePhotoInput"
                    name="profile_photo"
                    accept="image/jpeg,image/png,image/webp"
                    class="employee-photo-input"
                    data-photo-input>

                <div class="emp-photo-actions" data-photo-idle>
                    <label class="btn profile-btn-secondary emp-photo-choose" for="profilePhotoInput">
                        <i class="bi bi-camera" aria-hidden="true"></i>
                        Change photo
                    </label>
                    <small class="emp-photo-hint">JPG, PNG, or WebP · max 2&nbsp;MB</small>
                </div>

                <div class="emp-photo-actions emp-photo-confirm" data-photo-confirm hidden>
                    <p class="emp-photo-preview-note">New photo selected — save to apply.</p>
                    <div class="emp-photo-confirm-btns">
                        <button type="button" class="btn profile-btn-secondary" data-photo-cancel>
                            Cancel
                        </button>
                        <button type="submit" class="btn btn-primary profile-btn-primary" data-photo-save>
                            <i class="bi bi-check-lg" aria-hidden="true"></i>
                            Save photo
                        </button>
                    </div>
                </div>
            </form>
        </aside>

        <div class="emp-profile-main">
            <!-- Employment (read-only) -->
            <section class="dashboard-panel emp-profile-card">
                <div class="panel-header emp-profile-panel-header">
                    <h5>Employment Information</h5>
                    <small class="text-muted">Managed by HR</small>
                </div>
                <div class="panel-body emp-profile-panel-body">
                    <div class="emp-profile-details">
                        <div class="emp-profile-field">
                            <span class="emp-profile-label">Full Name</span>
                            <span class="emp-profile-value"><?= e($fullName) ?></span>
                        </div>
                        <div class="emp-profile-field">
                            <span class="emp-profile-label">Email</span>
                            <span class="emp-profile-value"><?= e((string) ($emp['email'] ?? '—')) ?></span>
                        </div>
                        <div class="emp-profile-field">
                            <span class="emp-profile-label">Position</span>
                            <span class="emp-profile-value"><?= e((string) ($emp['position'] ?? '—')) ?></span>
                        </div>
                        <div class="emp-profile-field">
                            <span class="emp-profile-label">Date Hired</span>
                            <span class="emp-profile-value"><?= e($hireLabel) ?></span>
                        </div>
                        <div class="emp-profile-field">
                            <span class="emp-profile-label">Years of Service</span>
                            <span class="emp-profile-value"><?= e((string) ($serviceLabel ?? '—')) ?></span>
                        </div>
                        <div class="emp-profile-field">
                            <span class="emp-profile-label">Status</span>
                            <span class="emp-profile-value"><?= e($employmentStatus) ?> · <?= e($statusLabel) ?></span>
                        </div>
                    </div>
                </div>
            </section>

            <div class="emp-profile-split">
                <!-- Contact -->
                <?php
                $savedPhone = trim((string) ($emp['contact_number'] ?? ''));
                $savedAddress = trim((string) ($emp['address'] ?? ''));
                $hasSavedContact = $savedPhone !== '' || $savedAddress !== '';
                $editContact = !empty($editContact);
                $forceContactEdit = $fieldErrors !== [] || $editContact;
                $showContactForm = !$hasSavedContact || $forceContactEdit;
                $showContactView = $hasSavedContact && !$forceContactEdit;
                $profileUrl = url('employee/profile');
                $editContactUrl = $profileUrl . (str_contains($profileUrl, '?') ? '&' : '?') . 'edit_contact=1';
                ?>
                <section
                    class="dashboard-panel emp-profile-card<?= $showContactForm ? ' is-contact-editing' : '' ?>"
                    data-contact-section
                    data-has-saved-contact="<?= $hasSavedContact ? '1' : '0' ?>">
                    <div class="panel-header emp-profile-panel-header">
                        <h5>Contact Information</h5>
                        <?php if ($showContactView): ?>
                            <a
                                href="<?= e($editContactUrl) ?>"
                                class="btn btn-sm profile-btn-secondary emp-contact-edit-btn"
                                data-contact-edit>
                                <i class="bi bi-pencil" aria-hidden="true"></i>
                                Edit
                            </a>
                        <?php elseif ($hasSavedContact && $showContactForm): ?>
                            <small class="text-muted">Editing</small>
                        <?php else: ?>
                            <small class="text-muted">Add your details</small>
                        <?php endif; ?>
                    </div>
                    <div class="panel-body emp-profile-panel-body">
                        <!-- Read-only display -->
                        <div
                            class="emp-contact-view"
                            data-contact-view
                            <?= $showContactView ? '' : 'hidden' ?>>
                            <div class="emp-contact-item">
                                <div class="emp-contact-item-icon" aria-hidden="true">
                                    <i class="bi bi-telephone"></i>
                                </div>
                                <div class="emp-contact-item-body">
                                    <span class="emp-profile-label">Phone Number</span>
                                    <span class="emp-profile-value" data-contact-view-phone>
                                        <?= e($savedPhone !== '' ? $savedPhone : '—') ?>
                                    </span>
                                </div>
                            </div>
                            <div class="emp-contact-item">
                                <div class="emp-contact-item-icon" aria-hidden="true">
                                    <i class="bi bi-geo-alt"></i>
                                </div>
                                <div class="emp-contact-item-body">
                                    <span class="emp-profile-label">Address</span>
                                    <span class="emp-profile-value" data-contact-view-address>
                                        <?= e($savedAddress !== '' ? $savedAddress : '—') ?>
                                    </span>
                                </div>
                            </div>
                            <div class="emp-contact-view-actions">
                                <a
                                    href="<?= e($editContactUrl) ?>"
                                    class="btn btn-sm profile-btn-secondary emp-contact-edit-btn"
                                    data-contact-edit>
                                    <i class="bi bi-pencil" aria-hidden="true"></i>
                                    Edit
                                </a>
                            </div>
                        </div>

                        <!-- Edit / first-time form -->
                        <form
                            method="POST"
                            action="<?= url('employee/profile/update') ?>"
                            class="employee-profile-form"
                            data-contact-form
                            <?= $showContactForm ? '' : 'hidden' ?>>
                            <input type="hidden" name="_token" value="<?= e($csrfToken) ?>">
                            <div class="emp-profile-form-stack">
                                <div>
                                    <label class="form-label" for="contactNumber">Phone Number</label>
                                    <input
                                        type="text"
                                        id="contactNumber"
                                        name="contact_number"
                                        class="form-control<?= isset($fieldErrors['contact_number']) ? ' is-invalid' : '' ?>"
                                        maxlength="40"
                                        value="<?= e($form['contact_number'] ?? '') ?>"
                                        placeholder="e.g. 09XX XXX XXXX"
                                        <?= $showContactForm ? '' : 'tabindex="-1"' ?>>
                                    <?php if (isset($fieldErrors['contact_number'])): ?>
                                        <div class="invalid-feedback"><?= e($fieldErrors['contact_number']) ?></div>
                                    <?php endif; ?>
                                </div>
                                <div>
                                    <label class="form-label" for="address">Address</label>
                                    <textarea
                                        id="address"
                                        name="address"
                                        class="form-control emp-profile-textarea<?= isset($fieldErrors['address']) ? ' is-invalid' : '' ?>"
                                        rows="2"
                                        maxlength="500"
                                        placeholder="Home address"
                                        <?= $showContactForm ? '' : 'tabindex="-1"' ?>><?= e($form['address'] ?? '') ?></textarea>
                                    <?php if (isset($fieldErrors['address'])): ?>
                                        <div class="invalid-feedback"><?= e($fieldErrors['address']) ?></div>
                                    <?php endif; ?>
                                </div>
                                <div class="emp-contact-form-actions">
                                    <?php if ($hasSavedContact): ?>
                                        <a
                                            href="<?= e($profileUrl) ?>"
                                            class="btn profile-btn-secondary"
                                            data-contact-cancel>
                                            Cancel
                                        </a>
                                    <?php endif; ?>
                                    <button type="submit" class="btn btn-primary profile-btn-primary">
                                        <i class="bi bi-check-lg" aria-hidden="true"></i>
                                        Save Contact Information
                                    </button>
                                </div>
                            </div>
                        </form>
                    </div>
                </section>

                <!-- Password -->
                <section class="dashboard-panel emp-profile-card" id="password">
                    <div class="panel-header emp-profile-panel-header">
                        <h5>Change Password</h5>
                    </div>
                    <div class="panel-body emp-profile-panel-body">
                        <form method="POST" action="<?= url('employee/profile/password') ?>" class="employee-profile-form" autocomplete="off">
                            <input type="hidden" name="_token" value="<?= e($csrfToken) ?>">
                            <div class="emp-profile-form-stack">
                                <div>
                                    <label class="form-label" for="currentPassword">Current Password</label>
                                    <input type="password" id="currentPassword" name="current_password" class="form-control" required autocomplete="current-password">
                                </div>
                                <div class="emp-profile-pass-row">
                                    <div>
                                        <label class="form-label" for="newPassword">New Password</label>
                                        <input type="password" id="newPassword" name="new_password" class="form-control" minlength="8" required autocomplete="new-password">
                                    </div>
                                    <div>
                                        <label class="form-label" for="confirmPassword">Confirm</label>
                                        <input type="password" id="confirmPassword" name="confirm_password" class="form-control" minlength="8" required autocomplete="new-password">
                                    </div>
                                </div>
                                <div>
                                    <button type="submit" class="btn btn-primary profile-btn-primary">
                                        <i class="bi bi-shield-lock" aria-hidden="true"></i>
                                        Update password
                                    </button>
                                </div>
                            </div>
                        </form>
                    </div>
                </section>
            </div>
        </div>
    </div>
</div>

<script src="<?= asset('js/employee-profile.js') ?>"></script>
