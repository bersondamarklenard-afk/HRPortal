<?php
/**
 * Reusable pagination bar.
 *
 * Expected $pagination keys: page, total_pages, total, from, to, per_page
 * Optional $paginationQuery: array of extra GET params to preserve (search, department, etc.)
 * Optional $paginationBase: path for links (default current path segment via url())
 * Optional $paginationNoun: label e.g. "employees" (default "results")
 */
$p = $pagination ?? null;
if (!is_array($p) || (int) ($p['total'] ?? 0) <= 0) {
    return;
}

$page = max(1, (int) ($p['page'] ?? 1));
$totalPages = max(1, (int) ($p['total_pages'] ?? 1));
$total = (int) $p['total'];
$from = (int) ($p['from'] ?? 0);
$to = (int) ($p['to'] ?? 0);
$noun = (string) ($paginationNoun ?? 'results');
$basePath = (string) ($paginationBase ?? 'hr/employees');
$query = is_array($paginationQuery ?? null) ? $paginationQuery : [];

$buildUrl = static function (int $pageNum) use ($basePath, $query): string {
    $params = array_filter(
        array_merge($query, ['page' => $pageNum]),
        static fn ($v) => $v !== null && $v !== ''
    );
    $qs = http_build_query($params);

    return url($basePath) . ($qs !== '' ? '?' . $qs : '');
};

// Sliding window of page numbers
$window = 2;
$start = max(1, $page - $window);
$end = min($totalPages, $page + $window);
if ($page <= $window + 1) {
    $end = min($totalPages, 1 + ($window * 2));
}
if ($page >= $totalPages - $window) {
    $start = max(1, $totalPages - ($window * 2));
}
?>
<div class="pagination-bar" role="navigation" aria-label="Pagination">
    <p class="pagination-summary">
        Showing
        <strong><?= e((string) $from) ?>–<?= e((string) $to) ?></strong>
        of
        <strong><?= e((string) $total) ?></strong>
        <?= e($noun) ?>
    </p>

    <?php if ($totalPages > 1): ?>
    <ul class="pagination-controls">
        <li>
            <?php if ($page <= 1): ?>
                <span class="pagination-btn is-disabled" aria-disabled="true">
                    <i class="bi bi-chevron-left" aria-hidden="true"></i>
                    Previous
                </span>
            <?php else: ?>
                <a class="pagination-btn" href="<?= e($buildUrl($page - 1)) ?>">
                    <i class="bi bi-chevron-left" aria-hidden="true"></i>
                    Previous
                </a>
            <?php endif; ?>
        </li>

        <?php if ($start > 1): ?>
            <li>
                <a class="pagination-page<?= $page === 1 ? ' is-current' : '' ?>" href="<?= e($buildUrl(1)) ?>"<?= $page === 1 ? ' aria-current="page"' : '' ?>>1</a>
            </li>
            <?php if ($start > 2): ?>
                <li><span class="pagination-ellipsis" aria-hidden="true">…</span></li>
            <?php endif; ?>
        <?php endif; ?>

        <?php for ($i = $start; $i <= $end; $i++): ?>
            <li>
                <?php if ($i === $page): ?>
                    <span class="pagination-page is-current" aria-current="page"><?= $i ?></span>
                <?php else: ?>
                    <a class="pagination-page" href="<?= e($buildUrl($i)) ?>"><?= $i ?></a>
                <?php endif; ?>
            </li>
        <?php endfor; ?>

        <?php if ($end < $totalPages): ?>
            <?php if ($end < $totalPages - 1): ?>
                <li><span class="pagination-ellipsis" aria-hidden="true">…</span></li>
            <?php endif; ?>
            <li>
                <a class="pagination-page<?= $page === $totalPages ? ' is-current' : '' ?>" href="<?= e($buildUrl($totalPages)) ?>"><?= $totalPages ?></a>
            </li>
        <?php endif; ?>

        <li>
            <?php if ($page >= $totalPages): ?>
                <span class="pagination-btn is-disabled" aria-disabled="true">
                    Next
                    <i class="bi bi-chevron-right" aria-hidden="true"></i>
                </span>
            <?php else: ?>
                <a class="pagination-btn" href="<?= e($buildUrl($page + 1)) ?>">
                    Next
                    <i class="bi bi-chevron-right" aria-hidden="true"></i>
                </a>
            <?php endif; ?>
        </li>
    </ul>
    <?php endif; ?>
</div>
