<?php

declare(strict_types=1);

/**
 * Employee self-service profile and password updates.
 */
class EmployeeProfileController extends EmployeePortalController
{
    public function index(): void
    {
        $employee = $this->requireEmployeeProfile();
        $serviceLabel = !empty($employee['date_hired'])
            ? (formatServiceLength((string) $employee['date_hired']) ?: '—')
            : '—';

        $this->renderPortal('employee/profile', $employee, [
            'pageTitle'    => 'My Profile',
            'serviceLabel' => $serviceLabel,
            'fieldErrors'  => [],
            'form'         => [
                'contact_number' => (string) ($employee['contact_number'] ?? ''),
                'address'        => (string) ($employee['address'] ?? ''),
            ],
            'editContact'  => isset($_GET['edit_contact']) && (string) $_GET['edit_contact'] !== '0',
        ]);
    }

    public function update(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            redirect('employee/profile');
        }

        $employee = $this->requireEmployeeProfile();

        if (!validateCsrfToken($_POST['_token'] ?? null)) {
            flash('error', 'Invalid security token. Please try again.');
            redirect('employee/profile');
        }

        $contact = trim((string) ($_POST['contact_number'] ?? ''));
        $address = trim((string) ($_POST['address'] ?? ''));

        $errors = [];
        if ($contact !== '' && strlen($contact) > 40) {
            $errors['contact_number'] = 'Contact number must be 40 characters or fewer.';
        }
        if ($address !== '' && strlen($address) > 500) {
            $errors['address'] = 'Address must be 500 characters or fewer.';
        }

        if ($errors !== []) {
            $serviceLabel = !empty($employee['date_hired'])
                ? (formatServiceLength((string) $employee['date_hired']) ?: '—')
                : '—';
            $this->renderPortal('employee/profile', $employee, [
                'pageTitle'    => 'My Profile',
                'serviceLabel' => $serviceLabel,
                'fieldErrors'  => $errors,
                'form'         => [
                    'contact_number' => $contact,
                    'address'        => $address,
                ],
                'editContact'  => true,
            ]);
            return;
        }

        $ok = (new Employee())->updateSelfContact(
            (int) $employee['id'],
            $contact !== '' ? $contact : null,
            $address !== '' ? $address : null
        );

        if (!$ok) {
            flash('error', 'Unable to update your contact information. Please try again.');
            redirect('employee/profile');
        }

        flash('success', 'Contact information updated successfully.');
        redirect('employee/profile');
    }

    public function updatePassword(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            redirect('employee/profile');
        }

        $employee = $this->requireEmployeeProfile();

        if (!validateCsrfToken($_POST['_token'] ?? null)) {
            flash('error', 'Invalid security token. Please try again.');
            redirect('employee/profile');
        }

        $current = (string) ($_POST['current_password'] ?? '');
        $new = (string) ($_POST['new_password'] ?? '');
        $confirm = (string) ($_POST['confirm_password'] ?? '');

        if ($current === '' || $new === '' || $confirm === '') {
            flash('error', 'Please complete all password fields.');
            redirect('employee/profile#password');
        }

        if (strlen($new) < 8) {
            flash('error', 'New password must be at least 8 characters.');
            redirect('employee/profile#password');
        }

        if ($new !== $confirm) {
            flash('error', 'New password and confirmation do not match.');
            redirect('employee/profile#password');
        }

        $userModel = new User();
        $user = $userModel->findByEmail((string) ($employee['email'] ?? ''));
        // Prefer ID lookup
        $userById = $userModel->findById((int) $employee['user_id']);
        if ($userById === null) {
            flash('error', 'Account not found.');
            redirect('employee/profile#password');
        }

        // Need password_hash from the canonical users row (findById includes it).
        $authUser = $userById;
        if (!verifyPassword($current, (string) ($authUser['password_hash'] ?? ''))) {
            flash('error', 'Current password is incorrect.');
            redirect('employee/profile#password');
        }

        if (!$userModel->updatePassword((int) $employee['user_id'], $new)) {
            flash('error', 'Unable to update password. Please try again.');
            redirect('employee/profile#password');
        }

        regenerateCsrfToken();
        flash('success', 'Password changed successfully.');
        redirect('employee/profile#password');
    }

    public function updatePhoto(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            redirect('employee/profile');
        }

        $employee = $this->requireEmployeeProfile();

        if (!validateCsrfToken($_POST['_token'] ?? null)) {
            flash('error', 'Invalid security token. Please try again.');
            redirect('employee/profile');
        }

        if (!isset($_FILES['profile_photo']) || !is_array($_FILES['profile_photo'])) {
            flash('error', 'Please choose a profile photo to upload.');
            redirect('employee/profile');
        }

        $file = $_FILES['profile_photo'];
        if ((int) ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            flash('error', 'Please choose a profile photo to upload.');
            redirect('employee/profile');
        }

        $errors = validateUploadedFile($file, ALLOWED_IMAGE_MIMES, 2 * 1024 * 1024);
        if ($errors !== []) {
            flash('error', $errors[0] ?? 'Invalid image file.');
            redirect('employee/profile');
        }

        $dir = ensureUploadDirectory(UPLOAD_PROFILE_PHOTOS);
        $safeName = generateSafeFilename((string) ($file['name'] ?? 'photo.jpg'));
        $dest = $dir . DIRECTORY_SEPARATOR . $safeName;

        if (!move_uploaded_file((string) $file['tmp_name'], $dest)) {
            flash('error', 'Unable to save the profile photo. Please try again.');
            redirect('employee/profile');
        }

        $relative = UPLOAD_PROFILE_PHOTOS . '/' . $safeName;
        $old = trim((string) ($employee['profile_photo'] ?? ''));

        if (!(new Employee())->updateProfilePhoto((int) $employee['id'], $relative)) {
            @unlink($dest);
            flash('error', 'Unable to update profile photo.');
            redirect('employee/profile');
        }

        // Remove previous photo if it lived under the uploads folder
        if ($old !== '' && $old !== $relative && str_starts_with($old, UPLOAD_PROFILE_PHOTOS . '/')) {
            $oldAbs = ROOT_PATH . DIRECTORY_SEPARATOR . str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $old);
            if (is_file($oldAbs)) {
                @unlink($oldAbs);
            }
        }

        flash('success', 'Profile photo updated successfully.');
        redirect('employee/profile');
    }

    /**
     * Stream the authenticated employee's profile photo.
     */
    public function photo(): void
    {
        $employee = $this->requireEmployeeProfile();
        $relative = trim((string) ($employee['profile_photo'] ?? ''));
        if ($relative === '') {
            http_response_code(404);
            exit;
        }

        streamProfilePhotoFile($relative);
    }
}
