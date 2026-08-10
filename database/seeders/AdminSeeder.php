<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/Database.php';
require_once dirname(__DIR__, 2) . '/includes/bootstrap.php';
require_once dirname(__DIR__, 2) . '/includes/autoload.php';

$db = Database::getConnection();

/*
|--------------------------------------------------------------------------
| Ensure designated Google-ready HR Administrator exists
| Email: bersondamarklenard@gmail.com
| Default password: 12345678 (must change after email/password login)
|--------------------------------------------------------------------------
*/

$adminEmail = 'bersondamarklenard@gmail.com';
$defaultPassword = DEFAULT_ACCOUNT_PASSWORD;
$adminName = 'Mark Lenard Berson';

$stmt = $db->prepare('
    SELECT id
    FROM users
    WHERE email = :email
    LIMIT 1
');
$stmt->execute(['email' => $adminEmail]);
$existing = $stmt->fetch();

if ($existing) {
    $userId = (int) $existing['id'];
    $upd = $db->prepare('
        UPDATE users
        SET role = :role,
            is_active = 1,
            name = COALESCE(NULLIF(name, \'\'), :name),
            updated_at = NOW()
        WHERE id = :id
    ');
    $upd->execute([
        'role' => ROLE_HR,
        'name' => $adminName,
        'id'   => $userId,
    ]);
    echo "HR Administrator already present — ensured role for {$adminEmail}.\n";
} else {
    $stmt = $db->prepare('
        INSERT INTO users (
            email,
            name,
            password_hash,
            role,
            is_active,
            email_verified_at,
            password_changed_at
        ) VALUES (
            :email,
            :name,
            :password_hash,
            :role,
            1,
            NOW(),
            NULL
        )
    ');

    $stmt->execute([
        'email'         => $adminEmail,
        'name'          => $adminName,
        'password_hash' => hashPassword($defaultPassword),
        'role'          => ROLE_HR,
    ]);

    $userId = (int) $db->lastInsertId();
    echo "HR Administrator successfully created: {$adminEmail}\n";
    echo "Default password: {$defaultPassword} (change required after first email/password login)\n";
}

// Link an employee profile so the administrator appears in Employee Management
$check = $db->prepare('SELECT id FROM employees WHERE user_id = :user_id LIMIT 1');
$check->execute(['user_id' => $userId]);
if (!$check->fetch()) {
    $employeeModel = new Employee();
    $employeeModel->create([
        'user_id'         => $userId,
        'employee_number' => $employeeModel->generateEmployeeNumber(),
        'first_name'      => 'Mark',
        'middle_name'     => 'Lenard',
        'last_name'       => 'Berson',
        'department'      => 'HRMO',
        'position'        => 'HR Administrator',
        'date_hired'      => date('Y-m-d'),
    ]);
    echo "Linked employee profile under HRMO for {$adminEmail}.\n";
} else {
    echo "Employee profile already linked for {$adminEmail}.\n";
}
