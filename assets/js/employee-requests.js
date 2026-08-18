(function () {
    'use strict';

    var root = document.querySelector('[data-emp-requests-root]');
    if (!root) {
        return;
    }

    var csrf = root.getAttribute('data-csrf') || '';
    var partialUrl = root.getAttribute('data-partial-url') || '';
    var detailUrl = root.getAttribute('data-detail-url') || '';
    var storeUrl = root.getAttribute('data-store-url') || '';
    var realtimeUrl = root.getAttribute('data-realtime-url') || '';

    var results = root.querySelector('[data-emp-requests-results]');
    var searchForm = root.querySelector('[data-emp-requests-search-form]');
    var searchInput = root.querySelector('[data-emp-requests-search]');
    var typeFilter = root.querySelector('[data-emp-type-filter]');
    var statusFilter = root.querySelector('[data-emp-status-filter]');
    var sortFilter = root.querySelector('[data-emp-sort-filter]');
    var searchType = root.querySelector('[data-search-type]');
    var searchStatus = root.querySelector('[data-search-status]');
    var searchSort = root.querySelector('[data-search-sort]');
    var formModal = root.querySelector('[data-emp-request-form-modal]');
    var detailModal = root.querySelector('[data-emp-request-detail-modal]');
    var toastEl = root.querySelector('[data-emp-toast]');
    var form = formModal && formModal.querySelector('[data-emp-request-form]');

    var fetchController = null;
    var toastTimer = null;
    var scrollLocked = false;
    var isSubmitting = false;
    var searchDebounce = null;
    var LEAVE_TYPE = 'leave';
    var currentPage = 1;
    var openDetailId = 0;
    var realtimeRefreshing = false;

    try {
        var initPage = parseInt(new URL(window.location.href).searchParams.get('page') || '1', 10);
        if (initPage > 1) {
            currentPage = initPage;
        }
    } catch (e) {
        // ignore
    }

    function getSearchValue() {
        return searchInput ? String(searchInput.value || '').trim() : '';
    }

    function getTypeValue() {
        return typeFilter ? String(typeFilter.value || '') : '';
    }

    function getStatusValue() {
        return statusFilter ? String(statusFilter.value || '') : '';
    }

    function getSortValue() {
        return sortFilter ? String(sortFilter.value || 'newest') : 'newest';
    }

    function syncSearchHiddens() {
        if (searchType) {
            searchType.value = getTypeValue();
        }
        if (searchStatus) {
            searchStatus.value = getStatusValue();
        }
        if (searchSort) {
            searchSort.value = getSortValue();
        }
    }

    function setLoading(isLoading) {
        if (results) {
            results.classList.toggle('is-loading', isLoading);
        }
        [typeFilter, statusFilter, sortFilter].forEach(function (el) {
            if (el) {
                el.disabled = isLoading;
            }
        });
    }

    function updateBrowserUrl(filters) {
        try {
            var url = new URL(window.location.href);
            ['search', 'type', 'status', 'sort', 'page'].forEach(function (key) {
                var val = filters[key];
                if (val && !(key === 'sort' && val === 'newest') && !(key === 'page' && Number(val) <= 1)) {
                    url.searchParams.set(key, String(val));
                } else {
                    url.searchParams.delete(key);
                }
            });
            window.history.replaceState({}, '', url.toString());
        } catch (e) {
            // ignore
        }
    }

    function fallbackNavigate(filters) {
        var params = new URLSearchParams();
        if (filters.search) {
            params.set('search', filters.search);
        }
        if (filters.type) {
            params.set('type', filters.type);
        }
        if (filters.status) {
            params.set('status', filters.status);
        }
        if (filters.sort && filters.sort !== 'newest') {
            params.set('sort', filters.sort);
        }
        if (filters.page && filters.page > 1) {
            params.set('page', String(filters.page));
        }
        var q = params.toString();
        window.location.href = partialUrl + (q ? '?' + q : '');
    }

    function currentFilters(overrides) {
        overrides = overrides || {};
        return {
            search: overrides.search !== undefined ? overrides.search : getSearchValue(),
            type: overrides.type !== undefined ? overrides.type : getTypeValue(),
            status: overrides.status !== undefined ? overrides.status : getStatusValue(),
            sort: overrides.sort !== undefined ? overrides.sort : getSortValue(),
            page: overrides.page !== undefined ? parseInt(overrides.page, 10) || 1 : currentPage
        };
    }

    function loadResults(options) {
        if (!results || !partialUrl) {
            return;
        }

        var filters = currentFilters(options || {});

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
        if (filters.search) {
            params.set('search', filters.search);
        }
        if (filters.type) {
            params.set('type', filters.type);
        }
        if (filters.status) {
            params.set('status', filters.status);
        }
        if (filters.sort && filters.sort !== 'newest') {
            params.set('sort', filters.sort);
        }
        if (filters.page > 1) {
            params.set('page', String(filters.page));
        }

        var url = partialUrl + (partialUrl.indexOf('?') === -1 ? '?' : '&') + params.toString();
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
                currentPage = filters.page;
                updateBrowserUrl(filters);
            })
            .catch(function (err) {
                if (err && err.name === 'AbortError') {
                    return;
                }
                if (!realtimeRefreshing) {
                    fallbackNavigate(filters);
                }
            })
            .finally(function () {
                setLoading(false);
                realtimeRefreshing = false;
            });
    }

    function showToast(message, isError) {
        if (!toastEl) {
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
        }, 3200);
    }

    function getScrollbarGap() {
        return Math.max(0, window.innerWidth - document.documentElement.clientWidth);
    }

    function lockScroll() {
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

    function unlockScroll() {
        if (!scrollLocked) {
            return;
        }
        document.documentElement.classList.remove('announce-modal-open');
        document.body.classList.remove('announce-modal-open');
        document.documentElement.style.removeProperty('--modal-scrollbar-gap');
        document.body.style.paddingRight = '';
        var topbar = document.querySelector('.topbar');
        if (topbar) {
            topbar.style.paddingRight = '';
        }
        scrollLocked = false;
    }

    function openModal(modal) {
        if (!modal) {
            return;
        }
        modal.hidden = false;
        modal.setAttribute('aria-hidden', 'false');
        requestAnimationFrame(function () {
            modal.classList.add('is-open');
        });
        lockScroll();
    }

    function closeModal(modal) {
        if (!modal || isSubmitting) {
            return;
        }
        if (modal === detailModal) {
            openDetailId = 0;
        }
        modal.classList.remove('is-open');
        modal.classList.remove('is-submitting');
        modal.setAttribute('aria-hidden', 'true');
        window.setTimeout(function () {
            if (!modal.classList.contains('is-open')) {
                modal.hidden = true;
            }
        }, 220);
        if (
            (!formModal || formModal.hidden || !formModal.classList.contains('is-open')) &&
            (!detailModal || detailModal.hidden || !detailModal.classList.contains('is-open'))
        ) {
            unlockScroll();
        }
    }

    function setFormSubmitting(active) {
        isSubmitting = active;

        if (!formModal || !form) {
            return;
        }

        formModal.classList.toggle('is-submitting', active);

        var submitBtn = form.querySelector('[data-emp-request-submit]');
        var labelEl = form.querySelector('[data-emp-request-submit-label]');
        var loadingEl = form.querySelector('[data-emp-request-submit-loading]');
        var closeControls = formModal.querySelectorAll('[data-emp-request-form-close]');

        if (submitBtn) {
            submitBtn.disabled = active;
            submitBtn.setAttribute('aria-busy', active ? 'true' : 'false');
        }
        if (labelEl) {
            labelEl.hidden = active;
        }
        if (loadingEl) {
            loadingEl.hidden = !active;
        }

        closeControls.forEach(function (btn) {
            if (btn.tagName === 'BUTTON') {
                btn.disabled = active;
            }
        });

        form.querySelectorAll('input, select, textarea, button').forEach(function (el) {
            if (el === submitBtn) {
                return;
            }
            if (el.matches('[data-emp-request-form-close]')) {
                return;
            }
            // Keep cancel disabled via closeControls; disable fields only.
            if (el.type === 'submit') {
                return;
            }
            if (el.tagName === 'BUTTON' && el.getAttribute('type') !== 'submit') {
                return;
            }
            el.disabled = active;
        });
    }

    function statusClass(status) {
        if (status === 'approved') {
            return 'request-status request-status--approved';
        }
        if (status === 'declined') {
            return 'request-status request-status--declined';
        }
        return 'request-status request-status--pending';
    }

    function setText(selector, value) {
        var el = detailModal && detailModal.querySelector(selector);
        if (el) {
            el.textContent = value && String(value).trim() !== '' ? String(value) : '—';
        }
    }

    function fillDetail(data) {
        if (!detailModal || !data) {
            return;
        }

        setText('[data-emp-detail-title]', data.type_label || 'Request');
        setText('[data-emp-detail-txn]', data.transaction_number);
        setText('[data-emp-detail-type]', data.type_label);
        setText('[data-emp-detail-created]', data.created_at);
        setText('[data-emp-detail-updated]', data.updated_at || data.created_at);
        setText('[data-emp-detail-reviewed]', data.reviewed_at);
        setText('[data-emp-detail-reason]', data.reason || 'No remarks provided.');

        var statusEl = detailModal.querySelector('[data-emp-detail-status]');
        if (statusEl) {
            statusEl.className = statusClass(data.status);
            statusEl.textContent = data.status_label || '—';
        }

        var leaveSection = detailModal.querySelector('[data-emp-detail-leave-section]');
        if (leaveSection) {
            var isLeave = data.request_type === LEAVE_TYPE;
            leaveSection.hidden = !isLeave;
            if (isLeave) {
                setText('[data-emp-detail-leave-type]', data.leave_type_label);
                setText('[data-emp-detail-leave-start]', data.leave_start_date);
                setText('[data-emp-detail-leave-end]', data.leave_end_date);
                setText(
                    '[data-emp-detail-leave-days]',
                    data.leave_days != null && data.leave_days !== '' ? String(data.leave_days) : '—'
                );
            }
        }

        var remarksSection = detailModal.querySelector('[data-emp-detail-remarks-section]');
        if (remarksSection) {
            var remarks = (data.decline_reason || '').trim();
            remarksSection.hidden = remarks === '';
            setText('[data-emp-detail-remarks]', remarks || '—');
        }

        var attSection = detailModal.querySelector('[data-emp-detail-attachment-section]');
        var attLink = detailModal.querySelector('[data-emp-detail-attachment]');
        var attName = detailModal.querySelector('[data-emp-detail-attachment-name]');
        if (attSection && attLink) {
            if (data.attachment_url) {
                attSection.hidden = false;
                attLink.href = data.attachment_url;
                if (attName) {
                    attName.textContent = data.attachment_name || 'Document';
                }
            } else {
                attSection.hidden = true;
                attLink.removeAttribute('href');
            }
        }

        var reviewAttSection = detailModal.querySelector('[data-emp-detail-review-attachment-section]');
        var reviewAttLink = detailModal.querySelector('[data-emp-detail-review-attachment]');
        var reviewAttName = detailModal.querySelector('[data-emp-detail-review-attachment-name]');
        if (reviewAttSection && reviewAttLink) {
            if (data.review_attachment_url) {
                reviewAttSection.hidden = false;
                reviewAttLink.href = data.review_attachment_url;
                if (reviewAttName) {
                    reviewAttName.textContent = data.review_attachment_name || 'HR supporting document';
                }
            } else {
                reviewAttSection.hidden = true;
                reviewAttLink.removeAttribute('href');
            }
        }
    }

    function openCreateModal() {
        if (!form) {
            return;
        }
        form.reset();
        var err = formModal.querySelector('[data-emp-request-form-error]');
        if (err) {
            err.hidden = true;
            err.textContent = '';
        }
        applyLeaveDateMinConstraints();
        toggleLeaveFields();
        openModal(formModal);
    }

    /**
     * Local calendar date as YYYY-MM-DD (browser timezone).
     */
    function todayIsoDate() {
        var d = new Date();
        var y = d.getFullYear();
        var m = String(d.getMonth() + 1).padStart(2, '0');
        var day = String(d.getDate()).padStart(2, '0');
        return y + '-' + m + '-' + day;
    }

    function showFormError(message) {
        if (!formModal) {
            return;
        }
        var err = formModal.querySelector('[data-emp-request-form-error]');
        if (err) {
            err.textContent = message || '';
            err.hidden = !message;
        }
    }

    /**
     * Enforce min=today on start date; end min is start (or today).
     */
    function applyLeaveDateMinConstraints() {
        if (!form) {
            return;
        }
        var leaveStart = form.querySelector('[data-emp-field-leave-start]');
        var leaveEnd = form.querySelector('[data-emp-field-leave-end]');
        var today = todayIsoDate();

        if (leaveStart) {
            leaveStart.setAttribute('min', today);
            if (leaveStart.value && leaveStart.value < today) {
                leaveStart.value = '';
                showFormError('The leave start date cannot be earlier than today.');
            }
        }
        if (leaveEnd) {
            var endMin = leaveStart && leaveStart.value && leaveStart.value >= today
                ? leaveStart.value
                : today;
            leaveEnd.setAttribute('min', endMin);
            if (leaveEnd.value && leaveEnd.value < endMin) {
                leaveEnd.value = '';
            }
        }
    }

    function toggleLeaveFields() {
        if (!form) {
            return;
        }
        var typeField = form.querySelector('[data-emp-field-type]');
        var isLeave = typeField && typeField.value === LEAVE_TYPE;
        form.querySelectorAll('[data-emp-leave-fields]').forEach(function (el) {
            el.hidden = !isLeave;
        });
        var leaveType = form.querySelector('[data-emp-field-leave-type]');
        var leaveStart = form.querySelector('[data-emp-field-leave-start]');
        var leaveEnd = form.querySelector('[data-emp-field-leave-end]');
        if (leaveType) {
            leaveType.required = !!isLeave;
        }
        if (leaveStart) {
            leaveStart.required = !!isLeave;
        }
        if (leaveEnd) {
            leaveEnd.required = !!isLeave;
        }
        if (isLeave) {
            applyLeaveDateMinConstraints();
        }
    }

    function openDetail(id, options) {
        if (!detailUrl || !id) {
            return;
        }
        options = options || {};
        var silent = !!options.silent;

        fetch(detailUrl.replace(/\/$/, '') + '/' + id, {
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                Accept: 'application/json'
            },
            credentials: 'same-origin'
        })
            .then(function (res) {
                return res.json().then(function (payload) {
                    if (!res.ok || !payload.ok) {
                        throw new Error((payload && payload.message) || 'Unable to load request.');
                    }
                    return payload.data;
                });
            })
            .then(function (data) {
                openDetailId = Number(data.id) || Number(id) || 0;
                fillDetail(data);
                if (!silent || !detailModal.classList.contains('is-open')) {
                    openModal(detailModal);
                }
            })
            .catch(function (err) {
                if (!silent) {
                    showToast(err.message || 'Unable to load request.', true);
                }
            });
    }

    root.addEventListener('click', function (event) {
        var openBtn = event.target.closest('[data-emp-request-open]');
        if (openBtn && root.contains(openBtn)) {
            event.preventDefault();
            openCreateModal();
            return;
        }
        if (
            event.target.closest('[data-emp-request-form-close]') &&
            formModal &&
            formModal.contains(event.target.closest('[data-emp-request-form-close]'))
        ) {
            event.preventDefault();
            closeModal(formModal);
            return;
        }
        if (
            event.target.closest('[data-emp-detail-close]') &&
            detailModal &&
            detailModal.contains(event.target.closest('[data-emp-detail-close]'))
        ) {
            event.preventDefault();
            closeModal(detailModal);
            return;
        }
        var viewBtn = event.target.closest('[data-emp-request-view]');
        if (viewBtn && root.contains(viewBtn)) {
            event.preventDefault();
            openDetail(viewBtn.getAttribute('data-id'));
            return;
        }
        var pageLink = event.target.closest('.pagination-bar a[href]');
        if (pageLink && results && results.contains(pageLink)) {
            event.preventDefault();
            try {
                var pageUrl = new URL(pageLink.getAttribute('href') || '', window.location.origin);
                var page = parseInt(pageUrl.searchParams.get('page') || '1', 10) || 1;
                loadResults({ page: page });
            } catch (e) {
                window.location.href = pageLink.href;
            }
        }
    });

    if (searchForm) {
        searchForm.addEventListener('submit', function (event) {
            event.preventDefault();
            loadResults({ page: 1 });
        });
    }

    if (searchInput) {
        searchInput.addEventListener('input', function () {
            if (searchDebounce) {
                window.clearTimeout(searchDebounce);
            }
            searchDebounce = window.setTimeout(function () {
                loadResults({ page: 1 });
            }, 320);
        });
    }

    if (typeFilter) {
        typeFilter.addEventListener('change', function () {
            loadResults({ page: 1 });
        });
    }
    if (statusFilter) {
        statusFilter.addEventListener('change', function () {
            loadResults({ page: 1 });
        });
    }
    if (sortFilter) {
        sortFilter.addEventListener('change', function () {
            loadResults({ page: 1 });
        });
    }

    if (form) {
        var typeField = form.querySelector('[data-emp-field-type]');
        if (typeField) {
            typeField.addEventListener('change', toggleLeaveFields);
        }

        var leaveStartField = form.querySelector('[data-emp-field-leave-start]');
        var leaveEndField = form.querySelector('[data-emp-field-leave-end]');
        if (leaveStartField) {
            leaveStartField.addEventListener('change', function () {
                applyLeaveDateMinConstraints();
                var today = todayIsoDate();
                if (leaveStartField.value && leaveStartField.value < today) {
                    leaveStartField.value = '';
                    showFormError('The leave start date cannot be earlier than today.');
                    return;
                }
                showFormError('');
            });
            leaveStartField.addEventListener('input', function () {
                applyLeaveDateMinConstraints();
            });
        }
        if (leaveEndField) {
            leaveEndField.addEventListener('change', function () {
                applyLeaveDateMinConstraints();
            });
        }

        form.addEventListener('submit', function (event) {
            event.preventDefault();
            if (isSubmitting || !storeUrl) {
                return;
            }
            showFormError('');

            var typeFieldEl = form.querySelector('[data-emp-field-type]');
            var isLeave = typeFieldEl && typeFieldEl.value === LEAVE_TYPE;
            if (isLeave) {
                applyLeaveDateMinConstraints();
                var startEl = form.querySelector('[data-emp-field-leave-start]');
                var endEl = form.querySelector('[data-emp-field-leave-end]');
                var today = todayIsoDate();
                var startVal = startEl ? String(startEl.value || '') : '';
                var endVal = endEl ? String(endEl.value || '') : '';

                if (startVal !== '' && startVal < today) {
                    showFormError('The leave start date cannot be earlier than today.');
                    if (startEl) {
                        startEl.focus();
                    }
                    return;
                }
                if (startVal !== '' && endVal !== '' && endVal < startVal) {
                    showFormError('Leave end date cannot be earlier than the start date.');
                    if (endEl) {
                        endEl.focus();
                    }
                    return;
                }
            }

            var body = new FormData(form);
            body.set('_token', csrf);

            setFormSubmitting(true);
            fetch(storeUrl, {
                method: 'POST',
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    Accept: 'application/json'
                },
                credentials: 'same-origin',
                body: body
            })
                .then(function (res) {
                    return res.json().then(function (payload) {
                        if (!res.ok || !payload.ok) {
                            throw new Error((payload && payload.message) || 'Unable to submit request.');
                        }
                        return payload;
                    });
                })
                .then(function (payload) {
                    showToast(payload.message || 'Request submitted.');
                    setFormSubmitting(false);
                    if (form) {
                        form.reset();
                        toggleLeaveFields();
                    }
                    closeModal(formModal);
                    loadResults({ page: 1 });
                })
                .catch(function (error) {
                    setFormSubmitting(false);
                    showFormError(error.message || 'Unable to submit.');
                    showToast(error.message || 'Unable to submit.', true);
                });
        });
    }

    document.addEventListener('keydown', function (event) {
        if (event.key !== 'Escape' || isSubmitting) {
            return;
        }
        if (detailModal && detailModal.classList.contains('is-open')) {
            closeModal(detailModal);
            return;
        }
        if (formModal && formModal.classList.contains('is-open')) {
            closeModal(formModal);
        }
    });

    /* Realtime sync — status / remarks / downloads without refresh */
    if (window.HrRealtime && realtimeUrl) {
        window.HrRealtime.poll({
            url: realtimeUrl,
            intervalMs: 4000,
            onChange: function (next, prev) {
                var message = '';
                if (prev) {
                    if ((next.pending_count || 0) < (prev.pending_count || 0)) {
                        message = 'Request status updated';
                    } else if (prev.status_sig && next.status_sig && prev.status_sig !== next.status_sig) {
                        message = 'Request details updated';
                    }
                }

                realtimeRefreshing = true;
                loadResults(currentFilters({ page: currentPage }));

                if (openDetailId > 0 && detailModal && detailModal.classList.contains('is-open')) {
                    openDetail(openDetailId, { silent: true });
                }

                if (message) {
                    showToast(message);
                }
            }
        });
    }

    // Deep-link from notifications: ?request=ID
    try {
        var deepId = parseInt(new URL(window.location.href).searchParams.get('request') || '0', 10);
        if (deepId > 0) {
            window.setTimeout(function () {
                openDetail(deepId);
            }, 120);
        }
    } catch (e) {
        // ignore
    }
})();
