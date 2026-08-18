<?php

declare(strict_types=1);

/**
 * Security helpers — password hashing, CSRF preparation, upload validation.
 */

/**
 * Hash a plain-text password using bcrypt (PASSWORD_DEFAULT).
 *
 * @throws RuntimeException when hashing fails
 */
function hashPassword(string $password): string
{
    $hash = password_hash($password, PASSWORD_DEFAULT);
    if (!is_string($hash) || $hash === '') {
        throw new RuntimeException('Unable to hash password securely.');
    }

    return $hash;
}

/**
 * Verify a plain-text password against a stored hash.
 */
function verifyPassword(string $password, string $hash): bool
{
    $hash = trim($hash);
    if ($hash === '' || $password === '') {
        return false;
    }

    // Reject non-bcrypt / corrupted hashes so we never soft-fail oddly.
    if (!str_starts_with($hash, '$2y$') && !str_starts_with($hash, '$2a$') && !str_starts_with($hash, '$2b$')) {
        return false;
    }

    return password_verify($password, $hash);
}

/**
 * Check whether a password hash needs rehashing.
 */
function passwordNeedsRehash(string $hash): bool
{
    return password_needs_rehash($hash, PASSWORD_DEFAULT);
}

/**
 * Generate or retrieve the CSRF token for the current session.
 * Token validation will be implemented when forms are built.
 */
function csrfToken(): string
{
    if (empty($_SESSION[SESSION_CSRF_TOKEN])) {
        $_SESSION[SESSION_CSRF_TOKEN] = bin2hex(random_bytes(32));
    }

    return $_SESSION[SESSION_CSRF_TOKEN];
}

/**
 * Validate a submitted CSRF token.
 * Returns false until forms implement token submission.
 */
function validateCsrfToken(?string $token): bool
{
    if ($token === null || $token === '') {
        return false;
    }

    $sessionToken = $_SESSION[SESSION_CSRF_TOKEN] ?? '';

    return $sessionToken !== '' && hash_equals($sessionToken, $token);
}

/**
 * Regenerate the CSRF token (call after successful form submission).
 */
function regenerateCsrfToken(): string
{
    $_SESSION[SESSION_CSRF_TOKEN] = bin2hex(random_bytes(32));

    return $_SESSION[SESSION_CSRF_TOKEN];
}

/**
 * Validate an uploaded file against allowed MIME types and size limit.
 *
 * @param array<string, mixed> $file  A single entry from $_FILES
 * @param list<string>         $allowedMimes
 */
function validateUploadedFile(array $file, array $allowedMimes, int $maxSizeBytes): array
{
    $errors = [];

    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return ['No file was uploaded.'];
    }

    if (($file['error'] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK) {
        return ['File upload failed. Please try again.'];
    }

    if (($file['size'] ?? 0) > $maxSizeBytes) {
        $errors[] = 'File exceeds the maximum allowed size.';
    }

    $finfo    = new finfo(FILEINFO_MIME_TYPE);
    $mimeType = $finfo->file($file['tmp_name'] ?? '');

    if ($mimeType === false || !in_array($mimeType, $allowedMimes, true)) {
        // Office / zip uploads sometimes report as octet-stream — allow by extension.
        $ext = strtolower((string) pathinfo((string) ($file['name'] ?? ''), PATHINFO_EXTENSION));
        $extMap = [
            'jpg'  => 'image/jpeg',
            'jpeg' => 'image/jpeg',
            'png'  => 'image/png',
            'webp' => 'image/webp',
            'pdf'  => 'application/pdf',
            'doc'  => 'application/msword',
            'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            'xls'  => 'application/vnd.ms-excel',
            'xlsx' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'ppt'  => 'application/vnd.ms-powerpoint',
            'pptx' => 'application/vnd.openxmlformats-officedocument.presentationml.presentation',
            'txt'  => 'text/plain',
            'zip'  => 'application/zip',
        ];
        $mapped = $extMap[$ext] ?? null;
        $ok = $mapped !== null
            && in_array($mapped, $allowedMimes, true)
            && in_array($mimeType, ['application/octet-stream', 'application/zip', 'application/x-zip-compressed', false], true);

        if (!$ok) {
            $errors[] = 'File type is not allowed.';
        }
    }

    return $errors;
}

/**
 * Generate a safe, unique filename for storage.
 */
function generateSafeFilename(string $originalName): string
{
    $extension = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
    $extension = preg_replace('/[^a-z0-9]/', '', $extension) ?? '';

    return bin2hex(random_bytes(16)) . ($extension !== '' ? ".{$extension}" : '');
}

/**
 * Resolve a full upload path and ensure the directory exists.
 */
function ensureUploadDirectory(string $relativePath): string
{
    $fullPath = ROOT_PATH . '/' . trim($relativePath, '/');

    if (!is_dir($fullPath)) {
        mkdir($fullPath, 0755, true);
    }

    return $fullPath;
}

/**
 * Sanitize a string for use as a directory segment.
 */
function sanitizeDirectoryName(string $name): string
{
    return preg_replace('/[^a-zA-Z0-9_-]/', '', $name) ?? 'unknown';
}
