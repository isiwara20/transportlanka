<?php
declare(strict_types=1);
require_once __DIR__ . '/app/bootstrap.php';

$cms = db()->query("SELECT * FROM cms_pages WHERE slug = 'terms' LIMIT 1")->fetch() ?: [];
$lang = current_lang();
$title = ($cms['title_' . $lang] ?? '') ?: ($cms['title_en'] ?? 'Terms & Conditions');
$cmsNote = trim((string)(($cms['content_' . $lang] ?? '') ?: ($cms['content_en'] ?? '')));

$pageTitle = $title . ' — ' . APP_NAME;
$bodyClass = 'page-legal page-terms';
$updated = '19 March 2026';

$sections = [
    [
        'id' => 'acceptance',
        'title' => '1. Acceptance of terms',
        'body' => [
            'By accessing TransportLanka.com, creating an account, or completing a booking, you agree to these Terms & Conditions and our Privacy Policy.',
            'If you do not agree, do not use the platform. We may update these terms; continued use after changes means you accept the revised version.',
        ],
    ],
    [
        'id' => 'platform',
        'title' => '2. About the platform',
        'body' => [
            'TransportLanka.com is a Sri Lanka–focused marketplace connecting travellers, corporate buyers, hotels/agencies, vehicle suppliers, and chauffeurs.',
            'We facilitate discovery, booking, payments, and coordination. Vehicle owners and suppliers remain responsible for the condition, licensing, insurance, and lawful operation of their vehicles and drivers unless a listing expressly states otherwise.',
        ],
    ],
    [
        'id' => 'accounts',
        'title' => '3. Accounts & eligibility',
        'body' => [
            'You must provide accurate registration details and keep login credentials confidential. Roles include customer, supplier, agency, driver, and corporate organisation.',
            'Email OTP verification is required before a new account is activated. We may suspend or terminate accounts that are abusive, fraudulent, or in breach of these terms.',
            'You must be legally able to enter contracts under Sri Lankan law. Self-drive hirers must hold a valid licence (or International Driving Permit / AA endorsement as applicable).',
        ],
    ],
    [
        'id' => 'bookings',
        'title' => '4. Bookings & service models',
        'body' => [
            'Supported models include self-drive rentals, with-driver hires, airport transfers, shared-route seats, tours, wedding/VIP, corporate, and long-term rentals.',
            'Prices, inclusions, kilometre allowances, waiting time, and driver allowances are shown on the listing or quote before payment. Taxes, tolls, parking, and extras may apply as disclosed.',
            'Shared-route tickets are issued with unique QR codes. Tickets are non-transferable unless the supplier expressly allows it, and must be presented for boarding scans.',
        ],
    ],
    [
        'id' => 'kyc',
        'title' => '5. Documents & KYC',
        'body' => [
            'Self-drive and certain partner roles require identity and licence documents (NIC/Passport, Driving Licence, business registration where relevant).',
            'Documents are used for verification and compliance. Providing forged or expired documents is grounds for cancellation without refund and may be reported to authorities.',
        ],
    ],
    [
        'id' => 'payments',
        'title' => '6. Payments, deposits & promos',
        'body' => [
            'Payments are processed in LKR through the methods shown at checkout. Promo codes apply only when eligibility rules (model, minimum amount, validity dates) are met.',
            'Security deposits for self-drive (and other products where stated) may be held in escrow and released after return inspection, less agreed deductions for fuel, excess km, late return, or damage.',
            'Agency marketplace jobs may require verified commission settlement before guest contact details are unlocked, to protect privacy and reduce abuse.',
        ],
    ],
    [
        'id' => 'cancellations',
        'title' => '7. Cancellations, changes & no-shows',
        'body' => [
            'Cancellation windows and fees depend on the product and are shown before you confirm payment. Late cancellations and no-shows may forfeit deposits or fares.',
            'Operator-initiated cancellations (for example a cancelled shared-route trip) are handled under the product policy, typically with refund of eligible prepaid amounts.',
            'Extensions and date changes require supplier availability and may need additional payment.',
        ],
    ],
    [
        'id' => 'conduct',
        'title' => '8. User conduct & vehicle use',
        'body' => [
            'You must not misuse vehicles, harass drivers or staff, attempt payment fraud, scrape the platform, or interfere with other users’ bookings.',
            'Self-drive hirers must obey traffic laws, return the vehicle in agreed condition, and not sublet or use the vehicle for illegal purposes. Fines, tolls, and parking incurred during the hire are generally the hirer’s responsibility unless stated otherwise.',
        ],
    ],
    [
        'id' => 'liability',
        'title' => '9. Liability & insurance',
        'body' => [
            'Suppliers are responsible for maintaining required insurance and roadworthiness. Platform facilitation does not make TransportLanka the vehicle owner or insurer.',
            'To the fullest extent permitted by Sri Lankan law, TransportLanka is not liable for indirect or consequential losses, supplier delays outside our control, or force majeure events (including severe weather, strikes, or regulatory closures).',
            'Nothing in these terms excludes liability that cannot be limited by law.',
        ],
    ],
    [
        'id' => 'partners',
        'title' => '10. Suppliers, agencies & drivers',
        'body' => [
            'Partner accounts must keep fleet data, rates, and availability accurate. Admin approval may be required before listings go live.',
            'Partners must honour confirmed bookings, update trip status honestly, and comply with local transport regulations and licensing rules.',
        ],
    ],
    [
        'id' => 'ip',
        'title' => '11. Intellectual property',
        'body' => [
            'Platform software, branding, content, and design are owned by TransportLanka or its licensors. You may not copy, reverse engineer, or reuse them without written permission.',
            'Listing photos and descriptions remain the responsibility of the uploading partner; by uploading, they grant us a licence to display them for marketplace purposes.',
        ],
    ],
    [
        'id' => 'law',
        'title' => '12. Governing law',
        'body' => [
            'These terms are governed by the laws of Sri Lanka. Disputes should first be raised via Support. Courts in Sri Lanka have exclusive jurisdiction, subject to mandatory consumer protections.',
        ],
    ],
    [
        'id' => 'contact',
        'title' => '13. Contact',
        'body' => [
            'Questions about these terms: support@transportlanka.com or the Support page. For urgent roadside issues, use the 24/7 phone line published on Support.',
        ],
    ],
];
require __DIR__ . '/includes/header.php';
?>
<section class="tl-page-banner" style="--tl-page-banner-accent: #102C43; --tl-page-banner-position: center 35%; --tl-page-banner-image: url('<?= e(url('assets/images/page-banners/support.jpg')) ?>');">
    <div class="tl-page-banner-media" aria-hidden="true"></div>
    <div class="tl-page-banner-shade" aria-hidden="true"></div>
    <div class="container tl-page-banner-inner">
        <div class="tl-page-banner-copy">
            <span class="tl-page-banner-eyebrow"><i class="fa-solid fa-file-contract"></i>Legal</span>
            <h1 class="tl-page-banner-title"><?= e($title) ?></h1>
            <p class="tl-page-banner-subtitle">Rules for using TransportLanka.com bookings, partner tools, payments, and account access across Sri Lanka.</p>
        </div>
    </div>
</section>

<div class="tl-partner-page tl-legal-page">
    <div class="container py-4 py-lg-5">
        <div class="tl-legal-meta">
            <span><i class="fa-regular fa-calendar"></i> Last updated <?= e($updated) ?></span>
            <span><i class="fa-solid fa-scale-balanced"></i> Governed by Sri Lankan law</span>
            <a href="<?= e(url('privacy.php')) ?>"><i class="fa-solid fa-user-shield"></i> Privacy Policy</a>
        </div>

        <?php if ($cmsNote !== ''): ?>
        <div class="tl-legal-cms-note"><?= nl2br(e($cmsNote)) ?></div>
        <?php endif; ?>

        <div class="tl-legal-layout">
            <nav class="tl-legal-toc" aria-label="Terms sections">
                <strong class="tl-legal-toc-title">On this page</strong>
                <ol>
                    <?php foreach ($sections as $s): ?>
                    <li><a href="#<?= e($s['id']) ?>"><?= e(preg_replace('/^\d+\.\s*/', '', $s['title'])) ?></a></li>
                    <?php endforeach; ?>
                </ol>
            </nav>

            <div class="tl-legal-content">
                <?php foreach ($sections as $s): ?>
                <section class="tl-legal-section" id="<?= e($s['id']) ?>">
                    <h2><?= e($s['title']) ?></h2>
                    <?php foreach ($s['body'] as $para): ?>
                    <p><?= e($para) ?></p>
                    <?php endforeach; ?>
                </section>
                <?php endforeach; ?>

                <div class="tl-legal-footer-cta">
                    <div>
                        <h3>Need help with a booking?</h3>
                        <p class="mb-0">Check the FAQ first, or open a support ticket with your booking reference.</p>
                    </div>
                    <div class="tl-legal-footer-actions">
                        <a href="<?= e(url('faq.php')) ?>" class="btn btn-outline-secondary btn-sm">FAQ</a>
                        <a href="<?= e(url('support.php')) ?>" class="btn btn-tl-teal btn-sm">Support</a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
