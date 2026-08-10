<?php

declare(strict_types=1);

/**
 * Ensure every administrator user has a linked employee profile
 * so they appear in Employee Management.
 *
 * Run: php database/migrations/run_010_admin_employee_profiles.php
 */

require_once dirname(__DIR__, 2) . '/includes/bootstrap.php';
require_once dirname(__DIR__, 2) . '/includes/autoload.php';

$db = Database::getConnection();
$employeeModel = new Employee();

// Prefer HRMO department name if present
$department = 'HRMO';
try {
    $deptStmt = $db->query("
        SELECT name
        FROM departments
        WHERE name LIKE '%HRMO%'
           OR name LIKE '%Human Resource%'
           OR name LIKE '%HR %'
        ORDER BY id ASC
        LIMIT 1
    ");
    $deptName = $deptStmt->fetchColumn();
    if (is_string($deptName) && trim($deptName) !== '') {
        $department = trim($deptName);
    }
} catch (Throwable) {
    // departments table may not exist yet
}

$users = $db->query("
    SELECT u.id, u.email, u.name, u.role
    FROM users u
    LEFT JOIN employees e ON e.user_id = u.id
    WHERE u.role = 'hr'
      AND e.id IS NULL
")->fetchAll(PDO::FETCH_ASSOC) ?: [];

if ($users === []) {
    echo "No administrator accounts missing employee profiles.\n";
    echo "Done.\n";
    exit(0);
}

foreach ($users as $user) {
    $userId = (int) $user['id'];
    $email = (string) $user['email'];
    $display = trim((string) ($user['name'] ?? ''));

    if ($display === '') {
        $local = strstr($email, '@', true);
        $display = $local !== false ? str_replace(['.', '_', '-'], ' ', $local) : 'Administrator';
        $display = ucwords(strtolower(trim($display)));
    }

    $parts = preg_split('/\s+/', $display) ?: [];
    $parts = array_values(array_filter($parts, static fn ($p) => $p !== ''));

    if (count($parts) >= 3) {
        $firstName = array_shift($parts) ?? 'Admin';
        $lastName = array_pop($parts) ?? 'User';
        $middleName = implode(' ', $parts);
    } elseif (count($parts) === 2) {
        $firstName = $parts[0];
        $middleName = null;
        $lastName = $parts[1];
    } elseif (count($parts) === 1) {
        $firstName = $parts[0];
        $middleName = null;
        $lastName = 'Admin';
    } else {
        $firstName = 'Administrator';
        $middleName = null;
        $lastName = 'User';
    }

    $employeeModel->create([
        'user_id'         => $userId,
        'employee_number' => $employeeModel->generateEmployeeNumber(),
        'first_name'      => $firstName,
        'middle_name'     => $middleName,
        'last_name'       => $lastName,
        'department'      => $department,
        'position'        => 'HR Administrator',
        'date_hired'      => date('Y-m-d'),
    ]);

    echo "Created employee profile for administrator {$email} (user #{$userId}) in {$department}\n";
}

echo "Done.\n";
