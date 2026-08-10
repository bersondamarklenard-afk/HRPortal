<?php
/**
 * Register by Email — create pending employee account.
 *
 * @var array<string, string> $old
 * @var string|null           $error
 */
$old = $old ?? [];
$error = $error ?? null;
$mailConfigured = $mailConfigured ?? false;
$mailConfigIssue = $mailConfigIssue ?? null;
$fieldErrors = [];
if (is_string($error) && $error !== '') {
    $fieldErrors['email'] = $error;
}
?>

<div class="page-header employee-form-header">
    <div>
        <h2>Register by Email</h2>
        <p>Create a pending employee account. The employee completes their profile after first login.</p>
    </div>
    <a href="<?= url('hr/employees') ?>" class="btn btn-outline-secondary employee-form-back">
        <i class="bi bi-arrow-left" aria-hidden="true"></i>
        Back
    </a>
</div>

<?php if (!$mailConfigured): ?>
    <div class="alert alert-warning employee-form-alert" role="alert">
        <strong>Email delivery is not ready.</strong>
        Welcome messages will not reach Gmail until SMTP is configured in
        <code>.env</code>
        (MAIL_MAILER=smtp, MAIL_HOST=smtp.gmail.com, Gmail App Password).
        <?php if (is_string($mailConfigIssue) && $mailConfigIssue !== ''): ?>
            <br><span class="small"><?= e($mailConfigIssue) ?></span>
        <?php endif; ?>
        The employee account can still be created and you can resend once mail works.
    </div>
<?php endif; ?>

<form
    action="<?= url('hr/employees/store-email') ?>"
    method="POST"
    class="employee-form employee-form-shell"
    novalidate>

    <input type="hidden" name="_token" value="<?= e(csrfToken()) ?>">

    <div class="employee-form-card">
        <section class="employee-form-section employee-form-section--last" aria-labelledby="empEmailHeading">
            <div class="employee-form-section-head">
                <div class="employee-form-section-icon" aria-hidden="true">
                    <i class="bi bi-envelope-at"></i>
                </div>
                <div>
                    <h3 id="empEmailHeading">Employee Email</h3>
                    <p>Only the email address is required. No personal or employment data is collected at this step.</p>
                </div>
            </div>

            <div class="employee-form-grid employee-form-grid--2">
                <div class="employee-form-field employee-form-field--wide">
                    <label class="form-label" for="email">
                        Email Address
                        <span class="required-mark" aria-hidden="true">*</span>
                    </label>
                    <input
                        type="email"
                        id="email"
                        name="email"
                        class="form-control<?= isset($fieldErrors['email']) ? ' is-invalid' : '' ?>"
                        value="<?= e($old['email'] ?? '') ?>"
                        placeholder="name@example.com"
                        autocomplete="email"
                        required
                        autofocus
                        aria-required="true"
                        <?= isset($fieldErrors['email']) ? 'aria-invalid="true" aria-describedby="email_error email_hint"' : 'aria-describedby="email_hint"' ?>>
                    <?php if (isset($fieldErrors['email'])): ?>
                        <div class="invalid-feedback d-block" id="email_error">
                            <?= e($fieldErrors['email']) ?>
                        </div>
                    <?php endif; ?>
                    <small class="form-text employee-form-hint" id="email_hint">
                        A temporary password is set automatically. After the employee logs in and sets a new password,
                        they will be asked to complete their profile before using the portal.
                    </small>
                </div>
            </div>
        </section>

        <div class="employee-form-actions">
            <a href="<?= url('hr/employees') ?>" class="btn btn-light border">Cancel</a>
            <button type="submit" class="btn btn-primary employee-form-submit">
                <i class="bi bi-send" aria-hidden="true"></i>
                Register Email
            </button>
        </div>
    </div>
</form>
