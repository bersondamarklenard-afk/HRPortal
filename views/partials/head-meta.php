<?php
/**
 * Shared document head metadata for all layouts.
 * Paths use asset()/APP_URL so icons work under /hrweb and at domain root.
 *
 * Optional view vars:
 * - $metaDescription (string): page-specific description
 * - $robots (string): e.g. "noindex, nofollow" for private areas
 */
$defaultDescription = 'HR Portal is a secure human resource management system for employee records, workplace announcements, and HR operations.';
$metaDescription = trim((string) ($metaDescription ?? $defaultDescription));
if ($metaDescription === '') {
    $metaDescription = $defaultDescription;
}
$robots = trim((string) ($robots ?? ''));

$faviconIco = asset('img/favicon.ico');
$faviconSvg = asset('img/favicon.svg');
$favicon16  = asset('img/favicon-16.png');
$favicon32  = asset('img/favicon-32.png');
$favicon48  = asset('img/favicon-48.png');
$appleTouch = asset('img/apple-touch-icon.png');
?>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="description" content="<?= e($metaDescription) ?>">
<?php if ($robots !== ''): ?>
<meta name="robots" content="<?= e($robots) ?>">
<?php endif; ?>
<meta name="theme-color" content="#003B6D">
<link rel="icon" href="<?= e($faviconIco) ?>" sizes="any">
<link rel="icon" href="<?= e($faviconSvg) ?>" type="image/svg+xml">
<link rel="icon" href="<?= e($favicon16) ?>" type="image/png" sizes="16x16">
<link rel="icon" href="<?= e($favicon32) ?>" type="image/png" sizes="32x32">
<link rel="icon" href="<?= e($favicon48) ?>" type="image/png" sizes="48x48">
<link rel="apple-touch-icon" href="<?= e($appleTouch) ?>" sizes="180x180">
