(function () {
    'use strict';

    var root = document.querySelector('[data-emp-profile]');
    if (!root) {
        return;
    }

    /* ------------------------------------------------------------------ */
    /* Contact information: view ↔ edit                                   */
    /* Primary path is full navigation (?edit_contact=1). JS only softens */
    /* the transition when both states are present on the page.           */
    /* ------------------------------------------------------------------ */
    (function initContactSection() {
        var section = root.querySelector('[data-contact-section]');
        if (!section) {
            return;
        }

        var hasSaved = section.getAttribute('data-has-saved-contact') === '1';
        var viewEl = section.querySelector('[data-contact-view]');
        var formEl = section.querySelector('[data-contact-form]');
        var phoneInput = formEl ? formEl.querySelector('#contactNumber') : null;
        var addressInput = formEl ? formEl.querySelector('#address') : null;

        function setHidden(el, isHidden) {
            if (!el) {
                return;
            }
            if (isHidden) {
                el.setAttribute('hidden', '');
            } else {
                el.removeAttribute('hidden');
            }
        }

        function setMode(editing) {
            if (!hasSaved) {
                setHidden(viewEl, true);
                setHidden(formEl, false);
                section.classList.add('is-contact-editing');
                return;
            }

            setHidden(viewEl, editing);
            setHidden(formEl, !editing);
            section.classList.toggle('is-contact-editing', editing);

            var headerEdit = section.querySelector('.panel-header [data-contact-edit]');
            setHidden(headerEdit, editing);

            if (editing && phoneInput) {
                window.setTimeout(function () {
                    try {
                        phoneInput.focus();
                    } catch (e) {
                        // ignore
                    }
                }, 30);
            }
        }

        // Soft toggle only when both view + form are already in the DOM and
        // the user clicks Edit / Cancel (avoids a full reload).
        section.addEventListener('click', function (event) {
            var editLink = event.target.closest('[data-contact-edit]');
            if (editLink && section.contains(editLink) && hasSaved && viewEl && formEl) {
                // Prefer in-page toggle; navigation still works if JS errors out.
                event.preventDefault();
                setMode(true);
                return;
            }

            var cancelLink = event.target.closest('[data-contact-cancel]');
            if (cancelLink && section.contains(cancelLink) && hasSaved && viewEl && formEl) {
                event.preventDefault();
                if (phoneInput && viewEl) {
                    var phoneView = viewEl.querySelector('[data-contact-view-phone]');
                    var phoneText = phoneView ? String(phoneView.textContent || '').trim() : '';
                    phoneInput.value = phoneText === '—' ? '' : phoneText;
                    phoneInput.classList.remove('is-invalid');
                }
                if (addressInput && viewEl) {
                    var addressView = viewEl.querySelector('[data-contact-view-address]');
                    var addressText = addressView ? String(addressView.textContent || '').trim() : '';
                    addressInput.value = addressText === '—' ? '' : addressText;
                    addressInput.classList.remove('is-invalid');
                }
                section.querySelectorAll('.invalid-feedback').forEach(function (el) {
                    el.remove();
                });
                setMode(false);
                // Drop ?edit_contact from the address bar without reload.
                try {
                    var url = new URL(window.location.href);
                    if (url.searchParams.has('edit_contact')) {
                        url.searchParams.delete('edit_contact');
                        window.history.replaceState({}, '', url.pathname + url.search + url.hash);
                    }
                } catch (histErr) {
                    // ignore
                }
            }
        });
    })();

    /* ------------------------------------------------------------------ */
    /* Profile photo confirm flow                                         */
    /* ------------------------------------------------------------------ */
    var form = root.querySelector('[data-photo-form]');
    var input = root.querySelector('[data-photo-input]');
    var preview = root.querySelector('[data-photo-preview]');
    var idleBox = root.querySelector('[data-photo-idle]');
    var confirmBox = root.querySelector('[data-photo-confirm]');
    var cancelBtn = root.querySelector('[data-photo-cancel]');
    var currentPhoto = root.getAttribute('data-current-photo') || '';
    var initial = root.getAttribute('data-initial') || 'E';
    var objectUrl = null;

    if (!form || !input || !preview) {
        return;
    }

    function clearObjectUrl() {
        if (objectUrl) {
            URL.revokeObjectURL(objectUrl);
            objectUrl = null;
        }
    }

    function setPreviewImage(src) {
        preview.classList.add('has-photo');
        var img = preview.querySelector('[data-photo-img]');
        var initialEl = preview.querySelector('[data-photo-initial]');
        if (initialEl) {
            initialEl.remove();
        }
        if (!img) {
            img = document.createElement('img');
            img.setAttribute('data-photo-img', '');
            img.alt = 'Profile photo preview';
            preview.appendChild(img);
        }
        img.src = src;
    }

    function restoreCurrentPhoto() {
        clearObjectUrl();
        input.value = '';
        if (idleBox) {
            idleBox.hidden = false;
        }
        if (confirmBox) {
            confirmBox.hidden = true;
        }

        if (currentPhoto) {
            setPreviewImage(currentPhoto);
            return;
        }

        preview.classList.remove('has-photo');
        var img = preview.querySelector('[data-photo-img]');
        if (img) {
            img.remove();
        }
        var initialEl = preview.querySelector('[data-photo-initial]');
        if (!initialEl) {
            initialEl = document.createElement('span');
            initialEl.setAttribute('data-photo-initial', '');
            preview.appendChild(initialEl);
        }
        initialEl.textContent = initial;
    }

    function showConfirmState() {
        if (idleBox) {
            idleBox.hidden = true;
        }
        if (confirmBox) {
            confirmBox.hidden = false;
        }
    }

    input.addEventListener('change', function () {
        var file = input.files && input.files[0] ? input.files[0] : null;
        if (!file) {
            restoreCurrentPhoto();
            return;
        }

        if (!/^image\/(jpeg|png|webp)$/i.test(file.type)) {
            window.alert('Please choose a JPG, PNG, or WebP image.');
            restoreCurrentPhoto();
            return;
        }

        if (file.size > 2 * 1024 * 1024) {
            window.alert('Image must be 2 MB or smaller.');
            restoreCurrentPhoto();
            return;
        }

        clearObjectUrl();
        objectUrl = URL.createObjectURL(file);
        setPreviewImage(objectUrl);
        showConfirmState();
    });

    if (cancelBtn) {
        cancelBtn.addEventListener('click', function () {
            restoreCurrentPhoto();
        });
    }

    form.addEventListener('submit', function (event) {
        if (!input.files || !input.files[0]) {
            event.preventDefault();
            restoreCurrentPhoto();
        }
    });
})();
