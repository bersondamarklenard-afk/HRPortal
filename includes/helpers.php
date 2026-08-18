<?php

declare(strict_types=1);

/**
 * General-purpose helper functions.
 */

/**
 * Escape output for safe HTML rendering.
 */
function e(?string $value): string
{
    return htmlspecialchars($value ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/**
 * Official Primary Administrator email (system-protected account).
 */
function primaryAdminEmail(): string
{
    $fromEnv = '';
    if (function_exists('env')) {
        $fromEnv = strtolower(trim((string) env('PRIMARY_ADMIN_EMAIL', '')));
    }
    if ($fromEnv !== '') {
        return $fromEnv;
    }

    if (defined('PRIMARY_ADMIN_EMAIL')) {
        return strtolower(trim((string) PRIMARY_ADMIN_EMAIL));
    }

    return 'lgugea.hrmo@gmail.com';
}

/**
 * Whether an email addresses the non-deletable Primary Administrator.
 */
function isPrimaryAdministratorEmail(?string $email): bool
{
    $email = strtolower(trim((string) $email));
    $primary = primaryAdminEmail();

    return $email !== '' && $primary !== '' && $email === $primary;
}

/**
 * Whether a user row is the Primary Administrator.
 *
 * @param array<string, mixed>|null $user
 */
function isPrimaryAdministratorUser(?array $user): bool
{
    if ($user === null) {
        return false;
    }

    return isPrimaryAdministratorEmail((string) ($user['email'] ?? ''));
}

/**
 * Whether the currently authenticated admin may change the given HR account via Admin Management.
 * The Primary Administrator account is never modifiable by other administrators.
 */
function canModifyAdministratorAccount(array $targetUser, ?int $actorUserId = null): bool
{
    if (!isPrimaryAdministratorUser($targetUser)) {
        return true;
    }

    // Primary account is not editable in Administrator Management by anyone else.
    // Own limited profile edits belong on the profile / settings surface, not this module.
    return false;
}

/**
 * Whether an employee record may be edited or removed via HR Employee Management.
 * The Primary Administrator remains listed but cannot be changed by other administrators.
 *
 * @param array<string, mixed> $employee
 */
function canModifyEmployeeRecord(array $employee): bool
{
    return !isPrimaryAdministratorEmail((string) ($employee['email'] ?? ''));
}

/**
 * Build an absolute application URL.
 */
function url(string $path = ''): string
{
    global $appConfig;

    $base = rtrim($appConfig['url'] ?? '', '/');
    $path = ltrim($path, '/');

    return $path === '' ? $base : "{$base}/{$path}";
}

/**
 * Build an asset URL.
 */
function asset(string $path): string
{
    return url('assets/' . ltrim($path, '/'));
}

/**
 * Public base URL for remotely hosted mail assets (must be reachable by recipients).
 * Prefer PUBLIC_ASSET_BASE_URL (production HTTPS); falls back to APP_URL.
 */
function mailPublicBaseUrl(): string
{
    $base = trim((string) env('PUBLIC_ASSET_BASE_URL', ''));
    if ($base === '') {
        global $appConfig;
        $base = (string) ($appConfig['url'] ?? env('APP_URL', ''));
    }

    return rtrim($base, '/');
}

/**
 * Whether a URL is usable as a remote image source in email clients.
 * Localhost / private hosts fail for Gmail and other remote recipients.
 */
function isMailSafeRemoteUrl(string $url): bool
{
    $url = trim($url);
    if ($url === '' || preg_match('#^https?://#i', $url) !== 1) {
        return false;
    }

    $host = strtolower((string) (parse_url($url, PHP_URL_HOST) ?? ''));
    if ($host === '') {
        return false;
    }

    if (
        $host === 'localhost'
        || $host === '127.0.0.1'
        || $host === '::1'
        || str_ends_with($host, '.local')
        || str_ends_with($host, '.localhost')
        || preg_match('#^(10\.|192\.168\.|172\.(1[6-9]|2\d|3[0-1])\.)#', $host) === 1
    ) {
        return false;
    }

    // Require HTTPS for remote logos in production-safe emails (Gmail-friendly).
    if (stripos($url, 'https://') !== 0 && (string) env('APP_ENV', 'production') === 'production') {
        return false;
    }

    return true;
}

/**
 * Relative mail logo path under the project root (PNG preferred for Gmail).
 */
function mailLogoRelativePath(): string
{
    $relative = trim((string) env('MAIL_LOGO_PATH', 'assets/img/apple-touch-icon.png'));
    $relative = ltrim(str_replace('\\', '/', $relative), '/');

    if ($relative === '' || preg_match('#^[a-zA-Z]:[/\\\\]#', $relative) === 1) {
        $relative = 'assets/img/apple-touch-icon.png';
    }

    if (str_ends_with(strtolower($relative), '.svg')) {
        $relative = 'assets/img/apple-touch-icon.png';
    }

    return $relative;
}

/**
 * Absolute filesystem path to the logo file used for CID embedding, if present.
 */
function mailLogoFilePath(): ?string
{
    $candidates = [
        mailLogoRelativePath(),
        'assets/img/apple-touch-icon.png',
        'assets/img/favicon-48.png',
        'assets/img/favicon-32.png',
    ];

    $root = defined('ROOT_PATH') ? ROOT_PATH : dirname(__DIR__);

    foreach ($candidates as $rel) {
        $rel = ltrim(str_replace('\\', '/', (string) $rel), '/');
        $full = $root . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $rel);
        if (is_file($full) && is_readable($full)) {
            return $full;
        }
    }

    return null;
}

/**
 * Remote absolute URL for the logo when a public host is configured.
 * Prefer MAIL_LOGO_URL; else PUBLIC_ASSET_BASE_URL or APP_URL + path.
 * Returns empty string when only localhost / private URLs would be produced.
 */
function mailLogoUrl(): string
{
    $explicit = trim((string) env('MAIL_LOGO_URL', ''));
    if ($explicit !== '' && isMailSafeRemoteUrl($explicit)) {
        return $explicit;
    }

    $base = mailPublicBaseUrl();
    if ($base === '') {
        return '';
    }

    $url = $base . '/' . mailLogoRelativePath();

    return isMailSafeRemoteUrl($url) ? $url : '';
}

/**
 * Accessible alt text for mail logo images.
 */
function mailLogoAlt(): string
{
    $org = trim((string) env('ORGANIZATION_NAME', ''));
    if ($org !== '') {
        return $org . ' logo';
    }

    $name = trim((string) env('APP_NAME', 'HR Portal'));

    return ($name !== '' ? $name : 'HR Portal') . ' logo';
}

/**
 * Preferred logo src for HTML templates before MailService rewrites to CID.
 * Uses public HTTPS URL when available; otherwise a stable placeholder CID that
 * MailService embeds from local disk (works without a public host).
 */
function mailLogoSrc(): string
{
    $remote = mailLogoUrl();
    if ($remote !== '') {
        return $remote;
    }

    // Local / non-public install: MailService will attach the file and map this CID.
    return 'cid:hr-portal-logo';
}

/**
 * Redirect and terminate execution.
 */
function redirect(string $path, int $statusCode = 302): never
{
    header('Location: ' . url($path), true, $statusCode);
    exit;
}

/**
 * Store a flash message for the next request.
 */
function flash(string $type, string $message): void
{
    $_SESSION[SESSION_FLASH][$type][] = $message;
}

/**
 * Retrieve and clear flash messages.
 *
 * @return array<string, list<string>>
 */
function getFlashMessages(): array
{
    $messages = $_SESSION[SESSION_FLASH] ?? [];
    unset($_SESSION[SESSION_FLASH]);

    return $messages;
}

/**
 * Render a view file with optional data.
 */
function view(string $viewPath, array $data = []): void
{
    extract($data, EXTR_SKIP);

    $fullPath = VIEWS_PATH . '/' . ltrim($viewPath, '/') . '.php';

    if (!is_file($fullPath)) {
        throw new RuntimeException("View not found: {$viewPath}");
    }

    require $fullPath;
}

/**
 * Check whether the current user has a specific role.
 */
function hasRole(string $role): bool
{
    return isset($_SESSION[SESSION_USER_ROLE]) && $_SESSION[SESSION_USER_ROLE] === $role;
}

/**
 * Check whether the current user is authenticated.
 */
function isAuthenticated(): bool
{
    return isset($_SESSION[SESSION_USER_ID]);
}

/**
 * Whether the session may use the full portal (dashboards, profile, notifications).
 *
 * True only after a real login and when invitation / first-time gates are clear.
 * Intermediate steps (force password change, forced onboarding) are not portal-ready.
 */
function isPortalReady(): bool
{
    if (!isAuthenticated()) {
        return false;
    }

    if (function_exists('mustChangePassword') && mustChangePassword()) {
        return false;
    }

    if (function_exists('mustCompleteProfile') && mustCompleteProfile()) {
        return false;
    }

    return true;
}

/**
 * Get the authenticated user's ID or null.
 */
function authUserId(): ?int
{
    return isset($_SESSION[SESSION_USER_ID]) ? (int) $_SESSION[SESSION_USER_ID] : null;
}

/**
 * Get the authenticated user's role or null.
 */
function authUserRole(): ?string
{
    return $_SESSION[SESSION_USER_ROLE] ?? null;
}

/**
 * Whether a user account has a linked employee profile suitable for Employee workspace.
 */
function userHasSwitchableEmployeeProfile(int $userId): bool
{
    if ($userId <= 0) {
        return false;
    }

    try {
        $employee = (new Employee())->findByUserId($userId);
        if ($employee === null) {
            return false;
        }

        // Placeholder / incomplete registration is not a usable dual workspace.
        return Employee::isProfileComplete($employee);
    } catch (Throwable) {
        return false;
    }
}

/**
 * Dual-role accounts: Administrator (users.role=hr) with a full employee profile.
 */
function canSwitchWorkspace(): bool
{
    if (!isAuthenticated() || authUserRole() !== ROLE_HR) {
        return false;
    }

    $userId = (int) (authUserId() ?? 0);
    // Always re-check profile (e.g. just completed onboarding mid-session).
    $can = userHasSwitchableEmployeeProfile($userId);
    $_SESSION[SESSION_CAN_SWITCH_WORKSPACE] = $can;

    return $can;
}

/**
 * Active UI workspace for the current session.
 */
function authWorkspace(): string
{
    $role = authUserRole();
    if ($role === ROLE_EMPLOYEE) {
        return WORKSPACE_EMPLOYEE;
    }

    if ($role !== ROLE_HR) {
        return WORKSPACE_EMPLOYEE;
    }

    $ws = (string) ($_SESSION[SESSION_WORKSPACE] ?? WORKSPACE_ADMIN);
    if ($ws !== WORKSPACE_ADMIN && $ws !== WORKSPACE_EMPLOYEE) {
        $ws = WORKSPACE_ADMIN;
    }

    // Dual-role only may enter employee workspace.
    if ($ws === WORKSPACE_EMPLOYEE && !canSwitchWorkspace()) {
        return WORKSPACE_ADMIN;
    }

    return $ws;
}

function setAuthWorkspace(string $workspace): bool
{
    if (!canSwitchWorkspace()) {
        return false;
    }

    if ($workspace !== WORKSPACE_ADMIN && $workspace !== WORKSPACE_EMPLOYEE) {
        return false;
    }

    $_SESSION[SESSION_WORKSPACE] = $workspace;

    return true;
}

function isActingAsAdministrator(): bool
{
    return authUserRole() === ROLE_HR && authWorkspace() === WORKSPACE_ADMIN;
}

function isActingAsEmployee(): bool
{
    if (authUserRole() === ROLE_EMPLOYEE) {
        return true;
    }

    return authUserRole() === ROLE_HR
        && canSwitchWorkspace()
        && authWorkspace() === WORKSPACE_EMPLOYEE;
}

/**
 * Role scope for in-app notification lists (bell) based on active workspace.
 */
function authNotificationRole(): ?string
{
    if (!isAuthenticated()) {
        return null;
    }

    if (isActingAsEmployee()) {
        return ROLE_EMPLOYEE;
    }

    if (authUserRole() === ROLE_HR) {
        return ROLE_HR;
    }

    return authUserRole();
}

/**
 * Default landings for the active workspace / account type.
 */
function authHomePath(): string
{
    if (mustCompleteProfile()) {
        return 'employee/onboarding';
    }

    if (isActingAsEmployee()) {
        return 'employee/dashboard';
    }

    if (authUserRole() === ROLE_HR) {
        return 'hr/dashboard';
    }

    if (authUserRole() === ROLE_EMPLOYEE) {
        return 'employee/dashboard';
    }

    return 'login';
}

/**
 * Confirm the authenticated user's identity for destructive admin actions.
 * Accepts the account password hash, or (when Google Sign-In is linked / used)
 * typing the account email as confirmation — Google's password is never available to us.
 *
 * @return array{ok: bool, message: string}
 */
function verifySensitiveAdminCredentials(string $password, string $confirmEmail = ''): array
{
    $userId = (int) (authUserId() ?? 0);
    if ($userId <= 0) {
        return ['ok' => false, 'message' => 'Unauthorized.'];
    }

    try {
        $actor = (new User())->findById($userId);
    } catch (Throwable) {
        $actor = null;
    }

    if ($actor === null) {
        return ['ok' => false, 'message' => 'Unauthorized.'];
    }

    $hash = (string) ($actor['password_hash'] ?? '');
    if ($password !== '' && $hash !== '' && verifyPassword($password, $hash)) {
        return ['ok' => true, 'message' => ''];
    }

    $accountEmail = strtolower(trim((string) ($actor['email'] ?? '')));
    $confirmEmail = strtolower(trim($confirmEmail));
    $hasGoogle = trim((string) ($actor['google_id'] ?? '')) !== '';
    $sessionGoogle = function_exists('authProvider')
        && authProvider() === AUTH_PROVIDER_GOOGLE;

    // Google Sign-In users often never use (or know) the portal password.
    if (
        ($hasGoogle || $sessionGoogle)
        && $accountEmail !== ''
        && $confirmEmail !== ''
        && hash_equals($accountEmail, $confirmEmail)
    ) {
        return ['ok' => true, 'message' => ''];
    }

    if ($password !== '' && ($hasGoogle || $sessionGoogle)) {
        return [
            'ok'      => false,
            'message' => 'That is not your HR Portal password (Google account passwords cannot be used here). '
                . 'Enter the password for email/password login, or type your full account email below to confirm.',
        ];
    }

    if ($password !== '') {
        return [
            'ok'      => false,
            'message' => 'Incorrect password. Please try again.',
        ];
    }

    if ($hasGoogle || $sessionGoogle) {
        return [
            'ok'      => false,
            'message' => 'Enter your HR Portal password, or type your full account email to confirm this action.',
        ];
    }

    return [
        'ok'      => false,
        'message' => 'Please enter your account password to confirm deletion.',
    ];
}

/**
 * Month labels keyed by "01" … "12".
 *
 * @return array<string, string>
 */
function hireMonthOptions(): array
{
    return [
        '01' => 'January',
        '02' => 'February',
        '03' => 'March',
        '04' => 'April',
        '05' => 'May',
        '06' => 'June',
        '07' => 'July',
        '08' => 'August',
        '09' => 'September',
        '10' => 'October',
        '11' => 'November',
        '12' => 'December',
    ];
}

/**
 * Years available for Date Hired (current year down to a reasonable past).
 *
 * @return list<int>
 */
function hireYearOptions(int $span = 60): array
{
    $current = (int) date('Y');
    $start = $current + 1;
    $end = max(1970, $current - $span);

    $years = [];
    for ($y = $start; $y >= $end; $y--) {
        $years[] = $y;
    }

    return $years;
}

/**
 * Convert month + year POST values into a stable DATE storage value (YYYY-MM-01).
 */
function dateHiredFromMonthYear(mixed $month, mixed $year): ?string
{
    $month = str_pad(trim((string) $month), 2, '0', STR_PAD_LEFT);
    $year = trim((string) $year);

    if ($month === '' || $month === '00' || $year === '') {
        return null;
    }

    if (!preg_match('/^(0[1-9]|1[0-2])$/', $month)) {
        return null;
    }

    if (!preg_match('/^\d{4}$/', $year)) {
        return null;
    }

    $y = (int) $year;
    $maxYear = (int) date('Y') + 1;
    if ($y < 1970 || $y > $maxYear) {
        return null;
    }

    return sprintf('%04d-%s-01', $y, $month);
}

/**
 * Extract month (01-12) and year from a stored hire date (DATE or datetime string).
 *
 * @return array{month: string, year: string}
 */
function monthYearFromDateHired(mixed $dateHired): array
{
    $raw = trim((string) $dateHired);
    if ($raw === '') {
        return ['month' => '', 'year' => ''];
    }

    if (str_contains($raw, ' ')) {
        $raw = substr($raw, 0, 10);
    }

    // Accept YYYY-MM-DD or YYYY-MM
    if (preg_match('/^(\d{4})-(\d{2})(?:-\d{2})?$/', $raw, $m)) {
        return [
            'month' => $m[2],
            'year'  => $m[1],
        ];
    }

    $ts = strtotime($raw);
    if ($ts === false) {
        return ['month' => '', 'year' => ''];
    }

    return [
        'month' => date('m', $ts),
        'year'  => date('Y', $ts),
    ];
}

/**
 * Human-readable hire period, e.g. "August 2026".
 */
function formatDateHiredMonthYear(mixed $dateHired): string
{
    $parts = monthYearFromDateHired($dateHired);
    if ($parts['month'] === '' || $parts['year'] === '') {
        return '';
    }

    $months = hireMonthOptions();
    $label = $months[$parts['month']] ?? null;
    if ($label === null) {
        return '';
    }

    return $label . ' ' . $parts['year'];
}

/**
 * Length of service from date hired (month/year precision) to now.
 * Examples: "15 Years", "2 Years 3 Months", "10 Months", "1 Month"
 */
function formatServiceLength(mixed $dateHired, ?DateTimeInterface $asOf = null): string
{
    $parts = monthYearFromDateHired($dateHired);
    if ($parts['month'] === '' || $parts['year'] === '') {
        return '—';
    }

    try {
        $start = new DateTimeImmutable(sprintf(
            '%s-%s-01',
            $parts['year'],
            $parts['month']
        ));
    } catch (Exception) {
        return '—';
    }

    $end = $asOf instanceof DateTimeInterface
        ? DateTimeImmutable::createFromInterface($asOf)
        : new DateTimeImmutable('today');

    // Normalize to first of current month for consistent month-year math
    $endMonth = $end->modify('first day of this month')->setTime(0, 0, 0);
    $start = $start->setTime(0, 0, 0);

    if ($start > $endMonth) {
        return '—';
    }

    $diff = $start->diff($endMonth);
    $years = (int) $diff->y;
    $months = (int) $diff->m;

    if ($years <= 0 && $months <= 0) {
        // Hired this calendar month — treat as less than one full month
        return 'Less than 1 Month';
    }

    $segments = [];

    if ($years > 0) {
        $segments[] = $years === 1 ? '1 Year' : $years . ' Years';
    }

    if ($months > 0) {
        $segments[] = $months === 1 ? '1 Month' : $months . ' Months';
    }

    return implode(' ', $segments);
}

/**
 * Cache-busting version key for a profile photo (file path + timestamps).
 *
 * @param array<string, mixed> $employee
 */
function employeeProfilePhotoVersion(array $employee): string
{
    $path = trim((string) ($employee['profile_photo'] ?? ''));
    $stamp = (string) ($employee['updated_at'] ?? '');
    if ($stamp !== '') {
        $ts = strtotime($stamp);

        return $ts !== false ? (string) $ts : $stamp;
    }
    if ($path !== '') {
        return substr(sha1($path), 0, 12);
    }

    return '0';
}

/**
 * Whether the employee row has a stored profile photo path.
 *
 * @param array<string, mixed> $employee
 */
function employeeHasProfilePhoto(array $employee): bool
{
    return trim((string) ($employee['profile_photo'] ?? '')) !== '';
}

/**
 * Authenticated URL that streams an employee's profile photo.
 * Uses a single DB column (employees.profile_photo) as the source of truth.
 *
 * @param array<string, mixed> $employee
 * @param 'self'|'hr' $audience
 */
function employeeProfilePhotoUrl(array $employee, string $audience = 'hr'): ?string
{
    if (!employeeHasProfilePhoto($employee)) {
        return null;
    }

    $version = employeeProfilePhotoVersion($employee);

    if ($audience === 'self') {
        return url('employee/profile/photo') . '?v=' . rawurlencode($version);
    }

    $id = (int) ($employee['id'] ?? 0);
    if ($id <= 0) {
        return null;
    }

    return url('hr/employees/photo/' . $id) . '?v=' . rawurlencode($version);
}

/**
 * Resolve and stream a relative profile photo path under UPLOAD_PROFILE_PHOTOS.
 * Terminates the request.
 */
function streamProfilePhotoFile(string $relativePath): never
{
    $relative = str_replace(['\\', "\0"], ['/', ''], trim($relativePath));
    if (
        $relative === ''
        || str_contains($relative, '..')
        || !str_starts_with($relative, UPLOAD_PROFILE_PHOTOS . '/')
    ) {
        http_response_code(404);
        exit;
    }

    $absolute = ROOT_PATH . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relative);
    if (!is_file($absolute)) {
        http_response_code(404);
        exit;
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($absolute) ?: 'application/octet-stream';
    if (!in_array($mime, ALLOWED_IMAGE_MIMES, true)) {
        http_response_code(404);
        exit;
    }

    header('Content-Type: ' . $mime);
    header('Content-Length: ' . (string) filesize($absolute));
    header('Cache-Control: private, max-age=3600');
    header('X-Content-Type-Options: nosniff');
    readfile($absolute);
    exit;
}

/**
 * Plain-text preview from HTML/markdown-ish stored content.
 */
function textExcerpt(?string $html, int $maxLength = 140): string
{
    $text = trim(preg_replace('/\s+/u', ' ', strip_tags((string) ($html ?? ''))) ?? '');
    if ($text === '') {
        return '';
    }

    $maxLength = max(20, $maxLength);

    if (function_exists('mb_strlen') && function_exists('mb_substr')) {
        if (mb_strlen($text) <= $maxLength) {
            return $text;
        }

        return rtrim(mb_substr($text, 0, $maxLength - 1)) . '…';
    }

    if (strlen($text) <= $maxLength) {
        return $text;
    }

    return rtrim(substr($text, 0, $maxLength - 1)) . '…';
}

