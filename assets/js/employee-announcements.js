/**
 * Employee Announcements — admin-style feed (view only: no create/edit/delete).
 */
(function () {
    'use strict';

    var root = document.querySelector('[data-emp-announcements-root]');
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
                // ignore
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

    /* ---------- Detail modal ---------- */
    var modal = document.getElementById('empAnnounceModal');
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
    var galleryEl = modal ? modal.querySelector('[data-modal-gallery]') : null;
    var attachmentsEl = modal ? modal.querySelector('[data-modal-attachments]') : null;
    var closeControl = modal ? modal.querySelector('.announce-modal-close') : null;

    var lastFocus = null;
    var isOpen = false;
    var scrollLocked = false;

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
        if (titleEl) {
            titleEl.textContent = data.title || '';
        }
        if (authorEl) {
            authorEl.textContent = data.author || 'Unknown Administrator';
        }
        if (dateEl) {
            dateEl.textContent = data.date || '—';
            if (data.datetime) {
                dateEl.setAttribute('datetime', data.datetime);
            } else {
                dateEl.removeAttribute('datetime');
            }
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
        if (contentEl) {
            contentEl.innerHTML = formatContent(data.content || '');
        }
        if (importantEl) {
            importantEl.hidden = !data.important;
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

        if (attachmentsEl) {
            var files = data.attachments;
            if (!files || !files.length) {
                if (data.attachmentUrl) {
                    files = [{
                        url: data.attachmentUrl,
                        name: data.attachmentName || 'Download attachment'
                    }];
                } else {
                    files = [];
                }
            }

            if (files.length) {
                if (window.AnnouncementAttachmentPreview && typeof window.AnnouncementAttachmentPreview.renderListHtml === 'function') {
                    attachmentsEl.innerHTML = window.AnnouncementAttachmentPreview.renderListHtml(files, true);
                } else {
                    var listHtml = '<div class="feed-attachments"><p class="feed-attachments-label">Attachments</p><ul class="feed-attachments-list">';
                    files.forEach(function (file) {
                        listHtml +=
                            '<li class="feed-attachment-item">' +
                            '<span class="feed-attachment-icon" aria-hidden="true"><i class="bi bi-paperclip"></i></span>' +
                            '<div class="feed-attachment-meta">' +
                            '<span class="feed-attachment-name">' + escapeHtml(file.name || 'Attachment') + '</span>' +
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
            target.closest('[data-stop-card-open]') ||
            target.closest('a.feed-attachment') ||
            target.closest('a.feed-attachment-download') ||
            target.closest('[data-feed-attachments]') ||
            target.closest('a[href]') ||
            target.closest('button')
        );
    }

    root.addEventListener('click', function (event) {
        if (modal) {
            var closeTarget = event.target.closest('[data-modal-close]');
            if (closeTarget && modal.contains(closeTarget)) {
                event.preventDefault();
                event.stopPropagation();
                closeModal();
                return;
            }
        }

        var card = event.target.closest('[data-announcement-card]');
        if (card && root.contains(card) && !isInteractiveException(event.target)) {
            event.preventDefault();
            openModal(parsePayload(card));
        }
    });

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

    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape' && isOpen) {
            event.preventDefault();
            closeModal();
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

    // Deep-link from notifications: ?open=ID
    try {
        var openId = parseInt(new URL(window.location.href).searchParams.get('open') || '0', 10);
        if (openId > 0) {
            var targetCard = root.querySelector('[data-announcement-id="' + openId + '"]');
            if (targetCard) {
                window.setTimeout(function () {
                    openModal(parsePayload(targetCard));
                    try {
                        targetCard.scrollIntoView({ behavior: 'smooth', block: 'center' });
                    } catch (err) {
                        // ignore
                    }
                }, 80);
            }
        }
    } catch (e) {
        // ignore
    }
})();
