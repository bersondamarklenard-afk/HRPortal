<?php

declare(strict_types=1);

/**
 * Create announcement_media table and migrate legacy single image/attachment columns.
 *
 * Run: php database/migrations/run_003_announcement_media.php
 */

require_once dirname(__DIR__, 2) . '/includes/bootstrap.php';
require_once dirname(__DIR__, 2) . '/includes/autoload.php';

$db = Database::getConnection();

$tables = [];
foreach ($db->query('SHOW TABLES')->fetchAll(PDO::FETCH_NUM) as $row) {
    $tables[] = (string) $row[0];
}

if (!in_array('announcement_media', $tables, true)) {
    $db->exec("
        CREATE TABLE announcement_media (
            id               INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            announcement_id  INT UNSIGNED NOT NULL,
            media_type       ENUM('image', 'attachment') NOT NULL,
            file_path        VARCHAR(255) NOT NULL,
            file_name        VARCHAR(255) NULL DEFAULT NULL,
            mime_type        VARCHAR(120) NULL DEFAULT NULL,
            file_size        INT UNSIGNED NULL DEFAULT NULL,
            sort_order       INT UNSIGNED NOT NULL DEFAULT 0,
            created_at       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,

            INDEX idx_announcement_media_announcement (announcement_id),
            INDEX idx_announcement_media_type (announcement_id, media_type, sort_order),

            CONSTRAINT fk_announcement_media_announcement
                FOREIGN KEY (announcement_id) REFERENCES announcements (id)
                ON DELETE CASCADE
                ON UPDATE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");
    echo "Created announcement_media table.\n";
} else {
    echo "announcement_media already exists.\n";
}

// Migrate legacy columns into media rows when media table is empty for that announcement.
$stmt = $db->query('
    SELECT id, image_path, attachment_path, attachment_name
    FROM announcements
');
$rows = $stmt->fetchAll() ?: [];

$check = $db->prepare('
    SELECT COUNT(*) AS c
    FROM announcement_media
    WHERE announcement_id = :id
');
$insert = $db->prepare('
    INSERT INTO announcement_media (
        announcement_id, media_type, file_path, file_name, mime_type, file_size, sort_order
    ) VALUES (
        :announcement_id, :media_type, :file_path, :file_name, :mime_type, :file_size, :sort_order
    )
');

$migrated = 0;

foreach ($rows as $row) {
    $id = (int) $row['id'];
    $check->execute(['id' => $id]);
    $count = (int) ($check->fetch()['c'] ?? 0);

    if ($count > 0) {
        continue;
    }

    $sort = 0;
    $imagePath = $row['image_path'] ?? null;
    if ($imagePath !== null && $imagePath !== '') {
        $full = ROOT_PATH . '/' . ltrim(str_replace(['\\', '..'], ['/', ''], (string) $imagePath), '/');
        $size = is_file($full) ? (int) filesize($full) : null;
        $mime = null;
        if (is_file($full)) {
            $finfo = new finfo(FILEINFO_MIME_TYPE);
            $mime = $finfo->file($full) ?: null;
        }
        $insert->execute([
            'announcement_id' => $id,
            'media_type'      => 'image',
            'file_path'       => $imagePath,
            'file_name'       => basename((string) $imagePath),
            'mime_type'       => $mime,
            'file_size'       => $size,
            'sort_order'      => $sort++,
        ]);
        $migrated++;
    }

    $attachPath = $row['attachment_path'] ?? null;
    if ($attachPath !== null && $attachPath !== '') {
        $full = ROOT_PATH . '/' . ltrim(str_replace(['\\', '..'], ['/', ''], (string) $attachPath), '/');
        $size = is_file($full) ? (int) filesize($full) : null;
        $mime = null;
        if (is_file($full)) {
            $finfo = new finfo(FILEINFO_MIME_TYPE);
            $mime = $finfo->file($full) ?: null;
        }
        $insert->execute([
            'announcement_id' => $id,
            'media_type'      => 'attachment',
            'file_path'       => $attachPath,
            'file_name'       => $row['attachment_name'] ?: basename((string) $attachPath),
            'mime_type'       => $mime,
            'file_size'       => $size,
            'sort_order'      => $sort++,
        ]);
        $migrated++;
    }
}

echo "Migrated {$migrated} legacy media row(s).\n";
echo "Announcement media migration complete.\n";
