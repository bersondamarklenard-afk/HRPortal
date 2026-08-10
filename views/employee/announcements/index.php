<div class="page-header">
    <div>
        <h2>Announcements</h2>
        <p>Stay informed with official notices and updates from the Human Resource Office.</p>
    </div>
</div>

<div
    class="feed-shell admin-feed-shell"
    data-emp-announcements-root
    data-partial-url="<?= e(url('employee/announcements')) ?>">

    <div class="announcement-toolbar admin-announcement-toolbar">
        <form
            class="announcement-filter-form"
            method="GET"
            action="<?= url('employee/announcements') ?>"
            data-announcement-filter-form>
            <label class="announcement-filter-label" for="empAnnouncementFilter">
                Sort By
            </label>
            <div class="announcement-filter-control">
                <i class="bi bi-funnel" aria-hidden="true"></i>
                <select
                    id="empAnnouncementFilter"
                    name="filter"
                    class="form-select announcement-filter-select"
                    data-announcement-filter
                    aria-label="Sort announcements">
                    <option value="relevant" <?= ($filter ?? 'relevant') === 'relevant' ? 'selected' : '' ?>>
                        Relevant Posts
                    </option>
                    <option value="recent" <?= ($filter ?? '') === 'recent' ? 'selected' : '' ?>>
                        Recent Posts
                    </option>
                    <option value="all" <?= ($filter ?? '') === 'all' ? 'selected' : '' ?>>
                        All Posts
                    </option>
                </select>
            </div>
            <noscript>
                <button type="submit" class="btn btn-outline-secondary btn-sm">Apply</button>
            </noscript>
        </form>
    </div>

    <div class="announcement-results admin-announcement-results" data-announcement-results>
        <?php require VIEWS_PATH . '/employee/announcements/list.php'; ?>
    </div>

    <!-- Full announcement modal (view only) -->
    <div class="announce-modal" id="empAnnounceModal" hidden aria-hidden="true">
        <div class="announce-modal-backdrop" data-modal-close tabindex="-1"></div>
        <div
            class="announce-modal-dialog"
            role="dialog"
            aria-modal="true"
            aria-labelledby="empAnnounceModalTitle"
            tabindex="-1">
            <button
                type="button"
                class="announce-modal-close"
                data-modal-close
                aria-label="Close announcement">
                <i class="bi bi-x-lg" aria-hidden="true"></i>
            </button>

            <div class="announce-modal-scroll" data-modal-body>
                <header class="announce-modal-header">
                    <div class="announce-modal-author feed-card-author">
                        <span class="feed-avatar has-initials" data-modal-avatar aria-hidden="true">
                            <img src="" alt="" data-modal-avatar-img hidden>
                            <span class="feed-avatar-initials" data-modal-avatar-initials>?</span>
                        </span>
                        <div class="feed-author-meta">
                            <strong class="feed-author-name" data-modal-author>Unknown Administrator</strong>
                            <span class="feed-author-role" data-modal-role hidden></span>
                            <time class="feed-author-date" data-modal-date>—</time>
                        </div>
                    </div>
                    <div class="feed-card-badges">
                        <span class="feed-badge-important" data-modal-important hidden>
                            <i class="bi bi-star-fill" aria-hidden="true"></i>
                            Important
                        </span>
                    </div>
                </header>

                <h2 class="announce-modal-title" id="empAnnounceModalTitle" data-modal-title></h2>
                <div class="announce-modal-content" data-modal-content></div>
                <div class="announce-modal-gallery" data-modal-gallery hidden></div>
                <div class="announce-modal-attachments" data-modal-attachments hidden></div>
            </div>
        </div>
    </div>
</div>

<?php require VIEWS_PATH . '/partials/announcement-attachment-preview-modal.php'; ?>

<script src="<?= asset('js/announcement-attachment-preview.js') ?>"></script>
<script src="<?= asset('js/employee-announcements.js') ?>"></script>
