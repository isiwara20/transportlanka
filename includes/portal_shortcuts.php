<?php
/**
 * On-page portal feature shortcuts (especially visible on mobile).
 * Requires portal_menu.php (loaded via sidebar) or loads it.
 */
if (!isset($portalFlatItems)) {
    require __DIR__ . '/portal_menu.php';
}
$shortcutItems = array_values(array_filter(
    $portalFlatItems,
    static fn(array $item): bool => ($item['id'] ?? '') !== 'overview'
));
if (!$shortcutItems) {
    return;
}
?>
<section class="tl-portal-features" aria-label="Portal features">
    <div class="tl-portal-features-head">
        <h2 class="tl-portal-features-title">Portal features</h2>
        <button type="button" class="tl-portal-features-menu d-lg-none" id="tlSidebarOpenBtn">
            <i class="fa-solid fa-table-columns"></i> Full menu
        </button>
    </div>
    <div class="tl-portal-features-grid">
        <?php foreach ($shortcutItems as $item):
            $itemPerm = $item['permission'] ?? null;
            $itemDenied = $itemPerm && !has_permission((string)$itemPerm);
        ?>
        <a class="tl-portal-feature<?= ($activeMenu ?? '') === $item['id'] ? ' is-active' : '' ?><?= $itemDenied ? ' is-denied' : '' ?>"
           href="<?= e(url($item['url'])) ?>"<?= permission_denied_attr($itemPerm) ?>>
            <span class="tl-portal-feature-icon"><i class="fa-solid <?= e($item['icon']) ?>"></i></span>
            <span class="tl-portal-feature-label"><?= e($item['label']) ?></span>
        </a>
        <?php endforeach; ?>
    </div>
</section>
