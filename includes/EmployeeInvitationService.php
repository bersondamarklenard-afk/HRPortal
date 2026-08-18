<?php

declare(strict_types=1);

/**
 * Issues secure activation tokens and sends registration invitation emails.
 */
class EmployeeInvitationService
{
    private Employee $employees;
    private User $users;
    private MailService $mail;
    private int $expiryHours;

    public function __construct(
        ?Employee $employees = null,
        ?User $users = null,
        ?MailService $mail = null
    ) {
        $this->employees = $employees ?? new Employee();
        $this->users = $users ?? new User();
        $this->mail = $mail ?? new MailService();
        $cfg = require CONFIG_PATH . '/mail.php';
        $this->expiryHours = max(1, (int) ($cfg['invite_expiry_hours'] ?? 72));
    }

    public function getExpiryHours(): int
    {
        return $this->expiryHours;
    }

    /**
     * Create a new invitation token and attempt to email the employee.
     * Registration is never rolled back by email failure.
     *
     * @return array{sent: bool, error: ?string, activation_url: ?string}
     */
    public function issueAndSend(int $employeeId): array
    {
        $employee = $this->employees->findById($employeeId);
        if ($employee === null) {
            return ['sent' => false, 'error' => 'Employee not found.', 'activation_url' => null];
        }

        if (!empty($employee['invitation_activated_at'])) {
            return [
                'sent'           => false,
                'error'          => 'This account is already activated.',
                'activation_url' => null,
            ];
        }

        $plainToken = $this->generateToken();
        $expiresAt = date('Y-m-d H:i:s', time() + ($this->expiryHours * 3600));

        $this->employees->setInvitationToken(
            $employeeId,
            hash('sha256', $plainToken),
            $expiresAt,
            INVITATION_STATUS_PENDING
        );

        $activationUrl = url('invite/' . $plainToken);
        $email = strtolower(trim((string) ($employee['email'] ?? '')));

        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $err = 'Employee email is missing or invalid.';
            $this->employees->recordInvitationFailure($employeeId, $err);
            return ['sent' => false, 'error' => $err, 'activation_url' => $activationUrl];
        }

        $method = (string) ($employee['registration_method'] ?? REGISTRATION_METHOD_HR);
        $payload = $this->buildEmailPayload($employee, $activationUrl, $method);

        $ok = $this->mail->send($email, $payload['subject'], $payload['html'], $payload['text']);

        if ($ok && $this->mail->deliversToInbox()) {
            $this->employees->recordInvitationSent($employeeId);
            return ['sent' => true, 'error' => null, 'activation_url' => $activationUrl];
        }

        $err = $this->mail->getLastError()
            ?? $this->mail->configurationIssue()
            ?? 'Unable to send invitation email.';
        $this->employees->recordInvitationFailure($employeeId, $err);

        return ['sent' => false, 'error' => $err, 'activation_url' => $activationUrl];
    }

    /**
     * Resend invitation (new token + new expiry).
     *
     * @return array{sent: bool, error: ?string}
     */
    public function resend(int $employeeId): array
    {
        $result = $this->issueAndSend($employeeId);

        return ['sent' => $result['sent'], 'error' => $result['error']];
    }

    /**
     * Validate a plain-text activation token.
     *
     * @return array{
     *   ok: bool,
     *   reason: 'valid'|'missing'|'invalid'|'expired'|'activated'|'inactive',
     *   employee: ?array<string, mixed>
     * }
     */
    public function validateToken(string $plainToken): array
    {
        $plainToken = trim($plainToken);
        if ($plainToken === '' || !preg_match('/^[a-f0-9]{64}$/', $plainToken)) {
            return ['ok' => false, 'reason' => 'invalid', 'employee' => null];
        }

        $hash = hash('sha256', $plainToken);
        $employee = $this->employees->findByInviteTokenHash($hash);

        if ($employee === null) {
            return ['ok' => false, 'reason' => 'invalid', 'employee' => null];
        }

        if (!empty($employee['invitation_activated_at'])) {
            return ['ok' => false, 'reason' => 'activated', 'employee' => $employee];
        }

        if (empty($employee['is_active'])) {
            return ['ok' => false, 'reason' => 'inactive', 'employee' => $employee];
        }

        $expires = (string) ($employee['invite_token_expires_at'] ?? '');
        if ($expires === '' || strtotime($expires) < time()) {
            $this->employees->markInvitationExpired((int) $employee['id']);
            return ['ok' => false, 'reason' => 'expired', 'employee' => $employee];
        }

        return ['ok' => true, 'reason' => 'valid', 'employee' => $employee];
    }

    /**
     * Mark invitation activated (token used or first password change completed).
     */
    public function markActivatedByUserId(int $userId): void
    {
        $employee = $this->employees->findByUserId($userId);
        if ($employee === null) {
            return;
        }
        $this->employees->markInvitationActivated((int) $employee['id']);
    }

    public function markActivatedByEmployeeId(int $employeeId): void
    {
        $this->employees->markInvitationActivated($employeeId);
    }

    private function generateToken(): string
    {
        return bin2hex(random_bytes(32));
    }

    /**
     * @param array<string, mixed> $employee
     * @return array{subject: string, html: string, text: string}
     */
    private function buildEmailPayload(array $employee, string $activationUrl, string $method): array
    {
        $isSelf = $method === REGISTRATION_METHOD_SELF;
        $org = $this->mail->getOrganizationName();
        $location = $this->mail->getOrganizationLocation();
        $systemName = defined('SYSTEM_DISPLAY_NAME')
            ? SYSTEM_DISPLAY_NAME
            : 'Human Resource Management System';
        $defaultPassword = defined('DEFAULT_ACCOUNT_PASSWORD')
            ? DEFAULT_ACCOUNT_PASSWORD
            : '12345678';
        $loginUrl = url('login');
        $accountEmail = strtolower(trim((string) ($employee['email'] ?? '')));
        // Public absolute URL when available; otherwise CID (embedded by MailService).
        $logoUrl = function_exists('mailLogoSrc') ? mailLogoSrc() : mailLogoUrl();
        $logoAlt = mailLogoAlt();

        $firstName = trim((string) ($employee['first_name'] ?? ''));
        $isPlaceholder = strcasecmp($firstName, 'Pending') === 0
            || strcasecmp((string) ($employee['last_name'] ?? ''), 'Registration') === 0;
        $greetingName = (!$isPlaceholder && $firstName !== '') ? $firstName : 'there';

        if ($isSelf) {
            $subject = 'Welcome to the Human Resource Management System';
            $headline = 'Complete Your Account Setup';
            $lead = 'Your HR Administrator has registered your account in the Human Resource Management System. '
                . 'Use the credentials below, then open the login page to sign in for the first time.';
            $steps = [
                'Click the button below to open the log in page.',
                'Sign in with your email and the default password, or choose Continue with Google using the same email.',
                'You will be required to complete first-time setup (set a new password) after signing in.',
                'Complete your Personal Information and Employment Information when prompted.',
                'After your profile is complete, you can access the Employee Dashboard.',
            ];
            $ctaLabel = 'Go to Log In';
        } else {
            $subject = 'Your Human Resource Management System Account is Ready';
            $headline = 'Your Account is Ready';
            $lead = 'Your HR Administrator has created your account and completed your employee profile '
                . 'in the Human Resource Management System. Use the credentials below for your first login.';
            $steps = [
                'Click the button below to open the log in page.',
                'Sign in with your email and the default password, or choose Continue with Google using the same email.',
                'You will be required to complete first-time setup (set a new password) after signing in.',
                'After setup, you can use the Employee Dashboard right away.',
            ];
            $ctaLabel = 'Go to Log In';
        }

        $note = 'Your invitation link expires in ' . $this->expiryHours . ' hours. '
            . 'If the link is expired or invalid, you can still sign in at the login page using your '
            . 'registered email address and the default password (' . $defaultPassword . '), '
            . 'or Continue with Google with that same email, then complete first-time setup when prompted.';

        $payload = [
            'org'              => $org,
            'location'         => $location,
            'systemName'       => $systemName,
            'logoUrl'          => $logoUrl,
            'logoAlt'          => $logoAlt,
            'headline'         => $headline,
            'greetingName'     => $greetingName,
            'lead'             => $lead,
            'steps'            => $steps,
            'ctaLabel'         => $ctaLabel,
            'ctaUrl'           => $activationUrl,
            'loginUrl'         => $loginUrl,
            'note'             => $note,
            'email'            => $accountEmail,
            'defaultPassword'  => $defaultPassword,
            'expiryHours'      => $this->expiryHours,
        ];

        return [
            'subject' => $subject,
            'html'    => $this->renderHtmlTemplate($payload),
            'text'    => $this->renderTextTemplate($payload),
        ];
    }

    /**
     * @param array{
     *   org: string,
     *   location: string,
     *   systemName: string,
     *   logoUrl: string,
     *   logoAlt: string,
     *   headline: string,
     *   greetingName: string,
     *   lead: string,
     *   steps: list<string>,
     *   ctaLabel: string,
     *   ctaUrl: string,
     *   loginUrl: string,
     *   note: string,
     *   email: string,
     *   defaultPassword: string,
     *   expiryHours: int
     * } $d
     */
    private function renderHtmlTemplate(array $d): string
    {
        $stepsHtml = '';
        foreach ($d['steps'] as $i => $step) {
            $n = $i + 1;
            $stepsHtml .= '<tr><td style="padding:6px 0;font-size:14px;line-height:1.5;color:#334155;">'
                . '<span style="display:inline-block;width:22px;height:22px;line-height:22px;text-align:center;'
                . 'border-radius:50%;background:#003B6D;color:#fff;font-size:12px;font-weight:700;'
                . 'margin-right:10px;">' . $n . '</span>'
                . htmlspecialchars($step, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')
                . '</td></tr>';
        }

        $h = static fn (string $v): string => htmlspecialchars($v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');

        $org = $h($d['org']);
        $location = $h($d['location']);
        $systemName = $h($d['systemName']);
        $logoUrl = $h($d['logoUrl']);
        $logoAlt = $h($d['logoAlt'] ?? mailLogoAlt());
        $headline = $h($d['headline']);
        $greeting = $h($d['greetingName']);
        $lead = $h($d['lead']);
        $ctaLabel = $h($d['ctaLabel']);
        $ctaUrl = $h($d['ctaUrl']);
        $loginUrl = $h($d['loginUrl']);
        $note = $h($d['note']);
        $email = $h($d['email']);
        $defaultPassword = $h($d['defaultPassword']);
        $safeUrlPlain = $h($d['ctaUrl']);

        return <<<HTML
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>{$headline}</title>
</head>
<body style="margin:0;padding:0;background:#f1f5f9;font-family:Segoe UI,Roboto,Helvetica,Arial,sans-serif;color:#0f172a;">
<table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="background:#f1f5f9;padding:24px 12px;">
<tr>
<td align="center">
<table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="max-width:600px;background:#ffffff;border-radius:12px;overflow:hidden;border:1px solid #e2e8f0;">
<tr>
<td style="background:#003B6D;padding:26px 28px 22px;text-align:left;">
  <table role="presentation" cellspacing="0" cellpadding="0" style="width:100%;">
    <tr>
      <td style="vertical-align:middle;width:52px;">
        <img src="{$logoUrl}" width="48" height="48" alt="{$logoAlt}" style="display:block;border:0;border-radius:10px;background:#ffffff;padding:4px;outline:none;text-decoration:none;-ms-interpolation-mode:bicubic;">
      </td>
      <td style="vertical-align:middle;padding-left:12px;">
        <div style="font-size:18px;font-weight:700;color:#ffffff;line-height:1.3;">{$systemName}</div>
        <div style="margin-top:4px;font-size:13px;color:rgba(255,255,255,0.88);line-height:1.4;">{$location}</div>
      </td>
    </tr>
  </table>
  <div style="margin-top:14px;font-size:12px;color:rgba(255,255,255,0.75);">{$org}</div>
</td>
</tr>
<tr>
<td style="padding:28px 28px 8px;">
  <h1 style="margin:0 0 12px;font-size:20px;line-height:1.35;color:#0f172a;">{$headline}</h1>
  <p style="margin:0 0 14px;font-size:15px;line-height:1.55;color:#334155;">Hello {$greeting},</p>
  <p style="margin:0 0 18px;font-size:15px;line-height:1.55;color:#334155;">{$lead}</p>

  <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="margin:0 0 20px;background:#f8fafc;border:1px solid #e2e8f0;border-radius:10px;">
    <tr>
      <td style="padding:16px 18px;">
        <div style="font-size:12px;font-weight:700;letter-spacing:0.04em;text-transform:uppercase;color:#64748b;margin-bottom:10px;">Your login credentials</div>
        <p style="margin:0 0 8px;font-size:14px;line-height:1.5;color:#334155;">
          <strong style="color:#0f172a;">Email:</strong>
          <span style="font-family:Consolas,Monaco,monospace;">{$email}</span>
        </p>
        <p style="margin:0 0 10px;font-size:14px;line-height:1.5;color:#334155;">
          <strong style="color:#0f172a;">Default password:</strong>
          <span style="font-family:Consolas,Monaco,monospace;font-weight:700;color:#003B6D;">{$defaultPassword}</span>
        </p>
        <p style="margin:0;font-size:13px;line-height:1.45;color:#64748b;">
          Use this password only for your first login. You will be required to change it immediately afterward.
        </p>
      </td>
    </tr>
  </table>

  <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="margin:0 0 20px;">
    {$stepsHtml}
  </table>

  <table role="presentation" cellspacing="0" cellpadding="0" style="margin:8px 0 12px;">
    <tr>
      <td style="border-radius:8px;background:#003B6D;">
        <a href="{$ctaUrl}" style="display:inline-block;padding:14px 22px;font-size:15px;font-weight:700;color:#ffffff;text-decoration:none;">
          {$ctaLabel}
        </a>
      </td>
    </tr>
  </table>
  <p style="margin:0 0 18px;font-size:13px;line-height:1.5;color:#64748b;">
    Prefer the regular login page?
    <a href="{$loginUrl}" style="color:#003B6D;font-weight:600;text-decoration:underline;">Open Log In</a>
  </p>

  <p style="margin:0 0 8px;font-size:13px;line-height:1.5;color:#64748b;">{$note}</p>
  <p style="margin:0 0 4px;font-size:12px;line-height:1.5;color:#94a3b8;">If the button does not work, copy and paste this link into your browser:</p>
  <p style="margin:0 0 12px;font-size:12px;line-height:1.5;word-break:break-all;color:#003B6D;">{$safeUrlPlain}</p>
</td>
</tr>
<tr>
<td style="padding:18px 28px 24px;border-top:1px solid #e2e8f0;background:#f8fafc;">
  <p style="margin:0 0 4px;font-size:13px;color:#475569;font-weight:600;">{$systemName}</p>
  <p style="margin:0 0 4px;font-size:12px;color:#64748b;">{$location}</p>
  <p style="margin:0 0 10px;font-size:12px;color:#64748b;">{$org}</p>
  <p style="margin:0;font-size:11px;color:#94a3b8;">This is an automated email. Please do not reply.</p>
</td>
</tr>
</table>
</td>
</tr>
</table>
</body>
</html>
HTML;
    }

    /**
     * @param array{
     *   org: string,
     *   location: string,
     *   systemName: string,
     *   headline: string,
     *   greetingName: string,
     *   lead: string,
     *   steps: list<string>,
     *   ctaLabel: string,
     *   ctaUrl: string,
     *   loginUrl: string,
     *   note: string,
     *   email: string,
     *   defaultPassword: string
     * } $d
     */
    private function renderTextTemplate(array $d): string
    {
        $lines = [
            $d['systemName'],
            $d['location'],
            $d['org'],
            '',
            $d['headline'],
            '',
            'Hello ' . $d['greetingName'] . ',',
            '',
            $d['lead'],
            '',
            'Your login credentials:',
            'Email: ' . $d['email'],
            'Default password: ' . $d['defaultPassword'],
            '',
            'Use this password only for your first login. You must change it immediately after signing in.',
            '',
        ];
        foreach ($d['steps'] as $i => $step) {
            $lines[] = ($i + 1) . '. ' . $step;
        }
        $lines[] = '';
        $lines[] = $d['ctaLabel'] . ':';
        $lines[] = $d['ctaUrl'];
        $lines[] = '';
        $lines[] = 'Login page:';
        $lines[] = $d['loginUrl'];
        $lines[] = '';
        $lines[] = $d['note'];
        $lines[] = '';
        $lines[] = 'This is an automated email. Please do not reply.';

        return implode("\n", $lines);
    }
}
