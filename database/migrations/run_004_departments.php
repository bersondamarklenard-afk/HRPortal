<?php

declare(strict_types=1);

/**
 * Create departments table and seed known municipal departments.
 *
 * Run: php database/migrations/run_004_departments.php
 */

require_once dirname(__DIR__, 2) . '/includes/bootstrap.php';
require_once dirname(__DIR__, 2) . '/includes/autoload.php';

$db = Database::getConnection();

$tables = [];
foreach ($db->query('SHOW TABLES')->fetchAll(PDO::FETCH_NUM) as $row) {
    $tables[] = (string) $row[0];
}

if (!in_array('departments', $tables, true)) {
    $db->exec("
        CREATE TABLE departments (
            id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            name        VARCHAR(100) NOT NULL,
            is_active   TINYINT(1) NOT NULL DEFAULT 1,
            created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

            UNIQUE KEY uq_departments_name (name),
            INDEX idx_departments_is_active (is_active)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");
    echo "Created table: departments\n";
} else {
    echo "Table already exists: departments\n";
}

/** @var list<string> $seed */
$seed = require CONFIG_PATH . '/departments.php';

$insert = $db->prepare('
    INSERT IGNORE INTO departments (name)
    VALUES (:name)
');

$inserted = 0;
foreach ($seed as $name) {
    $name = trim((string) $name);
    if ($name === '') {
        continue;
    }

    $insert->execute(['name' => $name]);
    if ($insert->rowCount() > 0) {
        $inserted++;
    }
}

$total = (int) $db->query('SELECT COUNT(*) FROM departments')->fetchColumn();

echo "Seeded {$inserted} new department(s). Total departments: {$total}\n";
echo "Done.\n";
