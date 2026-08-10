<?php

/**
 * Build media / attachment payload + URLs for announcement views.
 *
 * @param array<string, mixed> $item Announcement row with images/attachments keys
 * @return array{
 *   images: list<array{id: ?int, url: string}>,
 *   attachments: list<array{
 *     id: ?int,
 *     url: string,
 *     preview_url: string,
 *     name: string,
 *     size: ?int,
 *     sizeLabel: ?string,
 *     typeLabel: string,
 *     previewable: bool,
 *     preview_kind: ?string
 *   }>
 * }
 */
function announcementMediaPayload(array $item): array
{
    $announcementId = (int) ($item['id'] ?? 0);
    $images = [];
    $attachments = [];

    foreach ($item['images'] ?? [] as $media) {
        $mediaId = isset($media['id']) ? (int) $media['id'] : 0;
        $images[] = [
            'id'  => $mediaId > 0 ? $mediaId : null,
            'url' => $mediaId > 0
                ? url('announcements/media/' . $mediaId)
                : url('announcements/file/' . $announcementId . '/image'),
        ];
    }

    // Legacy single image when images empty
    if ($images === [] && !empty($item['image_path'])) {
        $images[] = [
            'id'  => null,
            'url' => url('announcements/file/' . $announcementId . '/image'),
        ];
    }

    foreach ($item['attachments'] ?? [] as $media) {
        $mediaId = isset($media['id']) ? (int) $media['id'] : 0;
        $name = (string) ($media['file_name'] ?? 'Download attachment');
        $size = isset($media['file_size']) && $media['file_size'] !== null
            ? (int) $media['file_size']
            : null;
        $downloadUrl = $mediaId > 0
            ? url('announcements/media/' . $mediaId)
            : url('announcements/file/' . $announcementId . '/attachment');
        $attachments[] = announcementAttachmentEntry(
            $name,
            $downloadUrl,
            $size,
            $mediaId > 0 ? $mediaId : null
        );
    }

    if ($attachments === [] && !empty($item['attachment_path'])) {
        $name = (string) ($item['attachment_name'] ?? 'Download attachment');
        $downloadUrl = url('announcements/file/' . $announcementId . '/attachment');
        $attachments[] = announcementAttachmentEntry($name, $downloadUrl, null, null);
    }

    return [
        'images'       => $images,
        'attachments'  => $attachments,
    ];
}

/**
 * @return array{
 *   id: ?int,
 *   url: string,
 *   preview_url: string,
 *   name: string,
 *   size: ?int,
 *   sizeLabel: ?string,
 *   typeLabel: string,
 *   previewable: bool,
 *   preview_kind: ?string
 * }
 */
function announcementAttachmentEntry(string $name, string $downloadUrl, ?int $size, ?int $id = null): array
{
    $ext = strtoupper((string) pathinfo($name, PATHINFO_EXTENSION));
    if ($ext === '') {
        $ext = 'FILE';
    }

    $previewMeta = announcementAttachmentPreviewMeta($name);
    $previewUrl = $downloadUrl;
    if ($previewMeta['previewable']) {
        $previewUrl = $downloadUrl . (str_contains($downloadUrl, '?') ? '&' : '?') . 'inline=1';
    }

    return [
        'id'           => $id,
        'url'          => $downloadUrl,
        'preview_url'  => $previewUrl,
        'name'         => $name,
        'size'         => $size,
        'sizeLabel'    => $size !== null ? formatFileSizeLabel($size) : null,
        'typeLabel'    => $ext,
        'previewable'  => $previewMeta['previewable'],
        'preview_kind' => $previewMeta['preview_kind'],
    ];
}

/**
 * Client-side preview capability based on file extension (mirrored server-side by MIME).
 *
 * @return array{previewable: bool, preview_kind: ?string}
 */
function announcementAttachmentPreviewMeta(string $filename): array
{
    $ext = strtolower((string) pathinfo($filename, PATHINFO_EXTENSION));

    return match ($ext) {
        'pdf' => ['previewable' => true, 'preview_kind' => 'pdf'],
        'jpg', 'jpeg', 'png', 'gif', 'webp' => ['previewable' => true, 'preview_kind' => 'image'],
        'txt' => ['previewable' => true, 'preview_kind' => 'text'],
        default => ['previewable' => false, 'preview_kind' => null],
    };
}

/**
 * Whether a sniffed MIME type may be streamed inline for browser preview.
 */
function announcementIsPreviewableMime(?string $mime): bool
{
    $mime = strtolower(trim((string) $mime));
    if ($mime === '') {
        return false;
    }

    return in_array($mime, [
        'application/pdf',
        'image/jpeg',
        'image/jpg',
        'image/png',
        'image/gif',
        'image/webp',
        'text/plain',
        'text/csv',
    ], true);
}

function formatFileSizeLabel(int $bytes): string
{
    if ($bytes >= 1048576) {
        $mb = $bytes / 1048576;

        return (fmod($mb, 1.0) === 0.0 ? (string) (int) $mb : number_format($mb, 1)) . ' MB';
    }

    if ($bytes >= 1024) {
        return (string) (int) round($bytes / 1024) . ' KB';
    }

    return $bytes . ' B';
}

/**
 * Resolve displayable author details for an announcement row (joined user/employee fields).
 *
 * @param array<string, mixed> $item
 * @return array{
 *   user_id: int,
 *   name: string,
 *   position: string,
 *   department: string,
 *   subtitle: string,
 *   photo_url: ?string,
 *   initials: string,
 *   known: bool
 * }
 */
function announcementAuthorFromRow(array $item): array
{
    $userId = (int) ($item['user_id'] ?? $item['author_user_id'] ?? 0);

    $first = trim((string) ($item['author_first_name'] ?? ''));
    $middle = trim((string) ($item['author_middle_name'] ?? ''));
    $last = trim((string) ($item['author_last_name'] ?? ''));
    $parts = array_values(array_filter([$first, $middle, $last], static fn (string $p): bool => $p !== ''));
    $name = trim(implode(' ', $parts));

    $isPlaceholder = $name !== ''
        && strcasecmp($first, 'Pending') === 0
        && strcasecmp($last, 'Registration') === 0;

    if ($name === '' || $isPlaceholder) {
        $name = trim((string) ($item['author_user_name'] ?? $item['author_name'] ?? ''));
    }

    if ($name === '') {
        $email = strtolower(trim((string) ($item['author_email'] ?? '')));
        if ($email !== '') {
            $local = strstr($email, '@', true);
            $name = $local !== false && $local !== '' ? $local : $email;
        }
    }

    $known = $userId > 0 && $name !== '';
    if (!$known) {
        $name = 'Unknown Administrator';
    }

    $position = trim((string) ($item['author_position'] ?? ''));
    $department = trim((string) ($item['author_department'] ?? ''));
    $roleBits = array_values(array_filter([$position, $department], static fn (string $p): bool => $p !== ''));
    $subtitle = implode(' • ', $roleBits);

    $photoUrl = null;
    $photoPath = trim((string) ($item['author_profile_photo'] ?? ''));
    if ($known && $photoPath !== '' && $userId > 0) {
        $version = (string) ($item['author_employee_updated_at'] ?? '');
        if ($version !== '') {
            $ts = strtotime($version);
            $version = $ts !== false ? (string) $ts : substr(sha1($photoPath), 0, 12);
        } else {
            $version = substr(sha1($photoPath), 0, 12);
        }
        $photoUrl = url('announcements/author-photo/' . $userId) . '?v=' . rawurlencode($version);
    }

    return [
        'user_id'    => $userId,
        'name'       => $name,
        'position'   => $position,
        'department' => $department,
        'subtitle'   => $subtitle,
        'photo_url'  => $photoUrl,
        'initials'   => announcementAuthorInitials($name, $known),
        'known'      => $known,
    ];
}

function announcementAuthorInitials(string $name, bool $known = true): string
{
    if (!$known || trim($name) === '' || strcasecmp(trim($name), 'Unknown Administrator') === 0) {
        return '?';
    }

    $tokens = preg_split('/\s+/', trim($name)) ?: [];
    $tokens = array_values(array_filter($tokens, static fn ($t) => $t !== ''));
    if ($tokens === []) {
        return '?';
    }

    $first = function_exists('mb_substr')
        ? mb_strtoupper(mb_substr($tokens[0], 0, 1))
        : strtoupper(substr($tokens[0], 0, 1));

    if (count($tokens) === 1) {
        return $first;
    }

    $last = $tokens[count($tokens) - 1];
    $second = function_exists('mb_substr')
        ? mb_strtoupper(mb_substr($last, 0, 1))
        : strtoupper(substr($last, 0, 1));

    return $first . $second;
}
