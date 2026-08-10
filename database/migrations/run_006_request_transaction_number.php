<?php

declare(strict_types=1);

/**
 * Add unique request transaction numbers and backfill existing rows.
 *
 * Format: REQ-YYYYMMDD-XXXXX (e.g. REQ-20260804-A8F3D)
 *
 * Run: php database/migrations/run_006_request_transaction_number.php
 */

require_once dirname(__DIR__, 2) . '/includes/bootstrap.php';
require_once dirname(__DIR__, 2) . '/includes/autoload.php';

$db = Database::getConnection();

$tables = [];
foreach ($db->query('SHOW TABLES')->fetchAll(PDO::FETCH_NUM) as $row) {
    $tables[] = (string) $row[0];
}

if (!in_array('employee_requests', $tables, true)) {
    fwrite(STDERR, "Table employee_requests does not exist. Run run_005 first.\n");
    exit(1);
}

$columns = [];
foreach ($db->query('SHOW COLUMNS FROM employee_requests')->fetchAll() as $col) {
    $columns[] = (string) $col['Field'];
}

if (!in_array('transaction_number', $columns, true)) {
    $db->exec("
        ALTER TABLE employee_requests
        ADD COLUMN transaction_number VARCHAR(32) NULL DEFAULT NULL
            AFTER id
    ");
    echo "Added column: transaction_number\n";
} else {
    echo "Column already exists: transaction_number\n";
}

/**
 * Generate a unique REQ-YYYYMMDD-XXXXX token for a given date stamp.
 */
$generate = static function (PDO $db, ?string $createdAt = null): string {
    $datePart = $createdAt !== null && $createdAt !== ''
        ? date('Ymd', strtotime($createdAt))
        : date('Ymd');

    if ($datePart === '' || $datePart === '19700101' && ($createdAt === null || $createdAt === '')) {
        $datePart = date('Ymd');
    }

    $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
    $check = $db->prepare('
        SELECT 1
        FROM employee_requests
        WHERE transaction_number = :tn
        LIMIT 1
    ');

    for ($attempt = 0; $attempt < 40; $attempt++) {
        $suffix = '';
        for ($i = 0; $i < 5; $i++) {
            $suffix .= $alphabet[random_int(0, strlen($alphabet) - 1)];
        }

        $candidate = 'REQ-' . $datePart . '-' . $suffix;
        $check->execute(['tn' => $candidate]);
        if (!$check->fetchColumn()) {
            return $candidate;
        }
    }

    // Extremely unlikely fallback
    return 'REQ-' . $datePart . '-' . strtoupper(bin2hex(random_bytes(3)));
};

$missing = $db->query("
    SELECT id, created_at
    FROM employee_requests
    WHERE transaction_number IS NULL
       OR transaction_number = ''
    ORDER BY id ASC
")->fetchAll() ?: [];

$update = $db->prepare('
    UPDATE employee_requests
    SET transaction_number = :tn
    WHERE id = :id
      AND (transaction_number IS NULL OR transaction_number = \'\')
');

$filled = 0;
foreach ($missing as $row) {
    $tn = $generate($db, isset($row['created_at']) ? (string) $row['created_at'] : null);
    $update->execute([
        'tn' => $tn,
        'id' => (int) $row['id'],
    ]);
    if ($update->rowCount() > 0) {
        $filled++;
        echo "  id={$row['id']} → {$tn}\n";
    }
}

echo "Backfilled {$filled} request(s).\n";

// Enforce NOT NULL + unique once every row has a value
$stillMissing = (int) $db->query("
    SELECT COUNT(*)
    FROM employee_requests
    WHERE transaction_number IS NULL OR transaction_number = ''
")->fetchColumn();

if ($stillMissing === 0) {
    $indexes = [];
    foreach ($db->query('SHOW INDEX FROM employee_requests')->fetchAll() as $idx) {
        $indexes[] = (string) $idx['Key_name'];
    }

    if (!in_array('uq_employee_requests_transaction_number', $indexes, true)) {
        $db->exec('
            ALTER TABLE employee_requests
            MODIFY COLUMN transaction_number VARCHAR(32) NOT NULL,
            ADD UNIQUE KEY uq_employee_requests_transaction_number (transaction_number)
        ');
        echo "Applied NOT NULL + unique constraint on transaction_number\n";
    } else {
        // Ensure NOT NULL even if unique already exists
        $db->exec('
            ALTER TABLE employee_requests
            MODIFY COLUMN transaction_number VARCHAR(32) NOT NULL
        ');
        echo "Unique index already present; confirmed NOT NULL\n";
    }
} else {
    echo "WARNING: {$stillMissing} row(s) still missing transaction numbers; unique constraint skipped.\n";
}

echo "Done.\n";
