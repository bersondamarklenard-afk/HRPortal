<?php

declare(strict_types=1);

/**
 * Development recovery: reset a user's portal password to the temporary default
 * and force first-time password setup on next login.
 *
 * Usage:
 *   php tools/reset_user_password.php lgugea.hrmo@gmail.com
 */
require dirname(__DIR__) . '/includes/bootstrap.php';
require dirname(__DIR__) . '/includes/autoload.php';

$email = strtolower(trim((string) ($argv[1] ?? primaryAdminEmail())));
if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    fwrite(STDERR, "Usage: php tools/reset_user_password.php user@example.com\n");
    exit(1);
}

$userModel = new User();
$user = $userModel->findByEmail($email);
if ($user === null) {
    fwrite(STDERR, "No users row for {$email}\n");
    exit(1);
}

$temp = DEFAULT_ACCOUNT_PASSWORD;
$ok = $userModel->setTemporaryPassword((int) $user['id'], $temp);
if (!$ok) {
    fwrite(STDERR, "Failed to reset password for {$email}\n");
    exit(1);
}

// Confirm single login identity
$db = Database::getConnection();
$dup = $db->prepare('SELECT COUNT(*) FROM users WHERE LOWER(TRIM(email)) = :e');
$dup->execute(['e' => $email]);
$count = (int) $dup->fetchColumn();

$check = $userModel->findByEmail($email);
$verified = $check !== null && verifyPassword($temp, (string) $check['password_hash']);

echo "Reset OK for {$email} (users.id=" . (int) $user['id'] . ", role={$user['role']})\n";
echo "Duplicate email rows: {$count}\n";
echo "Login with temporary password verifies: " . ($verified ? 'yes' : 'no') . "\n";
echo "Temporary password: {$temp}\n";
echo "Next password login will require first-time password change.\n";
