<?php

declare(strict_types=1);

/**
 * Employee onboarding: profile completion + registration method.
 *
 * Run: php database/migrations/run_011_employee_onboarding.php
 */

require_once dirname(__DIR__, 2) . '/includes/bootstrap.php';
require_once dirname(__DIR__, 2) . '/includes/autoload.php';

$db = Database::getConnection();

$cols = [];
foreach ($db->query('SHOW COLUMNS FROM employees')->fetchAll() as $col) {
    $cols[] = (string) $col['Field'];
}

if (!in_array('registration_method', $cols, true)) {
    $db->exec("
        ALTER TABLE employees
        ADD COLUMN registration_method VARCHAR(20) NOT NULL DEFAULT 'hr'
            AFTER user_id
    ");
    echo "Added employees.registration_method\n";
} else {
    echo "employees.registration_method already exists\n";
}

if (!in_array('profile_completed_at', $cols, true)) {
    $db->exec("
        ALTER TABLE employees
        ADD COLUMN profile_completed_at DATETIME NULL DEFAULT NULL
            AFTER date_hired
    ");
    echo "Added employees.profile_completed_at\n";
} else {
    echo "employees.profile_completed_at already exists\n";
}

// Existing employees (and admin-linked ones) are complete.
$db->exec("
    UPDATE employees
    SET profile_completed_at = COALESCE(profile_completed_at, created_at, NOW()),
        registration_method = COALESCE(NULLIF(registration_method, ''), 'hr')
    WHERE profile_completed_at IS NULL
");
echo "Backfilled completed profiles for existing employees\n";

echo "Done.\n";
