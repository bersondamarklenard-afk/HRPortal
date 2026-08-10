<?php

declare(strict_types=1);

/**
 * Audit table for administrator request deletions.
 *
 * Run: php database/migrations/run_015_request_deletion_logs.php
 */

require_once dirname(__DIR__, 2) . '/includes/bootstrap.php';
require_once dirname(__DIR__, 2) . '/includes/autoload.php';

$db = Database::getConnection();

$tables = $db->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN);
if (!in_array('request_deletion_logs', $tables, true)) {
    $db->exec("
        CREATE TABLE request_deletion_logs (
            id                    INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            request_id            INT UNSIGNED NULL DEFAULT NULL,
            transaction_number    VARCHAR(40) NULL DEFAULT NULL,
            request_type          VARCHAR(40) NULL DEFAULT NULL,
            employee_id           INT UNSIGNED NULL DEFAULT NULL,
            employee_name         VARCHAR(255) NULL DEFAULT NULL,
            deleted_by_user_id    INT UNSIGNED NOT NULL,
            deleted_by_name       VARCHAR(255) NULL DEFAULT NULL,
            admin_remark          VARCHAR(1000) NULL DEFAULT NULL,
            deleted_at            DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,

            INDEX idx_request_deletion_deleted_at (deleted_at),
            INDEX idx_request_deletion_admin (deleted_by_user_id),
            INDEX idx_request_deletion_txn (transaction_number),

            CONSTRAINT fk_request_deletion_admin
                FOREIGN KEY (deleted_by_user_id) REFERENCES users (id)
                ON DELETE RESTRICT
                ON UPDATE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");
    echo "Created table: request_deletion_logs\n";
} else {
    echo "Table already exists: request_deletion_logs\n";
}

echo "Done.\n";
