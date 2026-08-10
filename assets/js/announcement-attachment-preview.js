/**
 * Announcement attachment preview modal (View before download).
 * Works on public, HR, and employee announcement pages.
 * Expects #announcementAttachmentPreviewModal (data-announcement-attachment-preview-modal).
 */
(function () {
    'use strict';

    function escapeHtml(value) {
        return String(value == null ? '' : value)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    }

    /**
     * @param {object} file
     * @param {boolean} stopCardOpen
     * @returns {string}
     */
    function renderActionsHtml(file, stopCardOpen) {
        var name = file.name || 'Attachment';
        var downloadUrl = file.url || file.downloadUrl || '#';
        var previewUrl = file.preview_url || file.previewUrl || downloadUrl;
        var typeLabel = file.typeLabel || '';
        var sizeLabel = file.sizeLabel || '';
        var previewable = !!file.previewable;
        var previewKind = file.preview_kind || file.previewKind || '';
        var stopAttr = stopCardOpen ? ' data-stop-card-open' : '';

        return (
            '<div class="feed-attachment-actions">' +
            '<button type="button" class="btn feed-attachment-view" data-attachment-preview' +
            ' data-download-url="' + escapeHtml(downloadUrl) + '"' +
            ' data-preview-url="' + escapeHtml(previewUrl) + '"' +
            ' data-previewable="' + (previewable ? '1' : '0') + '"' +
            ' data-preview-kind="' + escapeHtml(previewKind) + '"' +
            ' data-name="' + escapeHtml(name) + '"' +
            ' data-type="' + escapeHtml(typeLabel) + '"' +
            ' data-size="' + escapeHtml(sizeLabel) + '"' +
            stopAttr + '>' +
            '<i class="bi bi-eye" aria-hidden="true"></i> View</button>' +
            '<a class="btn feed-attachment-download" href="' + escapeHtml(downloadUrl) + '"' + stopAttr + '>' +
            '<i class="bi bi-download" aria-hidden="true"></i> Download</a>' +
            '</div>'
        );
    }

    /**
     * @param {Array<object>} files
     * @param {boolean} [stopCardOpen]
     * @returns {string}
     */
    function renderListHtml(files, stopCardOpen) {
        if (!files || !files.length) {
            return '';
        }
        var listHtml = '<div class="feed-attachments">' +
            '<div class="feed-attachments-label"><i class="bi bi-paperclip" aria-hidden="true"></i> Attachments</div>' +
            '<ul class="feed-attachments-list">';
        files.forEach(function (file) {
            var sub = [];
            if (file.typeLabel) {
                sub.push(escapeHtml(file.typeLabel));
            }
            if (file.sizeLabel) {
                sub.push(escapeHtml(file.sizeLabel));
            }
            if (!file.typeLabel && file.ext) {
                sub.push(escapeHtml(String(file.ext).toUpperCase()));
            }
            if (!file.sizeLabel && file.size && typeof file.size === 'string') {
                sub.push(escapeHtml(file.size));
            }
            listHtml +=
                '<li class="feed-attachment-item">' +
                '<span class="feed-attachment-icon" aria-hidden="true"><i class="bi bi-file-earmark-text"></i></span>' +
                '<div class="feed-attachment-meta">' +
                '<span class="feed-attachment-name">' + escapeHtml(file.name || 'Attachment') + '</span>' +
                (sub.length ? '<span class="feed-attachment-sub">' + sub.join(' · ') + '</span>' : '') +
                '</div>' +
                renderActionsHtml(file, !!stopCardOpen) +
                '</li>';
        });
        listHtml += '</ul></div>';
        return listHtml;
    }

    var modal = document.getElementById('announcementAttachmentPreviewModal')
        || document.querySelector('[data-announcement-attachment-preview-modal]');

    var openPreviewImpl = function () {};
    var closePreviewImpl = function () {};

    if (modal) {
        var dialog = modal.querySelector('.request-attachment-preview-dialog');
        var titleEl = modal.querySelector('[data-preview-title]');
        var metaEl = modal.querySelector('[data-preview-meta]');
        var downloadLink = modal.querySelector('[data-preview-download]');
        var unsupportedDownload = modal.querySelector('[data-preview-unsupported-download]');
        var unsupportedMsg = modal.querySelector('[data-preview-unsupported-message]');
        var frame = modal.querySelector('[data-preview-frame]');
        var image = modal.querySelector('[data-preview-image]');
        var unsupported = modal.querySelector('[data-preview-unsupported]');
        var isOpen = false;
        var lastFocus = null;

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

        function clearStage() {
            if (frame) {
                frame.hidden = true;
                frame.removeAttribute('src');
                try {
                    frame.src = 'about:blank';
                } catch (e) {
                    // ignore
                }
            }
            if (image) {
                image.hidden = true;
                image.removeAttribute('src');
            }
            if (unsupported) {
                unsupported.hidden = true;
            }
        }

        closePreviewImpl = function closePreview() {
            if (!isOpen) {
                return;
            }
            isOpen = false;
            modal.classList.remove('is-open');
            modal.setAttribute('aria-hidden', 'true');
            clearStage();
            window.setTimeout(function () {
                if (!isOpen) {
                    modal.hidden = true;
                }
            }, 200);
            focusEl(lastFocus);
            lastFocus = null;
        };

        openPreviewImpl = function openPreview(attachment) {
            if (!attachment) {
                return;
            }

            lastFocus = document.activeElement;
            clearStage();

            var name = attachment.name || 'Attachment';
            var typeLabel = attachment.typeLabel || attachment.type || '';
            var sizeLabel = attachment.sizeLabel || attachment.size || '';
            if (typeof sizeLabel === 'number') {
                sizeLabel = '';
            }
            var downloadUrl = attachment.downloadUrl || attachment.url || '#';
            var previewUrl = attachment.previewUrl || attachment.preview_url || downloadUrl;
            var kind = attachment.previewKind || attachment.preview_kind || '';
            var canPreview = !!attachment.previewable && !!previewUrl;

            if (titleEl) {
                titleEl.textContent = name;
            }
            if (metaEl) {
                var parts = [];
                if (typeLabel) {
                    parts.push(typeLabel);
                }
                if (sizeLabel) {
                    parts.push(sizeLabel);
                }
                metaEl.textContent = parts.join(' · ');
                metaEl.hidden = parts.length === 0;
            }
            if (downloadLink) {
                downloadLink.href = downloadUrl;
            }
            if (unsupportedDownload) {
                unsupportedDownload.href = downloadUrl;
            }

            if (canPreview && kind === 'image' && image) {
                image.src = previewUrl;
                image.alt = name;
                image.hidden = false;
            } else if (canPreview && (kind === 'pdf' || kind === 'text') && frame) {
                frame.src = previewUrl;
                frame.hidden = false;
            } else if (canPreview && frame) {
                frame.src = previewUrl;
                frame.hidden = false;
            } else {
                if (unsupported) {
                    unsupported.hidden = false;
                }
                if (unsupportedMsg) {
                    unsupportedMsg.textContent =
                        'This file type cannot be previewed in the browser. Please download the file to view its contents.';
                }
            }

            modal.hidden = false;
            modal.setAttribute('aria-hidden', 'false');
            requestAnimationFrame(function () {
                modal.classList.add('is-open');
            });
            isOpen = true;

            var closeBtn = modal.querySelector('[data-attachment-preview-close].request-detail-close');
            focusEl(closeBtn || dialog);
        };

        document.addEventListener('click', function (event) {
            if (!isOpen) {
                return;
            }
            var closeTarget = event.target.closest('[data-attachment-preview-close]');
            if (closeTarget && modal.contains(closeTarget)) {
                event.preventDefault();
                event.stopPropagation();
                closePreviewImpl();
            }
        });

        document.addEventListener('keydown', function (event) {
            if (event.key === 'Escape' && isOpen) {
                event.preventDefault();
                event.stopPropagation();
                closePreviewImpl();
            }
        }, true);
    }

    function readAttachmentFromControl(el) {
        if (!el) {
            return null;
        }
        var previewable = el.getAttribute('data-previewable') === '1'
            || el.getAttribute('data-previewable') === 'true';
        return {
            name: el.getAttribute('data-name') || 'Attachment',
            typeLabel: el.getAttribute('data-type') || '',
            sizeLabel: el.getAttribute('data-size') || '',
            downloadUrl: el.getAttribute('data-download-url') || el.getAttribute('href') || '#',
            previewUrl: el.getAttribute('data-preview-url') || '',
            previewable: previewable,
            previewKind: el.getAttribute('data-preview-kind') || ''
        };
    }

    // Capture phase so View works even when parents stop propagation
    document.addEventListener('click', function (event) {
        var viewBtn = event.target.closest('[data-attachment-preview]');
        if (!viewBtn) {
            return;
        }
        event.preventDefault();
        event.stopPropagation();
        openPreviewImpl(readAttachmentFromControl(viewBtn));
    }, true);

    window.AnnouncementAttachmentPreview = {
        open: openPreviewImpl,
        close: closePreviewImpl,
        renderListHtml: renderListHtml,
        renderActionsHtml: renderActionsHtml,
        escapeHtml: escapeHtml
    };
})();
