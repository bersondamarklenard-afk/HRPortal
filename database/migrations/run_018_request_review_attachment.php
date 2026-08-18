<?php

declare(strict_types=1);

/**
 * Optional HR review supporting document on approve/decline.
 *
 * Run: php database/migrations/run_018_request_review_attachment.php
 */

require_once dirname(__DIR__, 2) . '/includes/bootstrap.php';
require_once dirname(__DIR__, 2) . '/includes/autoload.php';

$db = Database::getConnection();

$cols = $db->query('SHOW COLUMNS FROM employee_requests')->fetchAll(PDO::FETCH_COLUMN);
$cols = array_map('strtolower', $cols);

$additions = [
    'review_attachment_path' => "
        ALTER TABLE employee_requests
        ADD COLUMN review_attachment_path VARCHAR(255) NULL DEFAULT NULL
            AFTER attachment_name
    ",
    'review_attachment_name' => "
        ALTER TABLE employee_requests
        ADD COLUMN review_attachment_name VARCHAR(255) NULL DEFAULT NULL
            AFTER review_attachment_path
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

echo "Done.\n";
