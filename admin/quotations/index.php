<?php
declare(strict_types=1);
require_once dirname(__DIR__, 2) . '/app/bootstrap.php';

$u = require_permission('bookings.manage');
$pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    try {
        QuotationService::createQuoteVersion((int)$_POST['inquiry_id'], (int)$u['id'], [
            'base_cost' => (float)$_POST['base_cost'],
            'fuel_cost' => (float)$_POST['fuel_cost'],
            'driver_allowance' => (float)$_POST['driver_allowance'],
            'additional_charges' => (float)$_POST['additional_charges'],
            'discount_amount' => (float)$_POST['discount_amount'],
            'tax_amount' => (float)$_POST['tax_amount'],
            'deposit_required' => (float)$_POST['deposit_required'],
            'valid_until' => str_replace('T', ' ', $_POST['valid_until']) . ':00',
            'notes' => $_POST['notes'],
        ]);
        flash_set('success', 'Quotation version generated & sent to customer.');
    } catch (Throwable $e) {
        flash_set('danger', $e->getMessage());
    }
    redirect('admin/quotations/');
}

$inquiries = $pdo->query("SELECT i.*, u.full_name, u.email, vc.name AS category_name, qv.quote_ref, qv.version_no, qv.total_amount, qv.status AS quote_status, qv.valid_until FROM inquiries i INNER JOIN users u ON u.id = i.customer_user_id INNER JOIN vehicle_categories vc ON vc.id = i.category_id LEFT JOIN quote_versions qv ON qv.inquiry_id = i.id AND qv.is_current = 1 ORDER BY i.created_at DESC")->fetchAll();
$paged = paginate_collection($inquiries, 9);
$inquiries = $paged['rows'];
$pager = $paged['pager'];


$isPortalPage = true;
$portalType = 'admin';
$activeMenu = 'quotations';
$pageTitle = 'Inquiry & Quotation Queue — ' . APP_NAME;
require dirname(__DIR__, 2) . '/includes/header.php';
?>
<div class="tl-portal-wrap">
    <?php require dirname(__DIR__, 2) . '/includes/sidebar.php'; ?>
    <main class="tl-main-content">
        <h3 class="fw-bold mb-4">Inquiry Queue &amp; Versioned Quotation Builder</h3>

        <?php foreach ($inquiries as $inq):
            $calc = PricingService::calculateRental([
                'category_id' => $inq['category_id'],
                'service_mode' => $inq['service_type'] === 'self_drive' ? 'self_drive' : 'with_driver',
                'start_datetime' => $inq['start_datetime'],
                'end_datetime' => $inq['end_datetime'],
                'estimated_km' => $inq['estimated_km'],
            ]);
        ?>
        <div class="tl-card p-4 mb-3">
            <div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-3">
                <div>
                    <span class="badge bg-dark"><?= e($inq['inquiry_ref']) ?></span> <?= status_badge($inq['status']) ?>
                    <h5 class="fw-bold mt-2 mb-0"><?= e($inq['full_name']) ?> &mdash; <?= e($inq['category_name']) ?></h5>
                    <div class="small text-muted"><?= e($inq['pickup_location']) ?> &rarr; <?= e($inq['dropoff_location']) ?> &bull; <?= (int)$inq['estimated_km'] ?> km &bull; <?= (int)$inq['passenger_count'] ?> pax</div>
                    <div class="small text-muted">Notes: <?= e($inq['special_requirements']) ?></div>
                </div>
                <?php if ($inq['quote_ref']): ?>
                <div class="text-end small">
                    <span class="badge bg-info text-dark"><?= e($inq['quote_ref']) ?> (v<?= (int)$inq['version_no'] ?>)</span>
                    <div class="fw-bold fs-5 text-info"><?= e(format_lkr($inq['total_amount'])) ?></div>
                    <div><?= status_badge($inq['quote_status']) ?></div>
                </div>
                <?php endif; ?>
            </div>

            <form method="POST" class="row g-2 bg-light p-3 rounded">
                <?= csrf_field() ?><input type="hidden" name="inquiry_id" value="<?= (int)$inq['id'] ?>">
                <div class="col-md-2"><label class="form-label small">Base Cost</label><input type="number" step="0.01" name="base_cost" class="form-control form-control-sm" value="<?= e((string)$calc['base_rental_amount']) ?>"></div>
                <div class="col-md-2"><label class="form-label small">Fuel Cost</label><input type="number" step="0.01" name="fuel_cost" class="form-control form-control-sm" value="<?= e((string)$calc['fuel_cost']) ?>"></div>
                <div class="col-md-2"><label class="form-label small">Driver Allow.</label><input type="number" step="0.01" name="driver_allowance" class="form-control form-control-sm" value="<?= e((string)$calc['driver_allowance']) ?>"></div>
                <div class="col-md-1"><label class="form-label small">Extras</label><input type="number" step="0.01" name="additional_charges" class="form-control form-control-sm" value="0"></div>
                <div class="col-md-1"><label class="form-label small">Disc.</label><input type="number" step="0.01" name="discount_amount" class="form-control form-control-sm" value="0"></div>
                <div class="col-md-1"><label class="form-label small">Tax</label><input type="number" step="0.01" name="tax_amount" class="form-control form-control-sm" value="0"></div>
                <div class="col-md-3"><label class="form-label small">Valid Until</label><input type="datetime-local" name="valid_until" class="form-control form-control-sm" value="<?= date('Y-m-d\T23:59', strtotime('+5 days')) ?>"></div>
                <input type="hidden" name="deposit_required" value="<?= e((string)$calc['advance_required']) ?>">
                <div class="col-md-9"><input type="text" name="notes" class="form-control form-control-sm" placeholder="Quotation notes / inclusions"></div>
                <div class="col-md-3"><button class="btn btn-sm btn-tl-teal w-100">Issue New Quote Version</button></div>
            </form>
        </div>
        <?php endforeach; ?>
        <?php $pagerLabel = 'quotations'; require dirname(__DIR__, 2) . '/includes/pagination_controls.php'; ?>
    </main>
</div>
<?php require dirname(__DIR__, 2) . '/includes/footer.php'; ?>
