<?php

declare(strict_types=1);

/**
 * Remove administrator / test request records from Request Management.
 *
 * - Deletes requests owned by users with role = hr
 * - Deletes known seed/test transaction numbers (REQ-FIX-*, REQ-TEST-*)
 * - Removes orphaned requests with no employee row
 *
 * Run: php database/migrations/run_014_cleanup_admin_requests.php
 */

require_once dirname(__DIR__, 2) . '/includes/bootstrap.php';
require_once dirname(__DIR__, 2) . '/includes/autoload.php';

$db = Database::getConnection();

$tables = $db->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN);
if (!in_array('employee_requests', $tables, true)) {
    echo "Table employee_requests does not exist. Nothing to do.\n";
    exit(0);
}

// 1) Admin-owned requests (linked user role is HR)
$stmt = $db->prepare("
    DELETE r FROM employee_requests r
    INNER JOIN employees e ON e.id = r.employee_id
    INNER JOIN users u ON u.id = e.user_id
    WHERE u.role = :role
");
$stmt->execute(['role' => ROLE_HR]);
echo 'Deleted admin-owned requests: ' . $stmt->rowCount() . "\n";

// 2) Explicit test / seed transaction numbers
$stmt = $db->exec("
    DELETE FROM employee_requests
    WHERE transaction_number LIKE 'REQ-FIX-%'
       OR transaction_number LIKE 'REQ-TEST-%'
");
echo 'Deleted seed/test transaction numbers: ' . (int) $stmt . "\n";

// 3) Orphans (employee row missing)
$stmt = $db->exec("
    DELETE r FROM employee_requests r
    LEFT JOIN employees e ON e.id = r.employee_id
    WHERE e.id IS NULL
");
echo 'Deleted orphaned requests: ' . (int) $stmt . "\n";

$remaining = (int) $db->query('SELECT COUNT(*) FROM employee_requests')->fetchColumn();
echo "Remaining requests: {$remaining}\n";
echo "Done.\n";
