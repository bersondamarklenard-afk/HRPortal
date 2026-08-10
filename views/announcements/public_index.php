<div
    class="public-announcements"
    data-announcements-root
    data-partial-url="<?= e(url('announcements')) ?>">

    <div class="feed-shell">
        <section class="public-hero">
            <div>
                <span class="public-eyebrow">Human Resource Portal</span>
                <h1>Announcements</h1>
                <p>Stay informed with the latest notices, updates, and official memoranda from the HR Office.</p>
            </div>
        </section>

        <div class="announcement-toolbar">
            <form
                class="announcement-filter-form"
                method="GET"
                action="<?= url('announcements') ?>"
                data-announcement-filter-form>
                <label class="announcement-filter-label" for="announcementFilter">
                    Sort By
                </label>
                <div class="announcement-filter-control">
                    <i class="bi bi-funnel" aria-hidden="true"></i>
                    <select
                        id="announcementFilter"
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
                    <button type="submit" class="btn public-btn-secondary">Apply</button>
                </noscript>
            </form>
        </div>

        <div class="announcement-results" data-announcement-results>
            <?php require VIEWS_PATH . '/announcements/public_list.php'; ?>
        </div>
    </div>

    <!-- Full announcement modal (no page navigation) -->
    <div
        class="announce-modal"
        id="announceModal"
        hidden
        aria-hidden="true">
        <div class="announce-modal-backdrop" data-modal-close tabindex="-1"></div>
        <div
            class="announce-modal-dialog"
            role="dialog"
            aria-modal="true"
            aria-labelledby="announceModalTitle"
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
                    <span class="feed-badge-important" data-modal-important hidden>
                        <i class="bi bi-star-fill" aria-hidden="true"></i>
                        Important
                    </span>
                </header>

                <h2 class="announce-modal-title" id="announceModalTitle" data-modal-title></h2>

                <div class="announce-modal-content" data-modal-content></div>

                <div class="announce-modal-gallery" data-modal-gallery hidden></div>

                <div class="announce-modal-attachments" data-modal-attachments hidden></div>
            </div>
        </div>
    </div>

    <?php require VIEWS_PATH . '/partials/announcement-attachment-preview-modal.php'; ?>
</div>
