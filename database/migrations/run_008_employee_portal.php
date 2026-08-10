<?php

declare(strict_types=1);

/**
 * Employee portal profile fields: contact_number, address.
 *
 * Run: php database/migrations/run_008_employee_portal.php
 */

require_once dirname(__DIR__, 2) . '/includes/bootstrap.php';
require_once dirname(__DIR__, 2) . '/includes/autoload.php';

$db = Database::getConnection();

$cols = [];
foreach ($db->query('SHOW COLUMNS FROM employees')->fetchAll() as $col) {
    $cols[] = (string) $col['Field'];
}

if (!in_array('contact_number', $cols, true)) {
    $db->exec("
        ALTER TABLE employees
        ADD COLUMN contact_number VARCHAR(40) NULL DEFAULT NULL AFTER position
    ");
    echo "Added employees.contact_number\n";
} else {
    echo "employees.contact_number already exists\n";
}

if (!in_array('address', $cols, true)) {
    // Place after contact_number when both are newly added / present.
    $after = in_array('contact_number', $cols, true) || true;
    $db->exec("
        ALTER TABLE employees
        ADD COLUMN address VARCHAR(500) NULL DEFAULT NULL AFTER contact_number
    ");
    echo "Added employees.address\n";
} else {
    echo "employees.address already exists\n";
}

// Ensure profile photo upload directory exists
$photoDir = dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, UPLOAD_PROFILE_PHOTOS);
if (!is_dir($photoDir)) {
    mkdir($photoDir, 0755, true);
    echo "Created profile photos directory\n";
} else {
    echo "Profile photos directory already exists\n";
}

$requestDir = dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, UPLOAD_REQUEST_FORMS);
if (!is_dir($requestDir)) {
    mkdir($requestDir, 0755, true);
    echo "Created request forms directory\n";
}

echo "Done.\n";
