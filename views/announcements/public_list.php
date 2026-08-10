<?php
/**
 * Public announcement feed list (partial / full).
 */
$emptyTitle = 'No announcements have been published yet.';
$emptyText = 'Please check back later for official updates from the Human Resource Office.';
?>
<?php if (empty($announcements)): ?>
    <div class="feed-empty" data-announcement-empty>
        <div class="feed-empty-icon">
            <i class="bi bi-megaphone"></i>
        </div>
        <h2><?= e($emptyTitle) ?></h2>
        <p><?= e($emptyText) ?></p>
    </div>
<?php else: ?>
    <div class="feed-list" data-announcement-list>
        <?php foreach ($announcements as $item): ?>
            <?php
                $id = (int) $item['id'];
                $publishedRaw = $item['published_at'] ?: $item['created_at'];
                $dateLabel = $publishedRaw
                    ? date('M j, Y · g:i A', strtotime((string) $publishedRaw))
                    : '—';
                $author = announcementAuthorFromRow($item);
                $isImportant = !empty($item['is_important']);
                $content = trim((string) ($item['content'] ?? ''));
                $isLong = (function_exists('mb_strlen') ? mb_strlen($content) : strlen($content)) > 320;
                $preview = $content;
                if ($isLong) {
                    $preview = function_exists('mb_substr')
                        ? mb_substr($content, 0, 320) . '…'
                        : substr($content, 0, 320) . '…';
                }
                $media = announcementMediaPayload($item);
                $galleryImages = $media['images'];
                $attachmentItems = $media['attachments'];

                $payload = [
                    'id'             => $id,
                    'title'          => (string) $item['title'],
                    'author'         => $author['name'],
                    'authorRole'     => $author['subtitle'],
                    'authorPhoto'    => $author['photo_url'],
                    'authorInitials' => $author['initials'],
                    'date'           => $dateLabel,
                    'datetime'       => (string) $publishedRaw,
                    'content'        => $content,
                    'important'      => $isImportant,
                    'images'         => $galleryImages,
                    'attachments'    => $attachmentItems,
                    'imageUrl'       => $galleryImages[0]['url'] ?? null,
                    'attachmentUrl'  => $attachmentItems[0]['url'] ?? null,
                    'attachmentName' => $attachmentItems[0]['name'] ?? null,
                ];
                $payloadJson = json_encode(
                    $payload,
                    JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE
                );
            ?>
            <article class="feed-card" data-announcement-card data-announcement-id="<?= $id ?>">
                <script type="application/json" data-announcement-json><?= $payloadJson ?></script>

                <header class="feed-card-header">
                    <?php
                    $forModal = false;
                    require VIEWS_PATH . '/partials/announcement-author.php';
                    ?>
                    <?php if ($isImportant): ?>
                        <span class="feed-badge-important">
                            <i class="bi bi-star-fill" aria-hidden="true"></i>
                            Important
                        </span>
                    <?php endif; ?>
                </header>

                <h2 class="feed-card-title">
                    <button type="button" class="feed-title-btn" data-announcement-open>
                        <?= e($item['title']) ?>
                    </button>
                </h2>

                <div class="feed-card-body<?= $preview === '' ? ' is-empty' : '' ?>">
                    <?php if ($preview !== ''): ?>
                        <?= nl2br(e($preview)) ?>
                    <?php endif; ?>
                </div>

                <?php
                $galleryTitle = (string) $item['title'];
                $galleryClickable = true;
                require VIEWS_PATH . '/partials/announcement-gallery.php';
                ?>

                <?php
                $stopCardOpen = true;
                require VIEWS_PATH . '/partials/announcement-attachments.php';
                ?>

                <footer class="feed-card-footer">
                    <div class="feed-card-actions-left"></div>
                    <button type="button" class="btn feed-read-btn" data-announcement-open>
                        Read more
                        <i class="bi bi-arrow-right" aria-hidden="true"></i>
                    </button>
                </footer>
            </article>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
