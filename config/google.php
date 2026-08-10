<?php

declare(strict_types=1);

/**
 * Google OAuth configuration.
 *
 * @return array{
 *   client_id: string,
 *   client_secret: string,
 *   redirect_uri: string
 * }
 */
return [
    'client_id'     => trim((string) env('GOOGLE_CLIENT_ID', '')),
    'client_secret' => trim((string) env('GOOGLE_CLIENT_SECRET', '')),
    'redirect_uri'  => rtrim(trim((string) env(
        'GOOGLE_REDIRECT_URI',
        rtrim((string) env('APP_URL', 'http://localhost/hrweb'), '/') . '/auth/google/callback'
    )), '/'),
];
