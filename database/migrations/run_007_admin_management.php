<?php

declare(strict_types=1);

/**
 * Administrator management foundations:
 * - users.name for HR display names
 * - departments.code (optional)
 * - backfill existing HR names from email
 *
 * Run: php database/migrations/run_007_admin_management.php
 */

require_once dirname(__DIR__, 2) . '/includes/bootstrap.php';
require_once dirname(__DIR__, 2) . '/includes/autoload.php';

$db = Database::getConnection();

// users.name
$userCols = [];
foreach ($db->query('SHOW COLUMNS FROM users')->fetchAll() as $col) {
    $userCols[] = (string) $col['Field'];
}

if (!in_array('name', $userCols, true)) {
    $db->exec("
        ALTER TABLE users
        ADD COLUMN name VARCHAR(100) NULL DEFAULT NULL AFTER email
    ");
    echo "Added users.name\n";
} else {
    echo "users.name already exists\n";
}

// Backfill HR names from email local-part when empty
$hrUsers = $db->query("
    SELECT id, email, name
    FROM users
    WHERE role = 'hr'
      AND (name IS NULL OR name = '')
")->fetchAll() ?: [];

$updateName = $db->prepare('UPDATE users SET name = :name WHERE id = :id');
$filled = 0;
foreach ($hrUsers as $row) {
    $email = (string) ($row['email'] ?? '');
    $local = strstr($email, '@', true);
    $local = $local !== false ? $local : $email;
    $label = trim(ucwords(str_replace(['.', '_', '-'], ' ', $local)));
    if ($label === '') {
        $label = 'Administrator';
    }
    $updateName->execute([
        'name' => $label,
        'id'   => (int) $row['id'],
    ]);
    $filled++;
}
echo "Backfilled {$filled} administrator name(s).\n";

// departments.code
$deptCols = [];
foreach ($db->query('SHOW COLUMNS FROM departments')->fetchAll() as $col) {
    $deptCols[] = (string) $col['Field'];
}

if (!in_array('code', $deptCols, true)) {
    $db->exec("
        ALTER TABLE departments
        ADD COLUMN code VARCHAR(20) NULL DEFAULT NULL AFTER name
    ");
    echo "Added departments.code\n";
} else {
    echo "departments.code already exists\n";
}

echo "Done.\n";
