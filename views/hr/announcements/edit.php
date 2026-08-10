<?php
$isEdit = true;
$formAction = url('hr/announcements/update/' . (int) ($old['id'] ?? 0));
$submitLabel = 'Save Changes';
require __DIR__ . '/_form.php';
