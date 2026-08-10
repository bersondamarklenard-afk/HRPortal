<?php

/**
 * Workspace switch control for dual-role (Administrator + Employee profile) users.
 * Expected: rendered just under the sidebar profile identity block.
 */
if (!function_exists('canSwitchWorkspace') || !canSwitchWorkspace()) {
    return;
}

$workspace = authWorkspace();
$isAdminWs = $workspace === WORKSPACE_ADMIN;
$currentLabel = $isAdminWs ? 'Administrator' : 'Employee';
$currentClass = $isAdminWs ? 'is-admin' : 'is-employee';
$switchLabel = $isAdminWs ? 'Switch to Employee' : 'Switch to Administrator';
$switchHref = $isAdminWs ? url('workspace/employee') : url('workspace/admin');
$switchIcon = $isAdminWs ? 'bi-person-badge' : 'bi-briefcase';
?>
<div class="sidebar-workspace" data-workspace-switch>
    <span class="sidebar-workspace-label">Current Workspace</span>
    <div class="sidebar-workspace-current <?= e($currentClass) ?>">
        <span class="sidebar-workspace-dot" aria-hidden="true"></span>
        <span class="sidebar-workspace-name"><?= e($currentLabel) ?></span>
    </div>
    <form
        method="POST"
        action="<?= e($switchHref) ?>"
        class="sidebar-workspace-form">
        <input type="hidden" name="_token" value="<?= e(csrfToken()) ?>">
        <button type="submit" class="sidebar-workspace-switch-btn">
            <i class="bi <?= e($switchIcon) ?>" aria-hidden="true"></i>
            <span><?= e($switchLabel) ?></span>
        </button>
    </form>
</div>
