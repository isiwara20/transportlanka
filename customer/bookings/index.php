<?php
declare(strict_types=1);
require_once dirname(__DIR__, 2) . '/app/bootstrap.php';

$u = require_role(['customer', 'super_admin']);
$pdo = db();
$uid = (int)$u['id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $action = $_POST['action'] ?? '';
    $bkId = (int)($_POST['booking_id'] ?? 0);

    $chk = $pdo->prepare('SELECT * FROM bookings WHERE id = ? AND customer_user_id = ?');
    $chk->execute([$bkId, $uid]);
    $bk = $chk->fetch();
    if ($bk) {
        if ($action === 'cancel' && in_array($bk['status'], ['pending_payment', 'confirmed'], true)) {
            $pdo->prepare('UPDATE bookings SET status = "cancelled" WHERE id = ?')->execute([$bkId]);
            NotificationService::send($uid, 'booking_cancelled', 'Booking ' . $bk['booking_ref'] . ' Cancelled', 'Your booking was cancelled. Eligible refunds are queued for finance processing.');
            flash_set('info', 'Booking ' . $bk['booking_ref'] . ' cancelled.');
        } elseif ($action === 'extend' && in_array($bk['status'], ['confirmed', 'assigned', 'active_rental'], true)) {
            $newEnd = str_replace('T', ' ', (string)$_POST['new_end_datetime']) . ':00';
            if (strtotime($newEnd) > strtotime($bk['end_datetime'])) {
                $pdo->prepare('UPDATE bookings SET end_datetime = ?, notes = CONCAT(COALESCE(notes,""), "\n[Extension requested to ", ?, "]") WHERE id = ?')
                    ->execute([$newEnd, $newEnd, $bkId]);
                flash_set('success', 'Extension requested to ' . format_dt($newEnd) . '.');
            }
        } elseif ($action === 'review' && $bk['status'] === 'completed') {
            $rating = max(1, min(5, (int)$_POST['rating']));
            $comment = trim((string)$_POST['comment']);
            $pdo->prepare('INSERT INTO reviews (booking_id, customer_user_id, supplier_id, vehicle_id, rating, comment) VALUES (?, ?, ?, ?, ?, ?) ON DUPLICATE KEY UPDATE rating = VALUES(rating), comment = VALUES(comment)')
                ->execute([$bkId, $uid, $bk['supplier_id'], $bk['vehicle_id'], $rating, $comment]);
            flash_set('success', 'Thank you for your feedback!');
        }
    }
    redirect('customer/bookings/');
}

$stmt = $pdo->prepare(
    'SELECT b.*, v.title AS vehicle_title, v.registration_no, sp.business_name, sp.base_city,
     du.full_name AS driver_name, du.phone AS driver_phone
     FROM bookings b
     INNER JOIN vehicles v ON v.id = b.vehicle_id
     INNER JOIN supplier_profiles sp ON sp.id = b.supplier_id
     LEFT JOIN driver_profiles dp ON dp.id = b.driver_id
     LEFT JOIN users du ON du.id = dp.user_id
     WHERE b.customer_user_id = ?
     ORDER BY b.created_at DESC'
);
$stmt->execute([$uid]);
$bookings = $stmt->fetchAll();
$paged = paginate_collection($bookings, 9);
$bookings = $paged['rows'];
$pager = $paged['pager'];


$isPortalPage = true;
$portalType = 'customer';
$activeMenu = 'bookings';
$pageTitle = 'My Bookings — ' . APP_NAME;
require dirname(__DIR__, 2) . '/includes/header.php';
?>
<div class="tl-portal-wrap">
    <?php require dirname(__DIR__, 2) . '/includes/sidebar.php'; ?>
    <main class="tl-main-content">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h3 class="fw-bold mb-0">My Vehicle Bookings</h3>
            <a href="<?= e(url('self-drive.php')) ?>" class="btn btn-tl-teal btn-sm">New Rental Booking</a>
        </div>

        <?php if (empty($bookings)): ?>
            <div class="tl-card p-5 text-center text-muted">You have no vehicle bookings yet.</div>
        <?php else: foreach ($bookings as $b):
            $due = max(0, (float)$b['total_amount'] - (float)$b['paid_amount']);
        ?>
        <div class="tl-card p-4 mb-3">
            <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-3">
                <div>
                    <span class="badge bg-dark me-1"><?= e($b['booking_ref']) ?></span>
                    <?= status_badge($b['status']) ?>
                    <h5 class="fw-bold mt-2 mb-0"><?= e($b['vehicle_title']) ?> <small class="text-muted">(<?= e($b['registration_no']) ?>)</small></h5>
                    <div class="small text-muted"><?= e($b['pickup_location']) ?> &rarr; <?= e($b['dropoff_location']) ?></div>
                </div>
                <div class="text-end">
                    <div class="fw-bold fs-5 text-info"><?= e(format_lkr($b['total_amount'])) ?></div>
                    <div class="small text-muted">Paid: <?= e(format_lkr($b['paid_amount'])) ?> &bull; Balance: <?= e(format_lkr($due)) ?></div>
                </div>
            </div>

            <div class="row g-3 small mb-3">
                <div class="col-md-4"><strong>Schedule:</strong><br><?= e(format_dt($b['start_datetime'])) ?> &rarr; <?= e(format_dt($b['end_datetime'])) ?></div>
                <div class="col-md-4"><strong>Supplier:</strong><br><?= e($b['business_name']) ?> (<?= e($b['base_city']) ?>)</div>
                <div class="col-md-4"><strong>Driver Assignment:</strong><br><?= $b['driver_name'] ? e($b['driver_name']) . ' (' . e($b['driver_phone']) . ')' : 'Self-Drive / Pending Assignment' ?></div>
            </div>

            <!-- Timeline -->
            <div class="tl-timeline small mb-3">
                <div class="tl-timeline-item"><strong>Booked:</strong> <?= e(format_dt($b['created_at'])) ?></div>
                <div class="tl-timeline-item"><strong>Current Status:</strong> <?= e(ucwords(str_replace('_', ' ', $b['status']))) ?></div>
            </div>

            <div class="d-flex flex-wrap gap-2">
                <?php if ($due > 0 && $b['status'] !== 'cancelled'): ?>
                <a href="<?= e(url('checkout.php?type=booking&id=' . (int)$b['id'] . '&amount=' . $due)) ?>" class="btn btn-sm btn-tl-teal">Pay Balance (<?= e(format_lkr($due)) ?>)</a>
                <?php endif; ?>
                <a href="<?= e(url('customer/payments/')) ?>" class="btn btn-sm btn-outline-secondary">Invoices &amp; Receipts</a>
                <a href="<?= e(url('support.php')) ?>" class="btn btn-sm btn-outline-warning">Report Issue</a>

                <?php if (in_array($b['status'], ['pending_payment', 'confirmed'], true)): ?>
                <form method="POST" class="d-inline" data-confirm="Cancel booking <?= e($b['booking_ref']) ?>?">
                    <?= csrf_field() ?>
                    <input type="hidden" name="booking_id" value="<?= (int)$b['id'] ?>">
                    <input type="hidden" name="action" value="cancel">
                    <button class="btn btn-sm btn-outline-danger">Cancel Booking</button>
                </form>
                <?php endif; ?>

                <?php if (in_array($b['status'], ['confirmed', 'assigned', 'active_rental'], true)): ?>
                <button class="btn btn-sm btn-outline-primary" data-bs-toggle="collapse" data-bs-target="#ext<?= (int)$b['id'] ?>">Request Extension</button>
                <?php endif; ?>
                <?php if ($b['status'] === 'completed'): ?>
                <button class="btn btn-sm btn-outline-success" data-bs-toggle="collapse" data-bs-target="#rev<?= (int)$b['id'] ?>">Leave Review</button>
                <?php endif; ?>
            </div>

            <div class="collapse mt-3" id="ext<?= (int)$b['id'] ?>">
                <form method="POST" class="row g-2 align-items-end bg-light p-3 rounded">
                    <?= csrf_field() ?>
                    <input type="hidden" name="booking_id" value="<?= (int)$b['id'] ?>">
                    <input type="hidden" name="action" value="extend">
                    <div class="col-md-6"><label class="form-label small">New Return Date/Time</label><input type="datetime-local" name="new_end_datetime" class="form-control form-control-sm" required></div>
                    <div class="col-md-3"><button class="btn btn-sm btn-primary">Submit Request</button></div>
                </form>
            </div>

            <div class="collapse mt-3" id="rev<?= (int)$b['id'] ?>">
                <form method="POST" class="row g-2 align-items-end bg-light p-3 rounded">
                    <?= csrf_field() ?>
                    <input type="hidden" name="booking_id" value="<?= (int)$b['id'] ?>">
                    <input type="hidden" name="action" value="review">
                    <div class="col-md-3"><label class="form-label small">Rating</label><select name="rating" class="form-select form-select-sm"><option value="5">5 Stars</option><option value="4">4 Stars</option><option value="3">3 Stars</option></select></div>
                    <div class="col-md-6"><label class="form-label small">Comment</label><input type="text" name="comment" class="form-control form-control-sm" required></div>
                    <div class="col-md-3"><button class="btn btn-sm btn-success">Submit Review</button></div>
                </form>
            </div>
        </div>
        <?php endforeach; endif; ?>
        <?php $pagerLabel = 'bookings'; require dirname(__DIR__, 2) . '/includes/pagination_controls.php'; ?>
    </main>
</div>
<?php require dirname(__DIR__, 2) . '/includes/footer.php'; ?>
