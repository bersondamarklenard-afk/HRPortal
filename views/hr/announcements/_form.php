<?php
/**
 * Shared announcement create/edit composer (multi-image + multi-document).
 */
$isEdit = !empty($isEdit);
$supportsImportant = !empty($supportsImportant);
$maxUploadBytes = (int) ($maxUploadBytes ?? 5242880);
$maxUploadLabel = (string) ($maxUploadLabel ?? '5MB');
$maxImages = (int) ($maxImages ?? 10);
$maxAttachments = (int) ($maxAttachments ?? 5);
$isPublished = !empty($old['is_published']);
$isImportant = !empty($old['is_important']);

$existingImages = [];
foreach ($old['images'] ?? [] as $img) {
    $mediaId = (int) ($img['id'] ?? 0);
    if ($mediaId <= 0) {
        continue;
    }
    $existingImages[] = [
        'id'  => $mediaId,
        'url' => url('announcements/media/' . $mediaId),
        'name'=> (string) ($img['file_name'] ?? 'Image'),
    ];
}

// Legacy single image without media id
if ($existingImages === [] && $isEdit && !empty($old['image_path']) && !empty($old['id'])) {
    $existingImages[] = [
        'id'  => 0,
        'url' => url('announcements/file/' . (int) $old['id'] . '/image'),
        'name'=> 'Current image',
        'legacy' => true,
    ];
}

$existingFiles = [];
foreach ($old['attachments'] ?? [] as $file) {
    $mediaId = (int) ($file['id'] ?? 0);
    if ($mediaId <= 0) {
        continue;
    }
    $size = isset($file['file_size']) ? (int) $file['file_size'] : null;
    $existingFiles[] = [
        'id'        => $mediaId,
        'url'       => url('announcements/media/' . $mediaId),
        'name'      => (string) ($file['file_name'] ?? 'Attachment'),
        'sizeLabel' => $size !== null ? formatFileSizeLabel($size) : '',
        'typeLabel' => strtoupper((string) pathinfo((string) ($file['file_name'] ?? ''), PATHINFO_EXTENSION)),
    ];
}

if ($existingFiles === [] && $isEdit && !empty($old['attachment_path']) && !empty($old['id'])) {
    $existingFiles[] = [
        'id'        => 0,
        'url'       => url('announcements/file/' . (int) $old['id'] . '/attachment'),
        'name'      => (string) ($old['attachment_name'] ?? 'Attachment'),
        'sizeLabel' => '',
        'typeLabel' => '',
        'legacy'    => true,
    ];
}
?>

<div class="page-header announce-composer-header">
    <div>
        <h2><?= $isEdit ? 'Edit Announcement' : 'New Announcement' ?></h2>
        <p>
            <?= $isEdit
                ? 'Update content, images, documents, and publishing options.'
                : 'Compose and publish an official announcement for the portal.' ?>
        </p>
    </div>
    <a href="<?= url('hr/announcements') ?>" class="btn btn-outline-secondary announce-composer-back">
        <i class="bi bi-arrow-left" aria-hidden="true"></i>
        Back
    </a>
</div>

<?php if (!empty($errors)): ?>
    <div class="alert alert-danger announce-composer-alert" role="alert">
        <ul class="mb-0 ps-3">
            <?php foreach ($errors as $error): ?>
                <li><?= e($error) ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<form
    action="<?= e($formAction) ?>"
    method="POST"
    enctype="multipart/form-data"
    class="announce-composer"
    data-announce-composer
    data-max-image-bytes="<?= $maxUploadBytes ?>"
    data-max-file-bytes="<?= $maxUploadBytes ?>"
    data-max-images="<?= $maxImages ?>"
    data-max-attachments="<?= $maxAttachments ?>"
    data-is-edit="<?= $isEdit ? '1' : '0' ?>"
    novalidate>

    <input type="hidden" name="_token" value="<?= e($csrfToken) ?>">

    <?php foreach ($existingImages as $img): ?>
        <?php if ((int) ($img['id'] ?? 0) > 0): ?>
            <input type="hidden" name="keep_image_ids[]" value="<?= (int) $img['id'] ?>" data-keep-image-input>
        <?php endif; ?>
    <?php endforeach; ?>

    <?php foreach ($existingFiles as $file): ?>
        <?php if ((int) ($file['id'] ?? 0) > 0): ?>
            <input type="hidden" name="keep_attachment_ids[]" value="<?= (int) $file['id'] ?>" data-keep-file-input>
        <?php endif; ?>
    <?php endforeach; ?>

    <div class="announce-composer-card">
        <div class="announce-composer-top">
            <span class="feed-avatar" aria-hidden="true">
                <i class="bi bi-briefcase"></i>
            </span>
            <div class="announce-composer-author">
                <strong>HR Administrator</strong>
                <span><?= $isEdit ? 'Editing announcement' : 'Creating announcement' ?></span>
            </div>
        </div>

        <section class="announce-composer-section" aria-labelledby="announceDetailsHeading">
            <div class="announce-composer-section-head">
                <h3 id="announceDetailsHeading">Announcement Details</h3>
                <p>Write a clear title and message for your audience.</p>
            </div>

            <div class="announce-composer-field">
                <label class="form-label" for="title">Title</label>
                <input
                    type="text"
                    id="title"
                    name="title"
                    class="form-control announce-composer-title"
                    value="<?= e($old['title'] ?? '') ?>"
                    maxlength="255"
                    placeholder="What is this announcement about?"
                    required
                    autocomplete="off">
            </div>

            <div class="announce-composer-field">
                <label class="form-label" for="content">Content</label>
                <textarea
                    id="content"
                    name="content"
                    class="form-control announce-composer-content"
                    rows="8"
                    placeholder="Share updates, notices, or official memoranda…"
                    required><?= e($old['content'] ?? '') ?></textarea>
            </div>
        </section>

        <section class="announce-composer-section" aria-labelledby="announceMediaHeading">
            <div class="announce-composer-section-head">
                <h3 id="announceMediaHeading">Images</h3>
                <p>Add one or more cover images (JPEG, PNG, WebP). Max <?= (int) $maxImages ?> images · <?= e($maxUploadLabel) ?> each.</p>
            </div>

            <div class="announce-composer-field">
                <div
                    class="media-dropzone media-dropzone--multi"
                    data-image-dropzone
                    tabindex="0"
                    role="button"
                    aria-label="Upload images">
                    <input
                        type="file"
                        id="images"
                        name="images[]"
                        class="media-dropzone-input"
                        accept="image/jpeg,image/png,image/webp"
                        multiple
                        data-image-input>

                    <div class="media-dropzone-empty" data-image-empty>
                        <span class="media-dropzone-icon" aria-hidden="true">
                            <i class="bi bi-images"></i>
                        </span>
                        <strong>Drag &amp; drop images here</strong>
                        <span>or click to browse · images only</span>
                        <span class="media-dropzone-hint">
                            JPEG, PNG, WebP · Max <?= e($maxUploadLabel) ?> each · Up to <?= (int) $maxImages ?>
                        </span>
                    </div>
                </div>

                <div class="composer-image-grid" data-image-grid hidden></div>
                <p class="media-field-error" data-image-error hidden></p>
            </div>
        </section>

        <section class="announce-composer-section" aria-labelledby="announceFilesHeading">
            <div class="announce-composer-section-head">
                <h3 id="announceFilesHeading">Document Attachments</h3>
                <p>
                    Attach documents only (PDF, Word, Excel, PowerPoint, TXT, ZIP).
                    Images are not accepted here. Max <?= (int) $maxAttachments ?> files · <?= e($maxUploadLabel) ?> each.
                </p>
            </div>

            <div class="announce-composer-field">
                <div class="file-dropzone" data-file-dropzone>
                    <input
                        type="file"
                        id="attachments"
                        name="attachments[]"
                        class="file-dropzone-input"
                        accept=".pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.txt,.zip,application/pdf,application/msword,application/vnd.openxmlformats-officedocument.wordprocessingml.document,application/vnd.ms-excel,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet,application/vnd.ms-powerpoint,application/vnd.openxmlformats-officedocument.presentationml.presentation,text/plain,application/zip"
                        multiple
                        data-file-input>

                    <div class="file-dropzone-empty" data-file-empty>
                        <button type="button" class="file-dropzone-trigger" data-file-trigger>
                            <i class="bi bi-paperclip" aria-hidden="true"></i>
                            <span>Attach documents</span>
                        </button>
                        <span class="media-dropzone-hint">
                            Documents only · Max <?= e($maxUploadLabel) ?> · Up to <?= (int) $maxAttachments ?>
                        </span>
                    </div>
                </div>

                <div class="composer-file-list" data-file-list hidden></div>
                <p class="media-field-error" data-file-error hidden></p>
            </div>
        </section>

        <section class="announce-composer-section announce-composer-section--last" aria-labelledby="announcePublishHeading">
            <div class="announce-composer-section-head">
                <h3 id="announcePublishHeading">Publishing Options</h3>
                <p>Control visibility and priority on the public feed.</p>
            </div>

            <div class="announce-option-list">
                <label class="announce-option">
                    <span class="announce-option-copy">
                        <strong>Publish immediately</strong>
                        <span>Visible on the public announcements page</span>
                    </span>
                    <span class="announce-switch">
                        <input
                            type="checkbox"
                            id="is_published"
                            name="is_published"
                            value="1"
                            data-publish-toggle
                            <?= $isPublished ? 'checked' : '' ?>>
                        <span class="announce-switch-ui" aria-hidden="true"></span>
                    </span>
                </label>

                <?php if ($supportsImportant): ?>
                    <label class="announce-option">
                        <span class="announce-option-copy">
                            <strong>Mark as important</strong>
                            <span>Highlight in the relevant posts feed</span>
                        </span>
                        <span class="announce-switch">
                            <input
                                type="checkbox"
                                id="is_important"
                                name="is_important"
                                value="1"
                                <?= $isImportant ? 'checked' : '' ?>>
                            <span class="announce-switch-ui" aria-hidden="true"></span>
                        </span>
                    </label>
                <?php endif; ?>
            </div>
        </section>

        <div class="announce-composer-actions">
            <a href="<?= url('hr/announcements') ?>" class="btn btn-light border">Cancel</a>
            <button type="submit" class="btn btn-primary" data-submit-btn>
                <i class="bi bi-check-lg" aria-hidden="true"></i>
                <span data-submit-label><?= e($submitLabel) ?></span>
            </button>
        </div>
    </div>
</form>

<script type="application/json" id="composerExistingMedia"><?= json_encode([
    'images' => $existingImages,
    'files'  => $existingFiles,
], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE) ?></script>
<script src="<?= asset('js/hr-announcement-form.js') ?>"></script>
