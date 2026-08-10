<?php
/**
 * Announcement author chip (avatar + name + role + date).
 *
 * @var array{name: string, subtitle: string, photo_url: ?string, initials: string} $author
 * @var string $dateLabel
 * @var string $publishedRaw datetime attribute
 * @var bool $forModal when true, emits data-modal-* hooks for JS
 */
$author = $author ?? [
    'name'      => 'Unknown Administrator',
    'subtitle'  => '',
    'photo_url' => null,
    'initials'  => '?',
];
$dateLabel = $dateLabel ?? '—';
$publishedRaw = (string) ($publishedRaw ?? '');
$forModal = !empty($forModal);
$photoUrl = $author['photo_url'] ?? null;
$initials = (string) ($author['initials'] ?? '?');
$name = (string) ($author['name'] ?? 'Unknown Administrator');
$subtitle = trim((string) ($author['subtitle'] ?? ''));
?>
<div class="feed-card-author<?= $forModal ? ' announce-modal-author' : '' ?>">
    <span
        class="feed-avatar<?= $photoUrl ? ' has-photo' : ' has-initials' ?>"
        <?= $forModal ? 'data-modal-avatar' : '' ?>
        aria-hidden="true">
        <?php if ($photoUrl): ?>
            <img
                src="<?= e((string) $photoUrl) ?>"
                alt=""
                <?= $forModal ? 'data-modal-avatar-img' : '' ?>>
            <span class="feed-avatar-initials" <?= $forModal ? 'data-modal-avatar-initials' : '' ?> hidden>
                <?= e($initials) ?>
            </span>
        <?php else: ?>
            <img
                src=""
                alt=""
                hidden
                <?= $forModal ? 'data-modal-avatar-img' : '' ?>>
            <span class="feed-avatar-initials" <?= $forModal ? 'data-modal-avatar-initials' : '' ?>>
                <?= e($initials) ?>
            </span>
        <?php endif; ?>
    </span>
    <div class="feed-author-meta">
        <strong class="feed-author-name" <?= $forModal ? 'data-modal-author' : '' ?>>
            <?= e($name) ?>
        </strong>
        <span
            class="feed-author-role"
            <?= $forModal ? 'data-modal-role' : '' ?>
            <?= $subtitle === '' ? 'hidden' : '' ?>>
            <?= e($subtitle) ?>
        </span>
        <time
            class="feed-author-date"
            <?= $forModal ? 'data-modal-date' : '' ?>
            <?php if ($publishedRaw !== ''): ?>datetime="<?= e($publishedRaw) ?>"<?php endif; ?>>
            <?= e($dateLabel) ?>
        </time>
    </div>
</div>
