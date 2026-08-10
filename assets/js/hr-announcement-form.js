(function () {
    'use strict';

    var form = document.querySelector('[data-announce-composer]');
    if (!form) {
        return;
    }

    var maxImageBytes = parseInt(form.getAttribute('data-max-image-bytes') || '5242880', 10);
    var maxFileBytes = parseInt(form.getAttribute('data-max-file-bytes') || '5242880', 10);
    var maxImages = parseInt(form.getAttribute('data-max-images') || '10', 10);
    var maxAttachments = parseInt(form.getAttribute('data-max-attachments') || '5', 10);
    var isEdit = form.getAttribute('data-is-edit') === '1';

    var IMAGE_TYPES = {
        'image/jpeg': true,
        'image/png': true,
        'image/webp': true
    };

    var FILE_TYPES = {
        'application/pdf': true,
        'application/msword': true,
        'application/vnd.openxmlformats-officedocument.wordprocessingml.document': true,
        'application/vnd.ms-excel': true,
        'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet': true,
        'application/vnd.ms-powerpoint': true,
        'application/vnd.openxmlformats-officedocument.presentationml.presentation': true,
        'text/plain': true,
        'application/zip': true,
        'application/x-zip-compressed': true
    };

    var FILE_EXT = {
        pdf: true, doc: true, docx: true,
        xls: true, xlsx: true,
        ppt: true, pptx: true,
        txt: true, zip: true
    };

    function formatBytes(bytes) {
        if (bytes >= 1048576) {
            var mb = bytes / 1048576;
            return (mb % 1 === 0 ? String(mb) : mb.toFixed(1)) + ' MB';
        }
        if (bytes >= 1024) {
            return Math.round(bytes / 1024) + ' KB';
        }
        return bytes + ' B';
    }

    function fileExtension(name) {
        var parts = String(name || '').toLowerCase().split('.');
        return parts.length > 1 ? parts.pop() : '';
    }

    function setError(el, message) {
        if (!el) {
            return;
        }
        if (message) {
            el.textContent = message;
            el.hidden = false;
        } else {
            el.textContent = '';
            el.hidden = true;
        }
    }

    function escapeHtml(text) {
        return String(text || '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;');
    }

    function syncInputFiles(input, files) {
        if (!input || typeof DataTransfer === 'undefined') {
            return;
        }
        try {
            var dt = new DataTransfer();
            files.forEach(function (f) {
                dt.items.add(f);
            });
            input.files = dt.files;
        } catch (e) {
            // leave as-is
        }
    }

    // Existing media from server
    var existing = { images: [], files: [] };
    try {
        var raw = document.getElementById('composerExistingMedia');
        if (raw && raw.textContent) {
            existing = JSON.parse(raw.textContent) || existing;
        }
    } catch (e) {
        existing = { images: [], files: [] };
    }

    /* ---------- Images ---------- */
    var imageZone = form.querySelector('[data-image-dropzone]');
    var imageInput = form.querySelector('[data-image-input]');
    var imageEmpty = form.querySelector('[data-image-empty]');
    var imageGrid = form.querySelector('[data-image-grid]');
    var imageError = form.querySelector('[data-image-error]');
    var existingImageItems = (existing.images || []).map(function (img) {
        return {
            kind: 'existing',
            id: img.id,
            url: img.url,
            name: img.name || 'Image',
            legacy: !!img.legacy
        };
    });
    var newImageItems = []; // { file, url, name, key }

    function totalImageCount() {
        return existingImageItems.length + newImageItems.length;
    }

    function validateImageFile(file) {
        if (!file) {
            return 'Please select an image file.';
        }
        if (!IMAGE_TYPES[file.type]) {
            return 'Only JPEG, PNG, or WebP images are allowed.';
        }
        if (file.size > maxImageBytes) {
            return 'Image must be ' + formatBytes(maxImageBytes) + ' or smaller.';
        }
        return '';
    }

    function renderImages() {
        if (!imageGrid) {
            return;
        }

        imageGrid.innerHTML = '';
        var total = totalImageCount();

        if (imageEmpty) {
            imageEmpty.hidden = total > 0;
        }
        if (imageZone) {
            imageZone.classList.toggle('is-compact', total > 0);
            if (total > 0) {
                imageEmpty.innerHTML =
                    '<span class="media-dropzone-icon" aria-hidden="true"><i class="bi bi-plus-lg"></i></span>' +
                    '<strong>Add more images</strong>' +
                    '<span class="media-dropzone-hint">Click or drop · up to ' + maxImages + ' total</span>';
                imageEmpty.hidden = false;
            } else {
                imageEmpty.innerHTML =
                    '<span class="media-dropzone-icon" aria-hidden="true"><i class="bi bi-images"></i></span>' +
                    '<strong>Drag &amp; drop images here</strong>' +
                    '<span>or click to browse · images only</span>' +
                    '<span class="media-dropzone-hint">JPEG, PNG, WebP · Max ' + formatBytes(maxImageBytes) + ' each · Up to ' + maxImages + '</span>';
                imageEmpty.hidden = false;
            }
        }

        if (total === 0) {
            imageGrid.hidden = true;
            return;
        }

        imageGrid.hidden = false;

        existingImageItems.forEach(function (item, index) {
            imageGrid.appendChild(createImageCard(item, index, 'existing'));
        });

        newImageItems.forEach(function (item, index) {
            imageGrid.appendChild(createImageCard(item, index, 'new'));
        });

        // Hidden keep fields
        form.querySelectorAll('[data-keep-image-input]').forEach(function (n) {
            n.remove();
        });
        existingImageItems.forEach(function (item) {
            if (item.id > 0) {
                var input = document.createElement('input');
                input.type = 'hidden';
                input.name = 'keep_image_ids[]';
                input.value = String(item.id);
                input.setAttribute('data-keep-image-input', '1');
                form.appendChild(input);
            }
        });

        // Note: legacy id=0 images without media id: on update with keep empty they disappear unless
        // we treat as cleared. Users should re-upload. Optionally we don't support legacy reorder without media id.
        // If only legacy exists and kept, we need keep somehow - without media id, removing means not posting files
        // and old path may remain unless we add remove_all. For migrated DBs media ids always exist.

        syncInputFiles(imageInput, newImageItems.map(function (i) {
            return i.file;
        }));
    }

    function createImageCard(item, index, kind) {
        var card = document.createElement('div');
        card.className = 'composer-image-card';
        card.innerHTML =
            '<div class="composer-image-thumb"><img src="' + escapeHtml(item.url) +
            '" alt="' + escapeHtml(item.name) + '"></div>' +
            '<div class="composer-image-actions">' +
            (kind === 'existing' || kind === 'new'
                ? '<button type="button" class="btn btn-sm media-btn-secondary" data-image-move-left aria-label="Move left"><i class="bi bi-arrow-left"></i></button>' +
                  '<button type="button" class="btn btn-sm media-btn-secondary" data-image-move-right aria-label="Move right"><i class="bi bi-arrow-right"></i></button>'
                : '') +
            '<button type="button" class="btn btn-sm media-btn-danger" data-image-remove aria-label="Remove image"><i class="bi bi-trash"></i></button>' +
            '</div>';

        card.querySelector('[data-image-remove]').addEventListener('click', function (e) {
            e.preventDefault();
            e.stopPropagation();
            if (kind === 'existing') {
                if (item.url && item.url.indexOf('blob:') === 0) {
                    URL.revokeObjectURL(item.url);
                }
                existingImageItems.splice(index, 1);
            } else {
                if (item.url) {
                    URL.revokeObjectURL(item.url);
                }
                newImageItems.splice(index, 1);
            }
            setError(imageError, '');
            renderImages();
        });

        var left = card.querySelector('[data-image-move-left]');
        var right = card.querySelector('[data-image-move-right]');
        if (left) {
            left.addEventListener('click', function (e) {
                e.preventDefault();
                e.stopPropagation();
                moveImage(kind, index, -1);
            });
        }
        if (right) {
            right.addEventListener('click', function (e) {
                e.preventDefault();
                e.stopPropagation();
                moveImage(kind, index, 1);
            });
        }

        return card;
    }

    function moveImage(kind, index, delta) {
        // Reorder within combined visual list is complex; reorder within kind list
        var arr = kind === 'existing' ? existingImageItems : newImageItems;
        var next = index + delta;
        if (next < 0 || next >= arr.length) {
            return;
        }
        var tmp = arr[index];
        arr[index] = arr[next];
        arr[next] = tmp;
        renderImages();
    }

    function addImageFiles(fileList) {
        var files = Array.prototype.slice.call(fileList || []);
        if (!files.length) {
            return;
        }

        setError(imageError, '');

        for (var i = 0; i < files.length; i++) {
            if (totalImageCount() >= maxImages) {
                setError(imageError, 'You can add at most ' + maxImages + ' images.');
                break;
            }
            var file = files[i];
            var err = validateImageFile(file);
            if (err) {
                setError(imageError, err);
                continue;
            }
            // Deduplicate by name+size
            var dup = newImageItems.some(function (item) {
                return item.file && item.file.name === file.name && item.file.size === file.size;
            });
            if (dup) {
                continue;
            }
            newImageItems.push({
                file: file,
                url: URL.createObjectURL(file),
                name: file.name
            });
        }
        renderImages();
    }

    if (imageZone && imageInput) {
        imageZone.addEventListener('click', function (event) {
            if (event.target.closest('.composer-image-card')) {
                return;
            }
            imageInput.click();
        });

        imageZone.addEventListener('keydown', function (event) {
            if (event.key === 'Enter' || event.key === ' ') {
                event.preventDefault();
                imageInput.click();
            }
        });

        ['dragenter', 'dragover'].forEach(function (type) {
            imageZone.addEventListener(type, function (event) {
                event.preventDefault();
                event.stopPropagation();
                imageZone.classList.add('is-dragover');
            });
        });

        ['dragleave', 'drop'].forEach(function (type) {
            imageZone.addEventListener(type, function (event) {
                event.preventDefault();
                event.stopPropagation();
                imageZone.classList.remove('is-dragover');
            });
        });

        imageZone.addEventListener('drop', function (event) {
            var files = event.dataTransfer && event.dataTransfer.files;
            if (files && files.length) {
                addImageFiles(files);
            }
        });

        imageInput.addEventListener('change', function () {
            addImageFiles(imageInput.files);
            // re-sync from state (addImageFiles rebuilds via renderImages)
        });
    }

    /* ---------- Documents ---------- */
    var fileZone = form.querySelector('[data-file-dropzone]');
    var fileInput = form.querySelector('[data-file-input]');
    var fileEmpty = form.querySelector('[data-file-empty]');
    var fileListEl = form.querySelector('[data-file-list]');
    var fileError = form.querySelector('[data-file-error]');
    var fileTrigger = form.querySelector('[data-file-trigger]');
    var existingFileItems = (existing.files || []).map(function (f) {
        return {
            kind: 'existing',
            id: f.id,
            url: f.url,
            name: f.name || 'Attachment',
            sizeLabel: f.sizeLabel || '',
            typeLabel: f.typeLabel || '',
            legacy: !!f.legacy
        };
    });
    var newFileItems = [];

    function totalFileCount() {
        return existingFileItems.length + newFileItems.length;
    }

    function validateDocFile(file) {
        if (!file) {
            return 'Please select a file.';
        }
        if (IMAGE_TYPES[file.type]) {
            return 'Images cannot be added as document attachments. Use the Images section instead.';
        }
        var ext = fileExtension(file.name);
        var typeOk = FILE_TYPES[file.type] || FILE_EXT[ext];
        if (!typeOk) {
            return 'Only PDF, Word, Excel, PowerPoint, TXT, or ZIP documents are allowed.';
        }
        if (file.size > maxFileBytes) {
            return 'File must be ' + formatBytes(maxFileBytes) + ' or smaller.';
        }
        return '';
    }

    function renderFiles() {
        if (!fileListEl) {
            return;
        }

        fileListEl.innerHTML = '';
        var total = totalFileCount();

        if (fileEmpty) {
            // keep empty prompt always visible for adding more
            fileEmpty.hidden = false;
        }

        if (total === 0) {
            fileListEl.hidden = true;
        } else {
            fileListEl.hidden = false;
        }

        existingFileItems.forEach(function (item, index) {
            fileListEl.appendChild(createFileRow(item, index, 'existing'));
        });
        newFileItems.forEach(function (item, index) {
            fileListEl.appendChild(createFileRow(item, index, 'new'));
        });

        form.querySelectorAll('[data-keep-file-input]').forEach(function (n) {
            n.remove();
        });
        existingFileItems.forEach(function (item) {
            if (item.id > 0) {
                var input = document.createElement('input');
                input.type = 'hidden';
                input.name = 'keep_attachment_ids[]';
                input.value = String(item.id);
                input.setAttribute('data-keep-file-input', '1');
                form.appendChild(input);
            }
        });

        syncInputFiles(fileInput, newFileItems.map(function (i) {
            return i.file;
        }));
    }

    function createFileRow(item, index, kind) {
        var row = document.createElement('div');
        row.className = 'composer-file-row';
        var typeLabel = item.typeLabel || fileExtension(item.name).toUpperCase() || 'FILE';
        var sizeLabel = item.sizeLabel || (item.file ? formatBytes(item.file.size) : '');
        row.innerHTML =
            '<span class="file-chip-icon" aria-hidden="true"><i class="bi bi-file-earmark-text"></i></span>' +
            '<div class="file-chip-meta">' +
            (item.url && kind === 'existing'
                ? '<a class="file-chip-name" href="' + escapeHtml(item.url) + '" target="_blank" rel="noopener">' +
                  escapeHtml(item.name) + '</a>'
                : '<span class="file-chip-name">' + escapeHtml(item.name) + '</span>') +
            '<span class="file-chip-meta-sub">' + escapeHtml([typeLabel, sizeLabel].filter(Boolean).join(' · ')) + '</span>' +
            '</div>' +
            '<div class="file-chip-actions">' +
            '<button type="button" class="btn btn-sm media-btn-danger" data-file-remove aria-label="Remove file">' +
            '<i class="bi bi-x-lg"></i></button></div>';

        row.querySelector('[data-file-remove]').addEventListener('click', function (e) {
            e.preventDefault();
            if (kind === 'existing') {
                existingFileItems.splice(index, 1);
            } else {
                newFileItems.splice(index, 1);
            }
            setError(fileError, '');
            renderFiles();
        });

        return row;
    }

    function addDocFiles(fileList) {
        var files = Array.prototype.slice.call(fileList || []);
        if (!files.length) {
            return;
        }

        setError(fileError, '');

        for (var i = 0; i < files.length; i++) {
            if (totalFileCount() >= maxAttachments) {
                setError(fileError, 'You can add at most ' + maxAttachments + ' attachments.');
                break;
            }
            var file = files[i];
            var err = validateDocFile(file);
            if (err) {
                setError(fileError, err);
                continue;
            }
            var dup = newFileItems.some(function (item) {
                return item.file && item.file.name === file.name && item.file.size === file.size;
            });
            if (dup) {
                continue;
            }
            newFileItems.push({
                file: file,
                name: file.name,
                sizeLabel: formatBytes(file.size),
                typeLabel: fileExtension(file.name).toUpperCase()
            });
        }
        renderFiles();
    }

    if (fileTrigger && fileInput) {
        fileTrigger.addEventListener('click', function (e) {
            e.preventDefault();
            fileInput.click();
        });
    }

    if (fileInput) {
        fileInput.addEventListener('change', function () {
            addDocFiles(fileInput.files);
        });
    }

    if (fileZone) {
        ['dragenter', 'dragover'].forEach(function (type) {
            fileZone.addEventListener(type, function (event) {
                event.preventDefault();
                event.stopPropagation();
                fileZone.classList.add('is-dragover');
            });
        });

        ['dragleave', 'drop'].forEach(function (type) {
            fileZone.addEventListener(type, function (event) {
                event.preventDefault();
                event.stopPropagation();
                fileZone.classList.remove('is-dragover');
            });
        });

        fileZone.addEventListener('drop', function (event) {
            var files = event.dataTransfer && event.dataTransfer.files;
            if (files && files.length) {
                addDocFiles(files);
            }
        });
    }

    /* ---------- Publish label ---------- */
    var publishToggle = form.querySelector('[data-publish-toggle]');
    var submitLabel = form.querySelector('[data-submit-label]');

    function syncSubmitLabel() {
        if (!submitLabel || isEdit) {
            return;
        }
        submitLabel.textContent = publishToggle && publishToggle.checked
            ? 'Publish Announcement'
            : 'Save Announcement';
    }

    if (publishToggle) {
        publishToggle.addEventListener('change', syncSubmitLabel);
        syncSubmitLabel();
    }

    form.addEventListener('submit', function (event) {
        // Ensure file inputs reflect current queues
        syncInputFiles(imageInput, newImageItems.map(function (i) {
            return i.file;
        }));
        syncInputFiles(fileInput, newFileItems.map(function (i) {
            return i.file;
        }));

        var imgError = '';
        newImageItems.forEach(function (item) {
            var e = validateImageFile(item.file);
            if (e) {
                imgError = e;
            }
        });
        if (imgError) {
            event.preventDefault();
            setError(imageError, imgError);
        }

        var docError = '';
        newFileItems.forEach(function (item) {
            var e = validateDocFile(item.file);
            if (e) {
                docError = e;
            }
        });
        if (docError) {
            event.preventDefault();
            setError(fileError, docError);
        }
    });

    // Initial paint
    renderImages();
    renderFiles();
})();
