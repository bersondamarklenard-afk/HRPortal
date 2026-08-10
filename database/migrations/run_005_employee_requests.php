<?php

declare(strict_types=1);

/**
 * Create employee_requests table and optional sample rows for HR testing.
 *
 * Run: php database/migrations/run_005_employee_requests.php
 */

require_once dirname(__DIR__, 2) . '/includes/bootstrap.php';
require_once dirname(__DIR__, 2) . '/includes/autoload.php';

$db = Database::getConnection();

$tables = [];
foreach ($db->query('SHOW TABLES')->fetchAll(PDO::FETCH_NUM) as $row) {
    $tables[] = (string) $row[0];
}

if (!in_array('employee_requests', $tables, true)) {
    $db->exec("
        CREATE TABLE employee_requests (
            id               INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            transaction_number VARCHAR(32) NOT NULL,
            employee_id      INT UNSIGNED NOT NULL,
            request_type     VARCHAR(50) NOT NULL,
            status           ENUM('pending', 'approved', 'declined') NOT NULL DEFAULT 'pending',
            reason           TEXT NULL DEFAULT NULL,
            leave_type       VARCHAR(50) NULL DEFAULT NULL,
            leave_start_date DATE NULL DEFAULT NULL,
            leave_end_date   DATE NULL DEFAULT NULL,
            leave_days       DECIMAL(5,1) NULL DEFAULT NULL,
            attachment_path  VARCHAR(255) NULL DEFAULT NULL,
            attachment_name  VARCHAR(255) NULL DEFAULT NULL,
            reviewed_by      INT UNSIGNED NULL DEFAULT NULL,
            reviewed_at      DATETIME NULL DEFAULT NULL,
            decline_reason   TEXT NULL DEFAULT NULL,
            created_at       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

            UNIQUE KEY uq_employee_requests_transaction_number (transaction_number),
            INDEX idx_employee_requests_employee (employee_id),
            INDEX idx_employee_requests_type (request_type),
            INDEX idx_employee_requests_status (status),
            INDEX idx_employee_requests_created (created_at),

            CONSTRAINT fk_employee_requests_employee
                FOREIGN KEY (employee_id) REFERENCES employees (id)
                ON DELETE CASCADE
                ON UPDATE CASCADE,

            CONSTRAINT fk_employee_requests_reviewer
                FOREIGN KEY (reviewed_by) REFERENCES users (id)
                ON DELETE SET NULL
                ON UPDATE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");
    echo "Created table: employee_requests\n";
} else {
    echo "Table already exists: employee_requests\n";
}

// Ensure transaction_number exists (legacy installs that ran older 005 without this column)
$cols = [];
foreach ($db->query('SHOW COLUMNS FROM employee_requests')->fetchAll() as $col) {
    $cols[] = (string) $col['Field'];
}
if (!in_array('transaction_number', $cols, true)) {
    echo "Note: run database/migrations/run_006_request_transaction_number.php to add transaction numbers.\n";
}

// Seed sample requests when the table is empty and at least one employee exists
$count = (int) $db->query('SELECT COUNT(*) FROM employee_requests')->fetchColumn();
$employeeId = (int) $db->query('SELECT id FROM employees ORDER BY id ASC LIMIT 1')->fetchColumn();

if ($count === 0 && $employeeId > 0) {
    $hasTxn = in_array('transaction_number', $cols, true);

    $insertSql = $hasTxn
        ? "
        INSERT INTO employee_requests (
            transaction_number,
            employee_id,
            request_type,
            status,
            reason,
            leave_type,
            leave_start_date,
            leave_end_date,
            leave_days,
            created_at
        ) VALUES (
            :transaction_number,
            :employee_id,
            :request_type,
            :status,
            :reason,
            :leave_type,
            :leave_start_date,
            :leave_end_date,
            :leave_days,
            :created_at
        )
        "
        : "
        INSERT INTO employee_requests (
            employee_id,
            request_type,
            status,
            reason,
            leave_type,
            leave_start_date,
            leave_end_date,
            leave_days,
            created_at
        ) VALUES (
            :employee_id,
            :request_type,
            :status,
            :reason,
            :leave_type,
            :leave_start_date,
            :leave_end_date,
            :leave_days,
            :created_at
        )
        ";

    $insert = $db->prepare($insertSql);

    $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
    $makeTxn = static function (string $createdAt) use ($alphabet): string {
        $datePart = date('Ymd', strtotime($createdAt));
        $suffix = '';
        for ($i = 0; $i < 5; $i++) {
            $suffix .= $alphabet[random_int(0, strlen($alphabet) - 1)];
        }

        return 'REQ-' . $datePart . '-' . $suffix;
    };

    $samples = [
        [
            'request_type'     => 'certificate_of_employment',
            'status'           => 'pending',
            'reason'           => 'Required for bank loan application.',
            'leave_type'       => null,
            'leave_start_date' => null,
            'leave_end_date'   => null,
            'leave_days'       => null,
            'created_at'       => date('Y-m-d H:i:s', strtotime('-2 days')),
        ],
        [
            'request_type'     => 'service_record',
            'status'           => 'pending',
            'reason'           => 'For personal employment records.',
            'leave_type'       => null,
            'leave_start_date' => null,
            'leave_end_date'   => null,
            'leave_days'       => null,
            'created_at'       => date('Y-m-d H:i:s', strtotime('-1 day')),
        ],
        [
            'request_type'     => 'leave',
            'status'           => 'pending',
            'reason'           => 'Family medical appointments.',
            'leave_type'       => 'vacation',
            'leave_start_date' => date('Y-m-d', strtotime('+7 days')),
            'leave_end_date'   => date('Y-m-d', strtotime('+9 days')),
            'leave_days'       => 3.0,
            'created_at'       => date('Y-m-d H:i:s', strtotime('-5 hours')),
        ],
        [
            'request_type'     => 'certificate_of_employment',
            'status'           => 'approved',
            'reason'           => 'For visa application.',
            'leave_type'       => null,
            'leave_start_date' => null,
            'leave_end_date'   => null,
            'leave_days'       => null,
            'created_at'       => date('Y-m-d H:i:s', strtotime('-1 week')),
        ],
    ];

    foreach ($samples as $sample) {
        $params = [
            'employee_id'      => $employeeId,
            'request_type'     => $sample['request_type'],
            'status'           => $sample['status'],
            'reason'           => $sample['reason'],
            'leave_type'       => $sample['leave_type'],
            'leave_start_date' => $sample['leave_start_date'],
            'leave_end_date'   => $sample['leave_end_date'],
            'leave_days'       => $sample['leave_days'],
            'created_at'       => $sample['created_at'],
        ];
        if ($hasTxn) {
            $params['transaction_number'] = $makeTxn((string) $sample['created_at']);
        }
        $insert->execute($params);
    }

    echo 'Seeded ' . count($samples) . " sample request(s).\n";
} else {
    echo "Skipping seed (existing requests or no employees).\n";
}

echo "Done.\n";
