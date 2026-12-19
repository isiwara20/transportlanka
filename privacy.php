<?php
declare(strict_types=1);
require_once __DIR__ . '/app/bootstrap.php';

$cms = db()->query("SELECT * FROM cms_pages WHERE slug = 'privacy' LIMIT 1")->fetch() ?: [];
$lang = current_lang();
$title = ($cms['title_' . $lang] ?? '') ?: ($cms['title_en'] ?? 'Privacy Policy');
$cmsNote = trim((string)(($cms['content_' . $lang] ?? '') ?: ($cms['content_en'] ?? '')));

$pageTitle = $title . ' — ' . APP_NAME;
$bodyClass = 'page-legal page-privacy';
$updated = '19 March 2026';

$sections = [
    [
        'id' => 'intro',
        'title' => '1. Introduction',
        'body' => [
            'TransportLanka.com (“we”, “us”) respects your privacy. This policy explains what personal data we collect, why we use it, how we store it, and the choices you have.',
            'It applies to the public website, customer and partner portals, and related booking services operated for users in Sri Lanka and visiting travellers.',
        ],
    ],
    [
        'id' => 'collect',
        'title' => '2. Information we collect',
        'body' => [
            'Account data: name, email, phone, preferred language, organisation name (for partner/corporate roles), and password hashes (never plain-text passwords).',
            'KYC / compliance: NIC or Passport details, Driving Licence, and business registration documents when required for self-drive or partner onboarding.',
            'Booking data: trip details, pickup/drop-off locations, vehicle preferences, shared-route seat selections, support tickets, and communication related to your hire.',
            'Technical data: IP address, device/browser type, session cookies needed for login and security, and basic usage logs for fraud prevention and reliability.',
        ],
    ],
    [
        'id' => 'use',
        'title' => '3. How we use your information',
        'body' => [
            'To create and secure your account (including email OTP verification and password reset).',
            'To process bookings, payments coordination, deposits, refunds, and partner commissions.',
            'To verify identity and driving eligibility where a product requires KYC.',
            'To send transactional messages (booking confirmations, OTP codes, ticket QR notices, support replies). Marketing messages are only sent where permitted and can be declined where applicable.',
            'To detect abuse, enforce our Terms, and improve platform safety and performance.',
        ],
    ],
    [
        'id' => 'sharing',
        'title' => '4. Sharing with partners',
        'body' => [
            'Verified suppliers, drivers, or agencies receive the booking details needed to fulfil a confirmed hire (for example pickup time, route, and contact details when unlock rules are met).',
            'On the agency hire marketplace, guest name and phone may remain locked until a supplier claims the job and completes required commission settlement — reducing spam and protecting hotel guest privacy.',
            'We do not sell personal data. We may share information with payment processors, SMS/email providers, auditors, or authorities when required by law or to protect users’ safety.',
        ],
    ],
    [
        'id' => 'payments',
        'title' => '5. Payments & cards',
        'body' => [
            'Payment card details are processed by payment providers. Card numbers are not stored on TransportLanka application servers.',
            'We retain booking amounts, payment status, promo usage, and refund references needed for finance and dispute handling.',
        ],
    ],
    [
        'id' => 'kyc-storage',
        'title' => '6. KYC document storage',
        'body' => [
            'Identity and licence documents are stored in restricted private storage and accessed only by authorised compliance reviewers and systems that need them for verification.',
            'You must upload clear, authentic documents. We may delete or archive KYC files when no longer required for legal, safety, or contractual purposes.',
        ],
    ],
    [
        'id' => 'cookies',
        'title' => '7. Cookies & sessions',
        'body' => [
            'We use essential cookies/sessions for authentication, CSRF protection, language preference, and theme settings.',
            'Disabling essential cookies may prevent sign-in or booking flows from working correctly.',
        ],
    ],
    [
        'id' => 'retention',
        'title' => '8. Retention',
        'body' => [
            'We keep account and booking records for as long as needed to provide the service, meet legal/accounting duties, resolve disputes, and prevent fraud.',
            'You may request account closure subject to open bookings, unpaid balances, and retention obligations.',
        ],
    ],
    [
        'id' => 'security',
        'title' => '9. Security',
        'body' => [
            'We use industry-standard safeguards such as password hashing, CSRF tokens, rate limits on login/OTP flows, and role-based access to portals.',
            'No method of transmission or storage is 100% secure. Please use a strong unique password and protect your email inbox used for OTP codes.',
        ],
    ],
    [
        'id' => 'rights',
        'title' => '10. Your choices & rights',
        'body' => [
            'You may access or update many profile fields in your portal. For corrections to KYC records, contact Support.',
            'You may request information about data we hold about you, or ask us to correct inaccurate data, subject to identity verification and legal exceptions.',
            'Where processing is based on consent, you may withdraw consent for future processing without affecting prior lawful use.',
        ],
    ],
    [
        'id' => 'children',
        'title' => '11. Children',
        'body' => [
            'The platform is not directed at children under 18. Self-drive and partner roles require legal capacity and valid credentials. We do not knowingly collect data from children for account creation.',
        ],
    ],
    [
        'id' => 'international',
        'title' => '12. International travellers',
        'body' => [
            'If you book while visiting Sri Lanka, your data may be processed in Sri Lanka to fulfil local transport services, KYC, and support.',
            'Foreign visitors should ensure passport and driving permit details submitted for self-drive are accurate and current.',
        ],
    ],
    [
        'id' => 'changes',
        'title' => '13. Policy changes',
        'body' => [
            'We may update this Privacy Policy from time to time. The “Last updated” date at the top of this page will change when we do. Material changes may also be highlighted in-product or by email where appropriate.',
        ],
    ],
    [
        'id' => 'contact',
        'title' => '14. Contact',
        'body' => [
            'Privacy questions: support@transportlanka.com. You can also open a ticket on the Support page. For account security issues (suspected takeover), contact us immediately and reset your password via Forgot password.',
        ],
    ],
];
require __DIR__ . '/includes/header.php';
?>
<section class="tl-page-banner" style="--tl-page-banner-accent: #1B4263; --tl-page-banner-position: center 40%; --tl-page-banner-image: url('<?= e(url('assets/images/page-banners/agency.jpg')) ?>');">
    <div class="tl-page-banner-media" aria-hidden="true"></div>
    <div class="tl-page-banner-shade" aria-hidden="true"></div>
    <div class="container tl-page-banner-inner">
        <div class="tl-page-banner-copy">
            <span class="tl-page-banner-eyebrow"><i class="fa-solid fa-user-shield"></i>Privacy</span>
            <h1 class="tl-page-banner-title"><?= e($title) ?></h1>
            <p class="tl-page-banner-subtitle">How TransportLanka collects, uses, and protects account, KYC, booking, and payment-related information.</p>
        </div>
    </div>
</section>

<div class="tl-partner-page tl-legal-page">
    <div class="container py-4 py-lg-5">
        <div class="tl-legal-meta">
            <span><i class="fa-regular fa-calendar"></i> Last updated <?= e($updated) ?></span>
            <span><i class="fa-solid fa-lock"></i> KYC stored privately</span>
            <a href="<?= e(url('terms.php')) ?>"><i class="fa-solid fa-file-contract"></i> Terms &amp; Conditions</a>
        </div>

        <?php if ($cmsNote !== ''): ?>
        <div class="tl-legal-cms-note"><?= nl2br(e($cmsNote)) ?></div>
        <?php endif; ?>

        <div class="tl-legal-highlights">
            <div class="tl-legal-pill"><i class="fa-solid fa-credit-card"></i> Card data not stored on our servers</div>
            <div class="tl-legal-pill"><i class="fa-solid fa-envelope-circle-check"></i> OTP only for verify &amp; resets</div>
            <div class="tl-legal-pill"><i class="fa-solid fa-handshake-slash"></i> We do not sell personal data</div>
        </div>

        <div class="tl-legal-layout">
            <nav class="tl-legal-toc" aria-label="Privacy sections">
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
                        <h3>Questions about your data?</h3>
                        <p class="mb-0">Reach Support or review how bookings and KYC work in the FAQ.</p>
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
