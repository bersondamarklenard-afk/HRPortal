<?php

declare(strict_types=1);

/**
 * CLI: test SMTP / invitation mail delivery.
 *
 * Usage:
 *   php tools/test_mail.php you@gmail.com
 */

require_once dirname(__DIR__) . '/includes/bootstrap.php';
require_once dirname(__DIR__) . '/includes/autoload.php';

$to = strtolower(trim((string) ($argv[1] ?? '')));
if ($to === '' || !filter_var($to, FILTER_VALIDATE_EMAIL)) {
    fwrite(STDERR, "Usage: php tools/test_mail.php recipient@gmail.com\n");
    exit(1);
}

$mail = new MailService();

echo "Mailer: " . $mail->getMailer() . PHP_EOL;
echo "Delivers to inbox: " . ($mail->deliversToInbox() ? 'yes' : 'no') . PHP_EOL;
$issue = $mail->configurationIssue();
if ($issue !== null) {
    echo "Config issue: {$issue}" . PHP_EOL;
    echo PHP_EOL . "Edit .env with Gmail SMTP settings, then re-run this test." . PHP_EOL;
    exit(2);
}

$subject = 'HR Portal mail test';
$html = '<p>This is a test message from the Human Resource Management System.</p>'
    . '<p>If you received this in Gmail, SMTP is configured correctly.</p>';

echo "Sending to {$to}..." . PHP_EOL;
$ok = $mail->send($to, $subject, $html);

if ($ok) {
    echo "SUCCESS: Message accepted by SMTP. Check the Gmail inbox (and Spam)." . PHP_EOL;
    exit(0);
}

echo "FAILED: " . ($mail->getLastError() ?? 'unknown error') . PHP_EOL;
echo "See storage/logs/mail-error.log for details." . PHP_EOL;
exit(3);
