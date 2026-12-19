<?php
declare(strict_types=1);
require_once __DIR__ . '/app/bootstrap.php';

$pageTitle = __('nav.faq') . ' — ' . APP_NAME;
$bodyClass = 'page-faq';
require __DIR__ . '/includes/header.php';

$categories = [
    'all' => ['All', 'fa-layer-group'],
    'account' => ['Account', 'fa-user-shield'],
    'selfdrive' => ['Self-drive', 'fa-key'],
    'chauffeur' => ['With driver', 'fa-user-tie'],
    'shared' => ['Shared routes', 'fa-route'],
    'payments' => ['Payments', 'fa-wallet'],
    'partners' => ['Partners', 'fa-handshake'],
    'policies' => ['Policies', 'fa-file-contract'],
];

$faqs = [
    [
        'cat' => 'account',
        'q' => 'How do I create a TransportLanka account?',
        'a' => 'Go to Register, choose your role (customer, supplier, agency, driver, or corporate), enter your details, and verify the 6-digit OTP emailed to you. Your account is created only after the email code is confirmed.',
    ],
    [
        'cat' => 'account',
        'q' => 'I forgot my password — how do I reset it?',
        'a' => 'On the Sign In page, tap Forgot password, enter your registered email, and use the 6-digit OTP we send. Then set a new password (8+ characters with upper, lower, and a number).',
    ],
    [
        'cat' => 'account',
        'q' => 'Which languages does the platform support?',
        'a' => 'The public site and key portals support English, Sinhala, and Tamil. You can switch language from the header; your preference is saved with your account when signed in.',
    ],
    [
        'cat' => 'selfdrive',
        'q' => 'What documents are required for self-drive rentals?',
        'a' => 'Sri Lankan residents need a valid Driving Licence and NIC. Foreign visitors need a Passport and an International Driving Permit (or AA Ceylon temporary endorsement). Documents are stored privately and verified by our KYC desk before pickup.',
    ],
    [
        'cat' => 'selfdrive',
        'q' => 'How does the refundable security deposit work?',
        'a' => 'A security deposit is held in platform escrow at pickup. After return inspection (fuel level, excess kilometres, late return, and damage checks), the balance is released back to you according to the booking terms.',
    ],
    [
        'cat' => 'selfdrive',
        'q' => 'What is included in a self-drive daily rate?',
        'a' => 'Published rates typically cover the vehicle for the booked period with a stated kilometre allowance. Fuel, tolls, parking, and excess kilometres are usually extra unless the listing says otherwise. Always review the vehicle’s rental conditions before confirming.',
    ],
    [
        'cat' => 'selfdrive',
        'q' => 'Can I extend a self-drive booking while on the road?',
        'a' => 'Yes, if the vehicle remains available. Open the booking in your customer portal and request an extension, or contact support with your booking reference. Extensions are confirmed only after the supplier accepts and any extra payment clears.',
    ],
    [
        'cat' => 'chauffeur',
        'q' => 'How are with-driver fuel and allowances calculated?',
        'a' => 'Fuel is estimated transparently as Distance ÷ Vehicle Fuel Efficiency × Current Fuel Price, then combined with standard driver daily salary, bata, and night-out rules configured in LKR. Exact figures appear on your quote before you pay.',
    ],
    [
        'cat' => 'chauffeur',
        'q' => 'Do airport transfers include waiting time?',
        'a' => 'Most airport transfer quotes include a free waiting window after the flight lands (often around 45–60 minutes for arrivals). Extra waiting is charged at the vehicle’s hourly rate. Check the transfer quote notes for the exact free period.',
    ],
    [
        'cat' => 'chauffeur',
        'q' => 'Can I book a chauffeur for multi-day tours?',
        'a' => 'Yes. Use Tours / With-Driver flows or request a custom itinerary. Multi-day packages usually include driver overnight bata and hotel parking guidance. Meal and lodging for the driver follow the package rules shown at checkout.',
    ],
    [
        'cat' => 'shared',
        'q' => 'How do shared-route QR tickets work?',
        'a' => 'Pick origin and destination, choose seats on the live seat map, pay the fare plus the fixed service fee, and receive a unique QR ticket. The driver scans your QR at boarding so each seat can only be used once.',
    ],
    [
        'cat' => 'shared',
        'q' => 'What if my shared-route trip is delayed or cancelled?',
        'a' => 'Suppliers must update trip status in the portal. If a trip is cancelled by the operator, eligible fares are refunded per the shared-route policy. Delays are shown on the trip page; contact support with your ticket reference if boarding fails.',
    ],
    [
        'cat' => 'shared',
        'q' => 'Can I change seats after paying?',
        'a' => 'Seat changes depend on remaining inventory and the supplier’s rules. Open your ticket in the portal or contact support before departure. Once the trip is boarding or completed, seats cannot be changed.',
    ],
    [
        'cat' => 'payments',
        'q' => 'Which payment methods are accepted?',
        'a' => 'Payments are processed in LKR through the platform checkout for card and supported local methods shown at pay time. Promo codes from the Offers page can be applied when the booking model matches the promotion.',
    ],
    [
        'cat' => 'payments',
        'q' => 'When will I receive a refund?',
        'a' => 'Approved refunds are initiated after the booking status update (cancellation, unused deposit release, or support decision). Bank or card timelines vary; most refunds settle within a few business days once finance releases them.',
    ],
    [
        'cat' => 'payments',
        'q' => 'How do promo codes work?',
        'a' => 'Copy a code from Offers (or the homepage deals strip) and enter it at checkout. Codes may require a minimum booking amount, apply only to certain models (self-drive, shared route, etc.), and expire on the stated date.',
    ],
    [
        'cat' => 'partners',
        'q' => 'How does the agency hire marketplace protect customer privacy?',
        'a' => 'Customer name and phone stay locked until a verified supplier claims the job and completes server-verified payment of the combined agency + platform commission. This reduces spam and protects guest privacy for hotels and travel desks.',
    ],
    [
        'cat' => 'partners',
        'q' => 'How do I list vehicles as a supplier?',
        'a' => 'Register as a Vehicle Supplier, complete KYC, then add fleet from your supplier portal. Listings go live after admin approval. Keep rates, base city, photos, and availability updated so bookings convert cleanly.',
    ],
    [
        'cat' => 'partners',
        'q' => 'What do travel agencies and hotels use TransportLanka for?',
        'a' => 'Agencies post hire requests for guests, track supplier claims, and manage commissions. Hotels can register via Agency Registration to send airport transfers, day hires, and tour vehicles without sharing guest contacts too early.',
    ],
    [
        'cat' => 'policies',
        'q' => 'What is the cancellation policy?',
        'a' => 'Cancellation windows and fees depend on the product (self-drive, chauffeur, shared route, wedding, corporate). Free-cancel cutoffs are shown before you pay. No-shows and late cancellations may forfeit deposits or fares as stated on the booking.',
    ],
    [
        'cat' => 'policies',
        'q' => 'Who is responsible for traffic fines and tolls?',
        'a' => 'Unless the listing says otherwise, the hirer covers tolls, parking, and traffic fines incurred during the rental. With-driver trips usually route highway tolls through the trip cost or an agreed reimbursement — confirm on the quote.',
    ],
    [
        'cat' => 'policies',
        'q' => 'How do I report a breakdown or safety issue?',
        'a' => 'For roadside emergencies call the 24/7 line on the Support page first, then open a support ticket with your booking reference, location, and photos. Priority severity helps ops escalate faster.',
    ],
    [
        'cat' => 'policies',
        'q' => 'Where can I read Terms and Privacy details?',
        'a' => 'Full Terms & Conditions and Privacy Policy are linked in the site footer and during registration. By creating an account or completing a booking you agree to those documents as updated on the platform.',
    ],
];

$quickLinks = [
    ['fa-car-side', 'Self-drive fleet', url('self-drive.php')],
    ['fa-user-tie', 'With-driver hires', url('with-driver.php')],
    ['fa-route', 'Shared routes', url('shared-routes.php')],
    ['fa-tags', 'Active offers', url('offers.php')],
    ['fa-headset', 'Contact support', url('support.php')],
    ['fa-handshake', 'Become a supplier', url('become-supplier.php')],
];
?>
<section class="tl-page-banner" style="--tl-page-banner-accent: #35B7A9; --tl-page-banner-position: center 40%; --tl-page-banner-image: url('<?= e(url('assets/images/page-banners/support.jpg')) ?>');">
    <div class="tl-page-banner-media" aria-hidden="true"></div>
    <div class="tl-page-banner-shade" aria-hidden="true"></div>
    <div class="container tl-page-banner-inner">
        <div class="tl-page-banner-copy">
            <span class="tl-page-banner-eyebrow"><i class="fa-solid fa-circle-question"></i>Help centre</span>
            <h1 class="tl-page-banner-title"><?= e(__('nav.faq')) ?></h1>
            <p class="tl-page-banner-subtitle">Clear answers on bookings, deposits, shared-route tickets, partner hires, and account security — before you open a support ticket.</p>
        </div>
    </div>
</section>

<div class="tl-partner-page tl-faq-page">
    <div class="container py-4 py-lg-5">
        <div class="tl-faq-search-wrap">
            <label class="visually-hidden" for="faqSearch">Search FAQs</label>
            <div class="tl-faq-search">
                <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
                <input type="search" id="faqSearch" class="form-control" placeholder="Search questions — deposit, QR ticket, OTP, refund…" autocomplete="off">
            </div>
            <p class="tl-faq-count small text-muted mb-0"><span id="faqVisibleCount"><?= count($faqs) ?></span> of <?= count($faqs) ?> answers</p>
        </div>

        <div class="tl-faq-cats" role="tablist" aria-label="FAQ categories">
            <?php foreach ($categories as $slug => [$label, $icon]): ?>
            <button type="button" class="tl-faq-cat<?= $slug === 'all' ? ' is-active' : '' ?>" data-faq-cat="<?= e($slug) ?>">
                <i class="fa-solid <?= e($icon) ?>"></i>
                <span><?= e($label) ?></span>
            </button>
            <?php endforeach; ?>
        </div>

        <div class="tl-faq-layout">
            <div class="tl-faq-list" id="faqAcc">
                <?php foreach ($faqs as $idx => $item): ?>
                <article class="tl-faq-item" data-faq-cat="<?= e($item['cat']) ?>" data-faq-text="<?= e(mb_strtolower($item['q'] . ' ' . $item['a'])) ?>">
                    <h2 class="tl-faq-q">
                        <button type="button" class="tl-faq-toggle<?= $idx === 0 ? '' : ' collapsed' ?>" data-bs-toggle="collapse" data-bs-target="#faq<?= $idx ?>" aria-expanded="<?= $idx === 0 ? 'true' : 'false' ?>">
                            <span class="tl-faq-toggle-label"><?= e($item['q']) ?></span>
                            <i class="fa-solid fa-chevron-down" aria-hidden="true"></i>
                        </button>
                    </h2>
                    <div id="faq<?= $idx ?>" class="accordion-collapse collapse<?= $idx === 0 ? ' show' : '' ?>" data-bs-parent="#faqAcc">
                        <div class="tl-faq-a">
                            <span class="tl-faq-tag"><?= e($categories[$item['cat']][0] ?? 'FAQ') ?></span>
                            <p class="mb-0"><?= e($item['a']) ?></p>
                        </div>
                    </div>
                </article>
                <?php endforeach; ?>
                <div class="tl-faq-empty" id="faqEmpty" hidden>
                    <i class="fa-solid fa-search"></i>
                    <p class="mb-0">No matching answers. Try another keyword or browse a category.</p>
                </div>
            </div>

            <aside class="tl-faq-aside">
                <div class="tl-faq-aside-card">
                    <span class="tl-eyebrow">Quick links</span>
                    <h2 class="tl-faq-aside-title">Jump into the product</h2>
                    <ul class="tl-faq-quick">
                        <?php foreach ($quickLinks as [$icon, $label, $href]): ?>
                        <li>
                            <a href="<?= e($href) ?>">
                                <i class="fa-solid <?= e($icon) ?>"></i>
                                <span><?= e($label) ?></span>
                            </a>
                        </li>
                        <?php endforeach; ?>
                    </ul>
                </div>
                <div class="tl-faq-aside-card tl-faq-aside-help">
                    <h2 class="tl-faq-aside-title">Still stuck?</h2>
                    <p class="tl-faq-aside-lead">Open a support ticket with your booking reference and we will follow up by severity.</p>
                    <a href="<?= e(url('support.php')) ?>" class="btn btn-tl-teal w-100">
                        <i class="fa-solid fa-headset me-2"></i>Go to support
                    </a>
                </div>
            </aside>
        </div>
    </div>
</div>
<script>
document.addEventListener('DOMContentLoaded', function () {
  var activeCat = 'all';
  var search = document.getElementById('faqSearch');
  var items = Array.prototype.slice.call(document.querySelectorAll('.tl-faq-item'));
  var empty = document.getElementById('faqEmpty');
  var countEl = document.getElementById('faqVisibleCount');
  var catBtns = document.querySelectorAll('.tl-faq-cat');

  function applyFilters() {
    var q = String(search.value || '').trim().toLowerCase();
    var visible = 0;
    items.forEach(function (item) {
      var cat = item.getAttribute('data-faq-cat') || '';
      var text = item.getAttribute('data-faq-text') || '';
      var catOk = activeCat === 'all' || cat === activeCat;
      var qOk = !q || text.indexOf(q) !== -1;
      var show = catOk && qOk;
      item.hidden = !show;
      if (show) visible++;
    });
    if (countEl) countEl.textContent = String(visible);
    if (empty) empty.hidden = visible > 0;
  }

  catBtns.forEach(function (btn) {
    btn.addEventListener('click', function () {
      activeCat = btn.getAttribute('data-faq-cat') || 'all';
      catBtns.forEach(function (b) { b.classList.toggle('is-active', b === btn); });
      applyFilters();
    });
  });

  search.addEventListener('input', applyFilters);
});
</script>
<?php require __DIR__ . '/includes/footer.php'; ?>
