(function () {
    'use strict';

    var root = document.querySelector('[data-requests-root]');
    if (!root) {
        return;
    }

    var partialUrl = root.getAttribute('data-partial-url') || '';
    var detailBase = root.getAttribute('data-detail-url') || '';
    var approveBase = root.getAttribute('data-approve-url') || '';
    var declineBase = root.getAttribute('data-decline-url') || '';
    var deleteBase = root.getAttribute('data-delete-url') || '';
    var csrfToken = root.getAttribute('data-csrf') || '';
    var realtimeUrl = root.getAttribute('data-realtime-url') || '';

    var results = root.querySelector('[data-requests-results]');
    var searchForm = root.querySelector('[data-requests-search-form]');
    var searchInput = root.querySelector('[data-requests-search]');
    var typeSelect = root.querySelector('[data-requests-type-filter]');
    var statusSelect = root.querySelector('[data-requests-status-filter]');
    var sortSelect = root.querySelector('[data-requests-sort-filter]');
    var searchType = root.querySelector('[data-search-type]');
    var searchStatus = root.querySelector('[data-search-status]');
    var searchSort = root.querySelector('[data-search-sort]');
    var toastEl = root.querySelector('[data-request-toast]');

    var detailModal = document.getElementById('hrRequestDetailModal')
        || root.querySelector('[data-request-detail-modal]');
    var approveModal = document.getElementById('hrRequestApproveModal')
        || root.querySelector('[data-request-approve-modal]');
    var declineModal = document.getElementById('hrRequestDeclineModal')
        || root.querySelector('[data-request-decline-modal]');
    var deleteModal = document.getElementById('hrRequestDeleteModal')
        || root.querySelector('[data-request-delete-modal]');
    var previewModal = document.getElementById('hrRequestAttachmentPreviewModal')
        || root.querySelector('[data-request-attachment-preview-modal]');

    var fetchController = null;
    var toastTimer = null;
    var scrollLocked = false;
    var pendingActionId = 0;
    var pendingActionLabel = '';
    var pendingDeleteMeta = {
        txn: '',
        employee: '',
        type: ''
    };
    var isReviewSubmitting = false;
    var currentPage = 1;
    var openDetailId = 0;
    var realtimeRefreshing = false;
    var currentAttachment = null;
    var currentReviewAttachment = null;
    var currentReviewAttachment = null;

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
        return typeSelect ? String(typeSelect.value || '') : '';
    }

    function getStatusValue() {
        return statusSelect ? String(statusSelect.value || '') : '';
    }

    function getSortValue() {
        return sortSelect ? String(sortSelect.value || 'newest') : 'newest';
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
        [typeSelect, statusSelect, sortSelect].forEach(function (el) {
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

    function openGenericModal(modal) {
        if (!modal) {
            return;
        }
        modal.hidden = false;
        modal.setAttribute('aria-hidden', 'false');
        requestAnimationFrame(function () {
            modal.classList.add('is-open');
        });
        lockPageScroll();
    }

    function closeGenericModal(modal) {
        if (!modal || isReviewSubmitting) {
            return;
        }
        if (modal === detailModal) {
            openDetailId = 0;
        }
        if (modal === previewModal) {
            clearAttachmentPreviewMedia();
        }
        modal.classList.remove('is-open');
        modal.setAttribute('aria-hidden', 'true');
        window.setTimeout(function () {
            if (!modal.classList.contains('is-open')) {
                modal.hidden = true;
            }
        }, 220);
        if (
            (!detailModal || detailModal.hidden || !detailModal.classList.contains('is-open')) &&
            (!approveModal || approveModal.hidden || !approveModal.classList.contains('is-open')) &&
            (!declineModal || declineModal.hidden || !declineModal.classList.contains('is-open')) &&
            (!previewModal || previewModal.hidden || !previewModal.classList.contains('is-open'))
        ) {
            unlockPageScroll();
        }
    }

    function clearAttachmentPreviewMedia() {
        if (!previewModal) {
            return;
        }
        var frame = previewModal.querySelector('[data-preview-frame]');
        var image = previewModal.querySelector('[data-preview-image]');
        if (frame) {
            frame.src = 'about:blank';
            frame.hidden = true;
        }
        if (image) {
            image.removeAttribute('src');
            image.hidden = true;
        }
        var unsupported = previewModal.querySelector('[data-preview-unsupported]');
        if (unsupported) {
            unsupported.hidden = true;
        }
    }

    function openAttachmentPreview(attachment) {
        if (!previewModal || !attachment) {
            return;
        }

        var titleEl = previewModal.querySelector('[data-preview-title]');
        var metaEl = previewModal.querySelector('[data-preview-meta]');
        var downloadLink = previewModal.querySelector('[data-preview-download]');
        var unsupportedDownload = previewModal.querySelector('[data-preview-unsupported-download]');
        var unsupportedMsg = previewModal.querySelector('[data-preview-unsupported-message]');
        var frame = previewModal.querySelector('[data-preview-frame]');
        var image = previewModal.querySelector('[data-preview-image]');
        var unsupported = previewModal.querySelector('[data-preview-unsupported]');

        var name = attachment.name || 'Supporting document';
        var typeLabel = attachment.type_label || '';
        var sizeLabel = attachment.size_label || '';
        var metaParts = [];
        if (typeLabel) {
            metaParts.push(typeLabel);
        }
        if (sizeLabel) {
            metaParts.push(sizeLabel);
        }

        if (titleEl) {
            titleEl.textContent = name;
        }
        if (metaEl) {
            metaEl.textContent = metaParts.join(' · ');
            metaEl.hidden = metaParts.length === 0;
        }

        if (downloadLink) {
            downloadLink.href = attachment.url || '#';
            if (name) {
                downloadLink.setAttribute('download', name);
            }
        }
        if (unsupportedDownload) {
            unsupportedDownload.href = attachment.url || '#';
            if (name) {
                unsupportedDownload.setAttribute('download', name);
            }
        }

        clearAttachmentPreviewMedia();

        var kind = attachment.preview_kind || '';
        var canPreview = !!attachment.previewable && !!attachment.preview_url;

        if (canPreview && kind === 'image' && image) {
            image.src = attachment.preview_url;
            image.alt = name;
            image.hidden = false;
            if (unsupported) {
                unsupported.hidden = true;
            }
        } else if (canPreview && kind === 'pdf' && frame) {
            frame.src = attachment.preview_url;
            frame.hidden = false;
            if (unsupported) {
                unsupported.hidden = true;
            }
        } else {
            if (frame) {
                frame.hidden = true;
            }
            if (image) {
                image.hidden = true;
            }
            if (unsupported) {
                unsupported.hidden = false;
            }
            if (unsupportedMsg) {
                var typePart = typeLabel ? (' (' + typeLabel + ')') : '';
                unsupportedMsg.textContent =
                    'This file type' + typePart +
                    ' cannot be previewed in the browser. Download the file to open it on your device.';
            }
        }

        openGenericModal(previewModal);
        var closeBtn = previewModal.querySelector('[data-attachment-preview-close].request-detail-close');
        focusEl(closeBtn || previewModal.querySelector('.request-attachment-preview-dialog'));
    }

    function setText(sel, value) {
        var el = detailModal && detailModal.querySelector(sel);
        if (el) {
            el.textContent = value && String(value).trim() !== '' ? String(value) : '—';
        }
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

    function populateDetail(data) {
        if (!detailModal || !data) {
            return;
        }

        setText('[data-detail-title]', data.request_type_label || 'Request');
        setText('[data-detail-transaction]', data.transaction_number);
        setText('[data-detail-employee-name]', data.employee_name);
        setText('[data-detail-employee-number]', data.employee_number);
        setText('[data-detail-department]', data.department);
        setText('[data-detail-position]', data.position);
        setText('[data-detail-type]', data.request_type_label);
        setText('[data-detail-submitted]', data.date_submitted);
        setText('[data-detail-reason]', data.reason || 'No reason provided.');

        var badge = detailModal.querySelector('[data-detail-status-badge]');
        if (badge) {
            badge.className = statusClass(data.status);
            badge.textContent = data.status_label || '—';
        }

        var leaveSection = detailModal.querySelector('[data-detail-leave-section]');
        if (leaveSection) {
            if (data.is_leave) {
                leaveSection.hidden = false;
                setText('[data-detail-leave-type]', data.leave_type_label);
                setText('[data-detail-leave-start]', data.leave_start_date);
                setText('[data-detail-leave-end]', data.leave_end_date);
                setText('[data-detail-leave-days]', data.leave_days != null ? String(data.leave_days) : '—');
            } else {
                leaveSection.hidden = true;
            }
        }

        var declineSection = detailModal.querySelector('[data-detail-decline-section]');
        if (declineSection) {
            if (data.status === 'declined' && data.decline_reason) {
                declineSection.hidden = false;
                setText('[data-detail-decline-reason]', data.decline_reason);
            } else {
                declineSection.hidden = true;
            }
        }

        var attachmentSection = detailModal.querySelector('[data-detail-attachment-section]');
        var attachmentLink = detailModal.querySelector('[data-detail-attachment-link]');
        var attachmentName = detailModal.querySelector('[data-detail-attachment-name]');
        var attachmentSub = detailModal.querySelector('[data-detail-attachment-sub]');
        var attachmentView = detailModal.querySelector('[data-detail-attachment-view]');
        if (attachmentSection) {
            if (data.has_attachment && data.attachment_url) {
                attachmentSection.hidden = false;
                currentAttachment = {
                    name: data.attachment_name || 'Supporting document',
                    url: data.attachment_url,
                    preview_url: data.attachment_preview_url || null,
                    mime: data.attachment_mime || '',
                    type_label: data.attachment_type_label || '',
                    size_label: data.attachment_size_label || '',
                    previewable: !!data.attachment_previewable,
                    preview_kind: data.attachment_preview_kind || null
                };
                if (attachmentName) {
                    attachmentName.textContent = currentAttachment.name;
                }
                if (attachmentSub) {
                    var subParts = [];
                    if (currentAttachment.type_label) {
                        subParts.push(currentAttachment.type_label);
                    }
                    if (currentAttachment.size_label) {
                        subParts.push(currentAttachment.size_label);
                    }
                    if (subParts.length) {
                        attachmentSub.textContent = subParts.join(' · ');
                        attachmentSub.hidden = false;
                    } else {
                        attachmentSub.textContent = '';
                        attachmentSub.hidden = true;
                    }
                }
                if (attachmentLink) {
                    attachmentLink.href = currentAttachment.url;
                    attachmentLink.setAttribute('download', currentAttachment.name);
                }
                if (attachmentView) {
                    // Always show View — opens preview or unsupported message.
                    attachmentView.hidden = false;
                }
            } else {
                attachmentSection.hidden = true;
                currentAttachment = null;
                if (attachmentView) {
                    attachmentView.hidden = true;
                }
            }
        }

        var reviewAttSection = detailModal.querySelector('[data-detail-review-attachment-section]');
        var reviewAttLink = detailModal.querySelector('[data-detail-review-attachment-link]');
        var reviewAttName = detailModal.querySelector('[data-detail-review-attachment-name]');
        var reviewAttSub = detailModal.querySelector('[data-detail-review-attachment-sub]');
        var reviewAttView = detailModal.querySelector('[data-detail-review-attachment-view]');
        if (reviewAttSection) {
            if (data.has_review_attachment && data.review_attachment_url) {
                reviewAttSection.hidden = false;
                currentReviewAttachment = {
                    name: data.review_attachment_name || 'HR supporting document',
                    url: data.review_attachment_url,
                    preview_url: data.review_attachment_preview_url || null,
                    mime: data.review_attachment_mime || '',
                    type_label: data.review_attachment_type_label || '',
                    size_label: data.review_attachment_size_label || '',
                    previewable: !!data.review_attachment_previewable,
                    preview_kind: data.review_attachment_preview_kind || null
                };
                if (reviewAttName) {
                    reviewAttName.textContent = currentReviewAttachment.name;
                }
                if (reviewAttSub) {
                    var rSub = [];
                    if (currentReviewAttachment.type_label) {
                        rSub.push(currentReviewAttachment.type_label);
                    }
                    if (currentReviewAttachment.size_label) {
                        rSub.push(currentReviewAttachment.size_label);
                    }
                    if (rSub.length) {
                        reviewAttSub.textContent = rSub.join(' · ');
                        reviewAttSub.hidden = false;
                    } else {
                        reviewAttSub.textContent = '';
                        reviewAttSub.hidden = true;
                    }
                }
                if (reviewAttLink) {
                    reviewAttLink.href = currentReviewAttachment.url;
                    reviewAttLink.setAttribute('download', currentReviewAttachment.name);
                }
                if (reviewAttView) {
                    reviewAttView.hidden = false;
                }
            } else {
                reviewAttSection.hidden = true;
                currentReviewAttachment = null;
                if (reviewAttView) {
                    reviewAttView.hidden = true;
                }
            }
        }

        var actions = detailModal.querySelector('[data-detail-actions]');
        var reviewActions = detailModal.querySelector('[data-detail-review-actions]');
        if (actions) {
            actions.hidden = false;
        }
        if (reviewActions) {
            reviewActions.hidden = !data.is_pending;
        }

        pendingActionId = Number(data.id) || 0;
        var txn = data.transaction_number ? String(data.transaction_number).trim() : '';
        pendingActionLabel = txn
            ? (txn + ' · ' + (data.employee_name || ''))
            : String(data.employee_name || '');
        pendingDeleteMeta = {
            txn: txn || '—',
            employee: data.employee_name || '—',
            type: data.request_type_label || '—'
        };
    }

    function loadDetail(id, options) {
        if (!detailBase || !id) {
            return;
        }
        options = options || {};
        var silent = !!options.silent;

        var url = detailBase.replace(/\/$/, '') + '/' + id;
        fetch(url, {
            method: 'GET',
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json'
            },
            credentials: 'same-origin'
        })
            .then(function (response) {
                return response.json().then(function (payload) {
                    if (!response.ok || !payload.ok) {
                        throw new Error((payload && payload.message) || 'Unable to load request.');
                    }
                    return payload.data;
                });
            })
            .then(function (data) {
                openDetailId = Number(data.id) || Number(id) || 0;
                populateDetail(data);
                if (!silent || !detailModal.classList.contains('is-open')) {
                    openGenericModal(detailModal);
                    window.setTimeout(function () {
                        var closeBtn = detailModal.querySelector('.request-detail-close');
                        focusEl(closeBtn || detailModal.querySelector('.request-detail-dialog'));
                    }, 30);
                }
            })
            .catch(function (err) {
                if (!silent) {
                    showToast(err.message || 'Unable to load request.', true);
                }
            });
    }

    function setModalSubmitting(modal, active, labelSel, loadingSel, submitSel) {
        isReviewSubmitting = active;
        var submitBtn = modal.querySelector(submitSel);
        var labelEl = modal.querySelector(labelSel);
        var loadingEl = modal.querySelector(loadingSel);
        var closeControls = modal.querySelectorAll(
            '[data-approve-confirm-close], [data-decline-confirm-close], [data-delete-confirm-close]'
        );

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

        var passwordInput = modal.querySelector('[data-delete-password]');
        var remarkInput = modal.querySelector('[data-delete-remark]');
        var reasonInput = modal.querySelector('[data-decline-reason]');
        var fileInputs = modal.querySelectorAll(
            '[data-approve-review-attachment], [data-decline-review-attachment]'
        );
        if (passwordInput) {
            passwordInput.disabled = active;
        }
        if (remarkInput) {
            remarkInput.disabled = active;
        }
        if (reasonInput) {
            reasonInput.disabled = active;
        }
        fileInputs.forEach(function (input) {
            input.disabled = active;
        });
    }

    function submitReview(action) {
        if (!pendingActionId || isReviewSubmitting) {
            return;
        }

        var isApprove = action === 'approve';
        var modal = isApprove ? approveModal : declineModal;
        var base = isApprove ? approveBase : declineBase;
        if (!base) {
            return;
        }

        setModalSubmitting(
            modal,
            true,
            isApprove ? '[data-approve-confirm-label]' : '[data-decline-confirm-label]',
            isApprove ? '[data-approve-confirm-loading]' : '[data-decline-confirm-loading]',
            isApprove ? '[data-approve-confirm-submit]' : '[data-decline-confirm-submit]'
        );

        var body = new FormData();
        body.append('_token', csrfToken);
        if (!isApprove) {
            var reasonEl = modal.querySelector('[data-decline-reason]');
            body.append('decline_reason', reasonEl ? String(reasonEl.value || '').trim() : '');
        }

        var fileInput = modal.querySelector(
            isApprove ? '[data-approve-review-attachment]' : '[data-decline-review-attachment]'
        );
        if (fileInput && fileInput.files && fileInput.files[0]) {
            body.append('review_attachment', fileInput.files[0], fileInput.files[0].name);
        }

        var url = base.replace(/\/$/, '') + '/' + pendingActionId;

        fetch(url, {
            method: 'POST',
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json'
            },
            credentials: 'same-origin',
            body: body
        })
            .then(function (response) {
                return response.text().then(function (text) {
                    var payload = null;
                    if (text) {
                        try {
                            payload = JSON.parse(text);
                        } catch (parseErr) {
                            throw new Error(
                                'Server returned an unexpected response. Please refresh the page and try again.'
                            );
                        }
                    }
                    if (!response.ok || !payload || payload.ok === false) {
                        throw new Error(
                            (payload && payload.message)
                                ? String(payload.message)
                                : 'Unable to update request status.'
                        );
                    }
                    return payload;
                });
            })
            .then(function (payload) {
                setModalSubmitting(
                    modal,
                    false,
                    isApprove ? '[data-approve-confirm-label]' : '[data-decline-confirm-label]',
                    isApprove ? '[data-approve-confirm-loading]' : '[data-decline-confirm-loading]',
                    isApprove ? '[data-approve-confirm-submit]' : '[data-decline-confirm-submit]'
                );
                isReviewSubmitting = false;
                modal.classList.remove('is-open');
                modal.setAttribute('aria-hidden', 'true');
                modal.hidden = true;

                if (detailModal) {
                    detailModal.classList.remove('is-open');
                    detailModal.setAttribute('aria-hidden', 'true');
                    detailModal.hidden = true;
                }
                openDetailId = 0;
                unlockPageScroll();
                showToast(payload.message || (isApprove ? 'Request approved successfully.' : 'Request declined successfully.'));
                loadResults(currentFilters({ page: getCurrentPageFromUrl() }));
            })
            .catch(function (err) {
                setModalSubmitting(
                    modal,
                    false,
                    isApprove ? '[data-approve-confirm-label]' : '[data-decline-confirm-label]',
                    isApprove ? '[data-approve-confirm-loading]' : '[data-decline-confirm-loading]',
                    isApprove ? '[data-approve-confirm-submit]' : '[data-decline-confirm-submit]'
                );
                isReviewSubmitting = false;
                showToast(err.message || 'Unable to update request status.', true);
            });
    }

    function getCurrentPageFromUrl() {
        try {
            var url = new URL(window.location.href);
            return parseInt(url.searchParams.get('page') || '1', 10) || 1;
        } catch (e) {
            return 1;
        }
    }

    function openApprove(id, label) {
        pendingActionId = id;
        pendingActionLabel = label || '';
        var subject = approveModal && approveModal.querySelector('[data-approve-confirm-subject]');
        var fileInput = approveModal && approveModal.querySelector('[data-approve-review-attachment]');
        if (subject) {
            if (pendingActionLabel) {
                subject.textContent = pendingActionLabel;
                subject.hidden = false;
            } else {
                subject.hidden = true;
            }
        }
        if (fileInput) {
            fileInput.value = '';
        }
        openGenericModal(approveModal);
    }

    function openDecline(id, label) {
        pendingActionId = id;
        pendingActionLabel = label || '';
        var subject = declineModal && declineModal.querySelector('[data-decline-confirm-subject]');
        var reason = declineModal && declineModal.querySelector('[data-decline-reason]');
        var fileInput = declineModal && declineModal.querySelector('[data-decline-review-attachment]');
        if (subject) {
            if (pendingActionLabel) {
                subject.textContent = pendingActionLabel;
                subject.hidden = false;
            } else {
                subject.hidden = true;
            }
        }
        if (reason) {
            reason.value = '';
        }
        if (fileInput) {
            fileInput.value = '';
        }
        openGenericModal(declineModal);
        window.setTimeout(function () {
            focusEl(reason);
        }, 40);
    }

    function openDelete(id, meta) {
        pendingActionId = id;
        meta = meta || {};
        pendingDeleteMeta = {
            txn: meta.txn || pendingDeleteMeta.txn || '—',
            employee: meta.employee || pendingDeleteMeta.employee || '—',
            type: meta.type || pendingDeleteMeta.type || '—'
        };
        pendingActionLabel = meta.label
            || ((pendingDeleteMeta.txn !== '—' ? pendingDeleteMeta.txn + ' · ' : '') + pendingDeleteMeta.employee);

        if (!deleteModal) {
            return;
        }

        var txnEl = deleteModal.querySelector('[data-delete-txn]');
        var empEl = deleteModal.querySelector('[data-delete-employee]');
        var typeEl = deleteModal.querySelector('[data-delete-type]');
        var passwordEl = deleteModal.querySelector('[data-delete-password]');
        var remarkEl = deleteModal.querySelector('[data-delete-remark]');
        var errorEl = deleteModal.querySelector('[data-delete-password-error]');

        if (txnEl) {
            txnEl.textContent = pendingDeleteMeta.txn || '—';
        }
        if (empEl) {
            empEl.textContent = pendingDeleteMeta.employee || '—';
        }
        if (typeEl) {
            typeEl.textContent = pendingDeleteMeta.type || '—';
        }
        if (passwordEl) {
            passwordEl.value = '';
            passwordEl.classList.remove('is-invalid');
        }
        if (remarkEl) {
            remarkEl.value = '';
        }
        if (errorEl) {
            errorEl.textContent = '';
            errorEl.hidden = true;
        }

        openGenericModal(deleteModal);
        window.setTimeout(function () {
            focusEl(passwordEl);
        }, 40);
    }

    function setDeletePasswordError(message) {
        if (!deleteModal) {
            return;
        }
        var errorEl = deleteModal.querySelector('[data-delete-password-error]');
        var passwordEl = deleteModal.querySelector('[data-delete-password]');
        if (errorEl) {
            if (message) {
                errorEl.textContent = message;
                errorEl.hidden = false;
            } else {
                errorEl.textContent = '';
                errorEl.hidden = true;
            }
        }
        if (passwordEl) {
            passwordEl.classList.toggle('is-invalid', !!message);
        }
    }

    function submitDelete() {
        if (!pendingActionId || isReviewSubmitting || !deleteModal || !deleteBase) {
            return;
        }

        var passwordEl = deleteModal.querySelector('[data-delete-password]');
        var remarkEl = deleteModal.querySelector('[data-delete-remark]');
        var password = passwordEl ? String(passwordEl.value || '') : '';

        if (!password) {
            setDeletePasswordError('Please enter your account password to confirm deletion.');
            focusEl(passwordEl);
            return;
        }

        setDeletePasswordError('');
        setModalSubmitting(
            deleteModal,
            true,
            '[data-delete-confirm-label]',
            '[data-delete-confirm-loading]',
            '[data-delete-confirm-submit]'
        );

        var body = new URLSearchParams();
        body.set('_token', csrfToken);
        body.set('password', password);
        body.set('admin_remark', remarkEl ? String(remarkEl.value || '').trim() : '');

        var url = deleteBase.replace(/\/$/, '') + '/' + pendingActionId;

        fetch(url, {
            method: 'POST',
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json',
                'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8'
            },
            credentials: 'same-origin',
            body: body.toString()
        })
            .then(function (response) {
                return response.text().then(function (text) {
                    var payload = null;
                    if (text) {
                        try {
                            payload = JSON.parse(text);
                        } catch (parseErr) {
                            throw new Error(
                                'Server returned an unexpected response. Please refresh the page and try again.'
                            );
                        }
                    }
                    if (!response.ok || !payload || payload.ok === false) {
                        var err = new Error(
                            (payload && payload.message)
                                ? String(payload.message)
                                : 'Unable to delete this request.'
                        );
                        err.code = payload && payload.code ? String(payload.code) : '';
                        throw err;
                    }
                    return payload;
                });
            })
            .then(function (payload) {
                setModalSubmitting(
                    deleteModal,
                    false,
                    '[data-delete-confirm-label]',
                    '[data-delete-confirm-loading]',
                    '[data-delete-confirm-submit]'
                );
                isReviewSubmitting = false;
                deleteModal.classList.remove('is-open');
                deleteModal.setAttribute('aria-hidden', 'true');
                deleteModal.hidden = true;

                if (detailModal) {
                    detailModal.classList.remove('is-open');
                    detailModal.setAttribute('aria-hidden', 'true');
                    detailModal.hidden = true;
                }
                openDetailId = 0;
                pendingActionId = 0;
                unlockPageScroll();
                showToast(payload.message || 'Request deleted successfully.');
                loadResults(currentFilters({ page: getCurrentPageFromUrl() }));
            })
            .catch(function (err) {
                setModalSubmitting(
                    deleteModal,
                    false,
                    '[data-delete-confirm-label]',
                    '[data-delete-confirm-loading]',
                    '[data-delete-confirm-submit]'
                );
                isReviewSubmitting = false;
                var message = err.message || 'Unable to delete this request.';
                if (err.code === 'password_invalid' || err.code === 'password_required') {
                    setDeletePasswordError(message);
                    focusEl(deleteModal.querySelector('[data-delete-password]'));
                } else {
                    showToast(message, true);
                }
            });
    }

    /* Filters */
    if (typeSelect) {
        typeSelect.addEventListener('change', function () {
            loadResults({ type: getTypeValue(), page: 1 });
        });
    }
    if (statusSelect) {
        statusSelect.addEventListener('change', function () {
            loadResults({ status: getStatusValue(), page: 1 });
        });
    }
    if (sortSelect) {
        sortSelect.addEventListener('change', function () {
            loadResults({ sort: getSortValue(), page: 1 });
        });
    }
    if (searchForm) {
        searchForm.addEventListener('submit', function (event) {
            event.preventDefault();
            loadResults({ search: getSearchValue(), page: 1 });
        });
    }

    /* Clicks: pagination, view, approve, decline, modal controls */
    root.addEventListener('click', function (event) {
        var pageLink = event.target.closest('.pagination-bar a[href]');
        if (pageLink && results && results.contains(pageLink)) {
            event.preventDefault();
            try {
                var href = pageLink.getAttribute('href') || '';
                var pageUrl = new URL(href, window.location.origin);
                loadResults({
                    search: pageUrl.searchParams.get('search') || getSearchValue(),
                    type: pageUrl.searchParams.get('type') || getTypeValue(),
                    status: pageUrl.searchParams.get('status') || getStatusValue(),
                    sort: pageUrl.searchParams.get('sort') || getSortValue(),
                    page: parseInt(pageUrl.searchParams.get('page') || '1', 10) || 1
                });
            } catch (e) {
                window.location.href = pageLink.href;
            }
            return;
        }

        var viewBtn = event.target.closest('[data-request-view]');
        if (viewBtn && root.contains(viewBtn)) {
            event.preventDefault();
            loadDetail(viewBtn.getAttribute('data-request-id'));
            return;
        }

        var approveBtn = event.target.closest('[data-request-approve]');
        if (approveBtn && root.contains(approveBtn)) {
            event.preventDefault();
            openApprove(
                parseInt(approveBtn.getAttribute('data-request-id') || '0', 10),
                approveBtn.getAttribute('data-request-label') || ''
            );
            return;
        }

        var declineBtn = event.target.closest('[data-request-decline]');
        if (declineBtn && root.contains(declineBtn)) {
            event.preventDefault();
            openDecline(
                parseInt(declineBtn.getAttribute('data-request-id') || '0', 10),
                declineBtn.getAttribute('data-request-label') || ''
            );
            return;
        }

        var deleteBtn = event.target.closest('[data-request-delete]');
        if (deleteBtn && root.contains(deleteBtn)) {
            event.preventDefault();
            openDelete(
                parseInt(deleteBtn.getAttribute('data-request-id') || '0', 10),
                {
                    txn: deleteBtn.getAttribute('data-request-txn') || '—',
                    employee: deleteBtn.getAttribute('data-request-employee') || '—',
                    type: deleteBtn.getAttribute('data-request-type') || '—',
                    label: deleteBtn.getAttribute('data-request-label') || ''
                }
            );
            return;
        }

        if (detailModal && event.target.closest('[data-request-detail-close]') && detailModal.contains(event.target.closest('[data-request-detail-close]'))) {
            event.preventDefault();
            closeGenericModal(detailModal);
            return;
        }

        var viewAttachmentBtn = event.target.closest('[data-detail-attachment-view]');
        if (viewAttachmentBtn && detailModal && detailModal.contains(viewAttachmentBtn)) {
            event.preventDefault();
            if (currentAttachment) {
                openAttachmentPreview(currentAttachment);
            }
            return;
        }

        var viewReviewAttachmentBtn = event.target.closest('[data-detail-review-attachment-view]');
        if (viewReviewAttachmentBtn && detailModal && detailModal.contains(viewReviewAttachmentBtn)) {
            event.preventDefault();
            if (currentReviewAttachment) {
                openAttachmentPreview(currentReviewAttachment);
            }
            return;
        }

        if (previewModal && event.target.closest('[data-attachment-preview-close]') && previewModal.contains(event.target.closest('[data-attachment-preview-close]'))) {
            event.preventDefault();
            closeGenericModal(previewModal);
            return;
        }

        var openApproveFromDetail = event.target.closest('[data-detail-open-approve]');
        if (openApproveFromDetail && detailModal && detailModal.contains(openApproveFromDetail)) {
            event.preventDefault();
            openApprove(pendingActionId, pendingActionLabel);
            return;
        }

        var openDeclineFromDetail = event.target.closest('[data-detail-open-decline]');
        if (openDeclineFromDetail && detailModal && detailModal.contains(openDeclineFromDetail)) {
            event.preventDefault();
            openDecline(pendingActionId, pendingActionLabel);
            return;
        }

        var openDeleteFromDetail = event.target.closest('[data-detail-open-delete]');
        if (openDeleteFromDetail && detailModal && detailModal.contains(openDeleteFromDetail)) {
            event.preventDefault();
            openDelete(pendingActionId, pendingDeleteMeta);
            return;
        }

        if (approveModal && event.target.closest('[data-approve-confirm-close]') && approveModal.contains(event.target.closest('[data-approve-confirm-close]'))) {
            event.preventDefault();
            closeGenericModal(approveModal);
            return;
        }
        if (approveModal && event.target.closest('[data-approve-confirm-submit]') && approveModal.contains(event.target.closest('[data-approve-confirm-submit]'))) {
            event.preventDefault();
            submitReview('approve');
            return;
        }

        if (declineModal && event.target.closest('[data-decline-confirm-close]') && declineModal.contains(event.target.closest('[data-decline-confirm-close]'))) {
            event.preventDefault();
            closeGenericModal(declineModal);
            return;
        }
        if (declineModal && event.target.closest('[data-decline-confirm-submit]') && declineModal.contains(event.target.closest('[data-decline-confirm-submit]'))) {
            event.preventDefault();
            submitReview('decline');
            return;
        }

        if (deleteModal && event.target.closest('[data-delete-confirm-close]') && deleteModal.contains(event.target.closest('[data-delete-confirm-close]'))) {
            event.preventDefault();
            closeGenericModal(deleteModal);
            return;
        }
        if (deleteModal && event.target.closest('[data-delete-confirm-submit]') && deleteModal.contains(event.target.closest('[data-delete-confirm-submit]'))) {
            event.preventDefault();
            submitDelete();
        }
    });

    document.addEventListener('keydown', function (event) {
        if (event.key === 'Enter' && deleteModal && deleteModal.classList.contains('is-open') && !isReviewSubmitting) {
            var target = event.target;
            if (target && target.matches && target.matches('[data-delete-password]')) {
                event.preventDefault();
                submitDelete();
                return;
            }
        }

        if (event.key !== 'Escape' || isReviewSubmitting) {
            return;
        }
        if (previewModal && previewModal.classList.contains('is-open')) {
            event.preventDefault();
            closeGenericModal(previewModal);
            return;
        }
        if (deleteModal && deleteModal.classList.contains('is-open')) {
            event.preventDefault();
            closeGenericModal(deleteModal);
            return;
        }
        if (approveModal && approveModal.classList.contains('is-open')) {
            event.preventDefault();
            closeGenericModal(approveModal);
            return;
        }
        if (declineModal && declineModal.classList.contains('is-open')) {
            event.preventDefault();
            closeGenericModal(declineModal);
            return;
        }
        if (detailModal && detailModal.classList.contains('is-open')) {
            event.preventDefault();
            closeGenericModal(detailModal);
        }
    });

    /* Realtime list sync */
    if (window.HrRealtime && realtimeUrl) {
        window.HrRealtime.poll({
            url: realtimeUrl,
            intervalMs: 4000,
            onChange: function (next, prev) {
                var message = '';
                if (prev) {
                    if ((next.latest_id || 0) > (prev.latest_id || 0)) {
                        message = 'New request received';
                    } else if ((next.pending_count || 0) < (prev.pending_count || 0)) {
                        message = 'A request was updated';
                    } else {
                        message = 'Requests list updated';
                    }
                }

                realtimeRefreshing = true;
                loadResults(currentFilters({ page: currentPage || getCurrentPageFromUrl() }));

                // Keep open detail modal in sync (status / remarks / attachment)
                if (openDetailId > 0 && detailModal && detailModal.classList.contains('is-open')) {
                    loadDetail(openDetailId, { silent: true });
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
                loadDetail(deepId);
            }, 120);
        }
    } catch (e) {
        // ignore
    }
})();
