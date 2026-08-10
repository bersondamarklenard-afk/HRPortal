<div class="public-announcements">

    <div class="announcement-detail-nav">
        <a href="<?= url('') ?>" class="btn public-btn-secondary">
            <i class="bi bi-arrow-left"></i>
            Back to announcements
        </a>
    </div>

    <?php
        $published = $announcement['published_at'] ?: $announcement['created_at'];
        $publishedRaw = (string) ($published ?? '');
        $dateLabel = $published ? date('F j, Y \a\t g:i A', strtotime((string) $published)) : '—';
        $author = announcementAuthorFromRow($announcement);
        $media = announcementMediaPayload($announcement);
        $galleryImages = $media['images'];
        $attachmentItems = $media['attachments'];
    ?>

    <article class="announcement-detail-card">
        <header class="announcement-detail-author-header">
            <?php
            $forModal = false;
            require VIEWS_PATH . '/partials/announcement-author.php';
            ?>
        </header>

        <h1 class="announcement-detail-title"><?= e($announcement['title']) ?></h1>

        <div class="announcement-detail-content">
            <?= nl2br(e($announcement['content'])) ?>
        </div>

        <?php
        $galleryTitle = (string) $announcement['title'];
        $galleryClickable = false;
        require VIEWS_PATH . '/partials/announcement-gallery.php';
        ?>

        <?php
        $stopCardOpen = false;
        require VIEWS_PATH . '/partials/announcement-attachments.php';
        ?>
    </article>

    <?php require VIEWS_PATH . '/partials/announcement-attachment-preview-modal.php'; ?>
</div>
