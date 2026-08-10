<?php

declare(strict_types=1);

/**
 * Prevent authenticated users from accessing guest-only pages.
 */
class GuestMiddleware
{
    public static function handle(): void
    {
        if (!isAuthenticated()) {
            return;
        }

        if (mustChangePassword()) {
            redirect('account/change-password');
        }

        redirect(authHomePath());
    }
}
