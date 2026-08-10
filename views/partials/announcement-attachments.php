<?php

/**

 * Document attachments list with View + Download actions.

 *

 * @var list<array{

 *   url: string,

 *   preview_url?: string,

 *   name: string,

 *   sizeLabel?: ?string,

 *   typeLabel?: string,

 *   previewable?: bool,

 *   preview_kind?: ?string

 * }> $attachmentItems

 * @var bool $stopCardOpen — add data-stop-card-open on controls

 */

$attachmentItems = $attachmentItems ?? [];

$stopCardOpen = !empty($stopCardOpen);

if ($attachmentItems === []) {

    return;

}

?>

<div class="feed-attachments" data-feed-attachments>

    <div class="feed-attachments-label">

        <i class="bi bi-paperclip" aria-hidden="true"></i>

        Attachments

    </div>

    <ul class="feed-attachments-list">

        <?php foreach ($attachmentItems as $file): ?>

            <?php

            $name = (string) ($file['name'] ?? 'Attachment');

            $downloadUrl = (string) ($file['url'] ?? '#');

            $previewUrl = (string) ($file['preview_url'] ?? $downloadUrl);

            $typeLabel = (string) ($file['typeLabel'] ?? '');

            $sizeLabel = !empty($file['sizeLabel']) ? (string) $file['sizeLabel'] : '';

            $previewable = !empty($file['previewable']);

            $previewKind = (string) ($file['preview_kind'] ?? '');

            $metaParts = array_filter([$typeLabel, $sizeLabel], static fn ($v) => $v !== '');

            $stopAttr = $stopCardOpen ? ' data-stop-card-open' : '';

            ?>

            <li class="feed-attachment-item">

                <span class="feed-attachment-icon" aria-hidden="true">

                    <i class="bi bi-file-earmark-text"></i>

                </span>

                <div class="feed-attachment-meta">

                    <span class="feed-attachment-name"><?= e($name) ?></span>

                    <?php if ($metaParts !== []): ?>

                        <span class="feed-attachment-sub"><?= e(implode(' · ', $metaParts)) ?></span>

                    <?php endif; ?>

                </div>

                <div class="feed-attachment-actions">

                    <button

                        type="button"

                        class="btn feed-attachment-view"

                        data-attachment-preview

                        data-download-url="<?= e($downloadUrl) ?>"

                        data-preview-url="<?= e($previewUrl) ?>"

                        data-previewable="<?= $previewable ? '1' : '0' ?>"

                        data-preview-kind="<?= e($previewKind) ?>"

                        data-name="<?= e($name) ?>"

                        data-type="<?= e($typeLabel) ?>"

                        data-size="<?= e($sizeLabel) ?>"

                        <?= $stopAttr ?>>

                        <i class="bi bi-eye" aria-hidden="true"></i>

                        View

                    </button>

                    <a

                        class="btn feed-attachment-download"

                        href="<?= e($downloadUrl) ?>"

                        <?= $stopAttr ?>>

                        <i class="bi bi-download" aria-hidden="true"></i>

                        Download

                    </a>

                </div>

            </li>

        <?php endforeach; ?>

    </ul>

</div>

