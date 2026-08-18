<?php

declare(strict_types=1);

/**
 * First-time login completion flag (independent of temporary/default password).
 *
 * Run: php database/migrations/run_017_first_login_completed.php
 */

require_once dirname(__DIR__, 2) . '/includes/bootstrap.php';
require_once dirname(__DIR__, 2) . '/includes/autoload.php';

$db = Database::getConnection();

$cols = $db->query('SHOW COLUMNS FROM users')->fetchAll(PDO::FETCH_COLUMN);
if (!in_array('first_login_completed_at', $cols, true)) {
    $db->exec("
        ALTER TABLE users
        ADD COLUMN first_login_completed_at DATETIME NULL DEFAULT NULL
            AFTER password_changed_at
    ");
    echo "Added users.first_login_completed_at\n";
} else {
    echo "Column already exists: first_login_completed_at\n";
}

// Existing accounts that already signed in (or set a real password) should not be re-forced.
try {
    $n = $db->exec("
        UPDATE users
        SET first_login_completed_at = COALESCE(
                password_changed_at,
                last_login_at,
                updated_at,
                created_at,
                NOW()
            )
        WHERE first_login_completed_at IS NULL
          AND (
                password_changed_at IS NOT NULL
             OR last_login_at IS NOT NULL
          )
    ");
    echo "Backfilled first_login_completed_at for existing signed-in accounts ({$n} rows)\n";
} catch (Throwable $e) {
    echo 'Note: backfill skipped (' . $e->getMessage() . ")\n";
}

// Brand-new invites remain NULL (they have no last_login / password_changed yet).
echo "Done.\n";
