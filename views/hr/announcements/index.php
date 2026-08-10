<div class="page-header">
    <div>
        <h2>Announcements</h2>
        <p>Create, publish, and manage official portal announcements.</p>
    </div>
    <a href="<?= url('hr/announcements/create') ?>" class="btn btn-primary add-btn">
        <i class="bi bi-plus-lg me-2"></i>
        New Announcement
    </a>
</div>

<div
    class="feed-shell admin-feed-shell"
    data-hr-announcements-root
    data-partial-url="<?= e(url('hr/announcements')) ?>">

    <div class="announcement-toolbar admin-announcement-toolbar">
        <form
            class="announcement-filter-form"
            method="GET"
            action="<?= url('hr/announcements') ?>"
            data-announcement-filter-form>
            <label class="announcement-filter-label" for="hrAnnouncementFilter">
                Sort By
            </label>
            <div class="announcement-filter-control">
                <i class="bi bi-funnel" aria-hidden="true"></i>
                <select
                    id="hrAnnouncementFilter"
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
        <?php require VIEWS_PATH . '/hr/announcements/list.php'; ?>
    </div>

    <!-- Full announcement modal -->
    <div class="announce-modal" id="hrAnnounceModal" hidden aria-hidden="true">
        <div class="announce-modal-backdrop" data-modal-close tabindex="-1"></div>
        <div
            class="announce-modal-dialog"
            role="dialog"
            aria-modal="true"
            aria-labelledby="hrAnnounceModalTitle"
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
                        <span class="feed-badge-status feed-badge-status--published" data-modal-published hidden>
                            Published
                        </span>
                        <span class="feed-badge-status feed-badge-status--draft" data-modal-draft hidden>
                            Draft
                        </span>
                    </div>
                </header>

                <h2 class="announce-modal-title" id="hrAnnounceModalTitle" data-modal-title></h2>
                <div class="announce-modal-content" data-modal-content></div>

                <div class="announce-modal-gallery" data-modal-gallery hidden></div>

                <div class="announce-modal-attachments" data-modal-attachments hidden></div>
            </div>
        </div>
    </div>

    <!-- Delete confirmation modal -->
    <div
        class="confirm-modal"
        id="hrDeleteConfirmModal"
        hidden
        aria-hidden="true"
        data-delete-confirm-modal>
        <div class="confirm-modal-backdrop" data-delete-confirm-close tabindex="-1"></div>
        <div
            class="confirm-modal-dialog"
            role="alertdialog"
            aria-modal="true"
            aria-labelledby="hrDeleteConfirmTitle"
            aria-describedby="hrDeleteConfirmMessage"
            tabindex="-1">
            <div class="confirm-modal-icon" aria-hidden="true">
                <i class="bi bi-exclamation-triangle"></i>
            </div>
            <h2 class="confirm-modal-title" id="hrDeleteConfirmTitle">Delete Announcement?</h2>
            <p class="confirm-modal-message" id="hrDeleteConfirmMessage">
                This announcement will be permanently deleted. This action cannot be undone.
            </p>
            <p class="confirm-modal-subject" data-delete-confirm-title hidden></p>
            <div class="confirm-modal-actions">
                <button
                    type="button"
                    class="btn confirm-btn-cancel"
                    data-delete-confirm-close>
                    Cancel
                </button>
                <button
                    type="button"
                    class="btn confirm-btn-danger"
                    data-delete-confirm-submit>
                    <span class="confirm-btn-label" data-delete-confirm-label>
                        <i class="bi bi-trash" aria-hidden="true"></i>
                        Delete
                    </span>
                    <span class="confirm-btn-loading" data-delete-confirm-loading hidden>
                        <span class="confirm-spinner" aria-hidden="true"></span>
                        Deleting…
                    </span>
                </button>
            </div>
        </div>
    </div>
</div>

<?php require VIEWS_PATH . '/partials/announcement-attachment-preview-modal.php'; ?>

<script src="<?= asset('js/announcement-attachment-preview.js') ?>"></script>
<script src="<?= asset('js/hr-announcements.js') ?>"></script>
