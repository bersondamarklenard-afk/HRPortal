<!DOCTYPE html>
<html lang="en"<?= !empty($publicHtmlClass) ? ' class="' . e((string) $publicHtmlClass) . '"' : '' ?>>
<head>
    <?php require VIEWS_PATH . '/partials/head-meta.php'; ?>
    <title><?= e($pageTitle ?? 'HR Portal') ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="<?= asset('css/dashboard.css') ?>" rel="stylesheet">
    <link href="<?= asset('css/public.css') ?>" rel="stylesheet">
</head>
<body class="public-body<?= !empty($publicBodyClass) ? ' ' . e((string) $publicBodyClass) : '' ?>">

<?php require VIEWS_PATH . '/partials/public-header.php'; ?>

<main class="public-main<?= !empty($publicMainClass) ? ' ' . e((string) $publicMainClass) : '' ?>">
    <?php foreach (getFlashMessages() as $type => $messages): ?>
        <?php foreach ($messages as $message): ?>
            <div class="alert alert-<?= e($type === 'error' ? 'danger' : $type) ?> alert-dismissible fade show" role="alert">
                <?= e($message) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endforeach; ?>
    <?php endforeach; ?>

    <?= $content ?? '' ?>
</main>

<?php require VIEWS_PATH . '/partials/public-footer.php'; ?>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?= asset('js/announcement-attachment-preview.js') ?>"></script>
<?php if (empty($skipPublicAnnouncementsJs)): ?>
<script src="<?= asset('js/public-announcements.js') ?>"></script>
<?php endif; ?>
<script src="<?= asset('js/public-header.js') ?>"></script>
</body>
</html>
