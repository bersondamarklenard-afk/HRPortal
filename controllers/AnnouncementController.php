<?php

declare(strict_types=1);

class AnnouncementController extends BaseController
{
    private Announcement $announcementModel;

    public function __construct()
    {
        $this->announcementModel = new Announcement();
    }

    /**
     * Public landing page — published announcements.
     */
    public function publicIndex(): void
    {
        $filter = $this->announcementModel->normalizePublicFilter(
            (string) ($_GET['filter'] ?? 'relevant')
        );

        $announcements = $this->announcementModel->getPublishedByFilter($filter);

        if (isset($_GET['partial']) && (string) $_GET['partial'] === '1') {
            view('announcements/public_list', [
                'announcements' => $announcements,
                'filter'        => $filter,
            ]);
            return;
        }

        $this->render(
            'announcements/public_index',
            [
                'pageTitle'         => 'Announcements',
                'metaDescription'   => 'Workplace announcements and updates from HR Portal, your human resource management system.',
                'publicActiveNav'   => 'announcements',
                'announcements'     => $announcements,
                'filter'            => $filter,
            ],
            'layouts/public'
        );
    }

    /**
     * Public announcement detail.
     */
    public function publicShow(string $id): void
    {
        $announcement = $this->announcementModel->findPublishedById((int) $id);

        if (!$announcement) {
            flash('danger', 'Announcement not found.');
            redirect('');
        }

        $excerpt = trim(preg_replace('/\s+/', ' ', strip_tags((string) ($announcement['content'] ?? ''))) ?? '');
        if ($excerpt === '') {
            $excerpt = (string) ($announcement['title'] ?? 'Announcement');
        }
        if (function_exists('mb_strlen') && mb_strlen($excerpt) > 155) {
            $excerpt = rtrim(mb_substr($excerpt, 0, 152)) . '...';
        } elseif (strlen($excerpt) > 155) {
            $excerpt = rtrim(substr($excerpt, 0, 152)) . '...';
        }

        $this->render(
            'announcements/public_show',
            [
                'pageTitle'       => $announcement['title'],
                'metaDescription' => $excerpt,
                'announcement'    => $announcement,
            ],
            'layouts/public'
        );
    }

    /**
     * Stream profile photo for an announcement author (public-safe when linked HR user has a photo).
     */
    public function serveAuthorPhoto(string $userId): void
    {
        $uid = (int) $userId;
        if ($uid <= 0) {
            http_response_code(404);
            exit;
        }

        $employee = (new Employee())->findByUserId($uid);
        if ($employee === null) {
            http_response_code(404);
            exit;
        }

        // Only expose photos for administrator accounts that authored content / have HR role.
        $user = (new User())->findById($uid);
        $role = (string) ($user['role'] ?? ($employee['role'] ?? ''));
        if ($role !== ROLE_HR) {
            // Still allow if they still own at least one announcement (legacy demoted edge case).
            try {
                $stmt = Database::getConnection()->prepare('
                    SELECT id FROM announcements WHERE user_id = :uid LIMIT 1
                ');
                $stmt->execute(['uid' => $uid]);
                if (!$stmt->fetch()) {
                    http_response_code(404);
                    exit;
                }
            } catch (Throwable) {
                http_response_code(404);
                exit;
            }
        }

        $relative = trim((string) ($employee['profile_photo'] ?? ''));
        if ($relative === '') {
            http_response_code(404);
            exit;
        }

        streamProfilePhotoFile($relative);
    }

    /**
     * Stream a specific media file by media id.
     */
    public function serveMedia(string $mediaId): void
    {
        $media = $this->announcementModel->findMediaById((int) $mediaId);

        if (!$media) {
            http_response_code(404);
            exit;
        }

        $isHr = isAuthenticated() && authUserRole() === ROLE_HR;
        $isPublished = (bool) $media['is_published'];

        if (!$isPublished && !$isHr) {
            http_response_code(403);
            exit;
        }

        $this->streamRelativeFile(
            (string) $media['file_path'],
            (string) ($media['file_name'] ?: basename((string) $media['file_path'])),
            (string) ($media['media_type'] ?? 'attachment') === 'attachment'
        );
    }

    /**
     * Legacy stream (first image / first attachment for an announcement).
     */
    public function serveFile(string $id, string $type): void
    {
        $id = (int) $id;
        $type = strtolower($type);

        if (!in_array($type, ['image', 'attachment'], true)) {
            http_response_code(404);
            exit;
        }

        $announcement = $this->announcementModel->findById($id);

        if (!$announcement) {
            http_response_code(404);
            exit;
        }

        $isHr = isAuthenticated() && authUserRole() === ROLE_HR;
        $isPublished = (bool) $announcement['is_published'];

        if (!$isPublished && !$isHr) {
            http_response_code(403);
            exit;
        }

        $listKey = $type === 'image' ? 'images' : 'attachments';
        $items = $announcement[$listKey] ?? [];

        if ($items !== []) {
            $first = $items[0];
            if (!empty($first['id'])) {
                // Prefer media table stream for consistent filename
                $this->streamRelativeFile(
                    (string) $first['file_path'],
                    (string) ($first['file_name'] ?: basename((string) $first['file_path'])),
                    $type === 'attachment'
                );
                return;
            }
        }

        $relative = $type === 'image'
            ? ($announcement['image_path'] ?? null)
            : ($announcement['attachment_path'] ?? null);

        if ($relative === null || $relative === '') {
            http_response_code(404);
            exit;
        }

        $downloadName = $type === 'attachment'
            ? ($announcement['attachment_name'] ?: basename((string) $relative))
            : basename((string) $relative);

        $this->streamRelativeFile((string) $relative, (string) $downloadName, $type === 'attachment');
    }

    /**
     * HR list of all announcements.
     */
    public function index(): void
    {
        $filter = $this->announcementModel->normalizePublicFilter(
            (string) ($_GET['filter'] ?? 'relevant')
        );

        $announcements = $this->announcementModel->getAllByFilter($filter);

        if (isset($_GET['partial']) && (string) $_GET['partial'] === '1') {
            view('hr/announcements/list', [
                'announcements' => $announcements,
                'filter'        => $filter,
            ]);
            return;
        }

        $this->render(
            'hr/announcements/index',
            [
                'pageTitle'     => 'Announcements',
                'announcements' => $announcements,
                'filter'        => $filter,
            ],
            'layouts/admin'
        );
    }

    public function create(): void
    {
        $this->renderForm();
    }

    public function store(): void
    {
        if (!validateCsrfToken($_POST['_token'] ?? null)) {
            die('Invalid CSRF Token.');
        }

        $data = $this->collectFormData();
        $errors = $this->validateFormData($data);

        $imageResult = $this->handleMultiImageUploads($_FILES['images'] ?? null);
        $fileResult = $this->handleMultiAttachmentUploads($_FILES['attachments'] ?? null);

        if ($imageResult['error'] !== null) {
            $errors[] = $imageResult['error'];
        }
        if ($fileResult['error'] !== null) {
            $errors[] = $fileResult['error'];
        }

        if (count($imageResult['items']) > ANNOUNCEMENT_MAX_IMAGES) {
            $errors[] = 'You can upload a maximum of ' . ANNOUNCEMENT_MAX_IMAGES . ' images.';
        }
        if (count($fileResult['items']) > ANNOUNCEMENT_MAX_ATTACHMENTS) {
            $errors[] = 'You can upload a maximum of ' . ANNOUNCEMENT_MAX_ATTACHMENTS . ' attachments.';
        }

        if ($errors !== []) {
            $this->cleanupUploadedItems(array_merge($imageResult['items'], $fileResult['items']));
            $this->renderForm($data, $errors);
            return;
        }

        $userId = authUserId();
        if ($userId === null) {
            $this->cleanupUploadedItems(array_merge($imageResult['items'], $fileResult['items']));
            redirect('login');
        }

        $firstImage = $imageResult['items'][0] ?? null;
        $firstFile = $fileResult['items'][0] ?? null;

        $announcementId = $this->announcementModel->create([
            'user_id'         => $userId,
            'title'           => $data['title'],
            'content'         => $data['content'],
            'image_path'      => $firstImage['path'] ?? null,
            'attachment_path' => $firstFile['path'] ?? null,
            'attachment_name' => $firstFile['name'] ?? null,
            'is_published'    => $data['is_published'],
            'is_important'    => $data['is_important'],
            'published_at'    => $data['is_published'] ? date('Y-m-d H:i:s') : null,
        ]);

        $this->persistMediaItems($announcementId, 'image', $imageResult['items']);
        $this->persistMediaItems($announcementId, 'attachment', $fileResult['items']);
        $this->announcementModel->syncLegacyMediaColumns($announcementId);

        if (!empty($data['is_published'])) {
            (new NotificationService())->announcementPublished(
                $announcementId,
                (string) $data['title']
            );
        }

        flash('success', 'Announcement created successfully.');
        redirect('hr/announcements');
    }

    public function edit(string $id): void
    {
        $announcement = $this->announcementModel->findById((int) $id);

        if (!$announcement) {
            flash('danger', 'Announcement not found.');
            redirect('hr/announcements');
        }

        $this->renderForm([
            'id'              => (int) $announcement['id'],
            'title'           => (string) $announcement['title'],
            'content'         => (string) $announcement['content'],
            'is_published'    => (bool) $announcement['is_published'],
            'is_important'    => !empty($announcement['is_important']),
            'image_path'      => $announcement['image_path'],
            'attachment_path' => $announcement['attachment_path'],
            'attachment_name' => $announcement['attachment_name'],
            'images'          => $announcement['images'] ?? [],
            'attachments'     => $announcement['attachments'] ?? [],
        ]);
    }

    public function update(string $id): void
    {
        if (!validateCsrfToken($_POST['_token'] ?? null)) {
            die('Invalid CSRF Token.');
        }

        $id = (int) $id;
        $existing = $this->announcementModel->findById($id);

        if (!$existing) {
            flash('danger', 'Announcement not found.');
            redirect('hr/announcements');
        }

        $data = $this->collectFormData();
        $data['id'] = $id;
        $data['images'] = $existing['images'] ?? [];
        $data['attachments'] = $existing['attachments'] ?? [];

        $errors = $this->validateFormData($data);

        $keepImageIds = $this->parseIdList($_POST['keep_image_ids'] ?? []);
        $keepAttachmentIds = $this->parseIdList($_POST['keep_attachment_ids'] ?? []);

        // Filter keep ids to those belonging to this announcement
        $existingImageIds = array_map(
            static fn ($m) => (int) ($m['id'] ?? 0),
            $existing['images'] ?? []
        );
        $existingAttachIds = array_map(
            static fn ($m) => (int) ($m['id'] ?? 0),
            $existing['attachments'] ?? []
        );
        $keepImageIds = array_values(array_filter(
            $keepImageIds,
            static fn (int $mid): bool => in_array($mid, $existingImageIds, true)
        ));
        $keepAttachmentIds = array_values(array_filter(
            $keepAttachmentIds,
            static fn (int $mid): bool => in_array($mid, $existingAttachIds, true)
        ));

        $imageResult = $this->handleMultiImageUploads($_FILES['images'] ?? null);
        $fileResult = $this->handleMultiAttachmentUploads($_FILES['attachments'] ?? null);

        if ($imageResult['error'] !== null) {
            $errors[] = $imageResult['error'];
        }
        if ($fileResult['error'] !== null) {
            $errors[] = $fileResult['error'];
        }

        $totalImages = count($keepImageIds) + count($imageResult['items']);
        $totalFiles = count($keepAttachmentIds) + count($fileResult['items']);

        if ($totalImages > ANNOUNCEMENT_MAX_IMAGES) {
            $errors[] = 'You can have a maximum of ' . ANNOUNCEMENT_MAX_IMAGES . ' images.';
        }
        if ($totalFiles > ANNOUNCEMENT_MAX_ATTACHMENTS) {
            $errors[] = 'You can have a maximum of ' . ANNOUNCEMENT_MAX_ATTACHMENTS . ' attachments.';
        }

        if ($errors !== []) {
            $this->cleanupUploadedItems(array_merge($imageResult['items'], $fileResult['items']));
            $this->renderForm($data, $errors);
            return;
        }

        $deletedImages = $this->announcementModel->syncKeptMedia($id, 'image', $keepImageIds);
        $deletedFiles = $this->announcementModel->syncKeptMedia($id, 'attachment', $keepAttachmentIds);

        foreach (array_merge($deletedImages, $deletedFiles) as $deleted) {
            $this->deleteUploadFile($deleted['file_path'] ?? null);
        }

        $this->persistMediaItems($id, 'image', $imageResult['items'], count($keepImageIds));
        $this->persistMediaItems($id, 'attachment', $fileResult['items'], count($keepAttachmentIds));
        $this->announcementModel->syncLegacyMediaColumns($id);

        $synced = $this->announcementModel->findById($id);
        $imagePath = $synced['image_path'] ?? null;
        $attachmentPath = $synced['attachment_path'] ?? null;
        $attachmentName = $synced['attachment_name'] ?? null;

        $wasPublished = (bool) $existing['is_published'];
        $willPublish = $data['is_published'];
        $publishedAt = $existing['published_at'];

        if ($willPublish && !$wasPublished) {
            $publishedAt = date('Y-m-d H:i:s');
        } elseif (!$willPublish) {
            $publishedAt = null;
        }

        $this->announcementModel->update($id, [
            'title'           => $data['title'],
            'content'         => $data['content'],
            'image_path'      => $imagePath,
            'attachment_path' => $attachmentPath,
            'attachment_name' => $attachmentName,
            'is_published'    => $willPublish,
            'is_important'    => $data['is_important'],
            'published_at'    => $publishedAt,
        ]);

        if ($willPublish && !$wasPublished) {
            (new NotificationService())->announcementPublished($id, (string) $data['title']);
        }

        flash('success', 'Announcement updated successfully.');
        redirect('hr/announcements');
    }

    public function delete(string $id): void
    {
        $id = (int) $id;
        $existing = $this->announcementModel->findById($id);

        if (!$existing) {
            flash('danger', 'Announcement not found.');
            redirect('hr/announcements');
        }

        foreach ($this->announcementModel->getAllMediaForDelete($id) as $media) {
            $this->deleteUploadFile($media['file_path'] ?? null);
        }

        // Legacy files (if not in media table)
        $this->deleteUploadFile($existing['image_path'] ?? null);
        $this->deleteUploadFile($existing['attachment_path'] ?? null);

        $this->announcementModel->delete($id);

        flash('success', 'Announcement deleted successfully.');
        redirect('hr/announcements');
    }

    /**
     * @param array<string, mixed> $old
     * @param list<string>         $errors
     */
    private function renderForm(array $old = [], array $errors = []): void
    {
        $isEdit = isset($old['id']);
        $maxUploadBytes = (int) env('UPLOAD_MAX_SIZE', 5242880);

        if ($isEdit && empty($old['images']) && !empty($old['id'])) {
            $fresh = $this->announcementModel->findById((int) $old['id']);
            if ($fresh) {
                $old['images'] = $fresh['images'] ?? [];
                $old['attachments'] = $fresh['attachments'] ?? [];
            }
        }

        $this->render(
            $isEdit ? 'hr/announcements/edit' : 'hr/announcements/create',
            [
                'pageTitle'         => $isEdit ? 'Edit Announcement' : 'New Announcement',
                'old'               => $old,
                'errors'            => $errors,
                'csrfToken'         => csrfToken(),
                'isEdit'            => $isEdit,
                'supportsImportant' => $this->announcementModel->supportsImportant(),
                'maxUploadBytes'    => $maxUploadBytes,
                'maxUploadLabel'    => $this->formatBytes($maxUploadBytes),
                'maxImages'         => ANNOUNCEMENT_MAX_IMAGES,
                'maxAttachments'    => ANNOUNCEMENT_MAX_ATTACHMENTS,
            ],
            'layouts/admin'
        );
    }

    /**
     * @return array{title: string, content: string, is_published: bool, is_important: bool}
     */
    private function collectFormData(): array
    {
        return [
            'title'        => trim($_POST['title'] ?? ''),
            'content'      => trim($_POST['content'] ?? ''),
            'is_published' => !empty($_POST['is_published']),
            'is_important' => !empty($_POST['is_important']),
        ];
    }

    private function formatBytes(int $bytes): string
    {
        if ($bytes >= 1048576) {
            $mb = $bytes / 1048576;
            $value = fmod($mb, 1.0) === 0.0 ? (string) (int) $mb : number_format($mb, 1);

            return $value . 'MB';
        }

        if ($bytes >= 1024) {
            return (string) (int) round($bytes / 1024) . 'KB';
        }

        return $bytes . 'B';
    }

    /**
     * @param array<string, mixed> $data
     * @return list<string>
     */
    private function validateFormData(array $data): array
    {
        $errors = [];

        if ($data['title'] === '') {
            $errors[] = 'Title is required.';
        } elseif (mb_strlen($data['title']) > 255) {
            $errors[] = 'Title must not exceed 255 characters.';
        }

        if ($data['content'] === '') {
            $errors[] = 'Content is required.';
        }

        return $errors;
    }

    /**
     * @return list<int>
     */
    private function parseIdList(mixed $raw): array
    {
        if (!is_array($raw)) {
            if (is_string($raw) && $raw !== '') {
                $raw = explode(',', $raw);
            } else {
                return [];
            }
        }

        $ids = [];
        foreach ($raw as $value) {
            $id = (int) $value;
            if ($id > 0) {
                $ids[] = $id;
            }
        }

        return $ids;
    }

    /**
     * Normalize multi-file $_FILES entry into list of single-file arrays.
     *
     * @param array<string, mixed>|null $files
     * @return list<array<string, mixed>>
     */
    private function normalizeMultiFiles(?array $files): array
    {
        if ($files === null || !isset($files['name'])) {
            return [];
        }

        if (!is_array($files['name'])) {
            if (($files['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
                return [];
            }

            return [$files];
        }

        $out = [];
        $count = count($files['name']);

        for ($i = 0; $i < $count; $i++) {
            if (($files['error'][$i] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
                continue;
            }

            $out[] = [
                'name'     => $files['name'][$i] ?? '',
                'type'     => $files['type'][$i] ?? '',
                'tmp_name' => $files['tmp_name'][$i] ?? '',
                'error'    => $files['error'][$i] ?? UPLOAD_ERR_NO_FILE,
                'size'     => $files['size'][$i] ?? 0,
            ];
        }

        return $out;
    }

    /**
     * @return array{items: list<array{path: string, name: string, mime: ?string, size: ?int}>, error: ?string}
     */
    private function handleMultiImageUploads(?array $filesField): array
    {
        $files = $this->normalizeMultiFiles($filesField);
        $items = [];
        $maxSize = (int) env('UPLOAD_MAX_SIZE', 5242880);

        foreach ($files as $file) {
            $errors = validateUploadedFile($file, ALLOWED_IMAGE_MIMES, $maxSize);
            if ($errors !== []) {
                $this->cleanupUploadedItems($items);

                return [
                    'items' => [],
                    'error' => 'Image upload failed: ' . ($errors[0] ?? 'Invalid image.')
                        . ' Only JPEG, PNG, or WebP images are allowed.',
                ];
            }

            $dir = ensureUploadDirectory(UPLOAD_ANNOUNCEMENTS . '/images');
            $filename = generateSafeFilename((string) $file['name']);
            $destination = $dir . '/' . $filename;

            if (!move_uploaded_file((string) $file['tmp_name'], $destination)) {
                $this->cleanupUploadedItems($items);

                return ['items' => [], 'error' => 'Failed to save uploaded image.'];
            }

            $finfo = new finfo(FILEINFO_MIME_TYPE);
            $items[] = [
                'path' => UPLOAD_ANNOUNCEMENTS . '/images/' . $filename,
                'name' => basename((string) $file['name']),
                'mime' => $finfo->file($destination) ?: null,
                'size' => is_file($destination) ? (int) filesize($destination) : (int) ($file['size'] ?? 0),
            ];
        }

        return ['items' => $items, 'error' => null];
    }

    /**
     * @return array{items: list<array{path: string, name: string, mime: ?string, size: ?int}>, error: ?string}
     */
    private function handleMultiAttachmentUploads(?array $filesField): array
    {
        $files = $this->normalizeMultiFiles($filesField);
        $items = [];
        $maxSize = (int) env('UPLOAD_MAX_SIZE', 5242880);

        foreach ($files as $file) {
            $errors = validateUploadedFile($file, ALLOWED_DOCUMENT_MIMES, $maxSize);
            if ($errors !== []) {
                $this->cleanupUploadedItems($items);

                return [
                    'items' => [],
                    'error' => 'Attachment upload failed: ' . ($errors[0] ?? 'Invalid file.')
                        . ' Documents only (PDF, Word, Excel, PowerPoint, TXT, or ZIP). Images are not allowed here.',
                ];
            }

            $dir = ensureUploadDirectory(UPLOAD_ANNOUNCEMENTS . '/files');
            $filename = generateSafeFilename((string) $file['name']);
            $destination = $dir . '/' . $filename;

            if (!move_uploaded_file((string) $file['tmp_name'], $destination)) {
                $this->cleanupUploadedItems($items);

                return ['items' => [], 'error' => 'Failed to save attachment.'];
            }

            $finfo = new finfo(FILEINFO_MIME_TYPE);
            $items[] = [
                'path' => UPLOAD_ANNOUNCEMENTS . '/files/' . $filename,
                'name' => basename((string) $file['name']),
                'mime' => $finfo->file($destination) ?: null,
                'size' => is_file($destination) ? (int) filesize($destination) : (int) ($file['size'] ?? 0),
            ];
        }

        return ['items' => $items, 'error' => null];
    }

    /**
     * @param list<array{path: string, name?: string, mime?: ?string, size?: ?int}> $items
     */
    private function persistMediaItems(int $announcementId, string $type, array $items, int $startOrder = 0): void
    {
        $order = $startOrder > 0
            ? $startOrder
            : $this->announcementModel->nextMediaSortOrder($announcementId, $type);

        foreach ($items as $item) {
            $this->announcementModel->addMedia($announcementId, [
                'media_type'  => $type,
                'file_path'   => $item['path'],
                'file_name'   => $item['name'] ?? basename($item['path']),
                'mime_type'   => $item['mime'] ?? null,
                'file_size'   => $item['size'] ?? null,
                'sort_order'  => $order++,
            ]);
        }
    }

    /**
     * @param list<array{path?: string}> $items
     */
    private function cleanupUploadedItems(array $items): void
    {
        foreach ($items as $item) {
            $this->deleteUploadFile($item['path'] ?? null);
        }
    }

    private function streamRelativeFile(string $relative, string $downloadName, bool $preferAttachment): void
    {
        $fullPath = ROOT_PATH . '/' . ltrim(str_replace(['\\', '..'], ['/', ''], $relative), '/');

        if (!is_file($fullPath)) {
            http_response_code(404);
            exit;
        }

        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mime = $finfo->file($fullPath) ?: 'application/octet-stream';

        header('Content-Type: ' . $mime);
        header('Content-Length: ' . (string) filesize($fullPath));
        header('X-Content-Type-Options: nosniff');
        header('Cache-Control: private, no-store');

        $safeName = str_replace(['"', "\r", "\n"], '', $downloadName);

        // Prefer download for attachment routes; allow secure inline preview when requested.
        $asAttachment = $preferAttachment;
        $inlineRequested = isset($_GET['inline']) && (string) $_GET['inline'] === '1';
        if ($preferAttachment && $inlineRequested && announcementIsPreviewableMime($mime)) {
            $asAttachment = false;
        }

        if ($asAttachment) {
            header('Content-Disposition: attachment; filename="' . $safeName . '"');
        } else {
            header('Content-Disposition: inline; filename="' . $safeName . '"');
        }

        readfile($fullPath);
        exit;
    }

    private function deleteUploadFile(?string $relativePath): void
    {
        if ($relativePath === null || $relativePath === '') {
            return;
        }

        $fullPath = ROOT_PATH . '/' . ltrim(str_replace(['\\', '..'], ['/', ''], $relativePath), '/');

        if (is_file($fullPath)) {
            unlink($fullPath);
        }
    }
}
