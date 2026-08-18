<?php

declare(strict_types=1);

/**
 * Remove automated test employee/request data left by tools/test_hr_request_visibility.php
 * and ensure legitimate employee-workspace submissions are visible in HR queue.
 *
 * Run: php database/migrations/run_020_cleanup_test_request_data.php
 */

require_once dirname(__DIR__, 2) . '/includes/bootstrap.php';
require_once dirname(__DIR__, 2) . '/includes/autoload.php';

$db = Database::getConnection();
$testEmail = 'test.employee.requests@example.local';

$userStmt = $db->prepare('SELECT id FROM users WHERE email = ? LIMIT 1');
$userStmt->execute([$testEmail]);
$testUserId = (int) ($userStmt->fetchColumn() ?: 0);

if ($testUserId > 0) {
    $empStmt = $db->prepare('SELECT id FROM employees WHERE user_id = ? LIMIT 1');
    $empStmt->execute([$testUserId]);
    $testEmployeeId = (int) ($empStmt->fetchColumn() ?: 0);

    if ($testEmployeeId > 0) {
        $delReq = $db->prepare('DELETE FROM employee_requests WHERE employee_id = ?');
        $delReq->execute([$testEmployeeId]);
        echo 'Deleted test requests: ' . $delReq->rowCount() . "\n";

        $delEmp = $db->prepare('DELETE FROM employees WHERE id = ?');
        $delEmp->execute([$testEmployeeId]);
        echo 'Deleted test employee profile: ' . $delEmp->rowCount() . "\n";
    }

    $delUser = $db->prepare('DELETE FROM users WHERE id = ?');
    $delUser->execute([$testUserId]);
    echo 'Deleted test user: ' . $delUser->rowCount() . "\n";
} else {
    echo "No test user found ({$testEmail}).\n";
}

// Employee-portal submissions are legitimate HR queue items (submitted via Employee workspace).
$updated = $db->exec('
    UPDATE employee_requests
    SET hr_queue_visible = 1
    WHERE hr_queue_visible = 0
      AND submitted_by_user_id IS NOT NULL
');
echo 'Re-queued legitimate employee-workspace submissions: ' . (int) $updated . "\n";

$remaining = $db->query('
    SELECT r.id, r.transaction_number, e.first_name, e.last_name, r.hr_queue_visible
    FROM employee_requests r
    INNER JOIN employees e ON e.id = r.employee_id
    ORDER BY r.id
')->fetchAll(PDO::FETCH_ASSOC);

echo "Remaining requests:\n";
foreach ($remaining as $row) {
    echo sprintf(
        "  #%d %s — %s %s (visible=%s)\n",
        (int) $row['id'],
        (string) $row['transaction_number'],
        (string) $row['first_name'],
        (string) $row['last_name'],
        (string) $row['hr_queue_visible']
    );
}

echo "Done.\n";
