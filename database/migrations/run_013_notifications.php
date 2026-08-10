<?php

declare(strict_types=1);

/**
 * Notifications table for role-based in-app alerts.
 *
 * Run: php database/migrations/run_013_notifications.php
 */

require_once dirname(__DIR__, 2) . '/includes/bootstrap.php';
require_once dirname(__DIR__, 2) . '/includes/autoload.php';

$db = Database::getConnection();

$tables = $db->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN);
if (!in_array('notifications', $tables, true)) {
    $db->exec("
        CREATE TABLE notifications (
            id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            user_id         INT UNSIGNED NOT NULL,
            role            VARCHAR(20) NOT NULL,
            type            VARCHAR(60) NOT NULL,
            title           VARCHAR(255) NOT NULL,
            message         TEXT NOT NULL,
            action_url      VARCHAR(500) NULL DEFAULT NULL,
            related_type    VARCHAR(60) NULL DEFAULT NULL,
            related_id      INT UNSIGNED NULL DEFAULT NULL,
            is_read         TINYINT(1) NOT NULL DEFAULT 0,
            read_at         DATETIME NULL DEFAULT NULL,
            created_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,

            INDEX idx_notifications_user_created (user_id, created_at),
            INDEX idx_notifications_user_unread (user_id, is_read, created_at),
            INDEX idx_notifications_type (type),

            CONSTRAINT fk_notifications_user
                FOREIGN KEY (user_id) REFERENCES users (id)
                ON DELETE CASCADE
                ON UPDATE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");
    echo "Created table: notifications\n";
} else {
    echo "Table already exists: notifications\n";
}

// First-viewed timestamp for request-viewed notifications (once per request).
$reqCols = [];
foreach ($db->query('SHOW COLUMNS FROM employee_requests')->fetchAll() as $col) {
    $reqCols[] = (string) $col['Field'];
}
if (!in_array('first_viewed_at', $reqCols, true)) {
    $db->exec("
        ALTER TABLE employee_requests
        ADD COLUMN first_viewed_at DATETIME NULL DEFAULT NULL
            AFTER reviewed_at
    ");
    echo "Added employee_requests.first_viewed_at\n";
} else {
    echo "employee_requests.first_viewed_at already exists\n";
}

echo "Done.\n";
