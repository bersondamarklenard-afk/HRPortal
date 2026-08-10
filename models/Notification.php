<?php

declare(strict_types=1);

require_once __DIR__ . '/BaseModel.php';

/**
 * In-app notifications for authenticated users.
 */
class Notification extends BaseModel
{
    /**
     * @param array{
     *   user_id: int,
     *   role: string,
     *   type: string,
     *   title: string,
     *   message: string,
     *   action_url?: string|null,
     *   related_type?: string|null,
     *   related_id?: int|null
     * } $data
     */
    public function create(array $data): int
    {
        $stmt = $this->db->prepare('
            INSERT INTO notifications
            (user_id, role, type, title, message, action_url, related_type, related_id, is_read, created_at)
            VALUES
            (:user_id, :role, :type, :title, :message, :action_url, :related_type, :related_id, 0, NOW())
        ');

        $stmt->execute([
            'user_id'      => (int) $data['user_id'],
            'role'         => (string) $data['role'],
            'type'         => (string) $data['type'],
            'title'        => (string) $data['title'],
            'message'      => (string) $data['message'],
            'action_url'   => ($data['action_url'] ?? null) !== '' ? ($data['action_url'] ?? null) : null,
            'related_type' => $data['related_type'] ?? null,
            'related_id'   => isset($data['related_id']) ? (int) $data['related_id'] : null,
        ]);

        return (int) $this->db->lastInsertId();
    }

    /**
     * Bulk insert the same notification for many users (one type/title/message).
     *
     * @param list<array{user_id: int, role: string}> $recipients
     */
    public function createMany(array $recipients, array $payload): int
    {
        if ($recipients === []) {
            return 0;
        }

        $stmt = $this->db->prepare('
            INSERT INTO notifications
            (user_id, role, type, title, message, action_url, related_type, related_id, is_read, created_at)
            VALUES
            (:user_id, :role, :type, :title, :message, :action_url, :related_type, :related_id, 0, NOW())
        ');

        $count = 0;
        foreach ($recipients as $recipient) {
            $uid = (int) ($recipient['user_id'] ?? 0);
            $role = (string) ($recipient['role'] ?? '');
            if ($uid <= 0 || $role === '') {
                continue;
            }
            $stmt->execute([
                'user_id'      => $uid,
                'role'         => $role,
                'type'         => (string) $payload['type'],
                'title'        => (string) $payload['title'],
                'message'      => (string) $payload['message'],
                'action_url'   => ($payload['action_url'] ?? null) ?: null,
                'related_type' => $payload['related_type'] ?? null,
                'related_id'   => isset($payload['related_id']) ? (int) $payload['related_id'] : null,
            ]);
            $count++;
        }

        return $count;
    }

    public function countUnread(int $userId): int
    {
        if ($userId <= 0) {
            return 0;
        }

        try {
            $stmt = $this->db->prepare('
                SELECT COUNT(*) AS total
                FROM notifications
                WHERE user_id = :user_id
                  AND is_read = 0
                  AND role = :role
            ');
            $stmt->execute([
                'user_id' => $userId,
                'role'    => (string) (authNotificationRole() ?? ''),
            ]);

            return (int) ($stmt->fetch()['total'] ?? 0);
        } catch (Exception) {
            return 0;
        }
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function listForUser(int $userId, int $limit = 30, int $offset = 0): array
    {
        if ($userId <= 0) {
            return [];
        }

        $limit = max(1, min(100, $limit));
        $offset = max(0, $offset);
        $role = (string) (authNotificationRole() ?? '');

        try {
            $stmt = $this->db->prepare("
                SELECT
                    id, user_id, role, type, title, message, action_url,
                    related_type, related_id, is_read, read_at, created_at
                FROM notifications
                WHERE user_id = :user_id
                  AND role = :role
                ORDER BY created_at DESC, id DESC
                LIMIT {$limit} OFFSET {$offset}
            ");
            $stmt->execute([
                'user_id' => $userId,
                'role'    => $role,
            ]);

            return $stmt->fetchAll() ?: [];
        } catch (Exception) {
            return [];
        }
    }

    public function markAsRead(int $notificationId, int $userId): bool
    {
        if ($notificationId <= 0 || $userId <= 0) {
            return false;
        }

        try {
            $stmt = $this->db->prepare('
                UPDATE notifications
                SET is_read = 1,
                    read_at = COALESCE(read_at, NOW())
                WHERE id = :id
                  AND user_id = :user_id
                  AND role = :role
                  AND is_read = 0
            ');
            $stmt->execute([
                'id'      => $notificationId,
                'user_id' => $userId,
                'role'    => (string) (authNotificationRole() ?? ''),
            ]);

            return true;
        } catch (Exception) {
            return false;
        }
    }

    public function markAllAsRead(int $userId): int
    {
        if ($userId <= 0) {
            return 0;
        }

        try {
            $stmt = $this->db->prepare('
                UPDATE notifications
                SET is_read = 1,
                    read_at = COALESCE(read_at, NOW())
                WHERE user_id = :user_id
                  AND role = :role
                  AND is_read = 0
            ');
            $stmt->execute([
                'user_id' => $userId,
                'role'    => (string) (authNotificationRole() ?? ''),
            ]);

            return $stmt->rowCount();
        } catch (Exception) {
            return 0;
        }
    }

    public function findOwned(int $notificationId, int $userId): ?array
    {
        if ($notificationId <= 0 || $userId <= 0) {
            return null;
        }

        try {
            $stmt = $this->db->prepare('
                SELECT *
                FROM notifications
                WHERE id = :id
                  AND user_id = :user_id
                  AND role = :role
                LIMIT 1
            ');
            $stmt->execute([
                'id'      => $notificationId,
                'user_id' => $userId,
                'role'    => (string) (authNotificationRole() ?? ''),
            ]);
            $row = $stmt->fetch();

            return $row ?: null;
        } catch (Exception) {
            return null;
        }
    }

    /**
     * Prevent noisy duplicate alerts for the same related entity.
     */
    public function existsRecent(
        int $userId,
        string $type,
        ?string $relatedType,
        ?int $relatedId,
        int $withinSeconds = 86400
    ): bool {
        if ($userId <= 0 || $type === '') {
            return false;
        }

        try {
            $sql = '
                SELECT id
                FROM notifications
                WHERE user_id = :user_id
                  AND type = :type
                  AND created_at >= (NOW() - INTERVAL ' . max(60, $withinSeconds) . ' SECOND)
            ';
            $params = [
                'user_id' => $userId,
                'type'    => $type,
            ];
            if ($relatedType !== null && $relatedId !== null) {
                $sql .= ' AND related_type = :related_type AND related_id = :related_id';
                $params['related_type'] = $relatedType;
                $params['related_id'] = $relatedId;
            }
            $sql .= ' LIMIT 1';

            $stmt = $this->db->prepare($sql);
            $stmt->execute($params);

            return (bool) $stmt->fetch();
        } catch (Exception) {
            return false;
        }
    }

    /**
     * @return array{version: string, unread_count: int, latest_id: int}
     */
    public function getRealtimeSnapshot(int $userId): array
    {
        $unread = 0;
        $latestId = 0;
        $maxCreated = null;
        $role = (string) (authNotificationRole() ?? '');

        if ($userId > 0) {
            try {
                $stmt = $this->db->prepare('
                    SELECT
                        SUM(CASE WHEN is_read = 0 THEN 1 ELSE 0 END) AS unread_count,
                        MAX(id) AS max_id,
                        MAX(created_at) AS max_created
                    FROM notifications
                    WHERE user_id = :user_id
                      AND role = :role
                ');
                $stmt->execute([
                    'user_id' => $userId,
                    'role'    => $role,
                ]);
                $row = $stmt->fetch() ?: [];
                $unread = (int) ($row['unread_count'] ?? 0);
                $latestId = (int) ($row['max_id'] ?? 0);
                $maxCreated = $row['max_created'] ?? null;
            } catch (Exception) {
                // table may not exist yet
            }
        }

        $version = hash('sha256', $userId . '|' . $role . '|' . $unread . '|' . $latestId . '|' . (string) $maxCreated);

        return [
            'version'      => $version,
            'unread_count' => $unread,
            'latest_id'    => $latestId,
        ];
    }
}
