<?php
declare(strict_types=1);
require_once __DIR__ . '/app/bootstrap.php';

$pageTitle = __('nav.corporate') . ' — ' . APP_NAME;
require __DIR__ . '/includes/header.php';

$highlights = [
    ['fa-building', 'Company-wide mobility under one account'],
    ['fa-sitemap', 'Department cost centers & spend caps'],
    ['fa-user-check', 'Manager approval before dispatch'],
    ['fa-file-invoice-dollar', 'Monthly consolidated LKR invoices'],
];

$capabilities = [
    [
        'fa-users-gear',
        'Employee booking portal',
        'Staff request self-drive, chauffeur, or airport trips with policy rules baked in — no more ad-hoc WhatsApp bookings.',
    ],
    [
        'fa-scale-balanced',
        'Policy & spend control',
        'Assign cost centers (e.g. CC-EXEC, CC-LOG) with monthly LKR limits and vehicle class restrictions per role.',
    ],
    [
        'fa-clipboard-check',
        'Approval workflows',
        'Route trips to managers before fleet dispatch. Keep an audit trail for finance and compliance.',
    ],
    [
        'fa-chart-column',
        'Reporting & billing',
        'Download itemized monthly statements with VAT-ready lines, trip history, and department breakdowns.',
    ],
];

$steps = [
    ['01', 'Register', 'Create a corporate account and verify your company profile.'],
    ['02', 'Configure', 'Add cost centers, managers, employees, and negotiated rate preferences.'],
    ['03', 'Book & approve', 'Staff request trips; managers approve; suppliers dispatch.'],
    ['04', 'Settle monthly', 'Pay one consolidated invoice with full trip-level detail.'],
];
?>
<section class="tl-page-banner is-corporate" style="--tl-page-banner-accent: #35B7A9; --tl-page-banner-position: center 30%; --tl-page-banner-image: url('<?= e(url('assets/images/page-banners/corporate-rentals.jpg')) ?>');">
    <div class="tl-page-banner-media" aria-hidden="true"></div>
    <div class="tl-page-banner-shade" aria-hidden="true"></div>
    <div class="container tl-page-banner-inner">
        <div class="tl-page-banner-copy">
            <span class="tl-page-banner-eyebrow"><i class="fa-solid fa-building"></i>Enterprise mobility</span>
            <h1 class="tl-page-banner-title"><?= e(__('nav.corporate')) ?></h1>
            <p class="tl-page-banner-subtitle">Centralize employee travel across Sri Lanka — cost centers, approvals, negotiated rates, and one monthly LKR invoice.</p>
            <div class="tl-corporate-banner-actions">
                <a href="<?= e(url('register.php?role=corporate')) ?>" class="btn btn-tl-amber">Register corporate account</a>
                <a href="<?= e(url('contact.php')) ?>" class="btn btn-outline-light btn-sm">Talk to sales</a>
            </div>
        </div>
    </div>
</section>

<div class="tl-corporate-page">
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
                <span class="tl-eyebrow">Built for companies</span>
                <h2 class="tl-corporate-section-title">Control every trip without slowing teams down</h2>
                <p class="tl-corporate-section-lead">Replace scattered vendor chats with a single portal for bookings, approvals, and finance-ready reporting.</p>
            </div>
            <div class="tl-corporate-capability-list">
                <?php foreach ($capabilities as [$icon, $title, $copy]): ?>
                <article class="tl-corporate-capability">
                    <div class="tl-corporate-capability-icon"><i class="fa-solid <?= e($icon) ?>"></i></div>
                    <div>
                        <h3 class="tl-corporate-capability-title"><?= e($title) ?></h3>
                        <p class="tl-corporate-capability-copy mb-0"><?= e($copy) ?></p>
                    </div>
                </article>
                <?php endforeach; ?>
            </div>
        </section>

        <section class="tl-corporate-section">
            <div class="tl-corporate-section-head">
                <span class="tl-eyebrow">How it works</span>
                <h2 class="tl-corporate-section-title">From onboarding to monthly settlement</h2>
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

        <section class="tl-corporate-cta">
            <div class="tl-corporate-cta-copy">
                <span class="tl-eyebrow">Ready when you are</span>
                <h2 class="tl-corporate-cta-title">Open your corporate portal this week</h2>
                <p class="tl-corporate-cta-lead mb-0">Onboard your first cost centers, invite managers, and start booking self-drive, chauffeur, and airport fleets under one account.</p>
            </div>
            <div class="tl-corporate-cta-actions">
                <a href="<?= e(url('register.php?role=corporate')) ?>" class="btn btn-tl-teal">Create corporate account</a>
                <a href="<?= e(url('self-drive.php')) ?>" class="btn btn-outline-secondary">Browse fleet</a>
            </div>
        </section>
    </div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
