<?php
declare(strict_types=1);
require_once dirname(__DIR__, 2) . '/app/bootstrap.php';

$u = require_role(['customer', 'super_admin']);
$pdo = db();
$uid = (int)$u['id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $action = $_POST['action'] ?? '';
    try {
        if ($action === 'new_inquiry') {
            $res = QuotationService::submitInquiry($uid, $_POST);
            flash_set('success', 'Inquiry ' . $res['inquiry_ref'] . ' submitted!');
        } elseif ($action === 'accept_quote') {
            $bookingId = QuotationService::acceptAndConvert((int)$_POST['quote_id'], $uid);
            flash_set('success', 'Quotation accepted! Proceed to payment.');
            redirect('checkout.php?type=booking&id=' . $bookingId);
        } elseif ($action === 'reject_quote') {
            $qid = (int)$_POST['quote_id'];
            $pdo->prepare('UPDATE quote_versions SET status = "rejected" WHERE id = ?')->execute([$qid]);
            $pdo->prepare('UPDATE inquiries SET status = "rejected" WHERE id = ?')->execute([(int)$_POST['inquiry_id']]);
            flash_set('info', 'Quotation rejected.');
        } elseif ($action === 'request_revision') {
            $inqId = (int)$_POST['inquiry_id'];
            $pdo->prepare('UPDATE inquiries SET status = "revision_requested", special_requirements = CONCAT(COALESCE(special_requirements,""), "\n[Revision Request: ", ?, "]") WHERE id = ? AND customer_user_id = ?')
                ->execute([trim((string)$_POST['revision_note']), $inqId, $uid]);
            flash_set('info', 'Revision requested from operations team.');
        }
    } catch (Throwable $e) {
        flash_set('danger', $e->getMessage());
    }
    redirect('customer/quotations/');
}

$cats = $pdo->query('SELECT id, name FROM vehicle_categories WHERE is_active = 1 ORDER BY sort_order ASC')->fetchAll();
$inqStmt = $pdo->prepare(
    'SELECT i.*, vc.name AS category_name, qv.id AS quote_id, qv.quote_ref, qv.version_no, qv.base_cost, qv.fuel_cost, qv.driver_allowance, qv.additional_charges, qv.discount_amount, qv.total_amount, qv.deposit_required, qv.valid_until, qv.status AS quote_status, qv.notes AS quote_notes
     FROM inquiries i
     INNER JOIN vehicle_categories vc ON vc.id = i.category_id
     LEFT JOIN quote_versions qv ON qv.inquiry_id = i.id AND qv.is_current = 1
     WHERE i.customer_user_id = ?
     ORDER BY i.created_at DESC'
);
$inqStmt->execute([$uid]);
$inquiries = $inqStmt->fetchAll();
$paged = paginate_collection($inquiries, 9);
$inquiries = $paged['rows'];
$pager = $paged['pager'];


$isPortalPage = true;
$portalType = 'customer';
$activeMenu = 'quotations';
$pageTitle = 'Inquiries & Quotations — ' . APP_NAME;
require dirname(__DIR__, 2) . '/includes/header.php';
?>
<div class="tl-portal-wrap">
    <?php require dirname(__DIR__, 2) . '/includes/sidebar.php'; ?>
    <main class="tl-main-content">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h3 class="fw-bold mb-0">Custom Inquiries &amp; Quotations</h3>
            <button class="btn btn-tl-teal btn-sm" data-bs-toggle="collapse" data-bs-target="#newInqForm"><i class="fa-solid fa-plus me-1"></i>Submit New Inquiry</button>
        </div>

        <div class="collapse mb-4" id="newInqForm">
            <div class="tl-card p-4">
                <h5 class="fw-bold mb-3">Request Custom Transportation Quote</h5>
                <form method="POST" class="row g-3">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="new_inquiry">
                    <div class="col-md-4"><label class="form-label small">Vehicle Category</label><select name="category_id" class="form-select"><?php foreach ($cats as $c): ?><option value="<?= (int)$c['id'] ?>"><?= e($c['name']) ?></option><?php endforeach; ?></select></div>
                    <div class="col-md-4"><label class="form-label small">Service Type</label><select name="service_type" class="form-select"><option value="with_driver">With Driver</option><option value="tour">Multi-Day Tour</option><option value="wedding">Wedding / VIP</option><option value="airport">Airport</option></select></div>
                    <div class="col-md-4"><label class="form-label small">Passengers</label><input type="number" name="passenger_count" class="form-control" value="4" min="1"></div>
                    <div class="col-md-4"><label class="form-label small">Pickup Location</label><input type="text" name="pickup_location" class="form-control" required></div>
                    <div class="col-md-4"><label class="form-label small">Drop-off / Itinerary</label><input type="text" name="dropoff_location" class="form-control" required></div>
                    <div class="col-md-4"><label class="form-label small">Estimated Total KM</label><input type="number" name="estimated_km" class="form-control" value="350"></div>
                    <div class="col-md-6"><label class="form-label small">Start Date/Time</label><input type="datetime-local" name="start_datetime" class="form-control" value="<?= date('Y-m-d\T08:00', strtotime('+3 days')) ?>" required></div>
                    <div class="col-md-6"><label class="form-label small">End Date/Time</label><input type="datetime-local" name="end_datetime" class="form-control" value="<?= date('Y-m-d\T18:00', strtotime('+5 days')) ?>" required></div>
                    <div class="col-12"><label class="form-label small">Special Requirements</label><textarea name="special_requirements" rows="2" class="form-control"></textarea></div>
                    <div class="col-12"><button class="btn btn-tl-primary">Submit Inquiry</button></div>
                </form>
            </div>
        </div>

        <?php foreach ($inquiries as $inq): ?>
        <div class="tl-card p-4 mb-3">
            <div class="d-flex justify-content-between align-items-start flex-wrap gap-2">
                <div>
                    <span class="badge bg-dark"><?= e($inq['inquiry_ref']) ?></span> <?= status_badge($inq['status']) ?>
                    <h5 class="fw-bold mt-2 mb-1"><?= e($inq['category_name']) ?> &mdash; <?= e($inq['pickup_location']) ?> to <?= e($inq['dropoff_location']) ?></h5>
                    <div class="small text-muted"><?= e(format_dt($inq['start_datetime'])) ?> &rarr; <?= e(format_dt($inq['end_datetime'])) ?> &bull; <?= (int)$inq['estimated_km'] ?> km &bull; <?= (int)$inq['passenger_count'] ?> pax</div>
                </div>
                <?php if ($inq['quote_id']): ?>
                <div class="text-end">
                    <span class="badge bg-info text-dark"><?= e($inq['quote_ref']) ?> (v<?= (int)$inq['version_no'] ?>)</span>
                    <div class="fs-4 fw-bold text-info mt-1"><?= e(format_lkr($inq['total_amount'])) ?></div>
                    <div class="small text-muted">Valid until: <?= e(format_dt($inq['valid_until'])) ?></div>
                </div>
                <?php endif; ?>
            </div>

            <?php if ($inq['quote_id']): ?>
            <div class="bg-light p-3 rounded border small mt-3">
                <div class="row g-2">
                    <div class="col-md-3">Base Vehicle: <strong><?= e(format_lkr($inq['base_cost'])) ?></strong></div>
                    <div class="col-md-3">Fuel Estimate: <strong><?= e(format_lkr($inq['fuel_cost'])) ?></strong></div>
                    <div class="col-md-3">Driver Allowance: <strong><?= e(format_lkr($inq['driver_allowance'])) ?></strong></div>
                    <div class="col-md-3">Discount: <strong class="text-success">-<?= e(format_lkr($inq['discount_amount'])) ?></strong></div>
                </div>
                <?php if ($inq['quote_notes']): ?><div class="mt-2 text-muted"><?= e($inq['quote_notes']) ?></div><?php endif; ?>
            </div>

            <div class="d-flex flex-wrap gap-2 mt-3 no-print">
                <button onclick="window.print()" class="btn btn-sm btn-outline-secondary"><i class="fa-solid fa-print me-1"></i>Print / Save Quote PDF</button>
                <?php if ($inq['quote_status'] === 'sent' && strtotime($inq['valid_until']) >= time()): ?>
                <form method="POST" class="d-inline">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="accept_quote">
                    <input type="hidden" name="quote_id" value="<?= (int)$inq['quote_id'] ?>">
                    <button class="btn btn-sm btn-tl-teal">Accept &amp; Pay Quotation</button>
                </form>
                <form method="POST" class="d-inline">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="reject_quote">
                    <input type="hidden" name="quote_id" value="<?= (int)$inq['quote_id'] ?>">
                    <input type="hidden" name="inquiry_id" value="<?= (int)$inq['id'] ?>">
                    <button class="btn btn-sm btn-outline-danger">Reject</button>
                </form>
                <button class="btn btn-sm btn-outline-warning" data-bs-toggle="collapse" data-bs-target="#revReq<?= (int)$inq['id'] ?>">Request Revision</button>
                <?php elseif (strtotime((string)$inq['valid_until']) < time() && $inq['quote_status'] === 'sent'): ?>
                <span class="badge bg-danger align-self-center">Quote Expired (Cannot Be Paid)</span>
                <?php endif; ?>
            </div>
            <div class="collapse mt-2" id="revReq<?= (int)$inq['id'] ?>">
                <form method="POST" class="d-flex gap-2">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="request_revision">
                    <input type="hidden" name="inquiry_id" value="<?= (int)$inq['id'] ?>">
                    <input type="text" name="revision_note" class="form-control form-control-sm" placeholder="What would you like adjusted?" required>
                    <button class="btn btn-sm btn-warning">Send</button>
                </form>
            </div>
            <?php endif; ?>
        </div>
        <?php endforeach; ?>
        <?php $pagerLabel = 'inquiries'; require dirname(__DIR__, 2) . '/includes/pagination_controls.php'; ?>
    </main>
</div>
<?php require dirname(__DIR__, 2) . '/includes/footer.php'; ?>
