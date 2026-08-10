<?php

declare(strict_types=1);

/**
 * Application configuration.
 */

return [
    'name'    => env('APP_NAME', 'HR Portal'),
    'env'     => env('APP_ENV', 'production'),
    'url'     => rtrim(env('APP_URL', 'http://localhost/hrweb'), '/'),
    'debug'   => filter_var(env('APP_DEBUG', false), FILTER_VALIDATE_BOOLEAN),
    'timezone' => 'Asia/Manila',
    'locale'  => 'en',
];
