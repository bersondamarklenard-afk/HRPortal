<?php
/**
 * HR announcement feed list (partial / full).
 */
$filter = $filter ?? 'relevant';
$hasAny = !empty($announcements);
?>
<?php if (!$hasAny): ?>
    <div class="feed-empty admin-feed-empty" data-announcement-empty>
        <div class="feed-empty-icon" aria-hidden="true">
            <i class="bi bi-megaphone"></i>
        </div>
        <?php if ($filter === 'relevant'): ?>
            <h3>No relevant announcements right now</h3>
            <p>Try Recent or All Posts, or use New Announcement above to share an update.</p>
        <?php elseif ($filter === 'recent'): ?>
            <h3>No announcements yet</h3>
            <p>Published announcements will appear here once you create and share them.</p>
        <?php else: ?>
            <h3>No announcements yet</h3>
            <p>Create your first announcement using the button above to share updates with employees.</p>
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
                $isPublished = !empty($item['is_published']);
                $content = trim((string) ($item['content'] ?? ''));
                $len = function_exists('mb_strlen') ? mb_strlen($content) : strlen($content);
                $preview = $content;
                if ($len > 320) {
                    $preview = (function_exists('mb_substr') ? mb_substr($content, 0, 320) : substr($content, 0, 320)) . '…';
                }
                $editUrl = url('hr/announcements/edit/' . $id);
                $deleteUrl = url('hr/announcements/delete/' . $id);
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
                    'published'      => $isPublished,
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
                class="feed-card feed-card--clickable<?= $isPublished ? '' : ' feed-card--draft' ?>"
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
                            <?php if ($isPublished): ?>
                                <span class="feed-badge-status feed-badge-status--published">Published</span>
                            <?php else: ?>
                                <span class="feed-badge-status feed-badge-status--draft">Draft</span>
                            <?php endif; ?>
                        </div>

                        <div class="feed-card-menu" data-card-menu>
                            <button
                                type="button"
                                class="feed-menu-toggle"
                                data-menu-toggle
                                aria-haspopup="true"
                                aria-expanded="false"
                                aria-label="Announcement actions">
                                <i class="bi bi-three-dots-vertical" aria-hidden="true"></i>
                            </button>
                            <div class="feed-menu-dropdown" data-menu-dropdown hidden role="menu">
                                <a
                                    href="<?= e($editUrl) ?>"
                                    class="feed-menu-item feed-menu-item--edit"
                                    role="menuitem"
                                    data-menu-item>
                                    <i class="bi bi-pencil" aria-hidden="true"></i>
                                    Edit
                                </a>
                                <a
                                    href="<?= e($deleteUrl) ?>"
                                    class="feed-menu-item feed-menu-item--delete"
                                    role="menuitem"
                                    data-menu-item
                                    data-delete-announcement
                                    data-delete-url="<?= e($deleteUrl) ?>"
                                    data-delete-title="<?= e($item['title']) ?>">
                                    <i class="bi bi-trash" aria-hidden="true"></i>
                                    Delete
                                </a>
                            </div>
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
