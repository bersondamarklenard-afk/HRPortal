<?php

declare(strict_types=1);

/**
 * Session management helpers.
 */

function initSession(int $lifetime = 7200, string $sessionName = 'hr_portal_session'): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }

    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    ini_set('session.cookie_httponly', '1');
    // Lax is required for Google OAuth: after Google redirects back (top-level GET),
    // the browser must send the session cookie so the OAuth "state" is available.
    // Strict would drop the cookie and fail every Google callback.
    ini_set('session.cookie_samesite', 'Lax');
    ini_set('session.gc_maxlifetime', (string) $lifetime);

    // Serve session on the whole app path when hosted under /hrweb
    $cookiePath = '/';
    global $appConfig;
    if (isset($appConfig['url'])) {
        $basePath = parse_url((string) $appConfig['url'], PHP_URL_PATH);
        if (is_string($basePath) && $basePath !== '' && $basePath !== '/') {
            $cookiePath = rtrim($basePath, '/') . '/';
        }
    }

    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => $cookiePath,
        'secure'   => (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off'),
        'httponly' => true,
        'samesite' => 'Lax',
    ]);

    session_name($sessionName);
    session_start();

    if (!isset($_SESSION['_initiated'])) {
        session_regenerate_id(true);
        $_SESSION['_initiated'] = true;
    }
}

function destroySession(): void
{
    $_SESSION = [];

    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(
            session_name(),
            '',
            time() - 42000,
            $params['path'],
            $params['domain'],
            (bool) $params['secure'],
            (bool) $params['httponly']
        );
    }

    session_destroy();
}

function setAuthSession(
    int $userId,
    string $role,
    string $authProvider = AUTH_PROVIDER_PASSWORD,
    bool $mustChangePassword = false,
    bool $mustCompleteProfile = false,
    ?bool $canSwitchWorkspace = null,
    ?string $workspace = null
): void {
    session_regenerate_id(true);

    $_SESSION[SESSION_USER_ID]   = $userId;
    $_SESSION[SESSION_USER_ROLE] = $role;
    $_SESSION[SESSION_AUTH_PROVIDER] = $authProvider;

    if ($mustChangePassword) {
        $_SESSION[SESSION_MUST_CHANGE_PASSWORD] = true;
    } else {
        unset($_SESSION[SESSION_MUST_CHANGE_PASSWORD]);
    }

    if ($mustCompleteProfile) {
        $_SESSION[SESSION_MUST_COMPLETE_PROFILE] = true;
    } else {
        unset($_SESSION[SESSION_MUST_COMPLETE_PROFILE]);
    }

    // Dual-role (HR account with linked employee profile) workspace support.
    if ($canSwitchWorkspace === null) {
        $canSwitchWorkspace = $role === ROLE_HR && userHasSwitchableEmployeeProfile($userId);
    }

    if ($canSwitchWorkspace) {
        $_SESSION[SESSION_CAN_SWITCH_WORKSPACE] = true;
        $ws = $workspace;
        if ($ws !== WORKSPACE_ADMIN && $ws !== WORKSPACE_EMPLOYEE) {
            $ws = WORKSPACE_ADMIN;
        }
        $_SESSION[SESSION_WORKSPACE] = $ws;
    } else {
        unset($_SESSION[SESSION_CAN_SWITCH_WORKSPACE]);
        if ($role === ROLE_HR) {
            $_SESSION[SESSION_WORKSPACE] = WORKSPACE_ADMIN;
        } else {
            $_SESSION[SESSION_WORKSPACE] = WORKSPACE_EMPLOYEE;
        }
    }
}

function clearAuthSession(): void
{
    unset(
        $_SESSION[SESSION_USER_ID],
        $_SESSION[SESSION_USER_ROLE],
        $_SESSION[SESSION_AUTH_PROVIDER],
        $_SESSION[SESSION_MUST_CHANGE_PASSWORD],
        $_SESSION[SESSION_MUST_COMPLETE_PROFILE],
        $_SESSION[SESSION_GOOGLE_OAUTH_STATE],
        $_SESSION[SESSION_WORKSPACE],
        $_SESSION[SESSION_CAN_SWITCH_WORKSPACE]
    );
}

function mustChangePassword(): bool
{
    return !empty($_SESSION[SESSION_MUST_CHANGE_PASSWORD]);
}

function mustCompleteProfile(): bool
{
    return !empty($_SESSION[SESSION_MUST_COMPLETE_PROFILE]);
}

function authProvider(): ?string
{
    return isset($_SESSION[SESSION_AUTH_PROVIDER])
        ? (string) $_SESSION[SESSION_AUTH_PROVIDER]
        : null;
}

