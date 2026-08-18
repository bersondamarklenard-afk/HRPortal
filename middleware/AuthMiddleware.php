<?php

declare(strict_types=1);

/**
 * Authentication middleware — ensures user is logged in.
 * Enforces first-time login setup, then incomplete self-registration profile.
 */
class AuthMiddleware
{
    public static function handle(): void
    {
        header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
        header('Pragma: no-cache');
        header('Expires: 0');

        if (!isAuthenticated()) {
            flash('error', 'Please log in to continue.');
            redirect('login');
        }

        $path = self::currentPath();

        if (mustChangePassword()) {
            $allowed = ['account/change-password', 'logout'];
            if (in_array($path, $allowed, true)) {
                return;
            }
            flash('error', 'Please complete first-time setup by setting a new password before continuing.');
            redirect('account/change-password');
        }

        if (mustCompleteProfile()) {
            $allowed = [
                'employee/onboarding',
                'logout',
            ];
            if (in_array($path, $allowed, true)) {
                return;
            }
            flash('error', 'Please complete your employee profile to continue.');
            redirect('employee/onboarding');
        }
    }

    private static function currentPath(): string
    {
        global $appConfig;

        $uri = trim(parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH) ?? '', '/');
        $baseUrl = rtrim((string) ($appConfig['url'] ?? ''), '/');
        $basePath = trim(parse_url($baseUrl, PHP_URL_PATH) ?? '', '/');

        if ($basePath !== '' && str_starts_with($uri, $basePath)) {
            $uri = substr($uri, strlen($basePath));
        }

        return trim($uri, '/');
    }
}
