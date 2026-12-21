<?php
declare(strict_types=1);
require_once __DIR__ . '/app/bootstrap.php';

$cms = [];
try {
    $cms = db()->query("SELECT * FROM cms_pages WHERE slug = 'about' LIMIT 1")->fetch() ?: [];
} catch (Throwable $e) {
    $cms = [];
}

$lang = current_lang();
$cmsTitle = trim((string)(($cms['title_' . $lang] ?? '') ?: ($cms['title_en'] ?? '')));
$cmsBody = trim((string)(($cms['content_' . $lang] ?? '') ?: ($cms['content_en'] ?? '')));

$title = $cmsTitle !== '' ? $cmsTitle : 'About Us';
$pageTitle = $title . ' — ' . APP_NAME;
$bodyClass = 'page-about';

$stats = [
    ['25', 'Districts covered'],
    ['4', 'Booking models'],
    ['13+', 'Vehicle categories'],
    ['3', 'Languages EN · SI · TA'],
];

$promises = [
    [
        'fa-scale-balanced',
        'Transparent LKR pricing',
        'Itemised daily rates, fuel allowances, deposits, and fees shown before you pay — no surprise add-ons at the kerb.',
    ],
    [
        'fa-shield-halved',
        'Verified partners & KYC',
        'Suppliers and drivers complete compliance checks. Identity documents stay in restricted storage for rental eligibility.',
    ],
    [
        'fa-hand-holding-dollar',
        'Escrow-style deposits',
        'Security deposits are held against the booking and released after return inspection for excess km, fuel, and damage checks.',
    ],
    [
        'fa-headset',
        'Ops support that stays with you',
        'Roadside help, booking changes, and shared-route boarding issues route through a single desk linked to your reference.',
    ],
];

$models = [
    [
        'fa-key',
        'Self-drive',
        'Hybrid and petrol fleet for residents and visitors with clear km allowances and deposit rules.',
        'self-drive.php',
        'Browse fleet',
    ],
    [
        'fa-user-tie',
        'With driver',
        'Chauffeur day hires and multi-day tours with fuel, bata, and overnight rules calculated upfront.',
        'with-driver.php',
        'Book chauffeur',
    ],
    [
        'fa-plane-arrival',
        'Airport transfers',
        'BIA and other airport runs with waiting windows and fixed-route clarity for arrivals and departures.',
        'airport-transfers.php',
        'Check transfers',
    ],
    [
        'fa-chair',
        'Shared-route seats',
        'Intercity shuttles with live seat maps and QR boarding tickets — pay only for the seats you need.',
        'shared-routes.php',
        'Find seats',
    ],
];

$audiences = [
    [
        'fa-suitcase-rolling',
        'Travellers & locals',
        'Search islandwide inventory, compare options in LKR, and manage bookings from a single customer portal.',
    ],
    [
        'fa-car-side',
        'Vehicle suppliers',
        'List approved fleet, set rates and availability, and receive verified bookings with clear settlement trails.',
    ],
    [
        'fa-hotel',
        'Hotels & travel desks',
        'Post guest hire requests on the agency marketplace without exposing contacts until a claim is confirmed.',
    ],
    [
        'fa-building',
        'Corporate teams',
        'Standardise staff transfers, long-term hires, and approved vehicle categories under one account.',
    ],
];

$pillars = [
    ['fa-file-shield', 'Document-ready rentals', 'NIC, passport, and driving permit checks when the product requires them.'],
    ['fa-qrcode', 'QR boarding for seats', 'Each shared-route ticket is unique and scanned once at boarding.'],
    ['fa-language', 'EN · Sinhala · Tamil', 'Browse and book in the language you prefer — preference saved with your account.'],
    ['fa-clock', 'Asia/Colombo operations', 'Schedules, invoices, and support follow Sri Lanka local time.'],
];
?>
<?php require __DIR__ . '/includes/header.php'; ?>

<section class="tl-page-banner" style="--tl-page-banner-accent: #35B7A9; --tl-page-banner-position: center 42%; --tl-page-banner-image: url('<?= e(url('assets/images/page-banners/tours.jpg')) ?>');">
    <div class="tl-page-banner-media" aria-hidden="true"></div>
    <div class="tl-page-banner-shade" aria-hidden="true"></div>
    <div class="container tl-page-banner-inner">
        <div class="tl-page-banner-copy">
            <span class="tl-page-banner-eyebrow"><i class="fa-solid fa-island-tropical"></i>TransportLanka.com</span>
            <h1 class="tl-page-banner-title"><?= e($title) ?></h1>
            <p class="tl-page-banner-subtitle">Sri Lanka’s mobility marketplace — self-drive, chauffeur, airport transfers, and shared-route seats across the island, built for travellers and local partners.</p>
        </div>
    </div>
</section>

<div class="tl-about-page">
    <section class="tl-about-story">
        <div class="container">
            <div class="tl-about-story-grid">
                <div class="tl-about-story-copy">
                    <span class="tl-eyebrow">Our story</span>
                    <h2 class="tl-section-title">Built for how Sri Lanka actually moves</h2>
                    <?php if ($cmsBody !== ''): ?>
                    <div class="tl-about-cms lead text-muted"><?= nl2br(e($cmsBody)) ?></div>
                    <?php else: ?>
                    <p class="lead text-muted mb-3">
                        TransportLanka.com brings islandwide vehicle hire and intercity seats into one platform — with transparent pricing, verified partners, and support that speaks English, Sinhala, and Tamil.
                    </p>
                    <p class="text-muted mb-0">
                        Whether you need a weekend hybrid out of Colombo, a chauffeur for the hill country, a BIA pickup, or a single seat on a Colombo–Kandy shuttle, you search once, see the full LKR cost, and travel with a clear booking reference.
                    </p>
                    <?php endif; ?>
                </div>
                <aside class="tl-about-story-aside" aria-label="Platform snapshot">
                    <div class="tl-about-aside-card">
                        <span class="tl-about-aside-kicker">Platform snapshot</span>
                        <ul class="tl-about-aside-list">
                            <li><i class="fa-solid fa-check"></i>One account for customers, suppliers, agencies &amp; drivers</li>
                            <li><i class="fa-solid fa-check"></i>Server-verified quotes before payment</li>
                            <li><i class="fa-solid fa-check"></i>KYC-ready self-drive &amp; partner onboarding</li>
                            <li><i class="fa-solid fa-check"></i>Shared-route QR tickets &amp; live seat maps</li>
                            <li><i class="fa-solid fa-check"></i>24/7 roadside line + ticketed support desk</li>
                        </ul>
                        <a href="<?= e(url('register.php')) ?>" class="btn btn-tl-amber w-100 mt-3">
                            Create a free account <i class="fa-solid fa-arrow-right ms-1"></i>
                        </a>
                    </div>
                </aside>
            </div>
        </div>
    </section>

    <section class="tl-about-stats" aria-label="Key facts">
        <div class="container">
            <div class="tl-about-stats-row">
                <?php foreach ($stats as [$num, $label]): ?>
                <div class="tl-about-stat">
                    <strong class="tl-about-stat-num"><?= e($num) ?></strong>
                    <span class="tl-about-stat-label"><?= e($label) ?></span>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <section class="tl-about-promises">
        <div class="container">
            <div class="tl-section-head" data-reveal>
                <div>
                    <span class="tl-eyebrow">What we stand for</span>
                    <h2 class="tl-section-title">Promises we keep on every booking</h2>
                </div>
            </div>
            <div class="row g-3 g-lg-4">
                <?php foreach ($promises as $i => [$icon, $heading, $copy]): ?>
                <div class="col-md-6" data-reveal style="--reveal-delay:<?= (int)($i * 60) ?>ms">
                    <article class="tl-about-promise">
                        <span class="tl-about-promise-icon" aria-hidden="true"><i class="fa-solid <?= e($icon) ?>"></i></span>
                        <div>
                            <h3 class="tl-about-promise-title"><?= e($heading) ?></h3>
                            <p class="tl-about-promise-copy mb-0"><?= e($copy) ?></p>
                        </div>
                    </article>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <section class="tl-about-models tl-home-band">
        <div class="container">
            <div class="tl-section-head" data-reveal>
                <div>
                    <span class="tl-eyebrow">What we operate</span>
                    <h2 class="tl-section-title">Four ways to move across Sri Lanka</h2>
                </div>
                <a href="<?= e(url('categories.php')) ?>" class="tl-link-arrow">All categories <i class="fa-solid fa-arrow-right"></i></a>
            </div>
            <div class="row g-3 g-lg-4">
                <?php foreach ($models as $i => [$icon, $heading, $copy, $href, $cta]): ?>
                <div class="col-sm-6 col-xl-3" data-reveal style="--reveal-delay:<?= (int)($i * 70) ?>ms">
                    <a href="<?= e(url($href)) ?>" class="tl-about-model">
                        <span class="tl-about-model-icon" aria-hidden="true"><i class="fa-solid <?= e($icon) ?>"></i></span>
                        <h3 class="tl-about-model-title"><?= e($heading) ?></h3>
                        <p class="tl-about-model-copy"><?= e($copy) ?></p>
                        <span class="tl-about-model-cta"><?= e($cta) ?> <i class="fa-solid fa-arrow-right"></i></span>
                    </a>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <section class="tl-about-audience">
        <div class="container">
            <div class="tl-section-head" data-reveal>
                <div>
                    <span class="tl-eyebrow">Who it’s for</span>
                    <h2 class="tl-section-title">One platform, many roles</h2>
                </div>
            </div>
            <div class="row g-3">
                <?php foreach ($audiences as $i => [$icon, $heading, $copy]): ?>
                <div class="col-md-6 col-xl-3" data-reveal style="--reveal-delay:<?= (int)($i * 60) ?>ms">
                    <article class="tl-about-audience-card">
                        <span class="tl-about-audience-icon" aria-hidden="true"><i class="fa-solid <?= e($icon) ?>"></i></span>
                        <h3 class="tl-about-audience-title"><?= e($heading) ?></h3>
                        <p class="tl-about-audience-copy mb-0"><?= e($copy) ?></p>
                    </article>
                </div>
                <?php endforeach; ?>
            </div>
            <div class="tl-about-partner-actions" data-reveal>
                <a href="<?= e(url('become-supplier.php')) ?>" class="btn btn-tl-teal">Become a supplier</a>
                <a href="<?= e(url('agency-registration.php')) ?>" class="btn btn-outline-secondary">Register as an agency</a>
            </div>
        </div>
    </section>

    <section class="tl-about-pillars">
        <div class="container">
            <div class="tl-about-pillars-band">
                <div class="tl-about-pillars-intro" data-reveal>
                    <span class="tl-eyebrow">Trust &amp; safety</span>
                    <h2 class="tl-section-title text-white">Designed for safer hires on Sri Lankan roads</h2>
                    <p class="tl-about-pillars-lead mb-0">From document checks to QR boarding and Asia/Colombo ops timing — the platform is built around how travel actually works here.</p>
                </div>
                <div class="tl-about-pillars-grid">
                    <?php foreach ($pillars as $i => [$icon, $heading, $copy]): ?>
                    <article class="tl-about-pillar" data-reveal style="--reveal-delay:<?= (int)($i * 70) ?>ms">
                        <span class="tl-about-pillar-icon" aria-hidden="true"><i class="fa-solid <?= e($icon) ?>"></i></span>
                        <h3 class="tl-about-pillar-title"><?= e($heading) ?></h3>
                        <p class="tl-about-pillar-copy mb-0"><?= e($copy) ?></p>
                    </article>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </section>

    <section class="tl-about-cta">
        <div class="container">
            <div class="tl-about-cta-band" data-reveal>
                <div>
                    <span class="tl-eyebrow">Ready when you are</span>
                    <h2 class="tl-section-title mb-2">Plan your next journey with TransportLanka</h2>
                    <p class="text-muted mb-0">Search live inventory, compare transparent LKR quotes, or talk to support if you need a hand.</p>
                </div>
                <div class="tl-about-cta-actions">
                    <a href="<?= e(url('self-drive.php')) ?>" class="btn btn-tl-amber btn-lg px-4">Browse fleet</a>
                    <a href="<?= e(url('support.php')) ?>" class="btn btn-outline-secondary btn-lg px-4">Contact support</a>
                </div>
            </div>
        </div>
    </section>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
