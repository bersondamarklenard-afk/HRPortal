<?php

declare(strict_types=1);

require_once __DIR__ . '/BaseModel.php';

class Announcement extends BaseModel
{
    /**
     * Count all announcements (including drafts).
     */
    public function countAnnouncements(): int
    {
        try {
            $stmt = $this->db->query('SELECT COUNT(*) AS total FROM announcements');

            return (int) $stmt->fetch()['total'];
        } catch (Exception) {
            return 0;
        }
    }

    /**
     * Count published announcements only.
     */
    public function countPublished(): int
    {
        try {
            $stmt = $this->db->query('
                SELECT COUNT(*) AS total
                FROM announcements
                WHERE is_published = 1
            ');

            return (int) $stmt->fetch()['total'];
        } catch (Exception) {
            return 0;
        }
    }

    /**
     * Recent announcements for the HR dashboard preview.
     * Live data only: published announcements, newest publication date first.
     * Limit defaults to 4 for the “Latest 4” panel.
     *
     * @return list<array<string, mixed>>
     */
    public function getRecentAnnouncements(int $limit = 4): array
    {
        try {
            $limit = max(1, min(50, $limit));

            $hasPriority = $this->hasColumn('is_important');
            $importantSelect = $hasPriority ? 'is_important,' : '0 AS is_important,';

            $stmt = $this->db->query("
                SELECT
                    id,
                    title,
                    content,
                    {$importantSelect}
                    is_published,
                    published_at,
                    created_at
                FROM announcements
                WHERE is_published = 1
                ORDER BY COALESCE(published_at, created_at) DESC, id DESC
                LIMIT {$limit}
            ");

            return $stmt->fetchAll() ?: [];
        } catch (Exception) {
            return [];
        }
    }

    /**
     * Published announcements for public / employee viewing.
     *
     * @return list<array<string, mixed>>
     */
    public function getPublished(): array
    {
        return $this->getPublishedByFilter('recent');
    }

    /**
     * Published announcements with filter strategy.
     *
     * @return list<array<string, mixed>>
     */
    public function getPublishedByFilter(string $filter = 'relevant'): array
    {
        $filter = $this->normalizePublicFilter($filter);
        $hasPriority = $this->hasColumn('is_important');
        $hasExpires = $this->hasColumn('expires_at');

        $importantSelect = $hasPriority ? 'a.is_important,' : '0 AS is_important,';
        $expiresSelect = $hasExpires ? 'a.expires_at,' : 'NULL AS expires_at,';

        $where = ['a.is_published = 1'];

        if ($filter === 'relevant' && $hasExpires) {
            $where[] = '(a.expires_at IS NULL OR a.expires_at > NOW())';
        }

        $orderBy = 'COALESCE(a.published_at, a.created_at) DESC, a.id DESC';

        if ($filter === 'relevant' && $hasPriority) {
            $orderBy = 'a.is_important DESC, ' . $orderBy;
        }

        $author = $this->authorQueryParts();

        $sql = "
            SELECT
                a.id,
                a.title,
                a.content,
                a.image_path,
                a.attachment_path,
                a.attachment_name,
                {$importantSelect}
                a.published_at,
                {$expiresSelect}
                a.created_at,
                {$author['select']}
            FROM announcements a
            {$author['join']}
            WHERE " . implode(' AND ', $where) . "
            ORDER BY {$orderBy}
        ";

        $stmt = $this->db->query($sql);
        $rows = $stmt->fetchAll() ?: [];

        return $this->hydrateMediaMany($rows);
    }

    /**
     * Normalize public filter key to a known value.
     */
    public function normalizePublicFilter(string $filter): string
    {
        $filter = strtolower(trim($filter));

        return in_array($filter, ['relevant', 'recent', 'all'], true)
            ? $filter
            : 'relevant';
    }

    /**
     * SQL fragments for announcement author joins (user + linked employee profile).
     *
     * @return array{select: string, join: string}
     */
    private function authorQueryParts(): array
    {
        return [
            'select' => '
                a.user_id,
                u.name AS author_user_name,
                u.email AS author_email,
                u.role AS author_role,
                e.id AS author_employee_id,
                e.first_name AS author_first_name,
                e.middle_name AS author_middle_name,
                e.last_name AS author_last_name,
                e.position AS author_position,
                e.department AS author_department,
                e.profile_photo AS author_profile_photo,
                e.updated_at AS author_employee_updated_at
            ',
            'join' => '
                LEFT JOIN users u ON u.id = a.user_id
                LEFT JOIN employees e ON e.user_id = a.user_id
            ',
        ];
    }

    /**
     * Cached column existence check for announcements table.
     */
    private function hasColumn(string $column): bool
    {
        static $columns = null;

        if ($columns === null) {
            $columns = [];

            try {
                foreach ($this->db->query('SHOW COLUMNS FROM announcements')->fetchAll() as $row) {
                    $columns[$row['Field']] = true;
                }
            } catch (Exception) {
                $columns = [];
            }
        }

        return isset($columns[$column]);
    }

    /**
     * Whether announcement_media table exists.
     */
    public function supportsMediaTable(): bool
    {
        static $exists = null;

        if ($exists !== null) {
            return $exists;
        }

        try {
            $this->db->query('SELECT 1 FROM announcement_media LIMIT 1');
            $exists = true;
        } catch (Exception) {
            $exists = false;
        }

        return $exists;
    }

    /**
     * All announcements for HR management (newest first).
     *
     * @return list<array<string, mixed>>
     */
    public function getAll(): array
    {
        return $this->getAllByFilter('all');
    }

    /**
     * HR announcements with filter strategies (includes drafts).
     *
     * @return list<array<string, mixed>>
     */
    public function getAllByFilter(string $filter = 'relevant'): array
    {
        $filter = $this->normalizePublicFilter($filter);
        $hasPriority = $this->hasColumn('is_important');
        $hasExpires = $this->hasColumn('expires_at');

        $importantSelect = $hasPriority ? 'a.is_important,' : '0 AS is_important,';
        $expiresSelect = $hasExpires ? 'a.expires_at,' : 'NULL AS expires_at,';

        $where = ['1=1'];

        if ($filter === 'relevant' && $hasExpires) {
            $where[] = '(a.expires_at IS NULL OR a.expires_at > NOW())';
        }

        $orderBy = 'COALESCE(a.published_at, a.created_at) DESC, a.id DESC';

        if ($filter === 'relevant' && $hasPriority) {
            $orderBy = 'a.is_important DESC, ' . $orderBy;
        }

        $author = $this->authorQueryParts();

        $sql = "
            SELECT
                a.id,
                a.title,
                a.content,
                a.image_path,
                a.attachment_path,
                a.attachment_name,
                a.is_published,
                {$importantSelect}
                a.published_at,
                {$expiresSelect}
                a.created_at,
                a.updated_at,
                {$author['select']}
            FROM announcements a
            {$author['join']}
            WHERE " . implode(' AND ', $where) . "
            ORDER BY {$orderBy}
        ";

        $stmt = $this->db->query($sql);
        $rows = $stmt->fetchAll() ?: [];

        return $this->hydrateMediaMany($rows);
    }

    /**
     * Find one announcement by ID (with media).
     *
     * @return array<string, mixed>|null
     */
    public function findById(int $id): ?array
    {
        $author = $this->authorQueryParts();

        $stmt = $this->db->prepare("
            SELECT
                a.*,
                {$author['select']}
            FROM announcements a
            {$author['join']}
            WHERE a.id = :id
            LIMIT 1
        ");

        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();

        if (!$row) {
            return null;
        }

        return $this->hydrateMediaOne($row);
    }

    /**
     * Find a published announcement by ID (with media).
     *
     * @return array<string, mixed>|null
     */
    public function findPublishedById(int $id): ?array
    {
        $author = $this->authorQueryParts();

        $stmt = $this->db->prepare("
            SELECT
                a.*,
                {$author['select']}
            FROM announcements a
            {$author['join']}
            WHERE a.id = :id
              AND a.is_published = 1
            LIMIT 1
        ");

        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();

        if (!$row) {
            return null;
        }

        return $this->hydrateMediaOne($row);
    }

    /**
     * Whether the important-flag column is available.
     */
    public function supportsImportant(): bool
    {
        return $this->hasColumn('is_important');
    }

    /**
     * Create an announcement.
     *
     * @param array<string, mixed> $data
     */
    public function create(array $data): int
    {
        $hasImportant = $this->supportsImportant();

        $columns = [
            'user_id',
            'title',
            'content',
            'image_path',
            'attachment_path',
            'attachment_name',
            'is_published',
        ];
        $params = [
            'user_id'          => $data['user_id'],
            'title'            => $data['title'],
            'content'          => $data['content'],
            'image_path'       => $data['image_path'] ?? null,
            'attachment_path'  => $data['attachment_path'] ?? null,
            'attachment_name'  => $data['attachment_name'] ?? null,
            'is_published'     => !empty($data['is_published']) ? 1 : 0,
        ];

        if ($hasImportant) {
            $columns[] = 'is_important';
            $params['is_important'] = !empty($data['is_important']) ? 1 : 0;
        }

        $columns[] = 'published_at';
        $params['published_at'] = $data['published_at'] ?? null;

        $columnList = implode(', ', $columns);
        $placeholderList = implode(', ', array_map(static fn (string $c): string => ':' . $c, $columns));

        $stmt = $this->db->prepare("
            INSERT INTO announcements ({$columnList})
            VALUES ({$placeholderList})
        ");

        $stmt->execute($params);

        return (int) $this->db->lastInsertId();
    }

    /**
     * Update an announcement.
     *
     * @param array<string, mixed> $data
     */
    public function update(int $id, array $data): void
    {
        $sets = [
            'title = :title',
            'content = :content',
            'image_path = :image_path',
            'attachment_path = :attachment_path',
            'attachment_name = :attachment_name',
            'is_published = :is_published',
            'published_at = :published_at',
        ];
        $params = [
            'id'               => $id,
            'title'            => $data['title'],
            'content'          => $data['content'],
            'image_path'       => $data['image_path'] ?? null,
            'attachment_path'  => $data['attachment_path'] ?? null,
            'attachment_name'  => $data['attachment_name'] ?? null,
            'is_published'     => !empty($data['is_published']) ? 1 : 0,
            'published_at'     => $data['published_at'] ?? null,
        ];

        if ($this->supportsImportant()) {
            $sets[] = 'is_important = :is_important';
            $params['is_important'] = !empty($data['is_important']) ? 1 : 0;
        }

        $stmt = $this->db->prepare('
            UPDATE announcements
            SET ' . implode(', ', $sets) . '
            WHERE id = :id
        ');

        $stmt->execute($params);
    }

    /**
     * Delete an announcement (media cascade when table exists).
     */
    public function delete(int $id): void
    {
        $stmt = $this->db->prepare('DELETE FROM announcements WHERE id = :id');
        $stmt->execute(['id' => $id]);
    }

    /* ------------------------------------------------------------------
     * Media helpers
     * ------------------------------------------------------------------ */

    /**
     * @return list<array<string, mixed>>
     */
    public function getMedia(int $announcementId, ?string $type = null): array
    {
        if (!$this->supportsMediaTable()) {
            return [];
        }

        if ($type !== null) {
            $stmt = $this->db->prepare('
                SELECT *
                FROM announcement_media
                WHERE announcement_id = :aid
                  AND media_type = :type
                ORDER BY sort_order ASC, id ASC
            ');
            $stmt->execute(['aid' => $announcementId, 'type' => $type]);
        } else {
            $stmt = $this->db->prepare('
                SELECT *
                FROM announcement_media
                WHERE announcement_id = :aid
                ORDER BY media_type ASC, sort_order ASC, id ASC
            ');
            $stmt->execute(['aid' => $announcementId]);
        }

        return $stmt->fetchAll() ?: [];
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findMediaById(int $mediaId): ?array
    {
        if (!$this->supportsMediaTable()) {
            return null;
        }

        $stmt = $this->db->prepare('
            SELECT m.*, a.is_published
            FROM announcement_media m
            INNER JOIN announcements a ON a.id = m.announcement_id
            WHERE m.id = :id
            LIMIT 1
        ');
        $stmt->execute(['id' => $mediaId]);
        $row = $stmt->fetch();

        return $row ?: null;
    }

    /**
     * @param array{
     *   media_type: string,
     *   file_path: string,
     *   file_name?: ?string,
     *   mime_type?: ?string,
     *   file_size?: ?int,
     *   sort_order?: int
     * } $data
     */
    public function addMedia(int $announcementId, array $data): int
    {
        if (!$this->supportsMediaTable()) {
            return 0;
        }

        $stmt = $this->db->prepare('
            INSERT INTO announcement_media (
                announcement_id, media_type, file_path, file_name, mime_type, file_size, sort_order
            ) VALUES (
                :announcement_id, :media_type, :file_path, :file_name, :mime_type, :file_size, :sort_order
            )
        ');

        $stmt->execute([
            'announcement_id' => $announcementId,
            'media_type'      => $data['media_type'],
            'file_path'       => $data['file_path'],
            'file_name'       => $data['file_name'] ?? null,
            'mime_type'       => $data['mime_type'] ?? null,
            'file_size'       => $data['file_size'] ?? null,
            'sort_order'      => $data['sort_order'] ?? 0,
        ]);

        return (int) $this->db->lastInsertId();
    }

    /**
     * Replace kept media sort order and return paths of deleted media for disk cleanup.
     *
     * @param list<int>            $keepIds Ordered ids to retain
     * @return list<array<string, mixed>> Deleted media rows
     */
    public function syncKeptMedia(int $announcementId, string $mediaType, array $keepIds): array
    {
        if (!$this->supportsMediaTable()) {
            return [];
        }

        $existing = $this->getMedia($announcementId, $mediaType);
        $keepMap = [];
        foreach ($keepIds as $i => $id) {
            $keepMap[(int) $id] = (int) $i;
        }

        $deleted = [];
        $update = $this->db->prepare('
            UPDATE announcement_media
            SET sort_order = :sort_order
            WHERE id = :id AND announcement_id = :aid AND media_type = :type
        ');
        $delete = $this->db->prepare('
            DELETE FROM announcement_media
            WHERE id = :id AND announcement_id = :aid
        ');

        foreach ($existing as $row) {
            $mid = (int) $row['id'];
            if (array_key_exists($mid, $keepMap)) {
                $update->execute([
                    'sort_order' => $keepMap[$mid],
                    'id'         => $mid,
                    'aid'        => $announcementId,
                    'type'       => $mediaType,
                ]);
            } else {
                $delete->execute(['id' => $mid, 'aid' => $announcementId]);
                $deleted[] = $row;
            }
        }

        return $deleted;
    }

    /**
     * Next sort_order for a media type.
     */
    public function nextMediaSortOrder(int $announcementId, string $mediaType): int
    {
        if (!$this->supportsMediaTable()) {
            return 0;
        }

        $stmt = $this->db->prepare('
            SELECT COALESCE(MAX(sort_order), -1) + 1 AS next_order
            FROM announcement_media
            WHERE announcement_id = :aid AND media_type = :type
        ');
        $stmt->execute(['aid' => $announcementId, 'type' => $mediaType]);

        return (int) ($stmt->fetch()['next_order'] ?? 0);
    }

    /**
     * Sync legacy announcement columns from media table (first image / first attachment).
     */
    public function syncLegacyMediaColumns(int $announcementId): void
    {
        $images = $this->getMedia($announcementId, 'image');
        $attachments = $this->getMedia($announcementId, 'attachment');

        $imagePath = $images[0]['file_path'] ?? null;
        $attachPath = $attachments[0]['file_path'] ?? null;
        $attachName = $attachments[0]['file_name'] ?? null;

        $stmt = $this->db->prepare('
            UPDATE announcements
            SET
                image_path = :image_path,
                attachment_path = :attachment_path,
                attachment_name = :attachment_name
            WHERE id = :id
        ');
        $stmt->execute([
            'id'               => $announcementId,
            'image_path'       => $imagePath,
            'attachment_path'  => $attachPath,
            'attachment_name'  => $attachName,
        ]);
    }

    /**
     * All media for announcement (for disk cleanup on delete).
     *
     * @return list<array<string, mixed>>
     */
    public function getAllMediaForDelete(int $announcementId): array
    {
        return $this->getMedia($announcementId);
    }

    /**
     * @param list<array<string, mixed>> $rows
     * @return list<array<string, mixed>>
     */
    private function hydrateMediaMany(array $rows): array
    {
        if ($rows === []) {
            return [];
        }

        $ids = array_map(static fn (array $r): int => (int) $r['id'], $rows);
        $mediaByAnnouncement = $this->loadMediaGrouped($ids);

        foreach ($rows as &$row) {
            $id = (int) $row['id'];
            $media = $mediaByAnnouncement[$id] ?? ['image' => [], 'attachment' => []];
            $row = $this->applyMediaToRow($row, $media['image'], $media['attachment']);
        }
        unset($row);

        return $rows;
    }

    /**
     * @param array<string, mixed> $row
     * @return array<string, mixed>
     */
    private function hydrateMediaOne(array $row): array
    {
        $id = (int) $row['id'];
        $images = $this->getMedia($id, 'image');
        $attachments = $this->getMedia($id, 'attachment');

        // Fallback to legacy columns when media table empty
        if ($images === [] && !empty($row['image_path'])) {
            $images = [[
                'id'        => null,
                'file_path' => $row['image_path'],
                'file_name' => basename((string) $row['image_path']),
                'mime_type' => null,
                'file_size' => null,
                'legacy'    => true,
            ]];
        }

        if ($attachments === [] && !empty($row['attachment_path'])) {
            $attachments = [[
                'id'        => null,
                'file_path' => $row['attachment_path'],
                'file_name' => $row['attachment_name'] ?: basename((string) $row['attachment_path']),
                'mime_type' => null,
                'file_size' => null,
                'legacy'    => true,
            ]];
        }

        return $this->applyMediaToRow($row, $images, $attachments);
    }

    /**
     * @param list<int> $announcementIds
     * @return array<int, array{image: list<array<string, mixed>>, attachment: list<array<string, mixed>>}>
     */
    private function loadMediaGrouped(array $announcementIds): array
    {
        $result = [];
        foreach ($announcementIds as $id) {
            $result[$id] = ['image' => [], 'attachment' => []];
        }

        if ($announcementIds === [] || !$this->supportsMediaTable()) {
            return $result;
        }

        $placeholders = implode(',', array_fill(0, count($announcementIds), '?'));
        $stmt = $this->db->prepare("
            SELECT *
            FROM announcement_media
            WHERE announcement_id IN ({$placeholders})
            ORDER BY sort_order ASC, id ASC
        ");
        $stmt->execute(array_values($announcementIds));

        foreach ($stmt->fetchAll() ?: [] as $media) {
            $aid = (int) $media['announcement_id'];
            $type = (string) $media['media_type'];
            if (!isset($result[$aid])) {
                $result[$aid] = ['image' => [], 'attachment' => []];
            }
            if ($type === 'image' || $type === 'attachment') {
                $result[$aid][$type][] = $media;
            }
        }

        return $result;
    }

    /**
     * @param array<string, mixed>       $row
     * @param list<array<string, mixed>> $images
     * @param list<array<string, mixed>> $attachments
     * @return array<string, mixed>
     */
    private function applyMediaToRow(array $row, array $images, array $attachments): array
    {
        // Legacy fallback when no media table rows
        if ($images === [] && !empty($row['image_path'])) {
            $images = [[
                'id'        => null,
                'file_path' => $row['image_path'],
                'file_name' => basename((string) $row['image_path']),
                'mime_type' => null,
                'file_size' => null,
                'legacy'    => true,
            ]];
        }

        if ($attachments === [] && !empty($row['attachment_path'])) {
            $attachments = [[
                'id'        => null,
                'file_path' => $row['attachment_path'],
                'file_name' => $row['attachment_name'] ?: basename((string) $row['attachment_path']),
                'mime_type' => null,
                'file_size' => null,
                'legacy'    => true,
            ]];
        }

        $row['images'] = $images;
        $row['attachments'] = $attachments;
        $row['image_path'] = $images[0]['file_path'] ?? ($row['image_path'] ?? null);
        $row['attachment_path'] = $attachments[0]['file_path'] ?? ($row['attachment_path'] ?? null);
        $row['attachment_name'] = $attachments[0]['file_name'] ?? ($row['attachment_name'] ?? null);

        return $row;
    }
}
