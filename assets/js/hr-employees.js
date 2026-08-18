(function () {
    'use strict';

    var root = document.querySelector('[data-employees-root]');
    if (!root) {
        return;
    }

    var partialUrl = root.getAttribute('data-partial-url') || '';
    var activeTab = root.getAttribute('data-active-tab') || 'employees';
    var realtimeUrl = root.getAttribute('data-realtime-url') || '';
    var results = root.querySelector('[data-employees-results]');
    var departmentSelect = root.querySelector('[data-employees-department-filter]');
    var roleSelect = root.querySelector('[data-employees-role-filter]');
    var searchForm = root.querySelector('[data-employees-search-form]');
    var searchInput = root.querySelector('[data-employees-search]');
    var searchDepartment = root.querySelector('[data-search-department]');
    var searchRole = root.querySelector('[data-search-role]');
    var toastEl = document.querySelector('[data-employees-toast]');
    var pendingBadge = document.querySelector('[data-pending-count-badge]');

    var fetchController = null;
    var currentPage = 1;
    var toastTimer = null;
    var realtimeRefreshing = false;

    // Seed page from URL
    try {
        var initialPage = parseInt(new URL(window.location.href).searchParams.get('page') || '1', 10);
        if (initialPage > 1) {
            currentPage = initialPage;
        }
    } catch (e) {
        // ignore
    }

    function showToast(message, isError) {
        if (!toastEl || !message) {
            return;
        }
        toastEl.textContent = message;
        toastEl.classList.toggle('is-error', !!isError);
        toastEl.hidden = false;
        requestAnimationFrame(function () {
            toastEl.classList.add('is-visible');
        });
        if (toastTimer) {
            window.clearTimeout(toastTimer);
        }
        toastTimer = window.setTimeout(function () {
            toastEl.classList.remove('is-visible');
            window.setTimeout(function () {
                toastEl.hidden = true;
            }, 220);
        }, 3400);
    }

    function updatePendingBadge(count) {
        if (!pendingBadge) {
            return;
        }
        var n = Math.max(0, parseInt(count, 10) || 0);
        pendingBadge.textContent = String(n);
        pendingBadge.setAttribute('aria-label', n + ' pending');
        if (n > 0) {
            pendingBadge.hidden = false;
            pendingBadge.classList.remove('is-empty');
        } else {
            pendingBadge.hidden = true;
            pendingBadge.classList.add('is-empty');
        }
    }

    function getSearchValue() {
        return searchInput ? String(searchInput.value || '').trim() : '';
    }

    function getDepartmentValue() {
        return departmentSelect ? String(departmentSelect.value || '') : '';
    }

    function getRoleValue() {
        return roleSelect ? String(roleSelect.value || '') : '';
    }

    function getTab() {
        return activeTab === 'pending' ? 'pending' : 'employees';
    }

    function syncSearchHiddens() {
        if (searchDepartment) {
            searchDepartment.value = getDepartmentValue();
        }
        if (searchRole) {
            searchRole.value = getRoleValue();
        }
    }

    function setLoading(isLoading) {
        if (results) {
            results.classList.toggle('is-loading', isLoading);
        }
        if (departmentSelect) {
            departmentSelect.disabled = isLoading;
        }
        if (roleSelect) {
            roleSelect.disabled = isLoading;
        }
    }

    function updateBrowserUrl(tab, department, search, role, page) {
        try {
            var url = new URL(window.location.href);
            if (tab === 'pending') {
                url.searchParams.set('tab', 'pending');
            } else {
                url.searchParams.delete('tab');
            }
            if (tab === 'pending') {
                url.searchParams.delete('department');
                url.searchParams.delete('role');
            } else {
                if (department) {
                    url.searchParams.set('department', department);
                } else {
                    url.searchParams.delete('department');
                }
                if (role) {
                    url.searchParams.set('role', role);
                } else {
                    url.searchParams.delete('role');
                }
            }
            if (search) {
                url.searchParams.set('search', search);
            } else {
                url.searchParams.delete('search');
            }
            if (page && page > 1) {
                url.searchParams.set('page', String(page));
            } else {
                url.searchParams.delete('page');
            }
            window.history.replaceState({}, '', url.toString());
        } catch (e) {
            // ignore
        }
    }

    function fallbackNavigate(tab, department, search, role, page) {
        var params = new URLSearchParams();
        if (tab === 'pending') {
            params.set('tab', 'pending');
        }
        if (tab !== 'pending' && department) {
            params.set('department', department);
        }
        if (search) {
            params.set('search', search);
        }
        if (tab !== 'pending' && role) {
            params.set('role', role);
        }
        if (page > 1) {
            params.set('page', String(page));
        }
        var q = params.toString();
        window.location.href = partialUrl + (q ? '?' + q : '');
    }

    function loadResults(options) {
        if (!results || !partialUrl) {
            return;
        }

        options = options || {};
        var tab = options.tab !== undefined ? options.tab : getTab();
        var department = options.department !== undefined
            ? options.department
            : getDepartmentValue();
        var search = options.search !== undefined
            ? options.search
            : getSearchValue();
        var role = options.role !== undefined
            ? options.role
            : getRoleValue();
        var page = options.page !== undefined ? parseInt(options.page, 10) || 1 : currentPage;

        if (fetchController) {
            try {
                fetchController.abort();
            } catch (e) {
                // ignore
            }
        }
        fetchController = typeof AbortController !== 'undefined' ? new AbortController() : null;

        setLoading(true);
        syncSearchHiddens();

        var params = new URLSearchParams();
        params.set('partial', '1');
        if (tab === 'pending') {
            params.set('tab', 'pending');
        }
        if (tab !== 'pending' && department) {
            params.set('department', department);
        }
        if (search) {
            params.set('search', search);
        }
        if (tab !== 'pending' && role) {
            params.set('role', role);
        }
        if (page > 1) {
            params.set('page', String(page));
        }

        var url = partialUrl +
            (partialUrl.indexOf('?') === -1 ? '?' : '&') +
            params.toString();

        var fetchOpts = {
            method: 'GET',
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'text/html'
            },
            credentials: 'same-origin'
        };
        if (fetchController) {
            fetchOpts.signal = fetchController.signal;
        }

        fetch(url, fetchOpts)
            .then(function (response) {
                if (!response.ok) {
                    throw new Error('Filter request failed');
                }
                return response.text();
            })
            .then(function (html) {
                results.innerHTML = html;
                currentPage = page;
                updateBrowserUrl(tab, department, search, role, page);
            })
            .catch(function (err) {
                if (err && err.name === 'AbortError') {
                    return;
                }
                if (!realtimeRefreshing) {
                    fallbackNavigate(tab, department, search, role, page);
                }
            })
            .finally(function () {
                setLoading(false);
                realtimeRefreshing = false;
            });
    }

    if (departmentSelect) {
        departmentSelect.addEventListener('change', function () {
            syncSearchHiddens();
            loadResults({
                department: getDepartmentValue(),
                search: getSearchValue(),
                role: getRoleValue(),
                page: 1
            });
        });
    }

    if (roleSelect) {
        roleSelect.addEventListener('change', function () {
            syncSearchHiddens();
            loadResults({
                department: getDepartmentValue(),
                search: getSearchValue(),
                role: getRoleValue(),
                page: 1
            });
        });
    }

    if (searchForm) {
        searchForm.addEventListener('submit', function (event) {
            event.preventDefault();
            loadResults({
                tab: getTab(),
                department: getDepartmentValue(),
                search: getSearchValue(),
                role: getRoleValue(),
                page: 1
            });
        });
    }

    // Intercept pagination for seamless AJAX navigation
    root.addEventListener('click', function (event) {
        var pageLink = event.target.closest('.pagination-bar a[href]');
        if (pageLink && results && results.contains(pageLink)) {
            event.preventDefault();
            try {
                var href = pageLink.getAttribute('href') || '';
                var pageUrl = new URL(href, window.location.origin);
                var page = parseInt(pageUrl.searchParams.get('page') || '1', 10) || 1;
                var tab = pageUrl.searchParams.get('tab') === 'pending' ? 'pending' : 'employees';
                var dept = pageUrl.searchParams.get('department') || getDepartmentValue();
                var search = pageUrl.searchParams.get('search') || getSearchValue();
                var role = pageUrl.searchParams.get('role') || getRoleValue();
                if (departmentSelect) {
                    departmentSelect.value = dept;
                }
                if (roleSelect) {
                    roleSelect.value = role;
                }
                if (searchInput) {
                    searchInput.value = search;
                }
                currentPage = page;
                loadResults({
                    tab: tab,
                    department: dept,
                    search: search,
                    role: role,
                    page: page
                });
            } catch (e) {
                window.location.href = pageLink.href;
            }
        }
    });

    /* ---------- Realtime sync ---------- */
    if (window.HrRealtime && realtimeUrl) {
        window.HrRealtime.poll({
            url: realtimeUrl,
            intervalMs: 4000,
            onChange: function (next, prev) {
                if (typeof next.pending_count !== 'undefined') {
                    updatePendingBadge(next.pending_count);
                }

                var messages = [];
                if (prev && typeof next.pending_count === 'number' && typeof prev.pending_count === 'number') {
                    if (next.pending_count < prev.pending_count) {
                        messages.push('Employee registration completed');
                    } else if (next.pending_count > prev.pending_count) {
                        messages.push('New pending registration');
                    }
                }

                // Soft refresh list for the active tab (keeps filters + page)
                realtimeRefreshing = true;
                loadResults({
                    tab: getTab(),
                    department: getDepartmentValue(),
                    search: getSearchValue(),
                    role: getRoleValue(),
                    page: currentPage
                });

                if (messages.length) {
                    showToast(messages.join(' · '));
                }
            }
        });
    }

    /* ---------- Method chooser modal ---------- */
    var methodModal = document.getElementById('hrEmployeeMethodModal')
        || root.querySelector('[data-employee-method-modal]');
    var methodOpenBtn = document.querySelector('[data-add-employee-open]');
    var methodOpen = false;
    var methodScrollLocked = false;
    var methodLastFocus = null;

    function getScrollbarGap() {
        return Math.max(0, window.innerWidth - document.documentElement.clientWidth);
    }

    function lockPageScroll() {
        if (methodScrollLocked || document.body.classList.contains('announce-modal-open')) {
            if (!methodScrollLocked) {
                // Another modal may already lock; still track open state.
            }
        }
        if (document.body.classList.contains('announce-modal-open') && !methodScrollLocked) {
            methodScrollLocked = true;
            return;
        }
        if (methodScrollLocked) {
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
        methodScrollLocked = true;
    }

    function unlockPageScrollShared() {
        if (!methodScrollLocked) {
            return;
        }
        // Don't unlock if delete modal is open
        var deleteModal = document.getElementById('hrEmployeeDeleteModal');
        if (deleteModal && deleteModal.classList.contains('is-open')) {
            methodScrollLocked = false;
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
        methodScrollLocked = false;
        var yAfter = window.scrollY || window.pageYOffset || 0;
        if (Math.abs(yAfter - y) > 1) {
            window.scrollTo(0, y);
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

    function openMethodModal() {
        if (!methodModal || methodOpen) {
            return;
        }
        methodLastFocus = document.activeElement;
        methodModal.hidden = false;
        methodModal.setAttribute('aria-hidden', 'false');
        requestAnimationFrame(function () {
            methodModal.classList.add('is-open');
        });
        lockPageScroll();
        methodOpen = true;
        window.setTimeout(function () {
            if (methodOpen) {
                var first = methodModal.querySelector('.emp-method-card');
                focusEl(first || methodModal.querySelector('.admin-form-dialog'));
            }
        }, 30);
    }

    function closeMethodModal() {
        if (!methodModal || !methodOpen) {
            return;
        }
        methodOpen = false;
        methodModal.classList.remove('is-open');
        methodModal.setAttribute('aria-hidden', 'true');
        unlockPageScrollShared();
        window.setTimeout(function () {
            if (!methodOpen) {
                methodModal.hidden = true;
            }
        }, 220);
        focusEl(methodLastFocus);
        methodLastFocus = null;
    }

    if (methodOpenBtn) {
        methodOpenBtn.addEventListener('click', function (event) {
            event.preventDefault();
            openMethodModal();
        });
    }

    if (methodModal) {
        methodModal.addEventListener('click', function (event) {
            var closeTarget = event.target.closest('[data-method-modal-close]');
            if (closeTarget && methodModal.contains(closeTarget)) {
                event.preventDefault();
                closeMethodModal();
            }
        });
    }

    /* ---------- Delete confirmation modal ---------- */
    var modal = document.getElementById('hrEmployeeDeleteModal')
        || root.querySelector('[data-employee-delete-modal]');

    if (!modal) {
        return;
    }

    var dialog = modal.querySelector('.confirm-modal-dialog');
    var nameEl = modal.querySelector('[data-delete-confirm-name]');
    var submitBtn = modal.querySelector('[data-delete-confirm-submit]');
    var labelEl = modal.querySelector('[data-delete-confirm-label]');
    var loadingEl = modal.querySelector('[data-delete-confirm-loading]');
    var closeControls = modal.querySelectorAll('[data-delete-confirm-close]');
    var messageEl = document.getElementById('hrEmployeeDeleteMessage');
    var titleEl = document.getElementById('hrEmployeeDeleteTitle');

    var isOpen = false;
    var isSubmitting = false;
    var scrollLocked = false;
    var pendingUrl = '';
    var pendingName = '';
    var pendingEmail = '';
    var lastFocus = null;
    var csrfToken = root.getAttribute('data-csrf') || '';

    function lockDeleteScroll() {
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

    function unlockDeleteScroll() {
        if (!scrollLocked) {
            return;
        }
        if (methodOpen) {
            scrollLocked = false;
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

    function setSubmitting(active) {
        isSubmitting = active;
        if (submitBtn) {
            submitBtn.disabled = active;
        }
        closeControls.forEach(function (btn) {
            if (btn.tagName === 'BUTTON') {
                btn.disabled = active;
            }
        });
        if (labelEl) {
            labelEl.hidden = active;
        }
        if (loadingEl) {
            loadingEl.hidden = !active;
        }
        modal.classList.toggle('is-submitting', active);
    }

    function setDeleteError(text) {
        var err = modal.querySelector('[data-delete-confirm-error]');
        if (!err) {
            return;
        }
        if (text) {
            err.textContent = text;
            err.hidden = false;
        } else {
            err.textContent = '';
            err.hidden = true;
        }
    }

    function openModal(url, name, email) {
        if (!url || isOpen) {
            return;
        }

        pendingUrl = url;
        pendingName = name || '';
        pendingEmail = email || '';
        lastFocus = document.activeElement;
        setSubmitting(false);
        setDeleteError('');

        var isPendingTab = getTab() === 'pending';
        if (titleEl) {
            titleEl.textContent = isPendingTab
                ? 'Remove Registration?'
                : 'Delete Employee?';
        }
        if (messageEl) {
            messageEl.textContent = isPendingTab
                ? 'This pending registration and login will be removed.'
                : 'This employee record and login access will be permanently deleted.';
        }

        var nameDd = modal.querySelector('[data-delete-confirm-name]');
        var emailDd = modal.querySelector('[data-delete-confirm-email]');
        if (nameDd) {
            nameDd.textContent = String(pendingName || '—').trim() || '—';
        }
        if (emailDd) {
            emailDd.textContent = String(pendingEmail || '—').trim() || '—';
        }

        modal.hidden = false;
        modal.setAttribute('aria-hidden', 'false');
        requestAnimationFrame(function () {
            modal.classList.add('is-open');
        });

        lockDeleteScroll();
        isOpen = true;

        window.setTimeout(function () {
            if (isOpen) {
                var cancelBtn = modal.querySelector('button.confirm-btn-cancel');
                focusEl(cancelBtn || dialog);
            }
        }, 30);
    }

    function closeModal() {
        if (!isOpen || isSubmitting) {
            return;
        }

        isOpen = false;
        pendingUrl = '';
        pendingName = '';
        pendingEmail = '';
        setDeleteError('');
        modal.classList.remove('is-open');
        modal.setAttribute('aria-hidden', 'true');
        unlockDeleteScroll();

        window.setTimeout(function () {
            if (!isOpen) {
                modal.hidden = true;
            }
        }, 220);

        focusEl(lastFocus);
        lastFocus = null;
    }

    function submitDelete() {
        if (!pendingUrl || isSubmitting) {
            return;
        }
        setSubmitting(true);
        setDeleteError('');

        var body = new URLSearchParams();
        body.set('_token', csrfToken);

        fetch(pendingUrl, {
            method: 'POST',
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json',
                'Content-Type': 'application/x-www-form-urlencoded'
            },
            credentials: 'same-origin',
            body: body.toString()
        })
            .then(function (res) {
                return res.json().then(function (payload) {
                    return { res: res, payload: payload || {} };
                }).catch(function () {
                    return {
                        res: res,
                        payload: { ok: false, message: 'Unexpected server response. Please try again.' }
                    };
                });
            })
            .then(function (result) {
                var payload = result.payload;
                if (!result.res.ok || !payload.ok) {
                    throw new Error(payload.message || 'Unable to delete this employee.');
                }
                showToast(payload.message || 'Employee deleted successfully.', false);
                if (typeof payload.pending_count === 'number') {
                    updatePendingBadge(payload.pending_count);
                }
                isSubmitting = false;
                setSubmitting(false);
                closeModal();
                loadResults({ page: currentPage });
            })
            .catch(function (err) {
                setSubmitting(false);
                var msg = err && err.message ? err.message : 'Unable to delete this employee.';
                setDeleteError(msg);
                showToast(msg, true);
            });
    }

    root.addEventListener('click', function (event) {
        var trigger = event.target.closest('[data-delete-employee]');
        if (trigger && root.contains(trigger)) {
            event.preventDefault();
            event.stopPropagation();
            openModal(
                trigger.getAttribute('data-delete-url') || '',
                trigger.getAttribute('data-delete-name') || '',
                trigger.getAttribute('data-delete-email') || ''
            );
            return;
        }

        var closeTarget = event.target.closest('[data-delete-confirm-close]');
        if (closeTarget && modal.contains(closeTarget)) {
            event.preventDefault();
            closeModal();
            return;
        }

        var submitTarget = event.target.closest('[data-delete-confirm-submit]');
        if (submitTarget && modal.contains(submitTarget)) {
            event.preventDefault();
            submitDelete();
        }
    });

    document.addEventListener('keydown', function (event) {
        if (event.key !== 'Escape') {
            return;
        }
        if (isOpen) {
            event.preventDefault();
            if (!isSubmitting) {
                closeModal();
            }
            return;
        }
        if (methodOpen) {
            event.preventDefault();
            closeMethodModal();
        }
    });
})();
