<?php

declare(strict_types=1);

/**
 * Persist HR queue visibility at submission time (not current account role).
 *
 * Run: php database/migrations/run_019_request_hr_queue_visible.php
 */

require_once dirname(__DIR__, 2) . '/includes/bootstrap.php';
require_once dirname(__DIR__, 2) . '/includes/autoload.php';

$db = Database::getConnection();

$cols = array_map('strtolower', $db->query('SHOW COLUMNS FROM employee_requests')->fetchAll(PDO::FETCH_COLUMN));

$additions = [
    'submitted_by_user_id' => "
        ALTER TABLE employee_requests
        ADD COLUMN submitted_by_user_id INT UNSIGNED NULL DEFAULT NULL
            AFTER employee_id
    ",
    'hr_queue_visible' => "
        ALTER TABLE employee_requests
        ADD COLUMN hr_queue_visible TINYINT(1) NOT NULL DEFAULT 1
            AFTER submitted_by_user_id
    ",
];

foreach ($additions as $column => $sql) {
    if (in_array(strtolower($column), $cols, true)) {
        echo "Column already exists: {$column}\n";
        continue;
    }
    $db->exec($sql);
    echo "Added employee_requests.{$column}\n";
}

// Backfill existing rows: employee-owned profiles visible; HR-owned profiles hidden.
$db->exec("
    UPDATE employee_requests r
    INNER JOIN employees e ON e.id = r.employee_id
    INNER JOIN users u ON u.id = e.user_id
    SET
        r.submitted_by_user_id = COALESCE(r.submitted_by_user_id, e.user_id),
        r.hr_queue_visible = IF(u.role = 'employee', 1, 0)
    WHERE r.submitted_by_user_id IS NULL OR r.hr_queue_visible IS NULL
");

echo "Backfilled submitted_by_user_id and hr_queue_visible.\n";
echo "Done.\n";
