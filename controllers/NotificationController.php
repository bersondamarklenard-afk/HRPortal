<?php

declare(strict_types=1);

/**
 * Authenticated notification feed + read actions (JSON).
 */
class NotificationController extends BaseController
{
    /**
     * GET list of notifications for the current user.
     */
    public function index(): void
    {
        $userId = (int) (authUserId() ?? 0);
        if ($userId <= 0) {
            $this->json(['ok' => false, 'message' => 'Unauthorized.'], 401);
        }

        $limit = max(1, min(50, (int) ($_GET['limit'] ?? 30)));
        $model = new Notification();
        $items = $model->listForUser($userId, $limit);
        $unread = $model->countUnread($userId);

        $this->json([
            'ok'           => true,
            'unread_count' => $unread,
            'items'        => array_map([$this, 'formatItem'], $items),
            'ts'           => time(),
        ]);
    }

    /**
     * Lightweight poll endpoint for badge / version fingerprint.
     */
    public function poll(): void
    {
        $userId = (int) (authUserId() ?? 0);
        if ($userId <= 0) {
            $this->json(['ok' => false, 'message' => 'Unauthorized.'], 401);
        }

        $snapshot = (new Notification())->getRealtimeSnapshot($userId);

        $this->json([
            'ok'           => true,
            'channel'      => 'notifications',
            'version'      => $snapshot['version'],
            'unread_count' => $snapshot['unread_count'],
            'latest_id'    => $snapshot['latest_id'],
            'ts'           => time(),
        ]);
    }

    /**
     * Mark one notification as read (POST + CSRF).
     */
    public function markRead(string $id): void
    {
        $userId = (int) (authUserId() ?? 0);
        if ($userId <= 0) {
            $this->json(['ok' => false, 'message' => 'Unauthorized.'], 401);
        }

        if (!validateCsrfToken($_POST['_token'] ?? null)) {
            $this->json(['ok' => false, 'message' => 'Invalid security token.'], 419);
        }

        $notificationId = (int) $id;
        $model = new Notification();
        $owned = $model->findOwned($notificationId, $userId);
        if ($owned === null) {
            $this->json(['ok' => false, 'message' => 'Notification not found.'], 404);
        }

        $model->markAsRead($notificationId, $userId);
        $unread = $model->countUnread($userId);

        $this->json([
            'ok'           => true,
            'unread_count' => $unread,
            'id'           => $notificationId,
        ]);
    }

    /**
     * Mark all as read (POST + CSRF).
     */
    public function markAllRead(): void
    {
        $userId = (int) (authUserId() ?? 0);
        if ($userId <= 0) {
            $this->json(['ok' => false, 'message' => 'Unauthorized.'], 401);
        }

        if (!validateCsrfToken($_POST['_token'] ?? null)) {
            $this->json(['ok' => false, 'message' => 'Invalid security token.'], 419);
        }

        $model = new Notification();
        $model->markAllAsRead($userId);

        $this->json([
            'ok'           => true,
            'unread_count' => 0,
        ]);
    }

    /**
     * @param array<string, mixed> $row
     * @return array<string, mixed>
     */
    private function formatItem(array $row): array
    {
        $action = trim((string) ($row['action_url'] ?? ''));
        $created = (string) ($row['created_at'] ?? '');
        $ts = $created !== '' ? strtotime($created) : false;

        return [
            'id'           => (int) ($row['id'] ?? 0),
            'type'         => (string) ($row['type'] ?? ''),
            'title'        => (string) ($row['title'] ?? ''),
            'message'      => (string) ($row['message'] ?? ''),
            'action_url'   => $action !== '' ? url($action) : null,
            'related_type' => $row['related_type'] ?? null,
            'related_id'   => isset($row['related_id']) ? (int) $row['related_id'] : null,
            'is_read'      => !empty($row['is_read']),
            'created_at'   => $created,
            'created_ts'   => $ts ? (int) $ts : null,
            'time_ago'     => $ts ? $this->relativeTime((int) $ts) : '',
            'icon'         => $this->iconForType((string) ($row['type'] ?? '')),
        ];
    }

    private function iconForType(string $type): string
    {
        return match ($type) {
            NOTIFICATION_EMPLOYEE_REGISTRATION_COMPLETED => 'bi-person-check',
            NOTIFICATION_NEW_REQUEST                     => 'bi-file-earmark-text',
            NOTIFICATION_NEW_ANNOUNCEMENT                => 'bi-megaphone',
            NOTIFICATION_REQUEST_VIEWED                  => 'bi-eye',
            NOTIFICATION_REQUEST_APPROVED                => 'bi-check-circle',
            NOTIFICATION_REQUEST_DECLINED                => 'bi-x-circle',
            NOTIFICATION_REQUEST_DELETED                 => 'bi-trash',
            NOTIFICATION_ADMIN_ACCESS_GRANTED            => 'bi-shield-check',
            default                                      => 'bi-bell',
        };
    }

    private function relativeTime(int $timestamp): string
    {
        $diff = time() - $timestamp;
        if ($diff < 45) {
            return 'Just now';
        }
        if ($diff < 3600) {
            $m = (int) floor($diff / 60);

            return $m <= 1 ? '1 minute ago' : $m . ' minutes ago';
        }
        if ($diff < 86400) {
            $h = (int) floor($diff / 3600);

            return $h <= 1 ? '1 hour ago' : $h . ' hours ago';
        }
        if ($diff < 172800) {
            return 'Yesterday';
        }
        if ($diff < 604800) {
            $d = (int) floor($diff / 86400);

            return $d . ' days ago';
        }

        return date('M j, Y', $timestamp);
    }
}
