<?php
/**
 * Employee announcement feed list — admin-style cards, view-only (no edit/delete).
 */
$filter = $filter ?? 'relevant';
$hasAny = !empty($announcements);
?>
<?php if (!$hasAny): ?>
    <div class="feed-empty admin-feed-empty" data-announcement-empty>
        <div class="feed-empty-icon">
            <i class="bi bi-megaphone"></i>
        </div>
        <?php if ($filter === 'relevant'): ?>
            <h3>No relevant announcements right now.</h3>
            <p>Try Recent or All Posts to browse more updates from HR.</p>
        <?php else: ?>
            <h3>No announcements have been published yet.</h3>
            <p>Please check back later for official updates from the Human Resource Office.</p>
        <?php endif; ?>
    </div>
<?php else: ?>
    <div class="feed-list admin-feed-list" data-announcement-list>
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
                $len = function_exists('mb_strlen') ? mb_strlen($content) : strlen($content);
                $preview = $content;
                if ($len > 320) {
                    $preview = (function_exists('mb_substr') ? mb_substr($content, 0, 320) : substr($content, 0, 320)) . '…';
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
            <article
                class="feed-card feed-card--clickable"
                data-announcement-card
                data-announcement-id="<?= $id ?>"
                tabindex="0"
                role="button"
                aria-label="View announcement: <?= e($item['title']) ?>">
                <script type="application/json" data-announcement-json><?= $payloadJson ?></script>

                <header class="feed-card-header">
                    <?php
                    $forModal = false;
                    require VIEWS_PATH . '/partials/announcement-author.php';
                    ?>

                    <div class="feed-card-header-right">
                        <div class="feed-card-badges">
                            <?php if ($isImportant): ?>
                                <span class="feed-badge-important">
                                    <i class="bi bi-star-fill" aria-hidden="true"></i>
                                    Important
                                </span>
                            <?php endif; ?>
                        </div>
                    </div>
                </header>

                <h2 class="feed-card-title"><?= e($item['title']) ?></h2>

                <div class="feed-card-body<?= $preview === '' ? ' is-empty' : '' ?>">
                    <?php if ($preview !== ''): ?>
                        <?= nl2br(e($preview)) ?>
                    <?php endif; ?>
                </div>

                <?php
                $galleryTitle = (string) $item['title'];
                $galleryClickable = false;
                require VIEWS_PATH . '/partials/announcement-gallery.php';
                ?>

                <?php
                $stopCardOpen = true;
                require VIEWS_PATH . '/partials/announcement-attachments.php';
                ?>
            </article>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
