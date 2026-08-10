<?php
/**
 * Employee Dashboard — summary + recent activity.
 *
 * @var array<string, mixed> $portalEmployee
 * @var string $serviceLabel
 * @var int $pendingCount
 * @var list<array<string, mixed>> $recentRequests
 * @var list<array<string, mixed>> $recentAnnouncements
 * @var string $portalFullName
 */
$emp = $portalEmployee ?? [];
$fullName = $portalFullName ?? Employee::fullName($emp);
$firstName = explode(' ', $fullName)[0] ?: $fullName;
?>
<div class="dashboard employee-dashboard">

    <section class="hero-card">
        <div class="hero-copy">
            <span class="hero-badge">Employee Portal</span>
            <h2>Welcome back, <?= e($firstName) ?></h2>
            <p>Stay updated with announcements and track the status of your HR requests.</p>
        </div>
        <div class="hero-actions">
            <a href="<?= url('employee/requests') ?>" class="btn hero-btn">
                <i class="bi bi-plus-lg"></i>
                <span>Submit Request</span>
            </a>
        </div>
    </section>

    <section class="dashboard-stats row g-3">
        <div class="col-sm-6 col-xl-3">
            <div class="dashboard-stat">
                <div class="stat-body">
                    <small>Pending Requests</small>
                    <h3><?= (int) ($pendingCount ?? 0) ?></h3>
                </div>
                <div class="stat-icon" aria-hidden="true">
                    <i class="bi bi-hourglass-split"></i>
                </div>
            </div>
        </div>
        <div class="col-sm-6 col-xl-3">
            <div class="dashboard-stat">
                <div class="stat-body">
                    <small>Department</small>
                    <h3 class="stat-value-sm"><?= e((string) ($emp['department'] ?? '—')) ?></h3>
                </div>
                <div class="stat-icon" aria-hidden="true">
                    <i class="bi bi-building"></i>
                </div>
            </div>
        </div>
        <div class="col-sm-6 col-xl-3">
            <div class="dashboard-stat">
                <div class="stat-body">
                    <small>Position</small>
                    <h3 class="stat-value-sm"><?= e((string) ($emp['position'] ?? '—')) ?></h3>
                </div>
                <div class="stat-icon" aria-hidden="true">
                    <i class="bi bi-briefcase"></i>
                </div>
            </div>
        </div>
        <div class="col-sm-6 col-xl-3">
            <div class="dashboard-stat">
                <div class="stat-body">
                    <small>Years of Service</small>
                    <h3 class="stat-value-sm"><?= e((string) ($serviceLabel ?? '—')) ?></h3>
                </div>
                <div class="stat-icon" aria-hidden="true">
                    <i class="bi bi-calendar-check"></i>
                </div>
            </div>
        </div>
    </section>

    <section class="dashboard-panels row g-3">
        <div class="col-lg-7">
            <div class="dashboard-panel dashboard-preview-panel emp-dash-announce-panel">
                <div class="panel-header">
                    <h5>Latest Announcements</h5>
                </div>
                <div class="panel-body dashboard-preview-body emp-dash-announce-body">
                    <?php if (empty($recentAnnouncements)): ?>
                        <div class="dashboard-empty-state">
                            <strong>No announcements yet.</strong>
                            <small>Published notices from HR will appear here.</small>
                        </div>
                    <?php else: ?>
                        <div class="emp-dash-announce-list">
                            <?php foreach ($recentAnnouncements as $item): ?>
                                <?php
                                    $published = $item['published_at'] ?: ($item['created_at'] ?? null);
                                    $dateLabel = $published ? date('M j, Y', strtotime((string) $published)) : '';
                                    $title = trim((string) ($item['title'] ?? '')) !== ''
                                        ? (string) $item['title']
                                        : 'Untitled';
                                    $excerpt = textExcerpt((string) ($item['content'] ?? ''), 160);
                                    $isImportant = !empty($item['is_important']);
                                ?>
                                <a
                                    href="<?= url('employee/announcements') ?>"
                                    class="emp-dash-announce-item<?= $isImportant ? ' is-important' : '' ?>">
                                    <div class="emp-dash-announce-top">
                                        <span class="emp-dash-announce-title"><?= e($title) ?></span>
                                        <?php if ($isImportant): ?>
                                            <span class="emp-dash-announce-badge">Important</span>
                                        <?php endif; ?>
                                    </div>
                                    <?php if ($excerpt !== ''): ?>
                                        <p class="emp-dash-announce-excerpt"><?= e($excerpt) ?></p>
                                    <?php endif; ?>
                                    <div class="emp-dash-announce-meta">
                                        <?php if ($dateLabel !== ''): ?>
                                            <time datetime="<?= e(date('Y-m-d', strtotime((string) $published))) ?>">
                                                <?= e($dateLabel) ?>
                                            </time>
                                        <?php endif; ?>
                                        <span class="emp-dash-announce-more">
                                            Read more
                                            <i class="bi bi-chevron-right" aria-hidden="true"></i>
                                        </span>
                                    </div>
                                </a>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
                <div class="panel-footer dashboard-preview-footer">
                    <a href="<?= url('employee/announcements') ?>" class="btn dashboard-view-more">
                        View Announcements
                        <i class="bi bi-arrow-right"></i>
                    </a>
                </div>
            </div>
        </div>

        <div class="col-lg-5">
            <div class="dashboard-panel dashboard-preview-panel emp-dash-requests-panel">
                <div class="panel-header d-flex justify-content-between align-items-center">
                    <h5 class="mb-0">Recent Requests</h5>
                    <?php if ((int) ($pendingCount ?? 0) > 0): ?>
                        <span class="employee-pending-chip"><?= (int) $pendingCount ?> pending</span>
                    <?php endif; ?>
                </div>
                <div class="panel-body dashboard-preview-body">
                    <?php if (empty($recentRequests)): ?>
                        <div class="dashboard-empty-state">
                            <strong>No requests submitted.</strong>
                            <small>Submit a COE, service record, or leave request anytime.</small>
                        </div>
                    <?php else: ?>
                        <?php foreach ($recentRequests as $req): ?>
                            <?php
                                $status = (string) ($req['status'] ?? '');
                                $statusClass = 'request-status--' . $status;
                                $dateLabel = !empty($req['created_at'])
                                    ? date('M j, Y', strtotime((string) $req['created_at']))
                                    : '';
                            ?>
                            <div class="announcement-row dashboard-preview-row">
                                <div class="row-meta">
                                    <strong><?= e(EmployeeRequest::typeLabel((string) ($req['request_type'] ?? ''))) ?></strong>
                                    <small>
                                        <?= e((string) ($req['transaction_number'] ?? '')) ?>
                                        <?php if ($dateLabel !== ''): ?> · <?= e($dateLabel) ?><?php endif; ?>
                                    </small>
                                </div>
                                <span class="request-status <?= e($statusClass) ?>">
                                    <?= e(EmployeeRequest::statusLabel($status)) ?>
                                </span>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
                <div class="panel-footer dashboard-preview-footer">
                    <a href="<?= url('employee/requests') ?>" class="dashboard-view-more-link">
                        View all requests
                    </a>
                </div>
            </div>
        </div>
    </section>
</div>
