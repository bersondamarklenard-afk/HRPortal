(function () {
    'use strict';

    var root = document.querySelector('[data-admin-root]');
    if (!root) {
        return;
    }

    var csrf = root.getAttribute('data-csrf') || '';
    var baseUrl = root.getAttribute('data-base-url') || '';
    var storeAdminUrl = root.getAttribute('data-store-admin-url') || '';
    var updateAdminUrl = root.getAttribute('data-update-admin-url') || '';
    var deleteAdminUrl = root.getAttribute('data-delete-admin-url') || '';
    var storeDeptUrl = root.getAttribute('data-store-dept-url') || '';
    var updateDeptUrl = root.getAttribute('data-update-dept-url') || '';
    var deleteDeptUrl = root.getAttribute('data-delete-dept-url') || '';
    var candidatesUrl = root.getAttribute('data-hrmo-candidates-url') || '';

    var candidates = parseCandidates(root.getAttribute('data-hrmo-candidates'));

    var adminsResults = root.querySelector('[data-admins-results]');
    var deptsResults = root.querySelector('[data-depts-results]');
    var adminSearchInput = root.querySelector('[data-admin-search]');
    var deptSearchInput = root.querySelector('[data-dept-search]');
    var adminSearchForm = root.querySelector('[data-admin-search-form]');
    var deptSearchForm = root.querySelector('[data-dept-search-form]');
    var toastEl = root.querySelector('[data-admin-toast]');

    var adminFormModal = root.querySelector('[data-admin-form-modal]');
    var deptFormModal = root.querySelector('[data-dept-form-modal]');
    var deleteModal = root.querySelector('[data-admin-delete-modal]');

    var scrollLocked = false;
    var toastTimer = null;
    var isSubmitting = false;
    var deleteTarget = null; // { type: 'admin'|'dept', id, name }
    var pickerOpen = false;
    var highlightedIndex = -1;

    function parseCandidates(raw) {
        if (!raw) {
            return [];
        }
        try {
            var parsed = JSON.parse(raw);
            return Array.isArray(parsed) ? parsed : [];
        } catch (e) {
            return [];
        }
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
        modal.classList.remove('is-open');
        modal.setAttribute('aria-hidden', 'true');
        window.setTimeout(function () {
            if (!modal.classList.contains('is-open')) {
                modal.hidden = true;
            }
        }, 220);
        if (
            (!adminFormModal || !adminFormModal.classList.contains('is-open')) &&
            (!deptFormModal || !deptFormModal.classList.contains('is-open')) &&
            (!deleteModal || !deleteModal.classList.contains('is-open'))
        ) {
            unlockScroll();
        }
    }

    function activeTab() {
        var active = root.querySelector('.admin-manage-tab.is-active');
        return active ? (active.getAttribute('data-admin-tab') || 'admins') : 'admins';
    }

    function switchTab(tab) {
        tab = tab === 'departments' ? 'departments' : 'admins';
        root.querySelectorAll('[data-admin-tab]').forEach(function (btn) {
            var on = btn.getAttribute('data-admin-tab') === tab;
            btn.classList.toggle('is-active', on);
            btn.setAttribute('aria-selected', on ? 'true' : 'false');
        });
        root.querySelectorAll('[data-admin-panel]').forEach(function (panel) {
            var on = panel.getAttribute('data-admin-panel') === tab;
            panel.classList.toggle('is-active', on);
            panel.hidden = !on;
        });
        try {
            var url = new URL(window.location.href);
            url.searchParams.set('tab', tab);
            url.searchParams.delete('page');
            window.history.replaceState({}, '', url.toString());
        } catch (e) {
            // ignore
        }
    }

    function loadPartial(which, page) {
        page = page || 1;
        var params = new URLSearchParams();
        params.set('partial', which);
        params.set('tab', which === 'departments' ? 'departments' : 'admins');
        if (which === 'admins') {
            var aSearch = adminSearchInput ? String(adminSearchInput.value || '').trim() : '';
            if (aSearch) {
                params.set('admin_search', aSearch);
            }
        } else {
            var dSearch = deptSearchInput ? String(deptSearchInput.value || '').trim() : '';
            if (dSearch) {
                params.set('dept_search', dSearch);
            }
        }
        if (page > 1) {
            params.set('page', String(page));
        }

        var target = which === 'departments' ? deptsResults : adminsResults;
        if (!target || !baseUrl) {
            return;
        }

        target.classList.add('is-loading');
        var url = baseUrl + (baseUrl.indexOf('?') === -1 ? '?' : '&') + params.toString();

        fetch(url, {
            method: 'GET',
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'text/html'
            },
            credentials: 'same-origin'
        })
            .then(function (res) {
                if (!res.ok) {
                    throw new Error('Load failed');
                }
                return res.text();
            })
            .then(function (html) {
                target.innerHTML = html;
                try {
                    var browserUrl = new URL(window.location.href);
                    browserUrl.searchParams.set('tab', which === 'departments' ? 'departments' : 'admins');
                    if (which === 'admins') {
                        var s = adminSearchInput ? String(adminSearchInput.value || '').trim() : '';
                        if (s) {
                            browserUrl.searchParams.set('admin_search', s);
                        } else {
                            browserUrl.searchParams.delete('admin_search');
                        }
                    } else {
                        var ds = deptSearchInput ? String(deptSearchInput.value || '').trim() : '';
                        if (ds) {
                            browserUrl.searchParams.set('dept_search', ds);
                        } else {
                            browserUrl.searchParams.delete('dept_search');
                        }
                    }
                    if (page > 1) {
                        browserUrl.searchParams.set('page', String(page));
                    } else {
                        browserUrl.searchParams.delete('page');
                    }
                    window.history.replaceState({}, '', browserUrl.toString());
                } catch (e) {
                    // ignore
                }
            })
            .catch(function () {
                window.location.href = baseUrl + '?' + params.toString().replace('partial=admins&', '').replace('partial=departments&', '').replace('partial=admins', '').replace('partial=departments', '');
            })
            .finally(function () {
                target.classList.remove('is-loading');
            });
    }

    function postForm(url, body) {
        body.set('_token', csrf);
        return fetch(url, {
            method: 'POST',
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json',
                'Content-Type': 'application/x-www-form-urlencoded'
            },
            credentials: 'same-origin',
            body: body.toString()
        }).then(function (res) {
            return res.json().then(function (payload) {
                if (!res.ok || !payload.ok) {
                    throw new Error((payload && payload.message) || 'Request failed.');
                }
                return payload;
            });
        });
    }

    function refreshCandidates() {
        if (!candidatesUrl) {
            return Promise.resolve(candidates);
        }

        return fetch(candidatesUrl, {
            method: 'GET',
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json'
            },
            credentials: 'same-origin'
        })
            .then(function (res) {
                if (!res.ok) {
                    throw new Error('Unable to load employees');
                }
                return res.json();
            })
            .then(function (payload) {
                candidates = Array.isArray(payload.items) ? payload.items : [];
                return candidates;
            })
            .catch(function () {
                return candidates;
            });
    }

    function adminFormEls() {
        return {
            form: adminFormModal && adminFormModal.querySelector('[data-admin-form]'),
            title: adminFormModal && adminFormModal.querySelector('[data-admin-form-title]'),
            idField: adminFormModal && adminFormModal.querySelector('[data-admin-field-id]'),
            employeeIdField: adminFormModal && adminFormModal.querySelector('[data-admin-field-employee-id]'),
            createSection: adminFormModal && adminFormModal.querySelector('[data-admin-create-section]'),
            editSection: adminFormModal && adminFormModal.querySelector('[data-admin-edit-section]'),
            nameField: adminFormModal && adminFormModal.querySelector('[data-admin-field-name]'),
            emailField: adminFormModal && adminFormModal.querySelector('[data-admin-field-email]'),
            passField: adminFormModal && adminFormModal.querySelector('[data-admin-field-password]'),
            activeField: adminFormModal && adminFormModal.querySelector('[data-admin-field-active]'),
            namePreview: adminFormModal && adminFormModal.querySelector('[data-admin-field-name-preview]'),
            emailPreview: adminFormModal && adminFormModal.querySelector('[data-admin-field-email-preview]'),
            empNumberField: adminFormModal && adminFormModal.querySelector('[data-admin-field-employee-number]'),
            passCreate: adminFormModal && adminFormModal.querySelector('[data-admin-field-password-create]'),
            activeCreate: adminFormModal && adminFormModal.querySelector('[data-admin-field-active-create]'),
            searchInput: adminFormModal && adminFormModal.querySelector('[data-admin-employee-search]'),
            listEl: adminFormModal && adminFormModal.querySelector('[data-admin-employee-list]'),
            emptyEl: adminFormModal && adminFormModal.querySelector('[data-admin-employee-empty]'),
            hintEl: adminFormModal && adminFormModal.querySelector('[data-admin-employee-hint]'),
            previewFields: adminFormModal ? adminFormModal.querySelectorAll('[data-admin-preview-fields]') : [],
            createExtras: adminFormModal ? adminFormModal.querySelectorAll('[data-admin-create-extra]') : [],
            pickerWrap: adminFormModal && adminFormModal.querySelector('[data-admin-employee-picker]'),
            err: adminFormModal && adminFormModal.querySelector('[data-admin-form-error]'),
            submitLabel: adminFormModal && adminFormModal.querySelector('[data-admin-form-submit-label]'),
            submitBtn: adminFormModal && adminFormModal.querySelector('[data-admin-form-submit]')
        };
    }

    function setPreviewFields(els, visible) {
        els.previewFields.forEach(function (node) {
            node.hidden = !visible;
        });
    }

    function clearEmployeeSelection(els) {
        if (els.employeeIdField) {
            els.employeeIdField.value = '';
        }
        if (els.namePreview) {
            els.namePreview.value = '';
        }
        if (els.emailPreview) {
            els.emailPreview.value = '';
        }
        if (els.empNumberField) {
            els.empNumberField.value = '';
        }
        setPreviewFields(els, false);
        if (els.searchInput) {
            els.searchInput.value = '';
            els.searchInput.removeAttribute('data-selected-label');
        }
        closePicker(els);
    }

    function selectEmployee(els, item) {
        if (!item) {
            return;
        }
        if (els.employeeIdField) {
            els.employeeIdField.value = String(item.id || '');
        }
        if (els.namePreview) {
            els.namePreview.value = item.full_name || '';
        }
        if (els.emailPreview) {
            els.emailPreview.value = item.email || '';
        }
        if (els.empNumberField) {
            els.empNumberField.value = item.employee_number || '—';
        }
        if (els.searchInput) {
            var label = formatCandidateLabel(item);
            els.searchInput.value = label;
            els.searchInput.setAttribute('data-selected-label', label);
        }
        setPreviewFields(els, true);
        closePicker(els);
    }

    function formatCandidateLabel(item) {
        var name = item.full_name || 'Employee';
        var number = item.employee_number ? ' · ' + item.employee_number : '';
        return name + number;
    }

    function filterCandidates(query) {
        var q = String(query || '').trim().toLowerCase();
        if (!q) {
            return candidates.slice();
        }
        return candidates.filter(function (item) {
            var hay = [
                item.full_name,
                item.email,
                item.employee_number,
                item.first_name,
                item.last_name
            ].join(' ').toLowerCase();
            return hay.indexOf(q) !== -1;
        });
    }

    function closePicker(els) {
        pickerOpen = false;
        highlightedIndex = -1;
        if (els.listEl) {
            els.listEl.hidden = true;
            els.listEl.innerHTML = '';
        }
        if (els.searchInput) {
            els.searchInput.setAttribute('aria-expanded', 'false');
        }
    }

    function renderPickerList(els, items) {
        if (!els.listEl) {
            return;
        }
        els.listEl.innerHTML = '';
        if (!items.length) {
            var empty = document.createElement('li');
            empty.className = 'admin-employee-picker-empty';
            empty.textContent = 'No matching HRMO employees.';
            empty.setAttribute('role', 'presentation');
            els.listEl.appendChild(empty);
            els.listEl.hidden = false;
            pickerOpen = true;
            if (els.searchInput) {
                els.searchInput.setAttribute('aria-expanded', 'true');
            }
            return;
        }

        items.forEach(function (item, index) {
            var li = document.createElement('li');
            li.className = 'admin-employee-picker-option';
            li.setAttribute('role', 'option');
            li.setAttribute('data-index', String(index));
            li.setAttribute('data-id', String(item.id));
            li.innerHTML =
                '<span class="admin-employee-picker-name">' + escapeHtml(item.full_name || 'Employee') + '</span>' +
                '<span class="admin-employee-picker-meta">' +
                escapeHtml(item.employee_number || '—') +
                (item.email ? ' · ' + escapeHtml(item.email) : '') +
                '</span>';
            li.addEventListener('mousedown', function (event) {
                event.preventDefault();
                selectEmployee(els, item);
            });
            els.listEl.appendChild(li);
        });

        els.listEl.hidden = false;
        pickerOpen = true;
        if (els.searchInput) {
            els.searchInput.setAttribute('aria-expanded', 'true');
        }
        setHighlighted(els, 0);
    }

    function setHighlighted(els, index) {
        if (!els.listEl) {
            return;
        }
        var options = els.listEl.querySelectorAll('.admin-employee-picker-option');
        if (!options.length) {
            highlightedIndex = -1;
            return;
        }
        if (index < 0) {
            index = options.length - 1;
        }
        if (index >= options.length) {
            index = 0;
        }
        highlightedIndex = index;
        options.forEach(function (opt, i) {
            opt.classList.toggle('is-active', i === highlightedIndex);
            if (i === highlightedIndex) {
                opt.setAttribute('aria-selected', 'true');
                if (typeof opt.scrollIntoView === 'function') {
                    opt.scrollIntoView({ block: 'nearest' });
                }
            } else {
                opt.removeAttribute('aria-selected');
            }
        });
    }

    function openPicker(els) {
        if (candidates.length === 0) {
            closePicker(els);
            return;
        }
        var query = els.searchInput ? els.searchInput.value : '';
        var selectedLabel = els.searchInput ? els.searchInput.getAttribute('data-selected-label') : '';
        if (selectedLabel && query === selectedLabel) {
            query = '';
        }
        renderPickerList(els, filterCandidates(query));
    }

    function escapeHtml(value) {
        return String(value)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    }

    function updateCreateEmptyState(els) {
        var hasCandidates = candidates.length > 0;
        if (els.emptyEl) {
            els.emptyEl.hidden = hasCandidates;
        }
        if (els.hintEl) {
            els.hintEl.hidden = !hasCandidates;
        }
        if (els.pickerWrap) {
            var picker = els.pickerWrap.querySelector('.admin-employee-picker');
            if (picker) {
                picker.hidden = !hasCandidates;
                picker.classList.toggle('is-disabled', !hasCandidates);
            }
        }
        els.createExtras.forEach(function (node) {
            node.hidden = !hasCandidates;
        });
        if (els.searchInput) {
            els.searchInput.disabled = !hasCandidates;
            els.searchInput.placeholder = hasCandidates
                ? 'Search by name, email, or employee ID…'
                : 'No eligible employees available';
        }
        if (els.submitBtn) {
            els.submitBtn.disabled = !hasCandidates;
        }
        if (!hasCandidates) {
            clearEmployeeSelection(els);
        }
    }

    function bindEmployeePicker(els) {
        if (!els.searchInput || els.searchInput.getAttribute('data-bound') === '1') {
            return;
        }
        els.searchInput.setAttribute('data-bound', '1');

        els.searchInput.addEventListener('focus', function () {
            if (candidates.length) {
                openPicker(els);
            }
        });

        els.searchInput.addEventListener('input', function () {
            if (els.employeeIdField && els.employeeIdField.value) {
                var selectedLabel = els.searchInput.getAttribute('data-selected-label') || '';
                if (els.searchInput.value !== selectedLabel) {
                    els.employeeIdField.value = '';
                    setPreviewFields(els, false);
                    if (els.namePreview) {
                        els.namePreview.value = '';
                    }
                    if (els.emailPreview) {
                        els.emailPreview.value = '';
                    }
                    if (els.empNumberField) {
                        els.empNumberField.value = '';
                    }
                    els.searchInput.removeAttribute('data-selected-label');
                }
            }
            openPicker(els);
        });

        els.searchInput.addEventListener('keydown', function (event) {
            if (!pickerOpen && (event.key === 'ArrowDown' || event.key === 'ArrowUp')) {
                openPicker(els);
                event.preventDefault();
                return;
            }
            if (!pickerOpen) {
                return;
            }
            if (event.key === 'ArrowDown') {
                event.preventDefault();
                setHighlighted(els, highlightedIndex + 1);
            } else if (event.key === 'ArrowUp') {
                event.preventDefault();
                setHighlighted(els, highlightedIndex - 1);
            } else if (event.key === 'Enter') {
                var options = els.listEl ? els.listEl.querySelectorAll('.admin-employee-picker-option') : [];
                if (options.length && highlightedIndex >= 0 && options[highlightedIndex]) {
                    event.preventDefault();
                    var id = parseInt(options[highlightedIndex].getAttribute('data-id') || '0', 10);
                    var item = candidates.find(function (c) {
                        return Number(c.id) === id;
                    });
                    if (item) {
                        selectEmployee(els, item);
                    }
                }
            } else if (event.key === 'Escape') {
                event.preventDefault();
                closePicker(els);
            }
        });

        els.searchInput.addEventListener('blur', function () {
            window.setTimeout(function () {
                closePicker(els);
            }, 120);
        });
    }

    /* Tabs */
    root.addEventListener('click', function (event) {
        var tabBtn = event.target.closest('[data-admin-tab]');
        if (tabBtn && root.contains(tabBtn)) {
            event.preventDefault();
            switchTab(tabBtn.getAttribute('data-admin-tab'));
            return;
        }

        /* Admin create */
        if (event.target.closest('[data-admin-open-create]') && root.contains(event.target.closest('[data-admin-open-create]'))) {
            event.preventDefault();
            openAdminForm(null);
            return;
        }

        /* Dept create */
        if (event.target.closest('[data-dept-open-create]') && root.contains(event.target.closest('[data-dept-open-create]'))) {
            event.preventDefault();
            openDeptForm(null);
            return;
        }

        /* Admin edit */
        var adminEdit = event.target.closest('[data-admin-edit]');
        if (adminEdit && root.contains(adminEdit)) {
            if (adminEdit.disabled || adminEdit.hasAttribute('data-admin-edit-locked')) {
                return;
            }
            if (adminEdit.getAttribute('data-is-primary') === '1') {
                showToast('The Primary Administrator account cannot be modified.', true);
                return;
            }
            event.preventDefault();
            openAdminForm({
                id: adminEdit.getAttribute('data-id'),
                name: adminEdit.getAttribute('data-name'),
                email: adminEdit.getAttribute('data-email'),
                active: adminEdit.getAttribute('data-active') === '1',
                isSelf: adminEdit.getAttribute('data-is-self') === '1',
                isPrimary: false
            });
            return;
        }

        /* Dept edit */
        var deptEdit = event.target.closest('[data-dept-edit]');
        if (deptEdit && root.contains(deptEdit)) {
            event.preventDefault();
            openDeptForm({
                id: deptEdit.getAttribute('data-id'),
                name: deptEdit.getAttribute('data-name'),
                code: deptEdit.getAttribute('data-code')
            });
            return;
        }

        /* Delete triggers */
        var adminDel = event.target.closest('[data-admin-delete]');
        if (adminDel && root.contains(adminDel)) {
            if (adminDel.disabled || adminDel.hasAttribute('data-admin-delete-locked')) {
                return;
            }
            event.preventDefault();
            openDelete('admin', {
                id: adminDel.getAttribute('data-id'),
                name: adminDel.getAttribute('data-name') || '',
                email: adminDel.getAttribute('data-email') || '',
                position: adminDel.getAttribute('data-position') || ''
            });
            return;
        }
        var deptDel = event.target.closest('[data-dept-delete]');
        if (deptDel && root.contains(deptDel)) {
            event.preventDefault();
            openDelete('dept', {
                id: deptDel.getAttribute('data-id'),
                name: deptDel.getAttribute('data-name') || ''
            });
            return;
        }

        /* Modal closes */
        if (event.target.closest('[data-admin-form-close]') && adminFormModal && adminFormModal.contains(event.target.closest('[data-admin-form-close]'))) {
            event.preventDefault();
            closeModal(adminFormModal);
            return;
        }
        if (event.target.closest('[data-dept-form-close]') && deptFormModal && deptFormModal.contains(event.target.closest('[data-dept-form-close]'))) {
            event.preventDefault();
            closeModal(deptFormModal);
            return;
        }
        if (event.target.closest('[data-admin-delete-close]') && deleteModal && deleteModal.contains(event.target.closest('[data-admin-delete-close]'))) {
            event.preventDefault();
            closeModal(deleteModal);
            deleteTarget = null;
            resetDeleteModalUi();
            return;
        }
        if (event.target.closest('[data-admin-delete-submit]') && deleteModal && deleteModal.contains(event.target.closest('[data-admin-delete-submit]'))) {
            event.preventDefault();
            submitDelete();
            return;
        }

        /* Pagination */
        var pageLink = event.target.closest('.pagination-bar a[href]');
        if (pageLink && (adminsResults && adminsResults.contains(pageLink) || deptsResults && deptsResults.contains(pageLink))) {
            event.preventDefault();
            try {
                var href = pageLink.getAttribute('href') || '';
                var pageUrl = new URL(href, window.location.origin);
                var page = parseInt(pageUrl.searchParams.get('page') || '1', 10) || 1;
                var which = activeTab() === 'departments' ? 'departments' : 'admins';
                loadPartial(which === 'departments' ? 'departments' : 'admins', page);
            } catch (e) {
                window.location.href = pageLink.href;
            }
        }
    });

    function openAdminForm(data) {
        if (!adminFormModal) {
            return;
        }
        var els = adminFormEls();
        if (els.err) {
            els.err.hidden = true;
            els.err.textContent = '';
        }

        if (data && data.id) {
            if (els.title) {
                els.title.textContent = 'Edit Administrator';
            }
            if (els.submitLabel) {
                els.submitLabel.textContent = 'Update Administrator';
            }
            if (els.createSection) {
                els.createSection.hidden = true;
            }
            if (els.editSection) {
                els.editSection.hidden = false;
            }
            if (els.idField) {
                els.idField.value = data.id;
            }
            if (els.employeeIdField) {
                els.employeeIdField.value = '';
            }
            if (els.nameField) {
                els.nameField.value = data.name || '';
                els.nameField.required = true;
            }
            if (els.emailField) {
                els.emailField.value = data.email || '';
                els.emailField.required = true;
                els.emailField.readOnly = !!data.isPrimary;
                els.emailField.classList.toggle('admin-form-readonly', !!data.isPrimary);
            }
            if (els.passField) {
                els.passField.value = '';
                els.passField.required = false;
            }
            if (els.activeField) {
                els.activeField.checked = !!data.active;
                els.activeField.disabled = !!data.isSelf || !!data.isPrimary;
            }
            if (els.submitBtn) {
                els.submitBtn.disabled = false;
            }
            openModal(adminFormModal);
            window.setTimeout(function () {
                if (els.nameField) {
                    els.nameField.focus();
                }
            }, 40);
            return;
        }

        // Create mode — select HRMO employee
        if (els.title) {
            els.title.textContent = 'Add Administrator';
        }
        if (els.submitLabel) {
            els.submitLabel.textContent = 'Grant Administrator Access';
        }
        if (els.createSection) {
            els.createSection.hidden = false;
        }
        if (els.editSection) {
            els.editSection.hidden = true;
        }
        if (els.idField) {
            els.idField.value = '';
        }
        if (els.nameField) {
            els.nameField.required = false;
            els.nameField.value = '';
        }
        if (els.emailField) {
            els.emailField.required = false;
            els.emailField.value = '';
            els.emailField.readOnly = false;
            els.emailField.classList.remove('admin-form-readonly');
        }
        if (els.activeField) {
            els.activeField.disabled = false;
        }
        if (els.passCreate) {
            els.passCreate.value = '';
        }
        if (els.activeCreate) {
            els.activeCreate.checked = true;
        }
        clearEmployeeSelection(els);
        bindEmployeePicker(els);
        updateCreateEmptyState(els);

        openModal(adminFormModal);

        refreshCandidates().then(function () {
            if (!adminFormModal.classList.contains('is-open')) {
                return;
            }
            updateCreateEmptyState(els);
            window.setTimeout(function () {
                if (els.searchInput && !els.searchInput.disabled) {
                    els.searchInput.focus();
                }
            }, 40);
        });
    }

    function openDeptForm(data) {
        if (!deptFormModal) {
            return;
        }
        var title = deptFormModal.querySelector('[data-dept-form-title]');
        var idField = deptFormModal.querySelector('[data-dept-field-id]');
        var nameField = deptFormModal.querySelector('[data-dept-field-name]');
        var codeField = deptFormModal.querySelector('[data-dept-field-code]');
        var err = deptFormModal.querySelector('[data-dept-form-error]');
        var submitLabel = deptFormModal.querySelector('[data-dept-form-submit-label]');

        if (err) {
            err.hidden = true;
            err.textContent = '';
        }

        if (data && data.id) {
            if (title) {
                title.textContent = 'Edit Department';
            }
            if (submitLabel) {
                submitLabel.textContent = 'Update Department';
            }
            if (idField) {
                idField.value = data.id;
            }
            if (nameField) {
                nameField.value = data.name || '';
            }
            if (codeField) {
                codeField.value = data.code || '';
            }
        } else {
            if (title) {
                title.textContent = 'Add Department';
            }
            if (submitLabel) {
                submitLabel.textContent = 'Save Department';
            }
            if (idField) {
                idField.value = '';
            }
            if (nameField) {
                nameField.value = '';
            }
            if (codeField) {
                codeField.value = '';
            }
        }

        openModal(deptFormModal);
        window.setTimeout(function () {
            if (nameField) {
                nameField.focus();
            }
        }, 40);
    }

    function resetDeleteModalUi() {
        if (!deleteModal) {
            return;
        }
        var passwordEl = deleteModal.querySelector('[data-admin-delete-password]');
        var emailEl = deleteModal.querySelector('[data-admin-delete-confirm-email]');
        var errorEl = deleteModal.querySelector('[data-admin-delete-password-error]');
        var details = deleteModal.querySelector('[data-admin-delete-details]');
        var subject = deleteModal.querySelector('[data-admin-delete-subject]');
        if (passwordEl) {
            passwordEl.value = '';
            passwordEl.classList.remove('is-invalid');
        }
        if (emailEl) {
            emailEl.value = '';
            emailEl.classList.remove('is-invalid');
        }
        if (errorEl) {
            errorEl.hidden = true;
            errorEl.textContent = '';
        }
        if (details) {
            details.hidden = true;
        }
        if (subject) {
            subject.hidden = true;
            subject.textContent = '';
        }
    }

    function openDelete(type, data) {
        data = data || {};
        deleteTarget = {
            type: type,
            id: data.id || '',
            name: data.name || '',
            email: data.email || '',
            position: data.position || ''
        };

        resetDeleteModalUi();

        var title = deleteModal.querySelector('[data-admin-delete-title]');
        var message = deleteModal.querySelector('[data-admin-delete-message]');
        var subject = deleteModal.querySelector('[data-admin-delete-subject]');
        var details = deleteModal.querySelector('[data-admin-delete-details]');
        var submitLabel = deleteModal.querySelector('[data-admin-delete-label]');

        if (type === 'admin') {
            if (title) {
                title.textContent = 'Delete Administrator?';
            }
            if (message) {
                message.textContent =
                    'This action cannot be undone. Deleting this administrator will permanently remove their Administrator access.';
            }
            if (details) {
                details.hidden = false;
            }
            var nameEl = deleteModal.querySelector('[data-admin-delete-name]');
            var emailEl = deleteModal.querySelector('[data-admin-delete-email]');
            var positionEl = deleteModal.querySelector('[data-admin-delete-position]');
            var positionRow = deleteModal.querySelector('[data-admin-delete-position-row]');
            if (nameEl) {
                nameEl.textContent = deleteTarget.name || '—';
            }
            if (emailEl) {
                emailEl.textContent = deleteTarget.email || '—';
            }
            if (positionEl && positionRow) {
                if (deleteTarget.position) {
                    positionEl.textContent = deleteTarget.position;
                    positionRow.hidden = false;
                } else {
                    positionEl.textContent = '—';
                    positionRow.hidden = true;
                }
            }
            if (submitLabel) {
                submitLabel.innerHTML =
                    '<i class="bi bi-trash" aria-hidden="true"></i> Delete permanently';
            }
            openModal(deleteModal);
            window.setTimeout(function () {
                var passwordEl = deleteModal.querySelector('[data-admin-delete-password]');
                if (passwordEl) {
                    passwordEl.focus();
                }
            }, 40);
            return;
        }

        if (title) {
            title.textContent = 'Delete Department?';
        }
        if (message) {
            message.textContent =
                'This department will be permanently removed. Employees currently assigned to it must be reassigned first.';
        }
        if (details) {
            details.hidden = true;
        }
        if (subject) {
            if (deleteTarget.name) {
                subject.textContent = deleteTarget.name;
                subject.hidden = false;
            } else {
                subject.hidden = true;
            }
        }
        if (submitLabel) {
            submitLabel.innerHTML =
                '<i class="bi bi-trash" aria-hidden="true"></i> Delete';
        }
        openModal(deleteModal);
    }

    function setDeletePasswordError(text) {
        var errorEl = deleteModal && deleteModal.querySelector('[data-admin-delete-password-error]');
        var passwordEl = deleteModal && deleteModal.querySelector('[data-admin-delete-password]');
        var emailEl = deleteModal && deleteModal.querySelector('[data-admin-delete-confirm-email]');
        if (errorEl) {
            if (text) {
                errorEl.textContent = text;
                errorEl.hidden = false;
            } else {
                errorEl.textContent = '';
                errorEl.hidden = true;
            }
        }
        if (passwordEl) {
            passwordEl.classList.toggle('is-invalid', !!text);
        }
        if (emailEl) {
            emailEl.classList.toggle('is-invalid', !!text);
        }
    }

    function submitDelete() {
        if (!deleteTarget || isSubmitting) {
            return;
        }

        var body = new URLSearchParams();
        if (deleteTarget.type === 'admin') {
            var passwordEl = deleteModal.querySelector('[data-admin-delete-password]');
            var emailEl = deleteModal.querySelector('[data-admin-delete-confirm-email]');
            var password = passwordEl ? String(passwordEl.value || '') : '';
            var confirmEmail = emailEl ? String(emailEl.value || '').trim() : '';
            if (!password && !confirmEmail) {
                setDeletePasswordError(
                    'Enter your HR Portal password, or type your account email to confirm.'
                );
                if (passwordEl) {
                    passwordEl.focus();
                }
                return;
            }
            if (password) {
                body.set('password', password);
            }
            if (confirmEmail) {
                body.set('confirm_email', confirmEmail);
            }
            setDeletePasswordError('');
        }

        isSubmitting = true;
        var label = deleteModal.querySelector('[data-admin-delete-label]');
        var loading = deleteModal.querySelector('[data-admin-delete-loading]');
        var btn = deleteModal.querySelector('[data-admin-delete-submit]');
        if (label) {
            label.hidden = true;
        }
        if (loading) {
            loading.hidden = false;
        }
        if (btn) {
            btn.disabled = true;
        }

        var url = deleteTarget.type === 'dept'
            ? (deleteDeptUrl.replace(/\/$/, '') + '/' + deleteTarget.id)
            : (deleteAdminUrl.replace(/\/$/, '') + '/' + deleteTarget.id);

        postForm(url, body)
            .then(function (payload) {
                showToast(payload.message || 'Deleted successfully.');
                closeModal(deleteModal);
                deleteTarget = null;
                resetDeleteModalUi();
                loadPartial(activeTab() === 'departments' ? 'departments' : 'admins', 1);
                if (url.indexOf('admins') !== -1) {
                    refreshCandidates();
                }
            })
            .catch(function (err) {
                var msg = err.message || 'Unable to delete.';
                if (deleteTarget && deleteTarget.type === 'admin') {
                    setDeletePasswordError(msg);
                    var passwordInput = deleteModal.querySelector('[data-admin-delete-password]');
                    var emailInput = deleteModal.querySelector('[data-admin-delete-confirm-email]');
                    if (passwordInput && passwordInput.value) {
                        passwordInput.focus();
                        passwordInput.select();
                    } else if (emailInput) {
                        emailInput.focus();
                        emailInput.select();
                    }
                } else {
                    showToast(msg, true);
                }
            })
            .finally(function () {
                isSubmitting = false;
                if (label) {
                    label.hidden = false;
                }
                if (loading) {
                    loading.hidden = true;
                }
                if (btn) {
                    btn.disabled = false;
                }
            });
    }

    if (adminSearchForm) {
        adminSearchForm.addEventListener('submit', function (e) {
            e.preventDefault();
            switchTab('admins');
            loadPartial('admins', 1);
        });
    }
    if (deptSearchForm) {
        deptSearchForm.addEventListener('submit', function (e) {
            e.preventDefault();
            switchTab('departments');
            loadPartial('departments', 1);
        });
    }

    var adminForm = adminFormModal && adminFormModal.querySelector('[data-admin-form]');
    if (adminForm) {
        adminForm.addEventListener('submit', function (e) {
            e.preventDefault();
            if (isSubmitting) {
                return;
            }
            var els = adminFormEls();
            var id = els.idField ? String(els.idField.value || '').trim() : '';
            var body = new URLSearchParams();
            var url;

            if (id) {
                body.set('name', els.nameField ? els.nameField.value : '');
                body.set('email', els.emailField ? els.emailField.value : '');
                body.set('password', els.passField ? els.passField.value : '');
                body.set('is_active', els.activeField && els.activeField.checked ? '1' : '0');
                url = updateAdminUrl.replace(/\/$/, '') + '/' + id;
            } else {
                var employeeId = els.employeeIdField ? String(els.employeeIdField.value || '').trim() : '';
                if (!employeeId) {
                    if (els.err) {
                        els.err.textContent = candidates.length
                            ? 'Please select an HRMO employee from the list.'
                            : 'No eligible HRMO employees are available to add.';
                        els.err.hidden = false;
                    }
                    return;
                }
                body.set('employee_id', employeeId);
                body.set('password', els.passCreate ? els.passCreate.value : '');
                body.set('is_active', els.activeCreate && els.activeCreate.checked ? '1' : '0');
                url = storeAdminUrl;
            }

            isSubmitting = true;

            postForm(url, body)
                .then(function (payload) {
                    showToast(payload.message || 'Saved successfully.');
                    closeModal(adminFormModal);
                    switchTab('admins');
                    loadPartial('admins', 1);
                    refreshCandidates();
                })
                .catch(function (error) {
                    if (els.err) {
                        els.err.textContent = error.message || 'Unable to save.';
                        els.err.hidden = false;
                    } else {
                        showToast(error.message || 'Unable to save.', true);
                    }
                })
                .finally(function () {
                    isSubmitting = false;
                });
        });
    }

    var deptForm = deptFormModal && deptFormModal.querySelector('[data-dept-form]');
    if (deptForm) {
        deptForm.addEventListener('submit', function (e) {
            e.preventDefault();
            if (isSubmitting) {
                return;
            }
            var idField = deptForm.querySelector('[data-dept-field-id]');
            var nameField = deptForm.querySelector('[data-dept-field-name]');
            var codeField = deptForm.querySelector('[data-dept-field-code]');
            var err = deptFormModal.querySelector('[data-dept-form-error]');
            var id = idField ? String(idField.value || '').trim() : '';

            var body = new URLSearchParams();
            body.set('name', nameField ? nameField.value : '');
            body.set('code', codeField ? codeField.value : '');

            isSubmitting = true;
            var url = id
                ? (updateDeptUrl.replace(/\/$/, '') + '/' + id)
                : storeDeptUrl;

            postForm(url, body)
                .then(function (payload) {
                    showToast(payload.message || 'Saved successfully.');
                    closeModal(deptFormModal);
                    switchTab('departments');
                    loadPartial('departments', 1);
                })
                .catch(function (error) {
                    if (err) {
                        err.textContent = error.message || 'Unable to save.';
                        err.hidden = false;
                    } else {
                        showToast(error.message || 'Unable to save.', true);
                    }
                })
                .finally(function () {
                    isSubmitting = false;
                });
        });
    }

    document.addEventListener('keydown', function (event) {
        if (event.key !== 'Escape' || isSubmitting) {
            return;
        }
        if (deleteModal && deleteModal.classList.contains('is-open')) {
            closeModal(deleteModal);
            deleteTarget = null;
            resetDeleteModalUi();
            return;
        }
        if (adminFormModal && adminFormModal.classList.contains('is-open')) {
            closeModal(adminFormModal);
            return;
        }
        if (deptFormModal && deptFormModal.classList.contains('is-open')) {
            closeModal(deptFormModal);
        }
    });
    // Allow Enter in password / confirm-email field to submit admin deletion.
    if (deleteModal) {
        deleteModal.addEventListener('keydown', function (event) {
            if (event.key !== 'Enter') {
                return;
            }
            var field = event.target.closest(
                '[data-admin-delete-password], [data-admin-delete-confirm-email]'
            );
            if (!field || !deleteModal.classList.contains('is-open')) {
                return;
            }
            event.preventDefault();
            submitDelete();
        });
    }
})();
