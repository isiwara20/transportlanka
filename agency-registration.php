<?php
declare(strict_types=1);
require_once __DIR__ . '/app/bootstrap.php';
$pageTitle = __('nav.agency_reg') . ' — ' . APP_NAME;
require __DIR__ . '/includes/header.php';

$highlights = [
    ['fa-hotel', 'Hotels, villas & SLTDA agencies welcome'],
    ['fa-shield-halved', 'Guest contacts unlock only after commission'],
    ['fa-percent', 'Configure your agency commission (e.g. 5%)'],
    ['fa-truck-fast', 'Vetted suppliers claim jobs atomically'],
];

$steps = [
    ['01', 'Register', 'Create an agency / hotel account and verify your property details.'],
    ['02', 'Post a hire', 'Submit pickup, drop-off, passengers, and agreed fare for your guest.'],
    ['03', 'Supplier claims', 'Verified fleets claim the job; contacts stay private until commission is paid.'],
    ['04', 'Earn & settle', 'Track commissions and guest trip status in your agency portal.'],
];
?>
<section class="tl-page-banner" style="--tl-page-banner-accent: #35B7A9; --tl-page-banner-position: center 40%; --tl-page-banner-image: url('<?= e(url('assets/images/page-banners/agency.jpg')) ?>');">
    <div class="tl-page-banner-media" aria-hidden="true"></div>
    <div class="tl-page-banner-shade" aria-hidden="true"></div>
    <div class="container tl-page-banner-inner">
        <div class="tl-page-banner-copy">
            <span class="tl-page-banner-eyebrow"><i class="fa-solid fa-hotel"></i>Agency marketplace</span>
            <h1 class="tl-page-banner-title"><?= e(__('nav.agency_reg')) ?></h1>
            <p class="tl-page-banner-subtitle">Outsource guest transport with accountable suppliers — commissions, privacy locks, and clear LKR settlements.</p>
            <div class="tl-corporate-banner-actions">
                <a href="<?= e(url('register.php?role=agency')) ?>" class="btn btn-tl-amber">Register agency / hotel</a>
                <a href="<?= e(url('contact.php')) ?>" class="btn btn-outline-light btn-sm">Speak with partnerships</a>
            </div>
        </div>
    </div>
</section>

<div class="tl-partner-page">
    <div class="container py-4 py-lg-5">
        <div class="tl-catalog-highlights">
            <?php foreach ($highlights as [$icon, $text]): ?>
            <div class="tl-catalog-highlight">
                <i class="fa-solid <?= e($icon) ?>"></i>
                <span><?= e($text) ?></span>
            </div>
            <?php endforeach; ?>
        </div>

        <section class="tl-corporate-section">
            <div class="tl-corporate-section-head">
                <span class="tl-eyebrow">How it works</span>
                <h2 class="tl-corporate-section-title">Submit hires without risking guest privacy</h2>
            </div>
            <ol class="tl-corporate-steps">
                <?php foreach ($steps as [$num, $title, $copy]): ?>
                <li class="tl-corporate-step">
                    <span class="tl-corporate-step-num"><?= e($num) ?></span>
                    <div>
                        <h3 class="tl-corporate-step-title"><?= e($title) ?></h3>
                        <p class="tl-corporate-step-copy mb-0"><?= e($copy) ?></p>
                    </div>
                </li>
                <?php endforeach; ?>
            </ol>
        </section>

        <section class="tl-agency-split-example">
            <div>
                <span class="tl-eyebrow">Sample split</span>
                <h2 class="tl-corporate-section-title">Transparent commission example</h2>
                <p class="tl-corporate-section-lead mb-0">Agreed guest fare of LKR 45,000 with a 5% agency commission and 10% platform fee — contacts unlock only after the combined commission is paid.</p>
            </div>
            <div class="tl-agency-split-card">
                <div class="tl-agency-split-row"><span>Agreed hire fare</span><strong>LKR 45,000.00</strong></div>
                <div class="tl-agency-split-row"><span>Agency commission (5%)</span><strong>LKR 2,250.00</strong></div>
                <div class="tl-agency-split-row"><span>Platform fee (10%)</span><strong>LKR 4,500.00</strong></div>
                <div class="tl-agency-split-total"><span>Unlock amount</span><strong>LKR 6,750.00</strong></div>
            </div>
        </section>

        <section class="tl-corporate-cta">
            <div class="tl-corporate-cta-copy">
                <span class="tl-eyebrow">Partner with TransportLanka</span>
                <h2 class="tl-corporate-cta-title">Start posting guest hires this week</h2>
                <p class="tl-corporate-cta-lead mb-0">Register your hotel or travel agency and connect to vetted islandwide fleets.</p>
            </div>
            <div class="tl-corporate-cta-actions">
                <a href="<?= e(url('register.php?role=agency')) ?>" class="btn btn-tl-teal">Create agency account</a>
            </div>
        </section>
    </div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
