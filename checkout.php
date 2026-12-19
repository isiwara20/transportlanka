<?php
declare(strict_types=1);
require_once __DIR__ . '/app/bootstrap.php';

$u = require_login();
$pdo = db();
$payableType = $_GET['type'] ?? ($_POST['payable_type'] ?? 'booking');
$payableId = (int)($_GET['id'] ?? ($_POST['payable_id'] ?? 0));

if (!in_array($payableType, ['booking', 'shared_seat', 'agency_commission'], true) || $payableId <= 0) {
    flash_set('danger', 'Invalid checkout target.');
    redirect(dashboard_url_for_user($u));
}

// Authoritative server-side amount lookup (NEVER trust client query amount blindly)
$summaryTitle = '';
$payableAmount = 0.00;
$redirectAfter = dashboard_url_for_user($u);

if ($payableType === 'booking') {
    $s = $pdo->prepare('SELECT * FROM bookings WHERE id = ? AND customer_user_id = ? LIMIT 1');
    $s->execute([$payableId, $u['id']]);
    $rec = $s->fetch();
    if (!$rec) die('Booking not found or unauthorized.');
    $summaryTitle = 'Vehicle Booking ' . $rec['booking_ref'];
    $requestedAmt = (float)($_GET['amount'] ?? $rec['total_amount']);
    $remaining = max(0, (float)$rec['total_amount'] - (float)$rec['paid_amount']);
    $payableAmount = min($remaining, max((float)$rec['advance_required'], $requestedAmt));
    if ($payableAmount <= 0) $payableAmount = $remaining;
    $redirectAfter = 'customer/bookings/';
} elseif ($payableType === 'shared_seat') {
    $s = $pdo->prepare('SELECT * FROM passenger_bookings WHERE id = ? AND customer_user_id = ? LIMIT 1');
    $s->execute([$payableId, $u['id']]);
    $rec = $s->fetch();
    if (!$rec) die('Shared-route booking not found.');
    $summaryTitle = 'Shared Route Seats (' . $rec['seat_numbers_csv'] . ') — ' . $rec['booking_ref'];
    $payableAmount = (float)$rec['total_paid'];
    $redirectAfter = 'customer/tickets/';
} elseif ($payableType === 'agency_commission') {
    $ids = user_profile_ids((int)$u['id']);
    $s = $pdo->prepare('SELECT jc.*, aj.job_ref FROM job_claims jc INNER JOIN agency_jobs aj ON aj.id = jc.agency_job_id WHERE jc.id = ? AND jc.supplier_id = ? LIMIT 1');
    $s->execute([$payableId, $ids['supplier_id'] ?? 0]);
    $rec = $s->fetch();
    if (!$rec) die('Job claim not found.');
    $summaryTitle = 'Agency Marketplace Combined Commission — ' . $rec['job_ref'];
    $payableAmount = (float)$rec['commission_due'];
    $redirectAfter = 'supplier/jobs/';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $method = $_POST['payment_method'] ?? 'online_gateway';
    try {
        if ($method === 'bank_transfer') {
            $slip = secure_upload_private($_FILES['bank_slip'], 'bank_slips');
            $intent = FinanceService::createPaymentIntent((int)$u['id'], $payableType, $payableId, $payableAmount, 'bank_transfer', $slip['stored_path']);
            flash_set('info', 'Bank transfer slip uploaded (' . $intent['payment_ref'] . '). Awaiting Finance Officer verification.');
            redirect($redirectAfter);
        } else {
            // Create payment intent and simulate server-signed PayHere Sandbox callback verification
            $intent = FinanceService::createPaymentIntent((int)$u['id'], $payableType, $payableId, $payableAmount, 'online_gateway');
            $sig = FinanceService::signGatewayPayload($intent['payment_ref'], (float)$intent['amount'], $intent['currency']);
            FinanceService::verifyAndSettlePayment((int)$intent['id'], $sig, null);
            flash_set('success', 'Payment of ' . format_lkr($payableAmount) . ' verified via PayHere Sandbox! Receipt issued.');
            redirect($redirectAfter);
        }
    } catch (Throwable $e) {
        flash_set('danger', $e->getMessage());
    }
}

$pageTitle = __('checkout.title') . ' — ' . APP_NAME;
require __DIR__ . '/includes/header.php';
?>
<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-lg-7">
            <div class="tl-card p-4 p-md-5">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <span class="badge bg-info text-dark">Server-Verified Checkout</span>
                    <span class="small text-muted">Currency: <strong>LKR</strong></span>
                </div>
                <h3 class="fw-bold mb-1"><?= e(__('checkout.title')) ?></h3>
                <p class="text-muted small mb-4"><?= e($summaryTitle) ?></p>

                <div class="p-3 rounded-3 bg-light border d-flex justify-content-between align-items-center mb-4">
                    <span class="fw-semibold">Amount Due Now</span>
                    <span class="fs-4 fw-bold text-info"><?= e(format_lkr($payableAmount)) ?></span>
                </div>

                <form method="POST" enctype="multipart/form-data">
                    <?= csrf_field() ?>
                    <input type="hidden" name="payable_type" value="<?= e($payableType) ?>">
                    <input type="hidden" name="payable_id" value="<?= (int)$payableId ?>">

                    <div class="mb-3">
                        <label class="form-label fw-semibold">Choose Payment Method</label>
                        <div class="list-group">
                            <label class="list-group-item d-flex gap-3 align-items-start py-3">
                                <input class="form-check-input flex-shrink-0 mt-1" type="radio" name="payment_method" value="online_gateway" checked>
                                <div>
                                    <div class="fw-bold"><?= e(__('checkout.pay_gateway')) ?></div>
                                    <div class="small text-muted">Instant verification using HMAC-SHA256 gateway signature (PayHere Sandbox mode enabled; no card numbers stored).</div>
                                </div>
                            </label>
                            <label class="list-group-item d-flex gap-3 align-items-start py-3">
                                <input class="form-check-input flex-shrink-0 mt-1" type="radio" name="payment_method" value="bank_transfer" id="bankRadio">
                                <div class="w-100">
                                    <div class="fw-bold"><?= e(__('checkout.pay_bank')) ?></div>
                                    <div class="small text-muted mb-2">Bank: Commercial Bank of Ceylon &bull; Acc: TransportLanka Escrow (1000293841)</div>
                                    <input type="file" name="bank_slip" class="form-control form-control-sm" accept=".jpg,.jpeg,.png,.pdf">
                                </div>
                            </label>
                        </div>
                    </div>

                    <button type="submit" class="btn btn-tl-teal btn-lg w-100 fw-bold">
                        <i class="fa-solid fa-lock me-2"></i>Complete Payment (<?= e(format_lkr($payableAmount)) ?>)
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
