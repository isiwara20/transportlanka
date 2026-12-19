<?php
/**
 * Role-adaptive Portal Sidebar
 * Expects $portalType and $activeMenu.
 */
require __DIR__ . '/portal_menu.php';

$u = current_user();
$initial = strtoupper(substr((string)($u['full_name'] ?? 'U'), 0, 1));
?>
<div class="tl-sidebar-backdrop" id="tlSidebarBackdrop" hidden></div>
<aside class="tl-sidebar no-print" id="tlSidebar" aria-label="<?= e($portalLabel) ?> portal navigation">
    <div class="tl-sidebar-inner">
        <div class="tl-sidebar-brand">
            <div class="tl-sidebar-brand-mark" aria-hidden="true">
                <i class="fa-solid fa-compass"></i>
            </div>
            <div class="tl-sidebar-brand-text">
                <span class="tl-sidebar-brand-name">TransportLanka</span>
                <span class="tl-sidebar-brand-portal"><?= e($portalLabel) ?> portal</span>
            </div>
            <button type="button" class="tl-sidebar-close d-lg-none" id="tlSidebarClose" aria-label="Close portal menu">
                <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                <span class="visually-hidden">Close</span>
            </button>
        </div>

        <div class="tl-sidebar-nav">
            <?php foreach ($portalNavGroups as $section => $items): ?>
            <div class="tl-sidebar-group">
                <div class="tl-sidebar-section"><?= e($section) ?></div>
                <nav class="tl-sidebar-links">
                    <?php foreach ($items as $item):
                        $itemPerm = $item['permission'] ?? null;
                        $itemDenied = $itemPerm && !has_permission((string)$itemPerm);
                    ?>
                    <a class="tl-sidebar-link<?= $activeMenu === $item['id'] ? ' is-active' : '' ?><?= $itemDenied ? ' is-denied' : '' ?>"
                       href="<?= e(url($item['url'])) ?>"<?= permission_denied_attr($itemPerm) ?>>
                        <span class="tl-sidebar-link-icon" aria-hidden="true">
                            <i class="fa-solid <?= e($item['icon']) ?>"></i>
                        </span>
                        <span class="tl-sidebar-link-label"><?= e($item['label']) ?></span>
                    </a>
                    <?php endforeach; ?>
                </nav>
            </div>
            <?php endforeach; ?>
        </div>

        <div class="tl-sidebar-foot">
            <div class="tl-sidebar-user">
                <div class="tl-sidebar-avatar" aria-hidden="true"><?= e($initial) ?></div>
                <div class="tl-sidebar-user-meta">
                    <div class="tl-sidebar-user-name"><?= e($u['full_name'] ?? '') ?></div>
                    <div class="tl-sidebar-user-role"><?= e($portalLabel) ?></div>
                </div>
            </div>
            <a href="<?= e(url()) ?>" class="tl-sidebar-home">
                <i class="fa-solid fa-arrow-left-long" aria-hidden="true"></i>
                <span>Back to website</span>
            </a>
        </div>
    </div>
</aside>
