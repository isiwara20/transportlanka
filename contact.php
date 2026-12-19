<?php
declare(strict_types=1);
require_once __DIR__ . '/app/bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $u = current_user();
    $userId = $u ? (int)$u['id'] : 3; // link guest contact inquiries to system queue or logged-in user
    $subject = trim((string)($_POST['subject'] ?? 'Contact Form Inquiry'));
    $msg = 'From: ' . trim((string)$_POST['name']) . ' (' . trim((string)$_POST['email']) . ', ' . trim((string)$_POST['phone']) . ")\n\n" . trim((string)$_POST['message']);
    $ref = generate_ref('SUP');
    db()->prepare('INSERT INTO support_tickets (ticket_ref, user_id, category, severity, subject, description, status) VALUES (?, ?, "general", "low", ?, ?, "open")')
        ->execute([$ref, $userId, $subject, $msg]);
    flash_set('success', 'Thank you! Your message reference is ' . $ref . '. Our Colombo desk will respond shortly.');
    redirect('contact.php');
}

$pageTitle = __('nav.contact') . ' — ' . APP_NAME;
require __DIR__ . '/includes/header.php';
?>
<div class="container py-5">
    <div class="row g-4">
        <div class="col-lg-5">
            <div class="tl-card p-4 h-100">
                <h2 class="fw-bold mb-3"><?= e(__('nav.contact')) ?></h2>
                <p class="text-muted small">24/7 Operations &amp; Fleet Support across Sri Lanka.</p>
                <div class="d-grid gap-3 small mt-4">
                    <div><i class="fa-solid fa-location-dot text-info me-2"></i>Level 14, World Trade Center, Colombo 01</div>
                    <div><i class="fa-solid fa-phone text-info me-2"></i><a href="<?= e(site_phone_tel()) ?>"><?= e(site_phone_display()) ?></a></div>
                    <div><i class="fa-solid fa-envelope text-info me-2"></i><?= e(get_setting('support_email', 'support@transportlanka.com')) ?></div>
                </div>
            </div>
        </div>
        <div class="col-lg-7">
            <div class="tl-card p-4">
                <h4 class="fw-bold mb-3">Send Us a Message</h4>
                <form method="POST">
                    <?= csrf_field() ?>
                    <div class="row g-3">
                        <div class="col-md-6"><label class="form-label small fw-semibold">Name</label><input type="text" name="name" class="form-control" required></div>
                        <div class="col-md-6"><label class="form-label small fw-semibold">Email</label><input type="email" name="email" class="form-control" required></div>
                        <div class="col-md-6"><label class="form-label small fw-semibold">Phone</label><input type="text" name="phone" class="form-control" required></div>
                        <div class="col-md-6"><label class="form-label small fw-semibold">Subject</label><input type="text" name="subject" class="form-control" required></div>
                        <div class="col-12"><label class="form-label small fw-semibold">Message</label><textarea name="message" rows="4" class="form-control" required></textarea></div>
                        <div class="col-12"><button class="btn btn-tl-teal">Send Message</button></div>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
