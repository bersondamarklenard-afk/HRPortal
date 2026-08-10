(function () {
    'use strict';

    var root = document.querySelector('[data-hr-announcements-root]');
    if (!root) {
        return;
    }

    var select = root.querySelector('[data-announcement-filter]');
    var results = root.querySelector('[data-announcement-results]');
    var form = root.querySelector('[data-announcement-filter-form]');
    var partialUrl = root.getAttribute('data-partial-url') || '';

    /* ---------- Filter (AJAX) ---------- */
    if (select && results && partialUrl) {
        function setLoading(isLoading) {
            results.classList.toggle('is-loading', isLoading);
            select.disabled = isLoading;
        }

        function updateUrl(filter) {
            try {
                var url = new URL(window.location.href);
                url.searchParams.set('filter', filter);
                window.history.replaceState({}, '', url.toString());
            } catch (e) {
                // Ignore history errors on older browsers
            }
        }

        function fetchFiltered(filter) {
            setLoading(true);
            closeAllMenus();

            var url = partialUrl +
                (partialUrl.indexOf('?') === -1 ? '?' : '&') +
                'filter=' + encodeURIComponent(filter) +
                '&partial=1';

            fetch(url, {
                method: 'GET',
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'text/html'
                },
                credentials: 'same-origin'
            })
                .then(function (response) {
                    if (!response.ok) {
                        throw new Error('Filter request failed');
                    }
                    return response.text();
                })
                .then(function (html) {
                    results.innerHTML = html;
                    updateUrl(filter);
                    closeAllMenus();
                })
                .catch(function () {
                    if (form) {
                        form.submit();
                    }
                })
                .finally(function () {
                    setLoading(false);
                });
        }

        select.addEventListener('change', function () {
            fetchFiltered(select.value || 'relevant');
        });
    }

    /* ---------- Card overflow menu ---------- */
    var openMenu = null;

    function closeAllMenus() {
        root.querySelectorAll('[data-card-menu].is-open').forEach(function (menu) {
            menu.classList.remove('is-open');
            var toggle = menu.querySelector('[data-menu-toggle]');
            var dropdown = menu.querySelector('[data-menu-dropdown]');
            if (toggle) {
                toggle.setAttribute('aria-expanded', 'false');
            }
            if (dropdown) {
                dropdown.hidden = true;
            }
        });
        openMenu = null;
    }

    function openCardMenu(menu) {
        if (openMenu && openMenu !== menu) {
            closeAllMenus();
        }
        var toggle = menu.querySelector('[data-menu-toggle]');
        var dropdown = menu.querySelector('[data-menu-dropdown]');
        menu.classList.add('is-open');
        if (toggle) {
            toggle.setAttribute('aria-expanded', 'true');
        }
        if (dropdown) {
            dropdown.hidden = false;
        }
        openMenu = menu;
    }

    /* ---------- Modal (same scroll-safe pattern as public page) ---------- */
    var modal = document.getElementById('hrAnnounceModal');
    var dialog = modal ? modal.querySelector('.announce-modal-dialog') : null;
    var bodyEl = modal ? modal.querySelector('[data-modal-body]') : null;
    var titleEl = modal ? modal.querySelector('[data-modal-title]') : null;
    var authorEl = modal ? modal.querySelector('[data-modal-author]') : null;
    var roleEl = modal ? modal.querySelector('[data-modal-role]') : null;
    var avatarEl = modal ? modal.querySelector('[data-modal-avatar]') : null;
    var avatarImg = modal ? modal.querySelector('[data-modal-avatar-img]') : null;
    var avatarInitials = modal ? modal.querySelector('[data-modal-avatar-initials]') : null;
    var dateEl = modal ? modal.querySelector('[data-modal-date]') : null;
    var contentEl = modal ? modal.querySelector('[data-modal-content]') : null;
    var importantEl = modal ? modal.querySelector('[data-modal-important]') : null;
    var publishedEl = modal ? modal.querySelector('[data-modal-published]') : null;
    var draftEl = modal ? modal.querySelector('[data-modal-draft]') : null;
    var galleryEl = modal ? modal.querySelector('[data-modal-gallery]') : null;
    var attachmentsEl = modal ? modal.querySelector('[data-modal-attachments]') : null;
    var closeControl = modal ? modal.querySelector('.announce-modal-close') : null;

    var lastFocus = null;
    var isOpen = false;
    var scrollLocked = false;

    /* ---------- Delete confirmation modal ---------- */
    var deleteConfirmModal = document.getElementById('hrDeleteConfirmModal')
        || root.querySelector('[data-delete-confirm-modal]');
    var deleteConfirmDialog = deleteConfirmModal
        ? deleteConfirmModal.querySelector('.confirm-modal-dialog')
        : null;
    var deleteTitleEl = deleteConfirmModal
        ? deleteConfirmModal.querySelector('[data-delete-confirm-title]')
        : null;
    var deleteSubmitBtn = deleteConfirmModal
        ? deleteConfirmModal.querySelector('[data-delete-confirm-submit]')
        : null;
    var deleteLabelEl = deleteConfirmModal
        ? deleteConfirmModal.querySelector('[data-delete-confirm-label]')
        : null;
    var deleteLoadingEl = deleteConfirmModal
        ? deleteConfirmModal.querySelector('[data-delete-confirm-loading]')
        : null;
    var deleteCancelBtns = deleteConfirmModal
        ? deleteConfirmModal.querySelectorAll('[data-delete-confirm-close]')
        : [];

    var deleteConfirmOpen = false;
    var deleteSubmitting = false;
    var pendingDeleteUrl = '';
    var deleteLastFocus = null;

    function getScrollbarGap() {
        return Math.max(0, window.innerWidth - document.documentElement.clientWidth);
    }

    function lockPageScroll() {
        if (scrollLocked) {
            return;
        }
        var gap = getScrollbarGap();
        document.documentElement.classList.add('announce-modal-open');
        document.body.classList.add('announce-modal-open');
        if (gap > 0) {
            document.documentElement.style.setProperty('--modal-scrollbar-gap', gap + 'px');
            document.body.style.paddingRight = gap + 'px';
            var topbar = document.querySelector('.topbar');
            if (topbar) {
                topbar.style.paddingRight = gap + 'px';
            }
        }
        scrollLocked = true;
    }

    function unlockPageScroll() {
        if (!scrollLocked) {
            return;
        }
        // Keep page locked if another modal is still open
        if (isOpen || deleteConfirmOpen) {
            return;
        }
        var y = window.scrollY || window.pageYOffset || 0;
        document.documentElement.classList.remove('announce-modal-open');
        document.body.classList.remove('announce-modal-open');
        document.documentElement.style.removeProperty('--modal-scrollbar-gap');
        document.body.style.paddingRight = '';
        var topbar = document.querySelector('.topbar');
        if (topbar) {
            topbar.style.paddingRight = '';
        }
        scrollLocked = false;
        var yAfter = window.scrollY || window.pageYOffset || 0;
        if (Math.abs(yAfter - y) > 1) {
            window.scrollTo(0, y);
        }
    }

    function setDeleteSubmitting(isSubmitting) {
        deleteSubmitting = isSubmitting;
        if (deleteSubmitBtn) {
            deleteSubmitBtn.disabled = isSubmitting;
        }
        deleteCancelBtns.forEach(function (btn) {
            if (btn.tagName === 'BUTTON') {
                btn.disabled = isSubmitting;
            }
        });
        if (deleteLabelEl) {
            deleteLabelEl.hidden = isSubmitting;
        }
        if (deleteLoadingEl) {
            deleteLoadingEl.hidden = !isSubmitting;
        }
        if (deleteConfirmModal) {
            deleteConfirmModal.classList.toggle('is-submitting', isSubmitting);
        }
    }

    function openDeleteConfirm(url, title) {
        if (!deleteConfirmModal || !url || deleteConfirmOpen) {
            return;
        }

        // Close detail modal if open so confirm takes focus
        if (isOpen) {
            closeModal();
        }

        pendingDeleteUrl = url;
        deleteLastFocus = document.activeElement;
        setDeleteSubmitting(false);

        if (deleteTitleEl) {
            var trimmed = String(title || '').trim();
            if (trimmed) {
                deleteTitleEl.textContent = trimmed;
                deleteTitleEl.hidden = false;
            } else {
                deleteTitleEl.textContent = '';
                deleteTitleEl.hidden = true;
            }
        }

        deleteConfirmModal.hidden = false;
        deleteConfirmModal.setAttribute('aria-hidden', 'false');
        requestAnimationFrame(function () {
            deleteConfirmModal.classList.add('is-open');
        });

        lockPageScroll();
        deleteConfirmOpen = true;

        window.setTimeout(function () {
            if (deleteConfirmOpen) {
                var cancelBtn = deleteConfirmModal.querySelector('button[data-delete-confirm-close]');
                focusEl(cancelBtn || deleteConfirmDialog);
            }
        }, 30);
    }

    function closeDeleteConfirm() {
        if (!deleteConfirmModal || !deleteConfirmOpen || deleteSubmitting) {
            return;
        }

        deleteConfirmOpen = false;
        pendingDeleteUrl = '';
        deleteConfirmModal.classList.remove('is-open');
        deleteConfirmModal.setAttribute('aria-hidden', 'true');
        unlockPageScroll();

        window.setTimeout(function () {
            if (!deleteConfirmOpen) {
                deleteConfirmModal.hidden = true;
            }
        }, 220);

        focusEl(deleteLastFocus);
        deleteLastFocus = null;
    }

    function submitDeleteConfirm() {
        if (!pendingDeleteUrl || deleteSubmitting) {
            return;
        }

        setDeleteSubmitting(true);
        // Navigate to delete endpoint (server redirects with flash success)
        window.location.href = pendingDeleteUrl;
    }

    function escapeHtml(text) {
        return String(text)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    }

    function formatContent(text) {
        return escapeHtml(text || '').replace(/\r\n|\r|\n/g, '<br>');
    }

    function parsePayload(card) {
        var script = card.querySelector('[data-announcement-json]');
        if (!script) {
            return null;
        }
        try {
            return JSON.parse(script.textContent || '{}');
        } catch (e) {
            return null;
        }
    }

    function fillModal(data) {
        if (!titleEl || !authorEl || !dateEl || !contentEl) {
            return;
        }

        titleEl.textContent = data.title || '';
        authorEl.textContent = data.author || 'Unknown Administrator';
        dateEl.textContent = data.date || '—';
        if (data.datetime) {
            dateEl.setAttribute('datetime', data.datetime);
        } else {
            dateEl.removeAttribute('datetime');
        }

        if (roleEl) {
            var roleText = (data.authorRole || data.author_role || '').trim();
            roleEl.textContent = roleText;
            roleEl.hidden = roleText === '';
        }
        if (avatarEl) {
            var photo = data.authorPhoto || data.author_photo || '';
            var initials = data.authorInitials || data.author_initials || '?';
            if (avatarImg) {
                if (photo) {
                    avatarImg.src = photo;
                    avatarImg.hidden = false;
                    avatarEl.classList.add('has-photo');
                    avatarEl.classList.remove('has-initials');
                } else {
                    avatarImg.removeAttribute('src');
                    avatarImg.hidden = true;
                    avatarEl.classList.remove('has-photo');
                    avatarEl.classList.add('has-initials');
                }
            }
            if (avatarInitials) {
                avatarInitials.textContent = initials;
                avatarInitials.hidden = !!photo;
            }
        }

        contentEl.innerHTML = formatContent(data.content || '');

        if (importantEl) {
            importantEl.hidden = !data.important;
        }
        if (publishedEl) {
            publishedEl.hidden = !data.published;
        }
        if (draftEl) {
            draftEl.hidden = !!data.published;
        }

        var images = data.images;
        if (!images || !images.length) {
            images = data.imageUrl ? [{ url: data.imageUrl }] : [];
        }

        if (galleryEl) {
            if (images.length) {
                var countClass = images.length === 1 ? 'is-one'
                    : images.length === 2 ? 'is-two'
                    : images.length === 3 ? 'is-three'
                    : 'is-many';
                var galleryHtml = '<div class="feed-gallery ' + countClass + '">';
                images.forEach(function (img) {
                    galleryHtml += '<div class="feed-gallery-item"><img src="' +
                        escapeHtml(img.url || '') +
                        '" alt="' + escapeHtml(data.title || 'Announcement image') +
                        '"></div>';
                });
                galleryHtml += '</div>';
                galleryEl.innerHTML = galleryHtml;
                galleryEl.hidden = false;
            } else {
                galleryEl.innerHTML = '';
                galleryEl.hidden = true;
            }
        }

        var attachments = data.attachments;
        if (!attachments || !attachments.length) {
            attachments = data.attachmentUrl ? [{
                url: data.attachmentUrl,
                name: data.attachmentName || 'Download attachment',
                typeLabel: '',
                sizeLabel: ''
            }] : [];
        }

        if (attachmentsEl) {
            if (attachments.length) {
                if (window.AnnouncementAttachmentPreview && typeof window.AnnouncementAttachmentPreview.renderListHtml === 'function') {
                    attachmentsEl.innerHTML = window.AnnouncementAttachmentPreview.renderListHtml(attachments, true);
                } else {
                    var listHtml = '<div class="feed-attachments">' +
                        '<div class="feed-attachments-label"><i class="bi bi-paperclip" aria-hidden="true"></i> Attachments</div>' +
                        '<ul class="feed-attachments-list">';
                    attachments.forEach(function (file) {
                        var sub = [];
                        if (file.typeLabel) {
                            sub.push(escapeHtml(file.typeLabel));
                        }
                        if (file.sizeLabel) {
                            sub.push(escapeHtml(file.sizeLabel));
                        }
                        listHtml +=
                            '<li class="feed-attachment-item">' +
                            '<span class="feed-attachment-icon" aria-hidden="true"><i class="bi bi-file-earmark-text"></i></span>' +
                            '<div class="feed-attachment-meta">' +
                            '<span class="feed-attachment-name">' + escapeHtml(file.name || 'Attachment') + '</span>' +
                            '<span class="feed-attachment-sub">' + sub.join(' · ') + '</span>' +
                            '</div>' +
                            '<a class="btn feed-attachment-download" href="' + escapeHtml(file.url || '#') + '" data-stop-card-open>' +
                            '<i class="bi bi-download" aria-hidden="true"></i> Download</a>' +
                            '</li>';
                    });
                    listHtml += '</ul></div>';
                    attachmentsEl.innerHTML = listHtml;
                }
                attachmentsEl.hidden = false;
            } else {
                attachmentsEl.innerHTML = '';
                attachmentsEl.hidden = true;
            }
        }
    }

    function focusEl(el) {
        if (!el || typeof el.focus !== 'function') {
            return;
        }
        try {
            el.focus({ preventScroll: true });
        } catch (e) {
            el.focus();
        }
    }

    function openModal(data) {
        if (!modal || !data || isOpen) {
            return;
        }
        closeAllMenus();
        lastFocus = document.activeElement;
        fillModal(data);

        modal.hidden = false;
        modal.setAttribute('aria-hidden', 'false');
        requestAnimationFrame(function () {
            modal.classList.add('is-open');
        });

        lockPageScroll();
        isOpen = true;

        if (bodyEl) {
            bodyEl.scrollTop = 0;
        }

        window.setTimeout(function () {
            if (isOpen) {
                focusEl(closeControl || dialog);
            }
        }, 30);
    }

    function closeModal() {
        if (!modal || !isOpen) {
            return;
        }
        isOpen = false;
        modal.classList.remove('is-open');
        modal.setAttribute('aria-hidden', 'true');
        unlockPageScroll();

        window.setTimeout(function () {
            if (!isOpen) {
                modal.hidden = true;
            }
        }, 240);

        focusEl(lastFocus);
        lastFocus = null;
    }

    function isInteractiveException(target) {
        return !!(
            target.closest('[data-card-menu]') ||
            target.closest('[data-stop-card-open]') ||
            target.closest('a.feed-attachment') ||
            target.closest('a.feed-attachment-download') ||
            target.closest('[data-feed-attachments]') ||
            target.closest('a[href]') ||
            target.closest('button')
        );
    }

    // Clicks inside feed root
    root.addEventListener('click', function (event) {
        // Menu toggle
        var toggle = event.target.closest('[data-menu-toggle]');
        if (toggle && root.contains(toggle)) {
            event.preventDefault();
            event.stopPropagation();
            var menu = toggle.closest('[data-card-menu]');
            if (!menu) {
                return;
            }
            if (menu.classList.contains('is-open')) {
                closeAllMenus();
            } else {
                openCardMenu(menu);
            }
            return;
        }

        // Delete announcement — open custom confirmation modal
        var deleteItem = event.target.closest('[data-delete-announcement]');
        if (deleteItem && root.contains(deleteItem)) {
            event.preventDefault();
            event.stopPropagation();
            closeAllMenus();
            openDeleteConfirm(
                deleteItem.getAttribute('data-delete-url') || deleteItem.getAttribute('href') || '',
                deleteItem.getAttribute('data-delete-title') || ''
            );
            return;
        }

        // Menu item navigation (edit) — let browser handle, just close menu
        var menuItem = event.target.closest('[data-menu-item]');
        if (menuItem && root.contains(menuItem)) {
            event.stopPropagation();
            closeAllMenus();
            return;
        }

        // Announcement detail modal close
        if (modal) {
            var closeTarget = event.target.closest('[data-modal-close]');
            if (closeTarget && modal.contains(closeTarget)) {
                event.preventDefault();
                event.stopPropagation();
                closeModal();
                return;
            }
        }

        // Delete confirm modal close/submit (also delegated from root)
        var deleteClose = event.target.closest('[data-delete-confirm-close]');
        if (deleteClose && deleteConfirmModal && deleteConfirmModal.contains(deleteClose)) {
            event.preventDefault();
            event.stopPropagation();
            closeDeleteConfirm();
            return;
        }

        var deleteSubmit = event.target.closest('[data-delete-confirm-submit]');
        if (deleteSubmit && deleteConfirmModal && deleteConfirmModal.contains(deleteSubmit)) {
            event.preventDefault();
            event.stopPropagation();
            submitDeleteConfirm();
            return;
        }

        // Card open (click anywhere except menu/links)
        var card = event.target.closest('[data-announcement-card]');
        if (card && root.contains(card) && !isInteractiveException(event.target)) {
            event.preventDefault();
            openModal(parsePayload(card));
        }
    });

    // Keyboard: Enter/Space on focused card
    root.addEventListener('keydown', function (event) {
        if (event.key !== 'Enter' && event.key !== ' ') {
            return;
        }
        var card = event.target.closest('[data-announcement-card]');
        if (!card || event.target !== card) {
            return;
        }
        event.preventDefault();
        openModal(parsePayload(card));
    });

    // Outside click closes menus
    document.addEventListener('click', function (event) {
        if (!openMenu) {
            return;
        }
        if (!event.target.closest('[data-card-menu]')) {
            closeAllMenus();
        }
    });

    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape') {
            if (deleteConfirmOpen) {
                event.preventDefault();
                if (!deleteSubmitting) {
                    closeDeleteConfirm();
                }
                return;
            }
            if (isOpen) {
                event.preventDefault();
                closeModal();
                return;
            }
            if (openMenu) {
                closeAllMenus();
            }
        }
    });

    if (modal) {
        modal.addEventListener('wheel', function (event) {
            if (!isOpen) {
                return;
            }
            if (!event.target.closest('.announce-modal-scroll')) {
                event.preventDefault();
                return;
            }
            event.stopPropagation();
        }, { passive: false });

        modal.addEventListener('touchmove', function (event) {
            if (!isOpen) {
                return;
            }
            if (!event.target.closest('.announce-modal-scroll')) {
                event.preventDefault();
            }
        }, { passive: false });
    }
})();
