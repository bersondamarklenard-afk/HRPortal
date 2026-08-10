(function () {
    'use strict';

    var root = document.querySelector('[data-announcements-root]');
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

    /* ---------- Announcement modal ---------- */
    var modal = document.getElementById('announceModal');
    if (!modal) {
        return;
    }

    var dialog = modal.querySelector('.announce-modal-dialog');
    var bodyEl = modal.querySelector('[data-modal-body]');
    var titleEl = modal.querySelector('[data-modal-title]');
    var authorEl = modal.querySelector('[data-modal-author]');
    var roleEl = modal.querySelector('[data-modal-role]');
    var avatarEl = modal.querySelector('[data-modal-avatar]');
    var avatarImg = modal.querySelector('[data-modal-avatar-img]');
    var avatarInitials = modal.querySelector('[data-modal-avatar-initials]');
    var dateEl = modal.querySelector('[data-modal-date]');
    var contentEl = modal.querySelector('[data-modal-content]');
    var importantEl = modal.querySelector('[data-modal-important]');
    var galleryEl = modal.querySelector('[data-modal-gallery]');
    var attachmentsEl = modal.querySelector('[data-modal-attachments]');
    var closeControl = modal.querySelector('.announce-modal-close');

    var lastFocus = null;
    var isOpen = false;
    var scrollLocked = false;
    var scrollbarGap = 0;

    function getScrollbarGap() {
        return Math.max(0, window.innerWidth - document.documentElement.clientWidth);
    }

    /**
     * Lock background scroll WITHOUT changing document scroll position.
     * Uses overflow:hidden + padding compensation for the scrollbar gutter
     * so the page does not jump horizontally when the scrollbar disappears.
     */
    function lockPageScroll() {
        if (scrollLocked) {
            return;
        }

        scrollbarGap = getScrollbarGap();
        document.documentElement.classList.add('announce-modal-open');
        document.body.classList.add('announce-modal-open');

        if (scrollbarGap > 0) {
            document.documentElement.style.setProperty('--modal-scrollbar-gap', scrollbarGap + 'px');
            document.body.style.paddingRight = scrollbarGap + 'px';

            // Match pad on sticky public header so it doesn't shift under the gap
            var header = document.querySelector('.public-header');
            if (header) {
                header.style.paddingRight = scrollbarGap + 'px';
            }
        }

        scrollLocked = true;
    }

    function unlockPageScroll() {
        if (!scrollLocked) {
            return;
        }

        // Capture current scroll before any class changes (should be unchanged)
        var y = window.scrollY || window.pageYOffset || 0;

        document.documentElement.classList.remove('announce-modal-open');
        document.body.classList.remove('announce-modal-open');
        document.documentElement.style.removeProperty('--modal-scrollbar-gap');
        document.body.style.paddingRight = '';

        var header = document.querySelector('.public-header');
        if (header) {
            header.style.paddingRight = '';
        }

        scrollLocked = false;

        // Only restore if something actually moved the viewport
        var yAfter = window.scrollY || window.pageYOffset || 0;
        if (Math.abs(yAfter - y) > 1) {
            window.scrollTo(0, y);
        }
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
        var escaped = escapeHtml(text || '');
        return escaped.replace(/\r\n|\r|\n/g, '<br>');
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

        if (data.important) {
            importantEl.hidden = false;
        } else {
            importantEl.hidden = true;
        }

        // Images gallery
        var images = data.images;
        if (!images || !images.length) {
            if (data.imageUrl) {
                images = [{ url: data.imageUrl }];
            } else {
                images = [];
            }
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

        // Document attachments
        var attachments = data.attachments;
        if (!attachments || !attachments.length) {
            if (data.attachmentUrl) {
                attachments = [{
                    url: data.attachmentUrl,
                    name: data.attachmentName || 'Download attachment',
                    typeLabel: '',
                    sizeLabel: ''
                }];
            } else {
                attachments = [];
            }
        }

        if (attachmentsEl) {
            if (attachments.length) {
                if (window.AnnouncementAttachmentPreview && typeof window.AnnouncementAttachmentPreview.renderListHtml === 'function') {
                    attachmentsEl.innerHTML = window.AnnouncementAttachmentPreview.renderListHtml(attachments, false);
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
                            '<a class="btn feed-attachment-download" href="' + escapeHtml(file.url || '#') + '">' +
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
        if (!data || isOpen) {
            return;
        }

        lastFocus = document.activeElement;
        fillModal(data);

        // Show modal first (no page reflow from scroll lock race)
        modal.hidden = false;
        modal.setAttribute('aria-hidden', 'false');

        // next frame: animate open
        requestAnimationFrame(function () {
            modal.classList.add('is-open');
        });

        lockPageScroll();
        isOpen = true;

        if (bodyEl) {
            bodyEl.scrollTop = 0;
        }

        // Focus close control without scrolling the page
        window.setTimeout(function () {
            if (isOpen) {
                focusEl(closeControl || dialog);
            }
        }, 30);
    }

    function closeModal() {
        if (!isOpen) {
            return;
        }

        isOpen = false;
        modal.classList.remove('is-open');
        modal.setAttribute('aria-hidden', 'true');

        // Restore scroll lock after the close animation starts, still without jumping
        unlockPageScroll();

        window.setTimeout(function () {
            if (!isOpen) {
                modal.hidden = true;
            }
        }, 240);

        // Restore focus without forcing scroll-into-view
        focusEl(lastFocus);
        lastFocus = null;
    }

    // Event delegation: works after AJAX filter refreshes the list
    root.addEventListener('click', function (event) {
        var openBtn = event.target.closest('[data-announcement-open]');
        if (openBtn && root.contains(openBtn)) {
            event.preventDefault();
            event.stopPropagation();
            var card = openBtn.closest('[data-announcement-card]');
            if (!card) {
                return;
            }
            openModal(parsePayload(card));
            return;
        }

        var closeTarget = event.target.closest('[data-modal-close]');
        if (closeTarget && modal.contains(closeTarget)) {
            event.preventDefault();
            event.stopPropagation();
            closeModal();
        }
    });

    // Prevent wheel/touch on backdrop from scrolling the page
    modal.addEventListener('wheel', function (event) {
        if (!isOpen) {
            return;
        }
        var scrollRegion = event.target.closest('.announce-modal-scroll');
        if (!scrollRegion) {
            event.preventDefault();
            return;
        }
        // Stop propagation out of modal so document doesn't scroll
        event.stopPropagation();
    }, { passive: false });

    modal.addEventListener('touchmove', function (event) {
        if (!isOpen) {
            return;
        }
        var scrollRegion = event.target.closest('.announce-modal-scroll');
        if (!scrollRegion) {
            event.preventDefault();
        }
    }, { passive: false });

    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape' && isOpen) {
            event.preventDefault();
            closeModal();
        }
    });
})();
