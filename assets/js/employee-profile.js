(function () {
    'use strict';

    var root = document.querySelector('[data-emp-profile]');
    if (!root) {
        return;
    }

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
