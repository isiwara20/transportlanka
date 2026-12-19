<?php
declare(strict_types=1);
require_once dirname(__DIR__, 2) . '/app/bootstrap.php';

$u = require_role(['customer', 'super_admin']);
$pdo = db();
$uid = (int)$u['id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $ref = generate_ref('SUP');
    $pdo->prepare('INSERT INTO support_tickets (ticket_ref, user_id, booking_id, category, severity, subject, description, status) VALUES (?, ?, ?, ?, ?, ?, ?, "open")')
        ->execute([$ref, $uid, !empty($_POST['booking_id'])?(int)$_POST['booking_id']:null, $_POST['category']??'booking_issue', $_POST['severity']??'medium', trim((string)$_POST['subject']), trim((string)$_POST['description'])]);
    flash_set('success', 'Support ticket ' . $ref . ' submitted.');
    redirect('customer/support/');
}

$tickets = $pdo->prepare('SELECT * FROM support_tickets WHERE user_id = ? ORDER BY created_at DESC');
$tickets->execute([$uid]);
$list = $tickets->fetchAll();
$paged = paginate_collection($list, 9);
$list = $paged['rows'];
$pager = $paged['pager'];


$isPortalPage = true;
$portalType = 'customer';
$activeMenu = 'support';
$pageTitle = 'Customer Support — ' . APP_NAME;
require dirname(__DIR__, 2) . '/includes/header.php';
?>
<div class="tl-portal-wrap">
    <?php require dirname(__DIR__, 2) . '/includes/sidebar.php'; ?>
    <main class="tl-main-content">
        <h3 class="fw-bold mb-4">Complaints &amp; Support Tickets</h3>
        <div class="row g-4">
            <div class="col-lg-5">
                <div class="tl-card p-4">
                    <h5 class="fw-bold mb-3">New Ticket / Complaint</h5>
                    <form method="POST" class="d-grid gap-3">
                        <?= csrf_field() ?>
                        <div><label class="form-label small">Category</label><select name="category" class="form-select form-select-sm"><option value="booking_issue">Booking Issue</option><option value="payment_issue">Payment Issue</option><option value="vehicle_issue">Vehicle Issue</option><option value="driver_issue">Driver Issue</option><option value="refund_request">Refund Request</option></select></div>
                        <div><label class="form-label small">Severity</label><select name="severity" class="form-select form-select-sm"><option value="low">Low</option><option value="medium">Medium</option><option value="high">High</option></select></div>
                        <div><label class="form-label small">Subject</label><input type="text" name="subject" class="form-control form-control-sm" required></div>
                        <div><label class="form-label small">Description</label><textarea name="description" rows="3" class="form-control form-control-sm" required></textarea></div>
                        <button class="btn btn-tl-primary btn-sm">Submit Ticket</button>
                    </form>
                </div>
            </div>
            <div class="col-lg-7">
                <div class="tl-card p-4">
                    <h5 class="fw-bold mb-3">My Tickets</h5>
                    <?php foreach ($list as $t): ?>
                    <div class="border-bottom pb-3 mb-3 small">
                        <div class="d-flex justify-content-between"><strong><?= e($t['ticket_ref']) ?> &mdash; <?= e($t['subject']) ?></strong> <?= status_badge($t['status']) ?></div>
                        <div class="text-muted mt-1"><?= e($t['description']) ?></div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
        <?php $pagerLabel = 'tickets'; require dirname(__DIR__, 2) . '/includes/pagination_controls.php'; ?>
    </main>
</div>
<?php require dirname(__DIR__, 2) . '/includes/footer.php'; ?>
