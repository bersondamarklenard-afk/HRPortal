<?php

declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/includes/bootstrap.php';
require_once dirname(__DIR__, 2) . '/includes/autoload.php';

$db = Database::getConnection();

$existing = [];
foreach ($db->query('SHOW COLUMNS FROM announcements')->fetchAll() as $column) {
    $existing[] = $column['Field'];
}

if (!in_array('is_important', $existing, true)) {
    $db->exec('
        ALTER TABLE announcements
        ADD COLUMN is_important TINYINT(1) NOT NULL DEFAULT 0
            AFTER is_published
    ');
    echo "Added is_important.\n";
} else {
    echo "is_important already exists.\n";
}

if (!in_array('expires_at', $existing, true)) {
    $db->exec('
        ALTER TABLE announcements
        ADD COLUMN expires_at DATETIME NULL DEFAULT NULL
            AFTER published_at
    ');
    echo "Added expires_at.\n";
} else {
    echo "expires_at already exists.\n";
}

echo "Announcement filter columns ready.\n";
