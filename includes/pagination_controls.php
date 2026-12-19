<?php
/**
 * Pagination bar: item range, per-page selector, previous/next.
 * Expects $pager = pagination_meta(...), optional $pagerLabel (e.g. 'vehicles').
 */
$pager = $pager ?? null;
if (!$pager || (int)$pager['total'] <= 0) {
    return;
}
$pagerLabel = $pagerLabel ?? 'items';
$prevDisabled = (int)$pager['page'] <= 1;
$nextDisabled = (int)$pager['page'] >= (int)$pager['total_pages'];
?>
<div class="tl-pager">
    <div class="tl-pager-info">
        Showing <strong><?= (int)$pager['from'] ?>–<?= (int)$pager['to'] ?></strong>
        of <strong><?= (int)$pager['total'] ?></strong> <?= e($pagerLabel) ?>
    </div>
    <div class="tl-pager-controls">
        <label class="tl-pager-perpage">
            <span>Per page</span>
            <select class="form-select form-select-sm" onchange="window.location.href=this.value" aria-label="Items per page">
                <?php foreach (pagination_allowed_sizes() as $size): ?>
                <option value="<?= e(pagination_url(['per_page' => $size, 'page' => 1])) ?>" <?= (int)$pager['per_page'] === (int)$size ? 'selected' : '' ?>>
                    <?= (int)$size ?>
                </option>
                <?php endforeach; ?>
            </select>
        </label>
        <div class="tl-pager-nav">
            <?php if ($prevDisabled): ?>
            <span class="btn btn-sm btn-outline-secondary disabled" aria-disabled="true"><i class="fa-solid fa-chevron-left"></i> Previous</span>
            <?php else: ?>
            <a class="btn btn-sm btn-outline-secondary" href="<?= e(pagination_url(['page' => (int)$pager['page'] - 1])) ?>"><i class="fa-solid fa-chevron-left"></i> Previous</a>
            <?php endif; ?>
            <span class="tl-pager-page">Page <?= (int)$pager['page'] ?> / <?= (int)$pager['total_pages'] ?></span>
            <?php if ($nextDisabled): ?>
            <span class="btn btn-sm btn-outline-secondary disabled" aria-disabled="true">Next <i class="fa-solid fa-chevron-right"></i></span>
            <?php else: ?>
            <a class="btn btn-sm btn-tl-primary" href="<?= e(pagination_url(['page' => (int)$pager['page'] + 1])) ?>">Next <i class="fa-solid fa-chevron-right"></i></a>
            <?php endif; ?>
        </div>
    </div>
</div>
