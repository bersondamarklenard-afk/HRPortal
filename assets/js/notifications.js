/**
 * Notification bell + panel (admin and employee portals).
 * Polls version fingerprint for realtime badge updates.
 */
(function (window, document) {
    'use strict';

    var root = document.querySelector('[data-notification-root]');
    if (!root) {
        return;
    }

    var listUrl = root.getAttribute('data-list-url') || '';
    var pollUrl = root.getAttribute('data-poll-url') || '';
    var markAllUrl = root.getAttribute('data-mark-all-url') || '';
    var markOneBase = root.getAttribute('data-mark-one-base') || '';
    var csrfToken = root.getAttribute('data-csrf') || '';

    var toggleBtn = root.querySelector('[data-notification-toggle]');
    var panel = root.querySelector('[data-notification-panel]');
    var badge = root.querySelector('[data-notification-badge]');
    var headerCount = root.querySelector('[data-notification-header-count]');
    var listEl = root.querySelector('[data-notification-list]');
    var emptyEl = root.querySelector('[data-notification-empty]');
    var loadingEl = root.querySelector('[data-notification-loading]');
    var markAllBtn = root.querySelector('[data-notification-mark-all]');

    var isOpen = false;
    var isLoading = false;
    var items = [];
    var unreadCount = 0;
    var listLoaded = false;

    function escapeHtml(str) {
        return String(str == null ? '' : str)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    }

    function setBadge(count) {
        unreadCount = Math.max(0, parseInt(count, 10) || 0);
        if (!badge) {
            return;
        }
        if (unreadCount <= 0) {
            badge.textContent = '0';
            badge.classList.add('is-hidden');
            badge.setAttribute('aria-hidden', 'true');
        } else {
            badge.textContent = unreadCount > 99 ? '99+' : String(unreadCount);
            badge.classList.remove('is-hidden');
            badge.setAttribute('aria-hidden', 'false');
        }

        if (headerCount) {
            if (unreadCount > 0) {
                headerCount.textContent = String(unreadCount) + ' new';
                headerCount.classList.remove('is-hidden');
            } else {
                headerCount.textContent = '';
                headerCount.classList.add('is-hidden');
            }
        }

        if (markAllBtn) {
            markAllBtn.disabled = unreadCount <= 0;
            markAllBtn.classList.toggle('is-disabled', unreadCount <= 0);
        }
    }

    function openPanel() {
        if (!panel || !toggleBtn) {
            return;
        }
        isOpen = true;
        panel.hidden = false;
        panel.classList.add('is-open');
        toggleBtn.setAttribute('aria-expanded', 'true');
        root.classList.add('is-open');

        if (!listLoaded) {
            loadList();
        } else {
            renderList();
        }
    }

    function closePanel() {
        if (!panel || !toggleBtn) {
            return;
        }
        isOpen = false;
        panel.classList.remove('is-open');
        panel.hidden = true;
        toggleBtn.setAttribute('aria-expanded', 'false');
        root.classList.remove('is-open');
    }

    function togglePanel() {
        if (isOpen) {
            closePanel();
        } else {
            openPanel();
        }
    }

    function fetchJson(url, options) {
        options = options || {};
        var opts = {
            method: options.method || 'GET',
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json'
            },
            credentials: 'same-origin',
            cache: 'no-store'
        };
        if (options.body) {
            opts.method = options.method || 'POST';
            opts.headers['Content-Type'] = 'application/x-www-form-urlencoded; charset=UTF-8';
            opts.body = options.body;
        }
        return fetch(url, opts).then(function (res) {
            return res.json().then(function (data) {
                if (!res.ok || !data || data.ok === false) {
                    var err = new Error((data && data.message) || 'Request failed');
                    err.status = res.status;
                    throw err;
                }
                return data;
            });
        });
    }

    function loadList() {
        if (!listUrl || isLoading) {
            return;
        }
        isLoading = true;
        if (loadingEl) {
            loadingEl.classList.remove('is-hidden');
        }
        if (emptyEl) {
            emptyEl.classList.add('is-hidden');
        }

        fetchJson(listUrl)
            .then(function (data) {
                items = Array.isArray(data.items) ? data.items : [];
                listLoaded = true;
                setBadge(data.unread_count);
                renderList();
            })
            .catch(function () {
                if (listEl && emptyEl) {
                    emptyEl.innerHTML =
                        '<i class="bi bi-exclamation-circle" aria-hidden="true"></i>' +
                        '<p>Unable to load notifications</p>';
                    emptyEl.classList.remove('is-hidden');
                }
            })
            .finally(function () {
                isLoading = false;
                if (loadingEl) {
                    loadingEl.classList.add('is-hidden');
                }
            });
    }

    function renderList() {
        if (!listEl) {
            return;
        }

        // Keep empty/loading nodes; remove previous items
        var existing = listEl.querySelectorAll('[data-notification-item]');
        for (var i = 0; i < existing.length; i++) {
            existing[i].remove();
        }

        if (!items.length) {
            if (emptyEl) {
                emptyEl.innerHTML =
                    '<i class="bi bi-bell-slash" aria-hidden="true"></i>' +
                    '<p>No notifications yet</p>';
                emptyEl.classList.remove('is-hidden');
            }
            return;
        }

        if (emptyEl) {
            emptyEl.classList.add('is-hidden');
        }

        var fragment = document.createDocumentFragment();
        items.forEach(function (item) {
            fragment.appendChild(buildItem(item));
        });
        listEl.appendChild(fragment);
    }

    function buildItem(item) {
        var el = document.createElement('button');
        el.type = 'button';
        el.className = 'notification-item' + (item.is_read ? '' : ' is-unread');
        el.setAttribute('data-notification-item', '1');
        el.setAttribute('data-id', String(item.id || ''));
        if (item.action_url) {
            el.setAttribute('data-href', item.action_url);
        }

        var icon = escapeHtml(item.icon || 'bi-bell');
        el.innerHTML =
            '<span class="notification-item-icon" aria-hidden="true"><i class="bi ' + icon + '"></i></span>' +
            '<span class="notification-item-body">' +
            '  <span class="notification-item-title">' + escapeHtml(item.title) + '</span>' +
            '  <span class="notification-item-message">' + escapeHtml(item.message) + '</span>' +
            '  <span class="notification-item-time">' + escapeHtml(item.time_ago || '') + '</span>' +
            '</span>' +
            (item.is_read ? '' : '<span class="notification-item-dot" aria-label="Unread"></span>');

        return el;
    }

    function markOne(id, navigateUrl) {
        if (!markOneBase || !id) {
            if (navigateUrl) {
                window.location.href = navigateUrl;
            }
            return;
        }
        var body = new URLSearchParams();
        body.set('_token', csrfToken);

        fetchJson(markOneBase + '/' + encodeURIComponent(String(id)), {
            method: 'POST',
            body: body.toString()
        })
            .then(function (data) {
                setBadge(data.unread_count);
                for (var i = 0; i < items.length; i++) {
                    if (String(items[i].id) === String(id)) {
                        items[i].is_read = true;
                        break;
                    }
                }
                renderList();
            })
            .catch(function () {
                // still navigate if possible
            })
            .finally(function () {
                if (navigateUrl) {
                    window.location.href = navigateUrl;
                }
            });
    }

    function markAll() {
        if (!markAllUrl || unreadCount <= 0) {
            return;
        }
        var body = new URLSearchParams();
        body.set('_token', csrfToken);

        fetchJson(markAllUrl, {
            method: 'POST',
            body: body.toString()
        })
            .then(function () {
                setBadge(0);
                for (var i = 0; i < items.length; i++) {
                    items[i].is_read = true;
                }
                renderList();
            })
            .catch(function () {
                // ignore
            });
    }

    if (toggleBtn) {
        toggleBtn.addEventListener('click', function (e) {
            e.preventDefault();
            e.stopPropagation();
            togglePanel();
        });
    }

    if (markAllBtn) {
        markAllBtn.addEventListener('click', function (e) {
            e.preventDefault();
            e.stopPropagation();
            markAll();
        });
    }

    if (listEl) {
        listEl.addEventListener('click', function (e) {
            var item = e.target.closest('[data-notification-item]');
            if (!item || !listEl.contains(item)) {
                return;
            }
            e.preventDefault();
            var id = item.getAttribute('data-id');
            var href = item.getAttribute('data-href') || '';
            closePanel();
            markOne(id, href || null);
        });
    }

    document.addEventListener('click', function (e) {
        if (!isOpen) {
            return;
        }
        if (!root.contains(e.target)) {
            closePanel();
        }
    });

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape' && isOpen) {
            closePanel();
            if (toggleBtn) {
                toggleBtn.focus();
            }
        }
    });

    // Realtime badge via poll fingerprint
    function seedBadge() {
        if (!pollUrl) {
            return;
        }
        fetchJson(pollUrl)
            .then(function (data) {
                setBadge(data.unread_count);
            })
            .catch(function () {});
    }

    seedBadge();

    if (window.HrRealtime && pollUrl) {
        window.HrRealtime.poll({
            url: pollUrl,
            intervalMs: 4000,
            onChange: function (next) {
                var count = next && typeof next.unread_count !== 'undefined'
                    ? next.unread_count
                    : unreadCount;
                setBadge(count);
                if (isOpen) {
                    listLoaded = false;
                    loadList();
                } else {
                    // Force refresh next open so new items appear
                    listLoaded = false;
                }
            }
        });
    }
})(window, document);
