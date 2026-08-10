<?php

declare(strict_types=1);

/**
 * Lightweight SMTP / PHP mail sender for transactional HTML email.
 * Credentials and host are read from environment via config/mail.php.
 */
class MailService
{
    /** @var array<string, mixed> */
    private array $config;

    private ?string $lastError = null;

    /** @var list<string> */
    private array $debugLines = [];

    public function __construct(?array $config = null)
    {
        $this->config = $config ?? require CONFIG_PATH . '/mail.php';
    }

    /**
     * Driver name: smtp | mail | log.
     */
    public function getMailer(): string
    {
        return strtolower((string) ($this->config['mailer'] ?? 'smtp'));
    }

    /**
     * Whether messages are delivered to a real mailbox (not only a log file).
     */
    public function deliversToInbox(): bool
    {
        $mailer = $this->getMailer();

        if ($mailer === 'log') {
            return false;
        }

        return $this->isConfigured();
    }

    /**
     * Human-readable reason why real delivery is not ready (null if ready).
     */
    public function configurationIssue(): ?string
    {
        $mailer = $this->getMailer();
        $from = trim((string) ($this->config['from_address'] ?? ''));

        if ($mailer === 'log') {
            return 'Email is in log-only mode (MAIL_MAILER=log). Messages are written to storage/logs/mail.log and are not delivered to Gmail. Set MAIL_MAILER=smtp and configure Gmail SMTP in .env.';
        }

        if ($from === '' || !$this->isValidEmailAddress($from)) {
            return 'MAIL_FROM_ADDRESS is missing or invalid. Use a real address (for Gmail SMTP, usually the same as MAIL_USERNAME).';
        }

        if ($mailer === 'mail') {
            return null;
        }

        // smtp (default)
        $host = trim((string) ($this->config['host'] ?? ''));
        $user = trim((string) ($this->config['username'] ?? ''));
        $pass = (string) ($this->config['password'] ?? '');

        if ($host === '') {
            return 'MAIL_HOST is empty. For Gmail use smtp.gmail.com.';
        }
        if ($user === '') {
            return 'MAIL_USERNAME is empty. Use your full Gmail address.';
        }
        if ($pass === '') {
            return 'MAIL_PASSWORD is empty. Use a Google App Password (not your normal Gmail password).';
        }

        return null;
    }

    public function isConfigured(): bool
    {
        return $this->configurationIssue() === null;
    }

    public function getLastError(): ?string
    {
        return $this->lastError;
    }

    public function getOrganizationName(): string
    {
        $name = trim((string) ($this->config['organization_name'] ?? ''));

        return $name !== '' ? $name : (string) env('APP_NAME', 'HR Portal');
    }

    public function getOrganizationLocation(): string
    {
        $location = trim((string) ($this->config['organization_location'] ?? ''));
        if ($location !== '') {
            return $location;
        }

        return defined('ORGANIZATION_LOCATION_DEFAULT')
            ? ORGANIZATION_LOCATION_DEFAULT
            : 'General Emilio Aguinaldo, Cavite';
    }

    public function getFromName(): string
    {
        $name = trim((string) ($this->config['from_name'] ?? ''));

        return $name !== '' ? $name : $this->getOrganizationName();
    }

    /**
     * Send an HTML email (plain-text alternative is auto-generated if omitted).
     */
    public function send(string $to, string $subject, string $htmlBody, ?string $textBody = null): bool
    {
        $this->lastError = null;
        $this->debugLines = [];
        $to = strtolower(trim($to));

        if ($to === '' || !$this->isValidEmailAddress($to)) {
            $this->lastError = 'Invalid recipient email address.';
            $this->logFailure($to, $subject, $this->lastError);
            return false;
        }

        $issue = $this->configurationIssue();
        if ($issue !== null) {
            // Log driver still writes a local copy for debugging, but is not "sent".
            if ($this->getMailer() === 'log') {
                $from = trim((string) ($this->config['from_address'] ?? 'noreply@localhost'));
                $textBody = $textBody ?? $this->htmlToText($htmlBody);
                $this->sendViaLog($to, $subject, $htmlBody, $textBody);
            }
            $this->lastError = $issue;
            $this->logFailure($to, $subject, $issue);
            return false;
        }

        $from = trim((string) $this->config['from_address']);
        $fromName = $this->getFromName();
        $textBody = $textBody ?? $this->htmlToText($htmlBody);
        $mailer = $this->getMailer();

        $ok = false;
        if ($mailer === 'mail') {
            $ok = $this->sendViaPhpMail($to, $from, $fromName, $subject, $htmlBody, $textBody);
        } else {
            $ok = $this->sendViaSmtp($to, $from, $fromName, $subject, $htmlBody, $textBody);
        }

        if (!$ok) {
            $this->logFailure($to, $subject, $this->lastError ?? 'Unknown mail error');
        } else {
            $this->logSuccess($to, $subject);
        }

        return $ok;
    }

    private function isValidEmailAddress(string $email): bool
    {
        if (filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return true;
        }

        // Allow rare local dev addresses.
        return (bool) preg_match('/^[^\s@]+@[^\s@]+\.[^\s@]+$/', $email)
            || (bool) preg_match('/^[^\s@]+@localhost$/i', $email);
    }

    private function logDir(): string
    {
        $dir = ROOT_PATH . '/storage/logs';
        if (!is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }

        return $dir;
    }

    private function logFailure(string $to, string $subject, string $error): void
    {
        $entry = sprintf(
            "[%s] FAIL TO: %s | SUBJECT: %s | ERROR: %s\n",
            date('Y-m-d H:i:s'),
            $to,
            $subject,
            $error
        );
        if ($this->debugLines !== []) {
            $entry .= "SMTP TRACE:\n" . implode("\n", $this->debugLines) . "\n";
        }
        $entry .= "\n";
        @file_put_contents($this->logDir() . '/mail-error.log', $entry, FILE_APPEND | LOCK_EX);
    }

    private function logSuccess(string $to, string $subject): void
    {
        $entry = sprintf(
            "[%s] OK TO: %s | SUBJECT: %s\n",
            date('Y-m-d H:i:s'),
            $to,
            $subject
        );
        @file_put_contents($this->logDir() . '/mail.log', $entry, FILE_APPEND | LOCK_EX);
    }

    private function sendViaLog(string $to, string $subject, string $html, string $text): bool
    {
        $file = $this->logDir() . '/mail.log';
        $entry = sprintf(
            "[%s] LOG-ONLY TO: %s | SUBJECT: %s\n--- TEXT ---\n%s\n--- HTML ---\n%s\n\n",
            date('Y-m-d H:i:s'),
            $to,
            $subject,
            $text,
            $html
        );

        if (@file_put_contents($file, $entry, FILE_APPEND | LOCK_EX) === false) {
            $this->lastError = 'Unable to write mail log file.';
            return false;
        }

        return true;
    }

    private function sendViaPhpMail(
        string $to,
        string $from,
        string $fromName,
        string $subject,
        string $html,
        string $text
    ): bool {
        $boundary = 'b_' . bin2hex(random_bytes(12));
        $headers = [
            'MIME-Version: 1.0',
            'From: ' . $this->formatAddress($from, $fromName),
            'Reply-To: ' . $from,
            'Content-Type: multipart/alternative; boundary="' . $boundary . '"',
            'X-Mailer: HR-Portal',
        ];

        $body = "--{$boundary}\r\n"
            . "Content-Type: text/plain; charset=UTF-8\r\n"
            . "Content-Transfer-Encoding: base64\r\n\r\n"
            . chunk_split(base64_encode($text))
            . "--{$boundary}\r\n"
            . "Content-Type: text/html; charset=UTF-8\r\n"
            . "Content-Transfer-Encoding: base64\r\n\r\n"
            . chunk_split(base64_encode($html))
            . "--{$boundary}--\r\n";

        $encodedSubject = '=?UTF-8?B?' . base64_encode($subject) . '?=';

        if (!@mail($to, $encodedSubject, $body, implode("\r\n", $headers))) {
            $this->lastError = 'PHP mail() failed to send the message. Configure SMTP instead for reliable Gmail delivery.';
            return false;
        }

        return true;
    }

    private function sendViaSmtp(
        string $to,
        string $from,
        string $fromName,
        string $subject,
        string $html,
        string $text
    ): bool {
        $host = trim((string) $this->config['host']);
        $port = (int) ($this->config['port'] ?? 587);
        $encryption = strtolower((string) ($this->config['encryption'] ?? 'tls'));
        $username = (string) ($this->config['username'] ?? '');
        $password = (string) ($this->config['password'] ?? '');
        $sslVerify = !empty($this->config['ssl_verify']);
        $debug = !empty($this->config['debug']);

        // Gmail commonly uses 587+tls (STARTTLS) or 465+ssl (implicit TLS).
        if ($encryption === 'ssl' || $port === 465) {
            $remote = 'ssl://' . $host . ':' . ($port === 0 ? 465 : $port);
            $useStartTls = false;
        } else {
            $remote = 'tcp://' . $host . ':' . ($port === 0 ? 587 : $port);
            $useStartTls = in_array($encryption, ['tls', 'starttls', ''], true) || $port === 587;
        }

        $context = stream_context_create([
            'ssl' => [
                'verify_peer'       => $sslVerify,
                'verify_peer_name'  => $sslVerify,
                'allow_self_signed' => !$sslVerify,
                'crypto_method'     => STREAM_CRYPTO_METHOD_TLSv1_2_CLIENT
                    | (defined('STREAM_CRYPTO_METHOD_TLSv1_3_CLIENT')
                        ? STREAM_CRYPTO_METHOD_TLSv1_3_CLIENT
                        : 0),
            ],
        ]);

        $socket = @stream_socket_client(
            $remote,
            $errno,
            $errstr,
            30,
            STREAM_CLIENT_CONNECT,
            $context
        );

        if ($socket === false) {
            $this->lastError = "Unable to connect to SMTP server {$host}:{$port} ({$errno}): {$errstr}";
            return false;
        }

        stream_set_timeout($socket, 30);

        try {
            $this->expect($socket, [220], $debug);

            $ehloHost = 'localhost';
            $this->command($socket, 'EHLO ' . $ehloHost, [250], $debug);

            if ($useStartTls) {
                $this->command($socket, 'STARTTLS', [220], $debug);
                $crypto = STREAM_CRYPTO_METHOD_TLS_CLIENT;
                if (defined('STREAM_CRYPTO_METHOD_TLSv1_2_CLIENT')) {
                    $crypto = STREAM_CRYPTO_METHOD_TLSv1_2_CLIENT
                        | (defined('STREAM_CRYPTO_METHOD_TLSv1_3_CLIENT')
                            ? STREAM_CRYPTO_METHOD_TLSv1_3_CLIENT
                            : 0);
                }
                if (!stream_socket_enable_crypto($socket, true, $crypto)) {
                    throw new RuntimeException(
                        'STARTTLS negotiation failed. Try MAIL_ENCRYPTION=ssl and MAIL_PORT=465, or set MAIL_SSL_VERIFY=false for local XAMPP.'
                    );
                }
                $this->command($socket, 'EHLO ' . $ehloHost, [250], $debug);
            }

            if ($username !== '') {
                $this->command($socket, 'AUTH LOGIN', [334], $debug);
                $this->command($socket, base64_encode($username), [334], $debug);
                $this->command($socket, base64_encode($password), [235], $debug);
            }

            // Gmail requires From-address to match authenticated account (or a verified alias).
            $this->command($socket, 'MAIL FROM:<' . $from . '>', [250], $debug);
            $this->command($socket, 'RCPT TO:<' . $to . '>', [250, 251], $debug);
            $this->command($socket, 'DATA', [354], $debug);

            $boundary = 'b_' . bin2hex(random_bytes(12));
            $encodedSubject = '=?UTF-8?B?' . base64_encode($subject) . '?=';
            $messageId = sprintf(
                '<%s@%s>',
                bin2hex(random_bytes(16)),
                preg_replace('/^ssl:\/\//', '', $host) ?: 'localhost'
            );

            $message = 'Date: ' . date('r') . "\r\n"
                . 'From: ' . $this->formatAddress($from, $fromName) . "\r\n"
                . 'To: <' . $to . ">\r\n"
                . 'Message-ID: ' . $messageId . "\r\n"
                . 'Subject: ' . $encodedSubject . "\r\n"
                . "MIME-Version: 1.0\r\n"
                . 'Content-Type: multipart/alternative; boundary="' . $boundary . "\"\r\n"
                . "\r\n"
                . '--' . $boundary . "\r\n"
                . "Content-Type: text/plain; charset=UTF-8\r\n"
                . "Content-Transfer-Encoding: base64\r\n\r\n"
                . chunk_split(base64_encode($text))
                . '--' . $boundary . "\r\n"
                . "Content-Type: text/html; charset=UTF-8\r\n"
                . "Content-Transfer-Encoding: base64\r\n\r\n"
                . chunk_split(base64_encode($html))
                . '--' . $boundary . "--\r\n"
                . ".\r\n";

            fwrite($socket, $message);
            $this->expect($socket, [250], $debug);
            $this->command($socket, 'QUIT', [221, 250], $debug);

            fclose($socket);
            return true;
        } catch (Throwable $e) {
            $raw = $e->getMessage();
            // Friendlier Gmail auth hints
            if (str_contains($raw, '535') || stripos($raw, 'Username and Password not accepted') !== false) {
                $this->lastError = 'Gmail rejected the login. Use a Google App Password (not your normal password), '
                    . 'enable 2-Step Verification, and set MAIL_USERNAME / MAIL_FROM_ADDRESS to the same Gmail account.';
            } elseif (str_contains($raw, '530') || stripos($raw, 'Authentication Required') !== false) {
                $this->lastError = 'SMTP authentication required. Check MAIL_USERNAME and MAIL_PASSWORD (App Password).';
            } else {
                $this->lastError = $raw;
            }
            if (is_resource($socket)) {
                fclose($socket);
            }
            return false;
        }
    }

    /**
     * @param resource $socket
     * @param list<int> $okCodes
     */
    private function command($socket, string $command, array $okCodes, bool $debug = false): void
    {
        // Never log the password line (base64 of app password).
        $safe = str_starts_with($command, 'AUTH') ? $command : (
            preg_match('/^[A-Za-z0-9+\/=]{20,}$/', $command) ? '[credentials]' : $command
        );
        if ($debug) {
            $this->debugLines[] = '>>> ' . $safe;
        }
        fwrite($socket, $command . "\r\n");
        $this->expect($socket, $okCodes, $debug);
    }

    /**
     * @param resource $socket
     * @param list<int> $okCodes
     */
    private function expect($socket, array $okCodes, bool $debug = false): void
    {
        $response = '';
        while (($line = fgets($socket, 515)) !== false) {
            $response .= $line;
            if ($debug) {
                $this->debugLines[] = '<<< ' . rtrim($line, "\r\n");
            }
            if (isset($line[3]) && $line[3] === ' ') {
                break;
            }
            // Multi-line EHLO responses end with "250 " line; continue otherwise.
            if (strlen($line) >= 4 && $line[3] === '-') {
                continue;
            }
        }

        $code = (int) substr($response, 0, 3);
        if (!in_array($code, $okCodes, true)) {
            throw new RuntimeException(
                'SMTP error (' . $code . '): ' . trim($response !== '' ? $response : 'empty response')
            );
        }
    }

    private function formatAddress(string $email, string $name): string
    {
        $name = trim($name);
        if ($name === '') {
            return '<' . $email . '>';
        }

        $safe = addcslashes($name, '"\\');

        return '"' . $safe . '" <' . $email . '>';
    }

    private function htmlToText(string $html): string
    {
        $text = preg_replace('/<br\s*\/?>/i', "\n", $html) ?? $html;
        $text = preg_replace('/<\/p>/i', "\n\n", $text) ?? $text;
        $text = strip_tags($text);
        $text = html_entity_decode($text, ENT_QUOTES | ENT_HTML5, 'UTF-8');

        return trim(preg_replace("/[ \t]+/", ' ', $text) ?? $text);
    }
}
