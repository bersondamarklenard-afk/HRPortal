<?php
$isEdit = false;
$formAction = url('hr/announcements/store');
$submitLabel = !empty($old['is_published']) ? 'Publish Announcement' : 'Save Announcement';
require __DIR__ . '/_form.php';
