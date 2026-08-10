<!DOCTYPE html>
<html lang="en">

<head>
<?php
$metaDescription = $metaDescription ?? 'Employee Portal — view your profile, announcements, and HR requests.';
$robots = $robots ?? 'noindex, nofollow';
require VIEWS_PATH . '/partials/head-meta.php';
?>
<title><?= e($pageTitle ?? 'Employee Portal') ?></title>

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
<link href="<?= asset('css/dashboard.css') ?>" rel="stylesheet">
<link href="<?= asset('css/employee-portal.css') ?>" rel="stylesheet">
</head>

<body class="employee-portal-body">

<div id="sidebarOverlay"></div>

<?php require VIEWS_PATH . '/partials/employee-sidebar.php'; ?>

<div class="main-wrapper">

<?php require VIEWS_PATH . '/partials/employee-topbar.php'; ?>

<main class="container-fluid">

<?php foreach (getFlashMessages() as $type => $messages): ?>
    <?php foreach ($messages as $message): ?>
        <div class="alert alert-<?= e($type === 'error' ? 'danger' : $type) ?> alert-dismissible fade show" role="alert">
            <?= e($message) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php endforeach; ?>
<?php endforeach; ?>

<?= $content ?>

</main>

</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?= asset('js/dashboard.js') ?>"></script>
<script src="<?= asset('js/realtime.js') ?>"></script>
<script src="<?= asset('js/notifications.js') ?>"></script>

</body>
</html>
