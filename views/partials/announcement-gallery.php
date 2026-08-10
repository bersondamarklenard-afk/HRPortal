<?php
/**
 * Image gallery for feed / detail views.
 *
 * @var list<array{url: string}> $galleryImages
 * @var string                   $galleryTitle
 * @var bool                     $galleryClickable optional — wrap as open button
 */
$galleryImages = $galleryImages ?? [];
$galleryTitle = $galleryTitle ?? 'Announcement image';
$galleryClickable = !empty($galleryClickable);
$count = count($galleryImages);
if ($count === 0) {
    return;
}
$countClass = $count === 1 ? 'is-one' : ($count === 2 ? 'is-two' : ($count === 3 ? 'is-three' : 'is-many'));
?>
<div class="feed-gallery <?= e($countClass) ?>" data-feed-gallery>
    <?php foreach ($galleryImages as $index => $img): ?>
        <?php if ($galleryClickable): ?>
            <button
                type="button"
                class="feed-gallery-item"
                data-announcement-open
                aria-label="View <?= e($galleryTitle) ?>">
                <img src="<?= e($img['url']) ?>" alt="<?= e($galleryTitle) ?>" loading="lazy">
            </button>
        <?php else: ?>
            <div class="feed-gallery-item">
                <img src="<?= e($img['url']) ?>" alt="<?= e($galleryTitle) ?>" loading="lazy">
            </div>
        <?php endif; ?>
    <?php endforeach; ?>
</div>
