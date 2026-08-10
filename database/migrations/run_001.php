<?php

declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/includes/bootstrap.php';
require_once dirname(__DIR__, 2) . '/includes/autoload.php';

$sqlFile = dirname(__DIR__, 2) . '/database/migrations/001_announcements.sql';
$sql = file_get_contents($sqlFile);

if ($sql === false) {
    fwrite(STDERR, "Unable to read migration file.\n");
    exit(1);
}

Database::getConnection()->exec($sql);
echo "Announcements table ready.\n";
