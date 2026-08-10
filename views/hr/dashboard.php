<div class="dashboard">

    <!-- HERO -->
    <section class="hero-card">
        <div class="hero-copy">
            <span class="hero-badge">HR Management System</span>
            <h2>Welcome back, Administrator</h2>
            <p>A quick overview of employees, announcements, and requests.</p>
        </div>
        <div class="hero-actions">
            <a href="<?= url('hr/announcements/create') ?>" class="btn hero-btn">
                <i class="bi bi-plus-lg"></i>
                <span>New Announcement</span>
            </a>
        </div>
    </section>

    <!-- STATISTICS PREVIEW -->
    <section class="dashboard-stats row g-3">
        <div class="col-sm-6 col-xl-3">
            <div class="dashboard-stat">
                <div class="stat-body">
                    <small>Total Employees</small>
                    <h3><?= (int) ($totalEmployees ?? 0) ?></h3>
                </div>
                <div class="stat-icon" aria-hidden="true">
                    <i class="bi bi-people"></i>
                </div>
            </div>
        </div>

        <div class="col-sm-6 col-xl-3">
            <div class="dashboard-stat">
                <div class="stat-body">
                    <small>Departments</small>
                    <h3><?= (int) ($totalDepartments ?? 0) ?></h3>
                </div>
                <div class="stat-icon" aria-hidden="true">
                    <i class="bi bi-building"></i>
                </div>
            </div>
        </div>

        <div class="col-sm-6 col-xl-3">
            <div class="dashboard-stat">
                <div class="stat-body">
                    <small>Pending Requests</small>
                    <h3><?= (int) ($pendingRequests ?? 0) ?></h3>
                </div>
                <div class="stat-icon" aria-hidden="true">
                    <i class="bi bi-file-earmark-text"></i>
                </div>
            </div>
        </div>

        <div class="col-sm-6 col-xl-3">
            <div class="dashboard-stat">
                <div class="stat-body">
                    <small>Announcements</small>
                    <h3><?= (int) ($totalAnnouncements ?? 0) ?></h3>
                </div>
                <div class="stat-icon" aria-hidden="true">
                    <i class="bi bi-megaphone"></i>
                </div>
            </div>
        </div>
    </section>

    <!-- ACTIVITY PREVIEWS -->
    <section class="dashboard-panels row g-3">
        <div class="col-lg-7">
            <div class="dashboard-panel dashboard-preview-panel dash-announce-panel">
                <div class="panel-header">
                    <h5>Recent Announcements</h5>
                </div>

                <div class="panel-body dashboard-preview-body dash-announce-body">
                    <?php if (empty($recentAnnouncements)): ?>
                        <div class="dashboard-empty-state">
                            <strong>No recent announcements available.</strong>
                            <small>Create announcements from Announcement Management.</small>
                        </div>
                    <?php else: ?>
                        <div class="dash-announce-list">
                            <?php foreach ($recentAnnouncements as $item): ?>
                                <?php
                                    $published = $item['published_at'] ?: ($item['created_at'] ?? null);
                                    $dateLabel = $published ? date('M j, Y', strtotime((string) $published)) : '';
                                    $title = trim((string) ($item['title'] ?? '')) !== ''
                                        ? (string) $item['title']
                                        : 'Untitled';
                                    $excerpt = textExcerpt((string) ($item['content'] ?? ''), 160);
                                    $isImportant = !empty($item['is_important']);
                                    $isDraft = empty($item['is_published']);
                                ?>
                                <a
                                    href="<?= url('hr/announcements') ?>"
                                    class="dash-announce-item<?= $isImportant ? ' is-important' : '' ?>">
                                    <div class="dash-announce-top">
                                        <span class="dash-announce-title"><?= e($title) ?></span>
                                        <?php if ($isImportant): ?>
                                            <span class="dash-announce-badge">Important</span>
                                        <?php elseif ($isDraft): ?>
                                            <span class="dash-announce-badge dash-announce-badge--muted">Draft</span>
                                        <?php endif; ?>
                                    </div>
                                    <?php if ($excerpt !== ''): ?>
                                        <p class="dash-announce-excerpt"><?= e($excerpt) ?></p>
                                    <?php endif; ?>
                                    <div class="dash-announce-meta">
                                        <?php if ($dateLabel !== ''): ?>
                                            <time datetime="<?= e(date('Y-m-d', strtotime((string) $published))) ?>">
                                                <?= e($dateLabel) ?>
                                            </time>
                                        <?php else: ?>
                                            <span></span>
                                        <?php endif; ?>
                                        <span class="dash-announce-more">
                                            Manage
                                            <i class="bi bi-chevron-right" aria-hidden="true"></i>
                                        </span>
                                    </div>
                                </a>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>

                <?php if (!empty($hasMoreAnnouncements)): ?>
                    <div class="panel-footer dashboard-preview-footer">
                        <a href="<?= url('hr/announcements') ?>" class="btn dashboard-view-more">
                            View More
                            <i class="bi bi-arrow-right"></i>
                        </a>
                    </div>
                <?php elseif (!empty($recentAnnouncements)): ?>
                    <div class="panel-footer dashboard-preview-footer">
                        <a href="<?= url('hr/announcements') ?>" class="dashboard-view-more-link">
                            Manage announcements
                        </a>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <div class="col-lg-5">
            <div class="dashboard-panel dashboard-preview-panel dash-side-panel">
                <div class="panel-header">
                    <h5>Recently Added Employees</h5>
                </div>

                <div class="panel-body dashboard-preview-body">
                    <?php if (empty($recentEmployees)): ?>
                        <div class="dashboard-empty-state">
                            <strong>No recently added employees found.</strong>
                            <small>Add employees from Employee Management.</small>
                        </div>
                    <?php else: ?>
                        <?php foreach ($recentEmployees as $emp): ?>
                            <?php
                                $initial = strtoupper(substr((string) ($emp['first_name'] ?? ''), 0, 1));
                                $fullName = trim(($emp['first_name'] ?? '') . ' ' . ($emp['last_name'] ?? ''));
                                $department = $emp['department'] ?? 'No department';
                                $addedAt = !empty($emp['created_at'])
                                    ? date('M j, Y', strtotime((string) $emp['created_at']))
                                    : '';
                            ?>
                            <div class="employee-row dashboard-preview-row">
                                <div class="avatar"><?= e($initial !== '' ? $initial : '?') ?></div>
                                <div class="row-meta">
                                    <strong><?= e($fullName !== '' ? $fullName : 'Unnamed employee') ?></strong>
                                    <small>
                                        <?= e($department) ?>
                                        <?php if ($addedAt !== ''): ?>
                                            · Added <?= e($addedAt) ?>
                                        <?php endif; ?>
                                    </small>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>

                <?php if (!empty($hasMoreEmployees)): ?>
                    <div class="panel-footer dashboard-preview-footer">
                        <a href="<?= url('hr/employees') ?>" class="btn dashboard-view-more">
                            View More
                            <i class="bi bi-arrow-right"></i>
                        </a>
                    </div>
                <?php elseif (!empty($recentEmployees)): ?>
                    <div class="panel-footer dashboard-preview-footer">
                        <a href="<?= url('hr/employees') ?>" class="dashboard-view-more-link">
                            Manage employees
                        </a>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </section>

</div>
