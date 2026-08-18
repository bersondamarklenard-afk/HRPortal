<div class="page-header">
    <div>
        <h2>Requests Management</h2>
        <p>Review, approve, or decline employee document and leave requests.</p>
    </div>
</div>

<div
    class="table-container"
    data-requests-root
    data-partial-url="<?= e(url('hr/requests')) ?>"
    data-detail-url="<?= e(url('hr/requests/view')) ?>"
    data-approve-url="<?= e(url('hr/requests/approve')) ?>"
    data-decline-url="<?= e(url('hr/requests/decline')) ?>"
    data-delete-url="<?= e(url('hr/requests/delete')) ?>"
    data-realtime-url="<?= e(url('hr/realtime/requests')) ?>"
    data-csrf="<?= e($csrfToken ?? csrfToken()) ?>">

    <div class="admin-filter-panel requests-filter-panel" aria-label="Search and filter requests">
        <div class="admin-filter-row requests-filter-row">
            <div class="search-wrapper admin-search-wrap requests-search-wrap">
                <i class="bi bi-search" aria-hidden="true"></i>
                <form
                    method="GET"
                    action="<?= url('hr/requests') ?>"
                    data-requests-search-form>
                    <input type="hidden" name="type" value="<?= e($type ?? '') ?>" data-search-type>
                    <input type="hidden" name="status" value="<?= e($status ?? '') ?>" data-search-status>
                    <input type="hidden" name="sort" value="<?= e($sort ?? 'newest') ?>" data-search-sort>
                    <input
                        type="search"
                        id="hrRequestsSearch"
                        name="search"
                        class="form-control"
                        placeholder="Search name, ID, or transaction no…"
                        value="<?= e($search ?? '') ?>"
                        aria-label="Search by employee name or ID"
                        autocomplete="off"
                        data-requests-search>
                </form>
            </div>

            <select
                id="hrRequestsTypeFilter"
                class="form-select filter-select admin-filter-select requests-filter-select"
                aria-label="Request type"
                data-requests-type-filter>
                <option value="" <?= ($type ?? '') === '' ? 'selected' : '' ?>>All types</option>
                <?php foreach (($requestTypes ?? REQUEST_TYPES) as $value => $label): ?>
                    <option value="<?= e((string) $value) ?>" <?= ($type ?? '') === $value ? 'selected' : '' ?>>
                        <?= e((string) $label) ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <select
                id="hrRequestsStatusFilter"
                class="form-select filter-select admin-filter-select requests-filter-select"
                aria-label="Status"
                data-requests-status-filter>
                <option value="" <?= ($status ?? '') === '' ? 'selected' : '' ?>>All statuses</option>
                <?php foreach (($requestStatuses ?? REQUEST_STATUSES) as $value => $label): ?>
                    <option value="<?= e((string) $value) ?>" <?= ($status ?? '') === $value ? 'selected' : '' ?>>
                        <?= e((string) $label) ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <select
                id="hrRequestsSortFilter"
                class="form-select filter-select admin-filter-select admin-filter-select--sort requests-filter-select requests-filter-select--sort"
                aria-label="Sort by"
                data-requests-sort-filter>
                <option value="newest" <?= ($sort ?? 'newest') === 'newest' ? 'selected' : '' ?>>Newest first</option>
                <option value="oldest" <?= ($sort ?? '') === 'oldest' ? 'selected' : '' ?>>Oldest first</option>
            </select>
        </div>
    </div>

    <div class="employee-results requests-results" data-requests-results>
        <?php require VIEWS_PATH . '/hr/requests/list.php'; ?>
    </div>

    <!-- Detail modal -->
    <div
        class="request-detail-modal"
        id="hrRequestDetailModal"
        hidden
        aria-hidden="true"
        data-request-detail-modal>
        <div class="request-detail-backdrop" data-request-detail-close tabindex="-1"></div>
        <div
            class="request-detail-dialog"
            role="dialog"
            aria-modal="true"
            aria-labelledby="hrRequestDetailTitle"
            tabindex="-1">
            <button
                type="button"
                class="request-detail-close"
                data-request-detail-close
                aria-label="Close">
                <i class="bi bi-x-lg" aria-hidden="true"></i>
            </button>

            <div class="request-detail-header">
                <div>
                    <span class="request-detail-kicker">Request details</span>
                    <h2 class="request-detail-title" id="hrRequestDetailTitle" data-detail-title>
                        Request
                    </h2>
                </div>
                <span class="request-status" data-detail-status-badge>—</span>
            </div>

            <div class="request-detail-scroll">
                <section class="request-detail-section">
                    <h3>Employee Information</h3>
                    <dl class="request-detail-grid">
                        <div>
                            <dt>Employee Name</dt>
                            <dd data-detail-employee-name>—</dd>
                        </div>
                        <div>
                            <dt>Employee ID</dt>
                            <dd data-detail-employee-number>—</dd>
                        </div>
                        <div>
                            <dt>Department</dt>
                            <dd data-detail-department>—</dd>
                        </div>
                        <div>
                            <dt>Position</dt>
                            <dd data-detail-position>—</dd>
                        </div>
                    </dl>
                </section>

                <section class="request-detail-section">
                    <h3>Request Information</h3>
                    <dl class="request-detail-grid">
                        <div>
                            <dt>Transaction No.</dt>
                            <dd data-detail-transaction>—</dd>
                        </div>
                        <div>
                            <dt>Request Type</dt>
                            <dd data-detail-type>—</dd>
                        </div>
                        <div>
                            <dt>Date Submitted</dt>
                            <dd data-detail-submitted>—</dd>
                        </div>
                        <div class="request-detail-full">
                            <dt>Reason</dt>
                            <dd data-detail-reason>—</dd>
                        </div>
                    </dl>
                </section>

                <section class="request-detail-section" data-detail-leave-section hidden>
                    <h3>Leave Request</h3>
                    <dl class="request-detail-grid">
                        <div>
                            <dt>Leave Type</dt>
                            <dd data-detail-leave-type>—</dd>
                        </div>
                        <div>
                            <dt>Start Date</dt>
                            <dd data-detail-leave-start>—</dd>
                        </div>
                        <div>
                            <dt>End Date</dt>
                            <dd data-detail-leave-end>—</dd>
                        </div>
                        <div>
                            <dt>Number of Days</dt>
                            <dd data-detail-leave-days>—</dd>
                        </div>
                    </dl>
                </section>

                <section class="request-detail-section" data-detail-decline-section hidden>
                    <h3>Decline Reason</h3>
                    <p class="request-detail-note" data-detail-decline-reason>—</p>
                </section>

                <section class="request-detail-section" data-detail-attachment-section hidden>
                    <h3>Employee Attachment</h3>
                    <div class="request-attachment-row">
                        <div class="request-attachment-meta">
                            <i class="bi bi-paperclip" aria-hidden="true"></i>
                            <div class="request-attachment-meta-text">
                                <span class="request-attachment-name" data-detail-attachment-name>Supporting document</span>
                                <span class="request-attachment-sub" data-detail-attachment-sub hidden></span>
                            </div>
                        </div>
                        <div class="request-attachment-actions">
                            <button
                                type="button"
                                class="btn btn-sm request-attachment-view"
                                data-detail-attachment-view
                                hidden>
                                <i class="bi bi-eye" aria-hidden="true"></i>
                                View
                            </button>
                            <a
                                href="#"
                                class="btn btn-sm request-attachment-download"
                                data-detail-attachment-link
                                download>
                                <i class="bi bi-download" aria-hidden="true"></i>
                                Download
                            </a>
                        </div>
                    </div>
                </section>

                <section class="request-detail-section" data-detail-review-attachment-section hidden>
                    <h3>HR Supporting Document</h3>
                    <div class="request-attachment-row">
                        <div class="request-attachment-meta">
                            <i class="bi bi-file-earmark-check" aria-hidden="true"></i>
                            <div class="request-attachment-meta-text">
                                <span class="request-attachment-name" data-detail-review-attachment-name>HR supporting document</span>
                                <span class="request-attachment-sub" data-detail-review-attachment-sub hidden></span>
                            </div>
                        </div>
                        <div class="request-attachment-actions">
                            <button
                                type="button"
                                class="btn btn-sm request-attachment-view"
                                data-detail-review-attachment-view
                                hidden>
                                <i class="bi bi-eye" aria-hidden="true"></i>
                                View
                            </button>
                            <a
                                href="#"
                                class="btn btn-sm request-attachment-download"
                                data-detail-review-attachment-link
                                download>
                                <i class="bi bi-download" aria-hidden="true"></i>
                                Download
                            </a>
                        </div>
                    </div>
                </section>
            </div>

            <div class="request-detail-actions" data-detail-actions>
                <button
                    type="button"
                    class="btn request-btn-delete"
                    data-detail-open-delete>
                    <i class="bi bi-trash" aria-hidden="true"></i>
                    Delete
                </button>
                <div class="request-detail-review-actions" data-detail-review-actions hidden>
                    <button
                        type="button"
                        class="btn request-btn-decline"
                        data-detail-open-decline>
                        <i class="bi bi-x-circle" aria-hidden="true"></i>
                        Decline
                    </button>
                    <button
                        type="button"
                        class="btn request-btn-approve"
                        data-detail-open-approve>
                        <i class="bi bi-check-circle" aria-hidden="true"></i>
                        Approve
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Delete confirmation (password required) -->
    <div
        class="confirm-modal request-delete-modal"
        id="hrRequestDeleteModal"
        hidden
        aria-hidden="true"
        data-request-delete-modal>
        <div class="confirm-modal-backdrop" data-delete-confirm-close tabindex="-1"></div>
        <div
            class="confirm-modal-dialog"
            role="alertdialog"
            aria-modal="true"
            aria-labelledby="hrRequestDeleteTitle"
            aria-describedby="hrRequestDeleteMessage"
            tabindex="-1">
            <button type="button" class="confirm-modal-x" data-delete-confirm-close aria-label="Close">
                <i class="bi bi-x-lg" aria-hidden="true"></i>
            </button>
            <div class="confirm-modal-icon confirm-modal-icon--danger" aria-hidden="true">
                <i class="bi bi-trash"></i>
            </div>
            <h2 class="confirm-modal-title" id="hrRequestDeleteTitle">Delete Request?</h2>
            <p class="confirm-modal-message" id="hrRequestDeleteMessage">
                This action cannot be undone. Deleting this request will permanently remove it from the system.
            </p>

            <dl class="request-delete-summary">
                <div>
                    <dt>Transaction No.</dt>
                    <dd data-delete-txn>—</dd>
                </div>
                <div>
                    <dt>Employee Name</dt>
                    <dd data-delete-employee>—</dd>
                </div>
                <div>
                    <dt>Request Type</dt>
                    <dd data-delete-type>—</dd>
                </div>
            </dl>

            <div class="request-decline-field">
                <label for="hrRequestDeleteRemark">Administrator remark <span class="text-muted">(optional)</span></label>
                <textarea
                    id="hrRequestDeleteRemark"
                    class="form-control"
                    rows="2"
                    maxlength="1000"
                    placeholder="Optional note included in the employee notification…"
                    data-delete-remark></textarea>
            </div>

            <div class="request-decline-field">
                <label for="hrRequestDeletePassword">Your account password <span class="text-danger">*</span></label>
                <input
                    type="password"
                    id="hrRequestDeletePassword"
                    class="form-control"
                    autocomplete="current-password"
                    placeholder="Enter your password to confirm"
                    data-delete-password>
                <p class="request-delete-password-error text-danger" data-delete-password-error hidden></p>
            </div>

            <div class="confirm-modal-actions">
                <button type="button" class="btn confirm-btn-cancel" data-delete-confirm-close>Cancel</button>
                <button type="button" class="btn confirm-btn-danger" data-delete-confirm-submit>
                    <span class="confirm-btn-label" data-delete-confirm-label>
                        <i class="bi bi-trash" aria-hidden="true"></i>
                        Delete permanently
                    </span>
                    <span class="confirm-btn-loading" data-delete-confirm-loading hidden>
                        <span class="confirm-spinner" aria-hidden="true"></span>
                        Deleting…
                    </span>
                </button>
            </div>
        </div>
    </div>

    <!-- Approve confirmation -->
    <div
        class="confirm-modal"
        id="hrRequestApproveModal"
        hidden
        aria-hidden="true"
        data-request-approve-modal>
        <div class="confirm-modal-backdrop" data-approve-confirm-close tabindex="-1"></div>
        <div
            class="confirm-modal-dialog"
            role="alertdialog"
            aria-modal="true"
            aria-labelledby="hrRequestApproveTitle"
            aria-describedby="hrRequestApproveMessage"
            tabindex="-1">
            <button type="button" class="confirm-modal-x" data-approve-confirm-close aria-label="Close">
                <i class="bi bi-x-lg" aria-hidden="true"></i>
            </button>
            <div class="confirm-modal-icon confirm-modal-icon--success" aria-hidden="true">
                <i class="bi bi-check-circle"></i>
            </div>
            <h2 class="confirm-modal-title" id="hrRequestApproveTitle">Approve Request?</h2>
            <p class="confirm-modal-message" id="hrRequestApproveMessage">
                This request will be marked as approved. The employee will be able to see the updated status.
            </p>
            <p class="confirm-modal-subject" data-approve-confirm-subject hidden></p>
            <div class="request-decline-field">
                <label for="hrRequestApproveAttachment">Supporting Document <span class="text-muted">(optional)</span></label>
                <input
                    type="file"
                    id="hrRequestApproveAttachment"
                    class="form-control"
                    name="review_attachment"
                    accept=".jpg,.jpeg,.png,.pdf,.doc,.docx,image/jpeg,image/png,application/pdf,application/msword,application/vnd.openxmlformats-officedocument.wordprocessingml.document"
                    data-approve-review-attachment>
                <p class="form-hint text-muted" style="margin-top:0.35rem;font-size:0.85rem;">
                    JPG, PNG, PDF, DOC, or DOCX. Max 5&nbsp;MB.
                </p>
            </div>
            <div class="confirm-modal-actions">
                <button type="button" class="btn confirm-btn-cancel" data-approve-confirm-close>Cancel</button>
                <button type="button" class="btn request-confirm-approve" data-approve-confirm-submit>
                    <span class="confirm-btn-label" data-approve-confirm-label>
                        <i class="bi bi-check-lg" aria-hidden="true"></i>
                        Approve
                    </span>
                    <span class="confirm-btn-loading" data-approve-confirm-loading hidden>
                        <span class="confirm-spinner" aria-hidden="true"></span>
                        Approving…
                    </span>
                </button>
            </div>
        </div>
    </div>

    <!-- Decline confirmation -->
    <div
        class="confirm-modal"
        id="hrRequestDeclineModal"
        hidden
        aria-hidden="true"
        data-request-decline-modal>
        <div class="confirm-modal-backdrop" data-decline-confirm-close tabindex="-1"></div>
        <div
            class="confirm-modal-dialog"
            role="alertdialog"
            aria-modal="true"
            aria-labelledby="hrRequestDeclineTitle"
            aria-describedby="hrRequestDeclineMessage"
            tabindex="-1">
            <button type="button" class="confirm-modal-x" data-decline-confirm-close aria-label="Close">
                <i class="bi bi-x-lg" aria-hidden="true"></i>
            </button>
            <div class="confirm-modal-icon" aria-hidden="true">
                <i class="bi bi-x-circle"></i>
            </div>
            <h2 class="confirm-modal-title" id="hrRequestDeclineTitle">Decline Request?</h2>
            <p class="confirm-modal-message" id="hrRequestDeclineMessage">
                This request will be marked as declined. You may optionally provide a reason for the employee.
            </p>
            <p class="confirm-modal-subject" data-decline-confirm-subject hidden></p>
            <div class="request-decline-field">
                <label for="hrRequestDeclineReason">Reason for decline <span class="text-muted">(optional)</span></label>
                <textarea
                    id="hrRequestDeclineReason"
                    class="form-control"
                    rows="3"
                    maxlength="1000"
                    placeholder="Explain why this request is being declined…"
                    data-decline-reason></textarea>
            </div>
            <div class="request-decline-field">
                <label for="hrRequestDeclineAttachment">Supporting Document <span class="text-muted">(optional)</span></label>
                <input
                    type="file"
                    id="hrRequestDeclineAttachment"
                    class="form-control"
                    name="review_attachment"
                    accept=".jpg,.jpeg,.png,.pdf,.doc,.docx,image/jpeg,image/png,application/pdf,application/msword,application/vnd.openxmlformats-officedocument.wordprocessingml.document"
                    data-decline-review-attachment>
                <p class="form-hint text-muted" style="margin-top:0.35rem;font-size:0.85rem;">
                    JPG, PNG, PDF, DOC, or DOCX. Max 5&nbsp;MB.
                </p>
            </div>
            <div class="confirm-modal-actions">
                <button type="button" class="btn confirm-btn-cancel" data-decline-confirm-close>Cancel</button>
                <button type="button" class="btn confirm-btn-danger" data-decline-confirm-submit>
                    <span class="confirm-btn-label" data-decline-confirm-label>
                        <i class="bi bi-x-lg" aria-hidden="true"></i>
                        Decline
                    </span>
                    <span class="confirm-btn-loading" data-decline-confirm-loading hidden>
                        <span class="confirm-spinner" aria-hidden="true"></span>
                        Declining…
                    </span>
                </button>
            </div>
        </div>
    </div>

    <!-- Attachment preview -->
    <div
        class="request-attachment-preview-modal"
        id="hrRequestAttachmentPreviewModal"
        hidden
        aria-hidden="true"
        data-request-attachment-preview-modal>
        <div class="request-attachment-preview-backdrop" data-attachment-preview-close tabindex="-1"></div>
        <div
            class="request-attachment-preview-dialog"
            role="dialog"
            aria-modal="true"
            aria-labelledby="hrRequestAttachmentPreviewTitle"
            tabindex="-1">
            <div class="request-attachment-preview-header">
                <div class="request-attachment-preview-heading">
                    <span class="request-attachment-preview-kicker">Attachment preview</span>
                    <h2 class="request-attachment-preview-title" id="hrRequestAttachmentPreviewTitle" data-preview-title>
                        Document
                    </h2>
                    <p class="request-attachment-preview-meta" data-preview-meta></p>
                </div>
                <div class="request-attachment-preview-header-actions">
                    <a
                        href="#"
                        class="btn btn-sm request-attachment-download"
                        data-preview-download
                        download>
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
                            This file type cannot be previewed in the browser. Download the file to open it on your device.
                        </p>
                        <a
                            href="#"
                            class="btn request-btn-approve"
                            data-preview-unsupported-download
                            download>
                            <i class="bi bi-download" aria-hidden="true"></i>
                            Download file
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="request-toast" data-request-toast hidden role="status" aria-live="polite"></div>
</div>

<script src="<?= asset('js/realtime.js') ?>"></script>
<script src="<?= asset('js/hr-requests.js') ?>"></script>
