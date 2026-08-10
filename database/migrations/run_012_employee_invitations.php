<?php

declare(strict_types=1);

/**
 * Employee invitation tokens and activation email delivery status.
 *
 * Run: php database/migrations/run_012_employee_invitations.php
 */

require_once dirname(__DIR__, 2) . '/includes/bootstrap.php';
require_once dirname(__DIR__, 2) . '/includes/autoload.php';

$db = Database::getConnection();

$cols = [];
foreach ($db->query('SHOW COLUMNS FROM employees')->fetchAll() as $col) {
    $cols[] = (string) $col['Field'];
}

$additions = [
    'invite_token_hash' => "
        ALTER TABLE employees
        ADD COLUMN invite_token_hash VARCHAR(64) NULL DEFAULT NULL
            AFTER profile_completed_at
    ",
    'invite_token_expires_at' => "
        ALTER TABLE employees
        ADD COLUMN invite_token_expires_at DATETIME NULL DEFAULT NULL
            AFTER invite_token_hash
    ",
    'invitation_status' => "
        ALTER TABLE employees
        ADD COLUMN invitation_status VARCHAR(32) NOT NULL DEFAULT 'pending'
            AFTER invite_token_expires_at
    ",
    'invitation_sent_at' => "
        ALTER TABLE employees
        ADD COLUMN invitation_sent_at DATETIME NULL DEFAULT NULL
            AFTER invitation_status
    ",
    'invitation_activated_at' => "
        ALTER TABLE employees
        ADD COLUMN invitation_activated_at DATETIME NULL DEFAULT NULL
            AFTER invitation_sent_at
    ",
    'invitation_last_error' => "
        ALTER TABLE employees
        ADD COLUMN invitation_last_error VARCHAR(500) NULL DEFAULT NULL
            AFTER invitation_activated_at
    ",
];

foreach ($additions as $column => $sql) {
    if (!in_array($column, $cols, true)) {
        $db->exec($sql);
        echo "Added employees.{$column}\n";
    } else {
        echo "employees.{$column} already exists\n";
    }
}

// Existing completed profiles are considered activated (no invitation needed).
$db->exec("
    UPDATE employees
    SET invitation_status = 'activated',
        invitation_activated_at = COALESCE(invitation_activated_at, profile_completed_at, created_at, NOW())
    WHERE profile_completed_at IS NOT NULL
      AND (invitation_status = 'pending' OR invitation_status = '' OR invitation_status IS NULL)
      AND invitation_activated_at IS NULL
");

// Index for token lookup
$indexes = $db->query('SHOW INDEX FROM employees')->fetchAll();
$indexNames = array_map(static fn ($r) => (string) ($r['Key_name'] ?? ''), $indexes);
if (!in_array('idx_employees_invite_token_hash', $indexNames, true)) {
    $db->exec('
        CREATE INDEX idx_employees_invite_token_hash
            ON employees (invite_token_hash)
    ');
    echo "Added index idx_employees_invite_token_hash\n";
} else {
    echo "Index idx_employees_invite_token_hash already exists\n";
}

echo "Done.\n";
