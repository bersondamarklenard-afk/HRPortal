<?php

declare(strict_types=1);

/**
 * HTML email renderer + sender for notification events.
 * Uses MailService / SMTP config from the environment — never hardcodes credentials.
 */
class NotificationMailer
{
    private MailService $mail;

    public function __construct(?MailService $mail = null)
    {
        $this->mail = $mail ?? new MailService();
    }

    public function getMail(): MailService
    {
        return $this->mail;
    }

    /**
     * Send a notification email. Failures are logged by MailService and do not throw.
     *
     * @param list<string> $paragraphs Plain-text paragraphs (will be escaped)
     */
    public function send(
        string $to,
        string $greetingName,
        string $subject,
        string $headline,
        array $paragraphs,
        string $ctaLabel,
        string $actionUrl
    ): bool {
        $to = strtolower(trim($to));
        if ($to === '') {
            return false;
        }

        $html = $this->renderHtml([
            'subject'      => $subject,
            'headline'     => $headline,
            'greetingName' => $greetingName !== '' ? $greetingName : 'there',
            'paragraphs'   => $paragraphs,
            'ctaLabel'     => $ctaLabel !== '' ? $ctaLabel : 'View in HR Portal',
            'ctaUrl'       => $actionUrl !== '' ? $actionUrl : url('login'),
        ]);

        $text = $this->renderText([
            'headline'     => $headline,
            'greetingName' => $greetingName !== '' ? $greetingName : 'there',
            'paragraphs'   => $paragraphs,
            'ctaLabel'     => $ctaLabel !== '' ? $ctaLabel : 'View in HR Portal',
            'ctaUrl'       => $actionUrl !== '' ? $actionUrl : url('login'),
        ]);

        return $this->mail->send($to, $subject, $html, $text);
    }

    /**
     * @param array{
     *   subject: string,
     *   headline: string,
     *   greetingName: string,
     *   paragraphs: list<string>,
     *   ctaLabel: string,
     *   ctaUrl: string
     * } $d
     */
    private function renderHtml(array $d): string
    {
        $h = static fn (string $v): string => htmlspecialchars($v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');

        $org = $h($this->mail->getOrganizationName());
        $location = $h($this->mail->getOrganizationLocation());
        $systemName = $h(
            defined('SYSTEM_DISPLAY_NAME')
                ? SYSTEM_DISPLAY_NAME
                : 'Human Resource Management System'
        );
        $logoUrl = $h(function_exists('mailLogoSrc') ? mailLogoSrc() : mailLogoUrl());
        $logoAlt = $h(mailLogoAlt());
        $subject = $h($d['subject']);
        $headline = $h($d['headline']);
        $greeting = $h($d['greetingName']);
        $ctaLabel = $h($d['ctaLabel']);
        $ctaUrl = $h($d['ctaUrl']);

        $paragraphsHtml = '';
        foreach ($d['paragraphs'] as $p) {
            $p = trim($p);
            if ($p === '') {
                continue;
            }
            $paragraphsHtml .= '<p style="margin:0 0 14px;font-size:15px;line-height:1.55;color:#334155;">'
                . $h($p)
                . '</p>';
        }
        if ($paragraphsHtml === '') {
            $paragraphsHtml = '<p style="margin:0 0 14px;font-size:15px;line-height:1.55;color:#334155;">'
                . 'You have a new notification in the HR Management System.'
                . '</p>';
        }

        return <<<HTML
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>{$subject}</title>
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
  {$paragraphsHtml}

  <table role="presentation" cellspacing="0" cellpadding="0" style="margin:10px 0 18px;">
    <tr>
      <td style="border-radius:8px;background:#003B6D;">
        <a href="{$ctaUrl}" style="display:inline-block;padding:14px 22px;font-size:15px;font-weight:700;color:#ffffff;text-decoration:none;">
          {$ctaLabel}
        </a>
      </td>
    </tr>
  </table>
  <p style="margin:0 0 12px;font-size:12px;line-height:1.5;color:#94a3b8;">
    If the button does not work, copy and paste this link into your browser:
  </p>
  <p style="margin:0 0 12px;font-size:12px;line-height:1.5;word-break:break-all;color:#003B6D;">{$ctaUrl}</p>
</td>
</tr>
<tr>
<td style="padding:18px 28px 24px;border-top:1px solid #e2e8f0;background:#f8fafc;">
  <p style="margin:0 0 4px;font-size:13px;color:#475569;font-weight:600;">{$org}</p>
  <p style="margin:0 0 4px;font-size:12px;color:#64748b;">{$systemName}</p>
  <p style="margin:0 0 10px;font-size:12px;color:#64748b;">{$location}</p>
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
     *   headline: string,
     *   greetingName: string,
     *   paragraphs: list<string>,
     *   ctaLabel: string,
     *   ctaUrl: string
     * } $d
     */
    private function renderText(array $d): string
    {
        $lines = [
            $d['headline'],
            '',
            'Hello ' . $d['greetingName'] . ',',
            '',
        ];
        foreach ($d['paragraphs'] as $p) {
            $p = trim($p);
            if ($p !== '') {
                $lines[] = $p;
                $lines[] = '';
            }
        }
        $lines[] = $d['ctaLabel'] . ': ' . $d['ctaUrl'];
        $lines[] = '';
        $lines[] = $this->mail->getOrganizationName();
        $lines[] = defined('SYSTEM_DISPLAY_NAME')
            ? SYSTEM_DISPLAY_NAME
            : 'Human Resource Management System';
        $lines[] = $this->mail->getOrganizationLocation();
        $lines[] = 'This is an automated email. Please do not reply.';

        return implode("\n", $lines);
    }
}
