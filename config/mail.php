<?php

declare(strict_types=1);

/**
 * Outbound mail configuration (SMTP credentials from environment).
 *
 * For Gmail delivery:
 * 1. Enable 2-Step Verification on the Google account
 * 2. Create an App Password: Google Account → Security → App passwords
 * 3. Set MAIL_MAILER=smtp, MAIL_HOST=smtp.gmail.com, and use the App Password
 *
 * @return array{
 *   mailer: string,
 *   host: string,
 *   port: int,
 *   username: string,
 *   password: string,
 *   encryption: string,
 *   from_address: string,
 *   from_name: string,
 *   invite_expiry_hours: int,
 *   organization_name: string,
 *   organization_location: string,
 *   logo_url: string,
 *   public_asset_base_url: string,
 *   ssl_verify: bool,
 *   debug: bool
 * }
 */
$password = (string) env('MAIL_PASSWORD', '');
// Gmail App Passwords are often shown with spaces — strip them.
$password = str_replace(' ', '', $password);

$publicAssetBase = rtrim(trim((string) env('PUBLIC_ASSET_BASE_URL', '')), '/');

return [
    'mailer' => strtolower((string) env('MAIL_MAILER', 'smtp')),
    'host'   => trim((string) env('MAIL_HOST', '')),
    'port'   => (int) env('MAIL_PORT', 587),
    'username' => trim((string) env('MAIL_USERNAME', '')),
    'password' => $password,
    'encryption' => strtolower((string) env('MAIL_ENCRYPTION', 'tls')),
    'from_address' => trim((string) env('MAIL_FROM_ADDRESS', '')),
    'from_name'    => (string) env('MAIL_FROM_NAME', env('APP_NAME', 'HR Portal')),
    'invite_expiry_hours' => max(1, (int) env('MAIL_INVITE_EXPIRY_HOURS', 72)),
    'organization_name'   => (string) env('ORGANIZATION_NAME', env('APP_NAME', 'HR Portal')),
    'organization_location' => (string) env(
        'ORGANIZATION_LOCATION',
        defined('ORGANIZATION_LOCATION_DEFAULT')
            ? ORGANIZATION_LOCATION_DEFAULT
            : 'General Emilio Aguinaldo, Cavite'
    ),
    // Full public URL for the logo in HTML emails (https://… preferred). Empty = derive from base + path.
    'logo_url' => trim((string) env('MAIL_LOGO_URL', '')),
    // Optional CDN/public origin for mail assets when APP_URL is not the public domain.
    'public_asset_base_url' => $publicAssetBase,
    // XAMPP often lacks a complete CA bundle; default false in development.
    'ssl_verify' => filter_var(
        env('MAIL_SSL_VERIFY', env('APP_ENV', 'production') === 'production' ? 'true' : 'false'),
        FILTER_VALIDATE_BOOLEAN
    ),
    'debug' => filter_var(env('MAIL_DEBUG', false), FILTER_VALIDATE_BOOLEAN),
];
