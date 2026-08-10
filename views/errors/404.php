<?php
/** @var string $message */
?>
<div class="text-center py-5">
    <h1 class="display-1 text-muted">404</h1>
    <p class="lead"><?= e($message ?? 'The page you requested could not be found.') ?></p>
    <a href="<?= url() ?>" class="btn btn-primary">Back to Home</a>
</div>
