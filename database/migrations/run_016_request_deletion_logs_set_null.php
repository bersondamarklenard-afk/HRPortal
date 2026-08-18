<?php

declare(strict_types=1);

/**
 * Allow user accounts to be deleted after they recorded request deletions.
 * Audit trail keeps deleted_by_name; the FK may be set null.
 *
 * Run: php database/migrations/run_016_request_deletion_logs_set_null.php
 */

require_once dirname(__DIR__, 2) . '/includes/bootstrap.php';
require_once dirname(__DIR__, 2) . '/includes/autoload.php';

$db = Database::getConnection();

$tables = $db->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN);
if (!in_array('request_deletion_logs', $tables, true)) {
    echo "Table request_deletion_logs not present — nothing to do.\n";
    exit(0);
}

try {
    $db->exec('ALTER TABLE request_deletion_logs DROP FOREIGN KEY fk_request_deletion_admin');
    echo "Dropped fk_request_deletion_admin\n";
} catch (Throwable $e) {
    echo "Note: drop FK skipped (" . $e->getMessage() . ")\n";
}

try {
    $db->exec('
        ALTER TABLE request_deletion_logs
        MODIFY deleted_by_user_id INT UNSIGNED NULL DEFAULT NULL
    ');
    echo "Made deleted_by_user_id nullable\n";
} catch (Throwable $e) {
    echo "Note: MODIFY column skipped (" . $e->getMessage() . ")\n";
}

try {
    $db->exec('
        ALTER TABLE request_deletion_logs
        ADD CONSTRAINT fk_request_deletion_admin
            FOREIGN KEY (deleted_by_user_id) REFERENCES users (id)
            ON DELETE SET NULL
            ON UPDATE CASCADE
    ');
    echo "Added fk_request_deletion_admin ON DELETE SET NULL\n";
} catch (Throwable $e) {
    echo "Note: add FK skipped (" . $e->getMessage() . ")\n";
}

echo "Done.\n";
