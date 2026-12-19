<?php
$currentPath = $_SERVER['REQUEST_URI'] ?? '';
$lang = current_lang();
$user = current_user();
$unreadCount = 0;
if ($user) {
    try {
        $ns = db()->prepare('SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0');
        $ns->execute([$user['id']]);
        $unreadCount = (int)$ns->fetchColumn();
    } catch (Throwable $e) {}
}
$cleanUrl = preg_replace('/([?&])lang=[^&]*(&|$)/', '$1', $currentPath);
$cleanUrl = rtrim((string)$cleanUrl, '?&');
$langPrefix = str_contains($cleanUrl, '?') ? '&' : '?';

$navActive = static function (string $needle) use ($currentPath): string {
    return str_contains($currentPath, $needle) ? 'active' : '';
};
?>
<header class="tl-header sticky-top no-print">
<nav class="navbar navbar-expand-lg tl-navbar">
    <div class="container-xxl tl-navbar-inner">
        <div class="tl-navbar-left">
            <?php if (!empty($isPortalPage)): ?>
            <button class="tl-icon-btn tl-portal-menu-btn d-lg-none" id="tlSidebarToggle" type="button" aria-label="Open portal menu" aria-controls="tlSidebar" aria-expanded="false">
                <i class="fa-solid fa-table-columns"></i>
            </button>
            <?php endif; ?>

            <a class="navbar-brand tl-brand notranslate" href="<?= e(url()) ?>">
                <img src="<?= e(url('assets/images/logo.png')) ?>" alt="Transport Lanka" class="tl-site-logo">
            </a>
        </div>

        <button class="tl-icon-btn d-lg-none" type="button" data-bs-toggle="offcanvas" data-bs-target="#tlMainNav" aria-controls="tlMainNav" aria-label="Toggle site navigation">
            <i class="fa-solid fa-bars"></i>
        </button>

        <div class="tl-navbar-desktop d-none d-lg-flex">
            <?php require __DIR__ . '/navbar_links.php'; ?>
        </div>
    </div>
</nav>
</header>

<div class="offcanvas offcanvas-end tl-nav-drawer" tabindex="-1" id="tlMainNav" aria-labelledby="tlMainNavLabel">
    <div class="offcanvas-header">
        <h5 class="offcanvas-title mb-0" id="tlMainNavLabel">Menu</h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="offcanvas" aria-label="Close"></button>
    </div>
    <div class="offcanvas-body tl-nav-drawer-body">
        <?php
        $navDropdownAutoClose = 'outside';
        require __DIR__ . '/navbar_links.php';
        ?>
    </div>
</div>
