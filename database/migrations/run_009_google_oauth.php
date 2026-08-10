<?php

declare(strict_types=1);

/**
 * Auth fields for Google OAuth + forced password change.
 *
 * Run: php database/migrations/run_009_google_oauth.php
 */
require_once dirname(__DIR__, 2) . '/includes/bootstrap.php';
require_once dirname(__DIR__, 2) . '/includes/autoload.php';

$db = Database::getConnection();

$cols = [];
foreach ($db->query('SHOW COLUMNS FROM users')->fetchAll() as $col) {
    $cols[] = (string) $col['Field'];
}

$additions = [
    'google_id' => "
        ALTER TABLE users
        ADD COLUMN google_id VARCHAR(64) NULL DEFAULT NULL AFTER email
    ",
    'auth_provider' => "
        ALTER TABLE users
        ADD COLUMN auth_provider VARCHAR(20) NULL DEFAULT NULL AFTER password_hash
    ",
    'password_changed_at' => "
        ALTER TABLE users
        ADD COLUMN password_changed_at DATETIME NULL DEFAULT NULL AFTER email_verified_at
    ",
];

foreach ($additions as $column => $sql) {
    if (!in_array($column, $cols, true)) {
        $db->exec($sql);
        echo "Added users.{$column}\n";
        $cols[] = $column;
    } else {
        echo "users.{$column} already exists\n";
    }
}

// Unique google_id when set
$indexes = $db->query('SHOW INDEX FROM users')->fetchAll();
$indexNames = array_map(static fn ($row) => (string) ($row['Key_name'] ?? ''), $indexes);
if (!in_array('uq_users_google_id', $indexNames, true)) {
    try {
        $db->exec('CREATE UNIQUE INDEX uq_users_google_id ON users (google_id)');
        echo "Added unique index uq_users_google_id\n";
    } catch (Throwable $e) {
        echo "Note: could not add google_id index (" . $e->getMessage() . ")\n";
    }
}

// Existing accounts are not forced to change password; only newly provisioned defaults are.
try {
    $db->exec("
        UPDATE users
        SET password_changed_at = COALESCE(password_changed_at, last_login_at, created_at, NOW())
        WHERE password_changed_at IS NULL
    ");
    echo "Backfilled password_changed_at for existing accounts\n";
} catch (Throwable $e) {
    echo "Note: password_changed_at backfill skipped (" . $e->getMessage() . ")\n";
}

// Ensure the designated administrator email exists as an active HR account.
$adminEmail = 'bersondamarklenard@gmail.com';
$defaultPassword = defined('DEFAULT_ACCOUNT_PASSWORD')
    ? DEFAULT_ACCOUNT_PASSWORD
    : '12345678';

$stmt = $db->prepare('SELECT id, role FROM users WHERE email = :email LIMIT 1');
$stmt->execute(['email' => $adminEmail]);
$existing = $stmt->fetch();

if ($existing) {
    $upd = $db->prepare("
        UPDATE users
        SET role = :role,
            is_active = 1,
            name = COALESCE(NULLIF(name, ''), :name),
            email_verified_at = COALESCE(email_verified_at, NOW()),
            updated_at = NOW()
        WHERE id = :id
    ");
    $upd->execute([
        'role' => ROLE_HR,
        'name' => 'Mark Lenard Berson',
        'id'   => (int) $existing['id'],
    ]);
    echo "Ensured administrator role for {$adminEmail}\n";
} else {
    $ins = $db->prepare("
        INSERT INTO users (
            email, name, password_hash, role, is_active,
            email_verified_at, password_changed_at
        ) VALUES (
            :email, :name, :password_hash, :role, 1,
            NOW(), NULL
        )
    ");
    $ins->execute([
        'email'         => $adminEmail,
        'name'          => 'Mark Lenard Berson',
        'password_hash' => hashPassword($defaultPassword),
        'role'          => ROLE_HR,
    ]);
    echo "Created administrator {$adminEmail} (default password; change on first email/password login)\n";
}

echo "Done.\n";
