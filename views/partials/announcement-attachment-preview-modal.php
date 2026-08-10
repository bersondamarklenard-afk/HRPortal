<?php
/**
 * Shared announcement attachment preview modal (public / HR / employee).
 * Requires assets/js/announcement-attachment-preview.js
 */
?>
<div
    class="request-attachment-preview-modal announcement-attachment-preview-modal"
    id="announcementAttachmentPreviewModal"
    hidden
    aria-hidden="true"
    data-announcement-attachment-preview-modal>
    <div class="request-attachment-preview-backdrop" data-attachment-preview-close tabindex="-1"></div>
    <div
        class="request-attachment-preview-dialog"
        role="dialog"
        aria-modal="true"
        aria-labelledby="announcementAttachmentPreviewTitle"
        tabindex="-1">
        <div class="request-attachment-preview-header">
            <div class="request-attachment-preview-heading">
                <span class="request-attachment-preview-kicker">Attachment preview</span>
                <h2 class="request-attachment-preview-title" id="announcementAttachmentPreviewTitle" data-preview-title>
                    Document
                </h2>
                <p class="request-attachment-preview-meta" data-preview-meta></p>
            </div>
            <div class="request-attachment-preview-header-actions">
                <a
                    href="#"
                    class="btn btn-sm request-attachment-download"
                    data-preview-download>
                    <i class="bi bi-download" aria-hidden="true"></i>
                    Download
                </a>
                <button
                    type="button"
                    class="request-detail-close"
                    data-attachment-preview-close
                    aria-label="Close preview">
                    <i class="bi bi-x-lg" aria-hidden="true"></i>
                </button>
            </div>
        </div>

        <div class="request-attachment-preview-body">
            <div class="request-attachment-preview-stage" data-preview-stage>
                <iframe
                    class="request-attachment-preview-frame"
                    data-preview-frame
                    title="Document preview"
                    hidden></iframe>
                <img
                    class="request-attachment-preview-image"
                    data-preview-image
                    alt="Attachment preview"
                    hidden>
                <div class="request-attachment-preview-unsupported" data-preview-unsupported hidden>
                    <div class="request-attachment-preview-unsupported-icon" aria-hidden="true">
                        <i class="bi bi-file-earmark-x"></i>
                    </div>
                    <h3>Preview not available</h3>
                    <p data-preview-unsupported-message>
                        This file type cannot be previewed in the browser. Please download the file to view its contents.
                    </p>
                    <a
                        href="#"
                        class="btn request-btn-approve"
                        data-preview-unsupported-download>
                        <i class="bi bi-download" aria-hidden="true"></i>
                        Download file
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>
