<?php

declare(strict_types=1);

/**
 * Application bootstrap — load config, helpers, and start session.
 */

define('ROOT_PATH', dirname(__DIR__));
define('CONFIG_PATH', ROOT_PATH . '/config');
define('INCLUDES_PATH', ROOT_PATH . '/includes');
define('VIEWS_PATH', ROOT_PATH . '/views');

require_once INCLUDES_PATH . '/env.php';
loadEnv(ROOT_PATH . '/.env');

require_once CONFIG_PATH . '/constants.php';
require_once INCLUDES_PATH . '/helpers.php';
require_once INCLUDES_PATH . '/announcement_media.php';
require_once INCLUDES_PATH . '/session.php';
require_once INCLUDES_PATH . '/security.php';
require_once INCLUDES_PATH . '/GoogleOAuth.php';
require_once INCLUDES_PATH . '/MailService.php';
require_once INCLUDES_PATH . '/EmployeeInvitationService.php';
require_once INCLUDES_PATH . '/NotificationMailer.php';
require_once INCLUDES_PATH . '/NotificationService.php';

$appConfig = require CONFIG_PATH . '/app.php';

date_default_timezone_set($appConfig['timezone']);

if ($appConfig['debug']) {
    error_reporting(E_ALL);
    ini_set('display_errors', '1');
} else {
    error_reporting(E_ALL & ~E_NOTICE & ~E_DEPRECATED);
    ini_set('display_errors', '0');
}

initSession((int) env('SESSION_LIFETIME', 7200), env('SESSION_NAME', 'hr_portal_session'));
