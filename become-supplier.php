<?php
declare(strict_types=1);
require_once __DIR__ . '/app/bootstrap.php';
$pageTitle = __('nav.become_supplier') . ' — ' . APP_NAME;
require __DIR__ . '/includes/header.php';

$highlights = [
    ['fa-calendar-check', 'Instant & quote bookings with conflict-free calendars'],
    ['fa-handshake', 'Agency / hotel job marketplace claims'],
    ['fa-chair', 'Shared-route seat publishing with QR boarding'],
    ['fa-sack-dollar', 'Transparent ledger payouts to your bank'],
];

$docs = [
    'Owner NIC / Passport or Business Registration',
    'Vehicle CR (Certificate of Registration)',
    'Valid Comprehensive Insurance & Revenue Licence',
    'Commercial Bank Account Verification',
];

$steps = [
    ['01', 'Register', 'Create a supplier account and verify your contact details.'],
    ['02', 'Upload KYC', 'Submit ownership, insurance, and bank documents for review.'],
    ['03', 'List fleet', 'Add vehicles, rates, and availability calendars.'],
    ['04', 'Earn', 'Accept bookings, jobs, and shared seats — get paid via ledger.'],
];
?>
<section class="tl-page-banner" style="--tl-page-banner-accent: #35B7A9; --tl-page-banner-position: center 40%; --tl-page-banner-image: url('<?= e(url('assets/images/page-banners/become-supplier.jpg')) ?>');">
    <div class="tl-page-banner-media" aria-hidden="true"></div>
    <div class="tl-page-banner-shade" aria-hidden="true"></div>
    <div class="container tl-page-banner-inner">
        <div class="tl-page-banner-copy">
            <span class="tl-page-banner-eyebrow"><i class="fa-solid fa-car-side"></i>Supplier ecosystem</span>
            <h1 class="tl-page-banner-title"><?= e(__('nav.become_supplier')) ?></h1>
            <p class="tl-page-banner-subtitle">Own 1 hybrid sedan or 40 tourist coaches — connect to direct rentals, hotel hires, and islandwide shared seats.</p>
            <div class="tl-corporate-banner-actions">
                <a href="<?= e(url('register.php?role=supplier')) ?>" class="btn btn-tl-teal">Register as a supplier</a>
                <a href="<?= e(url('contact.php')) ?>" class="btn btn-outline-light btn-sm">Talk to partnerships</a>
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
                <span class="tl-eyebrow">How onboarding works</span>
                <h2 class="tl-corporate-section-title">From registration to live fleet</h2>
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

        <section class="tl-partner-split">
            <div class="tl-partner-docs">
                <span class="tl-eyebrow">Documents required</span>
                <h2 class="tl-corporate-section-title">KYC checklist before go-live</h2>
                <ul class="tl-partner-checklist">
                    <?php foreach ($docs as $doc): ?>
                    <li><i class="fa-solid fa-circle-check"></i><?= e($doc) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
            <div class="tl-partner-cta-panel">
                <h3 class="tl-partner-cta-panel-title">Ready to list your fleet?</h3>
                <p class="tl-partner-cta-panel-copy">Join verified suppliers earning across self-drive, chauffeur, airport, and shared-route demand.</p>
                <a href="<?= e(url('register.php?role=supplier')) ?>" class="btn btn-tl-primary w-100">Create supplier account</a>
            </div>
        </section>
    </div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
