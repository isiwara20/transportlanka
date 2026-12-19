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
    <li class="nav-item"><a class="nav-link <?= $navActive('self-drive.php') ?>" href="<?= e(url('self-drive.php')) ?>"><?= e(__('nav.self_drive')) ?></a></li>
    <li class="nav-item"><a class="nav-link <?= $navActive('with-driver.php') ?>" href="<?= e(url('with-driver.php')) ?>"><?= e(__('nav.with_driver')) ?></a></li>
    <li class="nav-item"><a class="nav-link <?= $navActive('airport-transfers.php') ?>" href="<?= e(url('airport-transfers.php')) ?>"><?= e(__('nav.airport')) ?></a></li>
    <li class="nav-item"><a class="nav-link <?= $navActive('shared-routes.php') ?>" href="<?= e(url('shared-routes.php')) ?>"><?= e(__('nav.shared_routes')) ?></a></li>
    <li class="nav-item dropdown">
        <a class="nav-link dropdown-toggle" href="#" data-bs-toggle="dropdown"<?= $dropdownAttrs ?> aria-expanded="false"><?= e(__('nav.more')) ?></a>
        <ul class="dropdown-menu tl-dropdown shadow-lg border-0">
            <li><a class="dropdown-item" href="<?= e(url('tours.php')) ?>"><i class="fa-solid fa-map-location-dot"></i><?= e(__('nav.tours')) ?></a></li>
            <li><a class="dropdown-item" href="<?= e(url('wedding-vip.php')) ?>"><i class="fa-solid fa-heart"></i><?= e(__('nav.wedding')) ?></a></li>
            <li><a class="dropdown-item" href="<?= e(url('corporate-rentals.php')) ?>"><i class="fa-solid fa-building"></i><?= e(__('nav.corporate')) ?></a></li>
            <li><a class="dropdown-item" href="<?= e(url('long-term.php')) ?>"><i class="fa-solid fa-calendar-check"></i><?= e(__('nav.long_term')) ?></a></li>
            <li><a class="dropdown-item" href="<?= e(url('categories.php')) ?>"><i class="fa-solid fa-layer-group"></i><?= e(__('nav.categories')) ?></a></li>
            <li><a class="dropdown-item" href="<?= e(url('offers.php')) ?>"><i class="fa-solid fa-tags"></i><?= e(__('nav.offers')) ?></a></li>
            <li><hr class="dropdown-divider"></li>
            <li><a class="dropdown-item" href="<?= e(url('become-supplier.php')) ?>"><i class="fa-solid fa-car-side"></i><?= e(__('nav.become_supplier')) ?></a></li>
            <li><a class="dropdown-item" href="<?= e(url('agency-registration.php')) ?>"><i class="fa-solid fa-hotel"></i><?= e(__('nav.agency_reg')) ?></a></li>
            <li><a class="dropdown-item" href="<?= e(url('support.php')) ?>"><i class="fa-solid fa-headset"></i><?= e(__('nav.support')) ?></a></li>
        </ul>
    </li>
</ul>

<div class="tl-navbar-actions">
    <div class="tl-util-group">
        <div class="dropdown">
            <button class="tl-util-btn dropdown-toggle" data-bs-toggle="dropdown" aria-expanded="false" title="Language">
                <i class="fa-solid fa-globe"></i>
                <span><?= strtoupper(e($lang)) ?></span>
            </button>
            <ul class="dropdown-menu dropdown-menu-end tl-dropdown notranslate">
                <li><a class="dropdown-item <?= $lang==='en'?'active':'' ?>" href="<?= e($cleanUrl . $langPrefix . 'lang=en') ?>" data-tl-lang-switch="en">English (EN)</a></li>
                <li><a class="dropdown-item <?= $lang==='si'?'active':'' ?>" href="<?= e($cleanUrl . $langPrefix . 'lang=si') ?>" data-tl-lang-switch="si">සිංහල (SI)</a></li>
                <li><a class="dropdown-item <?= $lang==='ta'?'active':'' ?>" href="<?= e($cleanUrl . $langPrefix . 'lang=ta') ?>" data-tl-lang-switch="ta">தமிழ் (TA)</a></li>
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
            <a href="<?= e(url('register.php')) ?>" class="btn btn-tl-amber tl-nav-cta"><?= e(__('nav.register')) ?></a>
        <?php endif; ?>
    </div>
</div>
<?php
unset($navDropdownAutoClose, $dropdownAttrs);
?>
