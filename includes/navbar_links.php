<?php
/**
 * Shared main-nav links + actions.
 * Expects $navActive, $lang, $cleanUrl, $langPrefix, $user, $unreadCount
 * Optional: $navDropdownAutoClose (e.g. "outside" for drawer)
 */
$navDropdownAutoClose = $navDropdownAutoClose ?? null;
$dropdownAttrs = $navDropdownAutoClose
    ? ' data-bs-auto-close="' . e($navDropdownAutoClose) . '"'
    : '';
?>
<ul class="navbar-nav tl-nav-links mx-lg-auto">
    <li class="nav-item"><a class="nav-link <?= ($currentPath === '/' || str_ends_with(strtok($currentPath, '?'), '/index.php') || str_ends_with(strtok($currentPath, '?'), '/transportlanka/')) ? 'active' : '' ?>" href="<?= e(url()) ?>"><?= e(__('nav.home')) ?></a></li>
    <li class="nav-item"><a class="nav-link <?= $navActive('about.php') ?>" href="<?= e(url('about.php')) ?>"><?= e(__('nav.about')) ?></a></li>
    <li class="nav-item"><a class="nav-link <?= $navActive('categories.php') ?>" href="<?= e(url('categories.php')) ?>"><?= e(__('nav.categories')) ?></a></li>
    <li class="nav-item"><a class="nav-link <?= $navActive('corporate-rentals.php') ?>" href="<?= e(url('corporate-rentals.php')) ?>"><?= e(__('nav.corporate')) ?></a></li>
    <li class="nav-item"><a class="nav-link <?= $navActive('tours.php') ?>" href="<?= e(url('tours.php')) ?>"><?= e(__('nav.tours')) ?></a></li>
    <li class="nav-item"><a class="nav-link <?= $navActive('offers.php') ?>" href="<?= e(url('offers.php')) ?>"><?= e(__('nav.offers')) ?></a></li>
    <li class="nav-item"><a class="nav-link <?= $navActive('become-supplier.php') ?>" href="<?= e(url('become-supplier.php')) ?>"><?= e(__('nav.become_supplier')) ?></a></li>
    <li class="nav-item"><a class="nav-link <?= $navActive('agency-registration.php') ?>" href="<?= e(url('agency-registration.php')) ?>"><?= e(__('nav.agency_reg')) ?></a></li>
    <li class="nav-item"><a class="nav-link <?= $navActive('support.php') ?>" href="<?= e(url('support.php')) ?>"><?= e(__('nav.support')) ?></a></li>
</ul>

<div class="tl-navbar-actions">
    <div class="tl-util-group">
        <div class="dropdown">
            <button class="tl-util-btn dropdown-toggle" data-bs-toggle="dropdown" aria-expanded="false" title="Language">
                <i class="fa-solid fa-globe"></i>
                <span><?= strtoupper(e($lang)) ?></span>
            </button>
            <ul class="dropdown-menu dropdown-menu-end tl-dropdown notranslate">
                <?php foreach (tl_supported_languages() as $code => $label): ?>
                <li><a class="dropdown-item <?= $lang === $code ? 'active' : '' ?>" href="<?= e($cleanUrl . $langPrefix . 'lang=' . urlencode($code)) ?>" data-tl-lang-switch="<?= e($code) ?>"><?= e($label) ?></a></li>
                <?php endforeach; ?>
            </ul>
        </div>

        <div class="dropdown">
            <button class="tl-util-btn dropdown-toggle" data-bs-toggle="dropdown" aria-expanded="false" title="Currency">
                <i class="fa-solid fa-coins"></i>
                <span><?= e(current_currency()) ?></span>
            </button>
            <ul class="dropdown-menu dropdown-menu-end tl-dropdown notranslate">
                <?php
                $curClean = preg_replace('/([?&])currency=[^&]*(&|$)/', '$1', $cleanUrl);
                $curClean = rtrim((string)$curClean, '?&');
                $curPrefix = str_contains($curClean, '?') ? '&' : '?';
                $activeCur = current_currency();
                foreach (tl_supported_currencies() as $curCode => $curCfg): ?>
                <li><a class="dropdown-item <?= $activeCur === $curCode ? 'active' : '' ?>" href="<?= e($curClean . $curPrefix . 'currency=' . urlencode($curCode)) ?>"><?= e($curCfg['label']) ?></a></li>
                <?php endforeach; ?>
            </ul>
        </div>

        <button class="tl-util-btn tl-theme-toggle" type="button" title="Toggle Dark Mode">
            <i class="fa-solid fa-moon"></i>
        </button>
    </div>

    <div class="tl-auth-group">
        <?php if ($user): ?>
            <span class="tl-nav-cta-wrap">
                <a href="<?= e(url(dashboard_url_for_user($user))) ?>" class="btn btn-tl-teal tl-nav-cta">
                    <i class="fa-solid fa-gauge-high"></i>
                    <span><?= e(__('nav.dashboard')) ?></span>
                </a>
                <?php if ($unreadCount > 0): ?>
                <span class="tl-notify-dot" aria-label="<?= (int)$unreadCount ?> unread notifications"><?= $unreadCount > 9 ? '9+' : (int)$unreadCount ?></span>
                <?php endif; ?>
            </span>
            <a href="<?= e(url('logout.php')) ?>" class="tl-util-btn tl-logout-btn" data-tl-logout title="<?= e(__('nav.logout')) ?>" aria-label="<?= e(__('nav.logout')) ?>">
                <i class="fa-solid fa-right-from-bracket"></i>
            </a>
        <?php else: ?>
            <a href="<?= e(url('login.php')) ?>" class="tl-text-link"><?= e(__('nav.login')) ?></a>
            <a href="<?= e(url('register.php')) ?>" class="btn btn-tl-amber tl-nav-cta" data-bs-toggle="modal" data-bs-target="#tlRegisterModal"><?= e(__('nav.register')) ?></a>
        <?php endif; ?>
    </div>
</div>
<?php
unset($navDropdownAutoClose, $dropdownAttrs);
?>
