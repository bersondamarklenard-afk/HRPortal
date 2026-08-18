<div
    class="emp-requests-page"
    data-emp-requests-root
    data-partial-url="<?= e(url('employee/requests')) ?>"
    data-detail-url="<?= e(url('employee/requests/view')) ?>"
    data-store-url="<?= e(url('employee/requests/store')) ?>"
    data-realtime-url="<?= e(url('employee/realtime/requests')) ?>"
    data-csrf="<?= e($csrfToken ?? csrfToken()) ?>">

<div class="page-header">
    <div>
        <h2>My Requests</h2>
        <p>Submit HR requests and track the status of your submissions.</p>
    </div>
    <button type="button" class="btn btn-primary add-btn" data-emp-request-open>
        <i class="bi bi-plus-circle me-2" aria-hidden="true"></i>
        <span>New Request</span>
    </button>
</div>

<div class="table-container">

    <div class="admin-filter-panel requests-filter-panel" aria-label="Search and filter your requests">
        <div class="admin-filter-row requests-filter-row">
            <div class="search-wrapper admin-search-wrap requests-search-wrap">
                <i class="bi bi-search" aria-hidden="true"></i>
                <form
                    method="GET"
                    action="<?= url('employee/requests') ?>"
                    data-emp-requests-search-form>
                    <input type="hidden" name="type" value="<?= e($type ?? '') ?>" data-search-type>
                    <input type="hidden" name="status" value="<?= e($status ?? '') ?>" data-search-status>
                    <input type="hidden" name="sort" value="<?= e($sort ?? 'newest') ?>" data-search-sort>
                    <input
                        type="search"
                        id="empRequestsSearch"
                        name="search"
                        class="form-control"
                        placeholder="Search transaction no. or notes…"
                        value="<?= e($search ?? '') ?>"
                        aria-label="Search by transaction number or notes"
                        autocomplete="off"
                        data-emp-requests-search>
                </form>
            </div>

            <select
                id="empRequestsTypeFilter"
                class="form-select filter-select admin-filter-select requests-filter-select"
                aria-label="Request type"
                data-emp-type-filter>
                <option value="" <?= ($type ?? '') === '' ? 'selected' : '' ?>>All types</option>
                <?php foreach (($requestTypes ?? REQUEST_TYPES) as $value => $label): ?>
                    <option value="<?= e((string) $value) ?>" <?= ($type ?? '') === $value ? 'selected' : '' ?>>
                        <?= e((string) $label) ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <select
                id="empRequestsStatusFilter"
                class="form-select filter-select admin-filter-select requests-filter-select"
                aria-label="Status"
                data-emp-status-filter>
                <option value="" <?= ($status ?? '') === '' ? 'selected' : '' ?>>All statuses</option>
                <?php foreach (($requestStatuses ?? REQUEST_STATUSES) as $value => $label): ?>
                    <option value="<?= e((string) $value) ?>" <?= ($status ?? '') === $value ? 'selected' : '' ?>>
                        <?= e((string) $label) ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <select
                id="empRequestsSortFilter"
                class="form-select filter-select admin-filter-select admin-filter-select--sort requests-filter-select requests-filter-select--sort"
                aria-label="Sort by date submitted"
                data-emp-sort-filter>
                <option value="newest" <?= ($sort ?? 'newest') === 'newest' ? 'selected' : '' ?>>Newest first</option>
                <option value="oldest" <?= ($sort ?? '') === 'oldest' ? 'selected' : '' ?>>Oldest first</option>
            </select>
        </div>
    </div>

    <div class="employee-results requests-results" data-emp-requests-results>
        <?php require VIEWS_PATH . '/employee/requests/list.php'; ?>
    </div>

    <!-- Submit request modal -->
    <div class="admin-form-modal" id="empRequestFormModal" hidden aria-hidden="true" data-emp-request-form-modal>
        <div class="admin-form-backdrop" data-emp-request-form-close tabindex="-1"></div>
        <div
            class="admin-form-dialog admin-form-dialog--admin"
            role="dialog"
            aria-modal="true"
            aria-labelledby="empRequestFormTitle"
            tabindex="-1">
            <button type="button" class="admin-form-close" data-emp-request-form-close aria-label="Close">
                <i class="bi bi-x-lg" aria-hidden="true"></i>
            </button>
            <h2 class="admin-form-title" id="empRequestFormTitle">Submit Request</h2>
            <form data-emp-request-form enctype="multipart/form-data" autocomplete="off">
                <div class="admin-form-grid" data-emp-request-form>
                    <div class="admin-form-field admin-form-full">
                        <label for="empRequestType">Request Type <span class="text-danger">*</span></label>
                        <select id="empRequestType" name="request_type" class="form-control form-select" required data-emp-field-type>
                            <option value="">Select type…</option>
                            <?php foreach (($requestTypes ?? REQUEST_TYPES) as $value => $label): ?>
                                <option value="<?= e((string) $value) ?>"><?= e((string) $label) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="admin-form-field admin-form-full" data-emp-leave-fields hidden>
                        <label for="empLeaveType">Leave Type <span class="text-danger">*</span></label>
                        <select id="empLeaveType" name="leave_type" class="form-control form-select" data-emp-field-leave-type>
                            <option value="">Select leave type…</option>
                            <?php foreach (($leaveTypes ?? LEAVE_TYPES) as $value => $label): ?>
                                <option value="<?= e((string) $value) ?>"><?= e((string) $label) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="admin-form-field" data-emp-leave-fields hidden>
                        <label for="empLeaveStart">Start Date <span class="text-danger">*</span></label>
                        <input
                            type="date"
                            id="empLeaveStart"
                            name="leave_start_date"
                            class="form-control"
                            min="<?= e(date('Y-m-d')) ?>"
                            data-emp-field-leave-start>
                        <small class="form-text text-muted">Today or a future date only.</small>
                    </div>
                    <div class="admin-form-field" data-emp-leave-fields hidden>
                        <label for="empLeaveEnd">End Date <span class="text-danger">*</span></label>
                        <input
                            type="date"
                            id="empLeaveEnd"
                            name="leave_end_date"
                            class="form-control"
                            min="<?= e(date('Y-m-d')) ?>"
                            data-emp-field-leave-end>
                    </div>

                    <div class="admin-form-field admin-form-full">
                        <label for="empRequestReason">Reason / Notes <span class="text-danger">*</span></label>
                        <textarea
                            id="empRequestReason"
                            name="reason"
                            class="form-control"
                            rows="3"
                            required
                            maxlength="1000"
                            data-emp-field-reason
                            placeholder="Describe your request…"></textarea>
                    </div>
                    <div class="admin-form-field admin-form-full">
                        <label for="empRequestAttachment">Supporting File <span class="text-muted">(optional)</span></label>
                        <input type="file" id="empRequestAttachment" name="attachment" class="form-control" data-emp-field-attachment>
                    </div>
                </div>
                <p class="admin-form-error" data-emp-request-form-error hidden></p>
                <div class="admin-form-actions">
                    <button type="button" class="btn confirm-btn-cancel" data-emp-request-form-close>
                        Cancel
                    </button>
                    <button
                        type="submit"
                        class="btn admin-form-submit-btn"
                        data-emp-request-submit
                        aria-busy="false">
                        <span class="admin-form-submit-label" data-emp-request-submit-label>
                            <i class="bi bi-send" aria-hidden="true"></i>
                            Submit Request
                        </span>
                        <span class="admin-form-submit-loading" data-emp-request-submit-loading hidden>
                            <span class="confirm-spinner" aria-hidden="true"></span>
                            Submitting Request…
                        </span>
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Detail modal (view-only; no approve/decline) -->
    <div
        class="request-detail-modal"
        id="empRequestDetailModal"
        hidden
        aria-hidden="true"
        data-emp-request-detail-modal>
        <div class="request-detail-backdrop" data-emp-detail-close tabindex="-1"></div>
        <div
            class="request-detail-dialog"
            role="dialog"
            aria-modal="true"
            aria-labelledby="empRequestDetailTitle"
            tabindex="-1">
            <button
                type="button"
                class="request-detail-close"
                data-emp-detail-close
                aria-label="Close">
                <i class="bi bi-x-lg" aria-hidden="true"></i>
            </button>

            <div class="request-detail-header">
                <div>
                    <span class="request-detail-kicker">Request details</span>
                    <h2 class="request-detail-title" id="empRequestDetailTitle" data-emp-detail-title>
                        Request
                    </h2>
                </div>
                <span class="request-status" data-emp-detail-status>—</span>
            </div>

            <div class="request-detail-scroll">
                <section class="request-detail-section">
                    <h3>Request Information</h3>
                    <dl class="request-detail-grid">
                        <div>
                            <dt>Transaction No.</dt>
                            <dd data-emp-detail-txn>—</dd>
                        </div>
                        <div>
                            <dt>Request Type</dt>
                            <dd data-emp-detail-type>—</dd>
                        </div>
                        <div>
                            <dt>Date Submitted</dt>
                            <dd data-emp-detail-created>—</dd>
                        </div>
                        <div>
                            <dt>Last Updated</dt>
                            <dd data-emp-detail-updated>—</dd>
                        </div>
                        <div>
                            <dt>Reviewed</dt>
                            <dd data-emp-detail-reviewed>—</dd>
                        </div>
                        <div class="request-detail-full">
                            <dt>Employee Remarks</dt>
                            <dd data-emp-detail-reason>—</dd>
                        </div>
                    </dl>
                </section>

                <section class="request-detail-section" data-emp-detail-leave-section hidden>
                    <h3>Leave Request</h3>
                    <dl class="request-detail-grid">
                        <div>
                            <dt>Leave Type</dt>
                            <dd data-emp-detail-leave-type>—</dd>
                        </div>
                        <div>
                            <dt>Start Date</dt>
                            <dd data-emp-detail-leave-start>—</dd>
                        </div>
                        <div>
                            <dt>End Date</dt>
                            <dd data-emp-detail-leave-end>—</dd>
                        </div>
                        <div>
                            <dt>Number of Days</dt>
                            <dd data-emp-detail-leave-days>—</dd>
                        </div>
                    </dl>
                </section>

                <section class="request-detail-section" data-emp-detail-remarks-section hidden>
                    <h3>Administrator Remarks</h3>
                    <p class="request-detail-note" data-emp-detail-remarks>—</p>
                </section>

                <section class="request-detail-section" data-emp-detail-attachment-section hidden>
                    <h3>Your Attachment</h3>
                    <div class="request-attachment-row">
                        <div class="request-attachment-meta">
                            <i class="bi bi-paperclip" aria-hidden="true"></i>
                            <span data-emp-detail-attachment-name>Document</span>
                        </div>
                        <a
                            href="#"
                            class="btn btn-sm request-attachment-download"
                            data-emp-detail-attachment
                            target="_blank"
                            rel="noopener">
                            <i class="bi bi-download" aria-hidden="true"></i>
                            Download
                        </a>
                    </div>
                </section>

                <section class="request-detail-section" data-emp-detail-review-attachment-section hidden>
                    <h3>HR Supporting Document</h3>
                    <div class="request-attachment-row">
                        <div class="request-attachment-meta">
                            <i class="bi bi-file-earmark-check" aria-hidden="true"></i>
                            <span data-emp-detail-review-attachment-name>HR supporting document</span>
                        </div>
                        <a
                            href="#"
                            class="btn btn-sm request-attachment-download"
                            data-emp-detail-review-attachment
                            target="_blank"
                            rel="noopener">
                            <i class="bi bi-download" aria-hidden="true"></i>
                            Download
                        </a>
                    </div>
                </section>
            </div>

            <div class="request-detail-actions">
                <button type="button" class="btn confirm-btn-cancel" data-emp-detail-close>Close</button>
            </div>
        </div>
    </div>

    <div class="request-toast" data-emp-toast hidden role="status" aria-live="polite"></div>
</div>

</div>

<script src="<?= asset('js/realtime.js') ?>"></script>
<script src="<?= asset('js/employee-requests.js') ?>"></script>
