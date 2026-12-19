<?php
declare(strict_types=1);
require_once __DIR__ . '/app/bootstrap.php';

$u = current_user();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $u = require_login();
    $ref = generate_ref('SUP');
    db()->prepare('INSERT INTO support_tickets (ticket_ref, user_id, booking_id, category, severity, subject, description, status) VALUES (?, ?, ?, ?, ?, ?, ?, "open")')
        ->execute([
            $ref, (int)$u['id'],
            !empty($_POST['booking_id']) ? (int)$_POST['booking_id'] : null,
            $_POST['category'] ?? 'general',
            $_POST['severity'] ?? 'medium',
            trim((string)$_POST['subject']),
            trim((string)$_POST['description']),
        ]);
    flash_set('success', 'Support ticket ' . $ref . ' created! Our support desk is reviewing it.');
    redirect(has_role('customer') ? 'customer/support/' : 'support.php');
}

$pageTitle = __('nav.support') . ' — ' . APP_NAME;
require __DIR__ . '/includes/header.php';

$channels = [
    ['fa-phone', '24/7 roadside', site_phone_display(), site_phone_tel()],
    ['fa-envelope', 'Email desk', get_setting('support_email', 'support@transportlanka.com'), 'mailto:' . get_setting('support_email', 'support@transportlanka.com')],
    ['fa-comments', 'FAQ first', 'Common booking answers', url('faq.php')],
];
?>
<section class="tl-page-banner" style="--tl-page-banner-accent: #35B7A9; --tl-page-banner-position: center 35%; --tl-page-banner-image: url('<?= e(url('assets/images/page-banners/support.jpg')) ?>');">
    <div class="tl-page-banner-media" aria-hidden="true"></div>
    <div class="tl-page-banner-shade" aria-hidden="true"></div>
    <div class="container tl-page-banner-inner">
        <div class="tl-page-banner-copy">
            <span class="tl-page-banner-eyebrow"><i class="fa-solid fa-headset"></i>Help desk</span>
            <h1 class="tl-page-banner-title"><?= e(__('nav.support')) ?></h1>
            <p class="tl-page-banner-subtitle">Report breakdowns, late pickups, payment queries, or shared-route issues — linked to your booking when possible.</p>
        </div>
    </div>
</section>

<div class="tl-partner-page">
    <div class="container py-4 py-lg-5">
        <div class="tl-support-channels">
            <?php foreach ($channels as [$icon, $label, $value, $href]): ?>
            <a class="tl-support-channel" href="<?= e($href) ?>">
                <i class="fa-solid <?= e($icon) ?>"></i>
                <div>
                    <span class="tl-support-channel-label"><?= e($label) ?></span>
                    <strong class="tl-support-channel-value"><?= e($value) ?></strong>
                </div>
            </a>
            <?php endforeach; ?>
        </div>

        <div class="tl-support-layout">
            <aside class="tl-support-aside">
                <span class="tl-eyebrow">Before you submit</span>
                <h2 class="tl-support-aside-title">What we can help with</h2>
                <ul class="tl-partner-checklist">
                    <li><i class="fa-solid fa-circle-check"></i>Booking changes &amp; cancellations</li>
                    <li><i class="fa-solid fa-circle-check"></i>Payment, refund &amp; deposit queries</li>
                    <li><i class="fa-solid fa-circle-check"></i>Vehicle / driver incidents</li>
                    <li><i class="fa-solid fa-circle-check"></i>Shared-route seat issues</li>
                </ul>
                <p class="tl-support-aside-note mb-0">Urgent roadside emergencies: call <a href="<?= e(site_phone_tel()) ?>"><?= e(site_phone_display()) ?></a> first, then open a ticket.</p>
            </aside>

            <div class="tl-support-form-card">
                <h2 class="tl-support-form-title">Open a support ticket</h2>
                <p class="tl-support-form-lead">Our desk reviews tickets in order of severity. <?= $u ? 'You are signed in.' : 'You will be asked to sign in to submit.' ?></p>
                <form method="POST" class="row g-3">
                    <?= csrf_field() ?>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Category</label>
                        <select name="category" class="form-select">
                            <option value="booking_issue">Booking Issue</option>
                            <option value="payment_issue">Payment Issue</option>
                            <option value="vehicle_issue">Vehicle Issue</option>
                            <option value="driver_issue">Driver Issue</option>
                            <option value="late_pickup">Late Pickup</option>
                            <option value="breakdown">Breakdown</option>
                            <option value="accident">Accident</option>
                            <option value="refund_request">Refund Request</option>
                            <option value="shared_route_issue">Shared-Route Issue</option>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Severity</label>
                        <select name="severity" class="form-select">
                            <option value="low">Low</option>
                            <option value="medium" selected>Medium</option>
                            <option value="high">High</option>
                            <option value="urgent">Urgent</option>
                        </select>
                    </div>
                    <div class="col-12">
                        <label class="form-label small fw-semibold">Subject</label>
                        <input type="text" name="subject" class="form-control" required placeholder="Brief summary of the issue">
                    </div>
                    <div class="col-12">
                        <label class="form-label small fw-semibold">Details</label>
                        <textarea name="description" rows="5" class="form-control" required placeholder="Include booking ref, location, and what happened"></textarea>
                    </div>
                    <div class="col-12">
                        <button class="btn btn-tl-primary"><?= $u ? 'Submit ticket' : 'Sign in &amp; submit ticket' ?></button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
