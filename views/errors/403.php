<?php
/** @var string $message */
?>
<div class="text-center py-5">
    <h1 class="display-1 text-muted">403</h1>
    <p class="lead"><?= e($message ?? 'Access denied.') ?></p>
    <a href="<?= url() ?>" class="btn btn-primary">Back to Home</a>
</div>
