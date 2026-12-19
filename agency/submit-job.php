<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/app/bootstrap.php';

$u = require_role(['agency', 'super_admin']);
$pdo = db();
$ids = user_profile_ids((int)$u['id']);
$agId = (int)($ids['agency_id'] ?? 1);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    try {
        $fare = (float)$_POST['agreed_hire_fare'];
        $agPct = max(0, min(30, (float)$_POST['agency_commission_pct']));
        $platPct = (float)($pdo->query("SELECT platform_commission_pct FROM commission_versions WHERE model_type='agency_marketplace' AND is_active=1 LIMIT 1")->fetchColumn() ?: 10.00);
        $agAmt = round($fare * ($agPct / 100), 2);
        $platAmt = round($fare * ($platPct / 100), 2);
        $totalComm = round($agAmt + $platAmt, 2);

        // Record customer data sharing consent
        $pdo->prepare('INSERT INTO consent_records (user_id, subject_name, subject_phone, consent_type, consent_given, ip_address) VALUES (?, ?, ?, "agency_customer_sharing", 1, ?)')
            ->execute([$u['id'], trim((string)$_POST['customer_name']), trim((string)$_POST['customer_phone']), client_ip()]);
        $consentId = (int)$pdo->lastInsertId();

        $jobRef = generate_ref('TL-JOB');
        $pdo->prepare(
            'INSERT INTO agency_jobs (job_ref, agency_id, category_id, service_mode, pickup_location, dropoff_location, start_datetime, end_datetime, passenger_count, agreed_hire_fare, agency_commission_pct, platform_commission_pct, agency_commission_amount, platform_commission_amount, total_supplier_commission, customer_name_private, customer_phone_private, customer_notes_private, customer_consent_id, special_requirements, status)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, "pending_approval")'
        )->execute([
            $jobRef, $agId, (int)$_POST['category_id'], $_POST['service_mode'],
            trim((string)$_POST['pickup_location']), trim((string)$_POST['dropoff_location']),
            str_replace('T', ' ', $_POST['start_datetime']) . ':00',
            str_replace('T', ' ', $_POST['end_datetime']) . ':00',
            (int)$_POST['passenger_count'], $fare, $agPct, $platPct, $agAmt, $platAmt, $totalComm,
            trim((string)$_POST['customer_name']), trim((string)$_POST['customer_phone']), trim((string)$_POST['customer_notes']),
            $consentId, trim((string)$_POST['special_requirements'])
        ]);
        audit_log('agency.job_submitted', 'agency_job', (int)$pdo->lastInsertId(), ['job_ref' => $jobRef]);
        flash_set('success', 'Hire request ' . $jobRef . ' submitted for Admin validation & marketplace publishing.');
        redirect('agency/jobs.php');
    } catch (Throwable $e) {
        flash_set('danger', $e->getMessage());
    }
}

$cats = $pdo->query('SELECT id, name FROM vehicle_categories WHERE is_active = 1 ORDER BY sort_order ASC')->fetchAll();
$isPortalPage = true;
$portalType = 'agency';
$activeMenu = 'submit';
$pageTitle = 'Submit Hire Request — ' . APP_NAME;
require dirname(__DIR__) . '/includes/header.php';
?>
<div class="tl-portal-wrap">
    <?php require dirname(__DIR__) . '/includes/sidebar.php'; ?>
    <main class="tl-main-content">
        <h3 class="fw-bold mb-4">Submit Agency / Hotel Hire Request</h3>
        <div class="tl-card p-4">
            <form method="POST" class="row g-3">
                <?= csrf_field() ?>
                <div class="col-md-4"><label class="form-label small fw-semibold">Vehicle Category</label><select name="category_id" class="form-select"><?php foreach ($cats as $c): ?><option value="<?= (int)$c['id'] ?>"><?= e($c['name']) ?></option><?php endforeach; ?></select></div>
                <div class="col-md-4"><label class="form-label small fw-semibold">Service Mode</label><select name="service_mode" class="form-select"><option value="with_driver">With Driver</option><option value="self_drive">Self Drive</option></select></div>
                <div class="col-md-4"><label class="form-label small fw-semibold">Passengers</label><input type="number" name="passenger_count" class="form-control" value="4" min="1"></div>
                <div class="col-md-6"><label class="form-label small fw-semibold">Pickup Location</label><input type="text" name="pickup_location" class="form-control" required placeholder="e.g. BIA Airport"></div>
                <div class="col-md-6"><label class="form-label small fw-semibold">Drop-off Location</label><input type="text" name="dropoff_location" class="form-control" required placeholder="e.g. Galle Fort Hotel"></div>
                <div class="col-md-3"><label class="form-label small fw-semibold">Start Date/Time</label><input type="datetime-local" name="start_datetime" class="form-control" required></div>
                <div class="col-md-3"><label class="form-label small fw-semibold">End Date/Time</label><input type="datetime-local" name="end_datetime" class="form-control" required></div>
                <div class="col-md-3"><label class="form-label small fw-semibold">Agreed Hire Fare (LKR)</label><input type="number" name="agreed_hire_fare" class="form-control" value="45000" required></div>
                <div class="col-md-3"><label class="form-label small fw-semibold">Agency Commission (%)</label><input type="number" step="0.5" name="agency_commission_pct" class="form-control" value="5.0" required></div>

                <div class="col-12"><hr><h6 class="fw-bold">Authorized Guest Details (Kept Private Until Commission Paid)</h6></div>
                <div class="col-md-4"><label class="form-label small fw-semibold">Customer / Guest Name</label><input type="text" name="customer_name" class="form-control" required></div>
                <div class="col-md-4"><label class="form-label small fw-semibold">Customer Phone / WhatsApp</label><input type="text" name="customer_phone" class="form-control" required></div>
                <div class="col-md-4"><label class="form-label small fw-semibold">Private Arrival / Payment Notes</label><input type="text" name="customer_notes" class="form-control"></div>
                <div class="col-12"><label class="form-label small fw-semibold">Public Job Requirements (Visible to Suppliers)</label><textarea name="special_requirements" rows="2" class="form-control"></textarea></div>
                <div class="col-12">
                    <div class="form-check small mb-3">
                        <input class="form-check-input" type="checkbox" required id="consentChk">
                        <label class="form-check-label" for="consentChk">I confirm guest consent has been obtained to share contact info solely with the verified assigned supplier.</label>
                    </div>
                    <button class="btn btn-tl-teal">Submit Hire Request for Approval</button>
                </div>
            </form>
        </div>
    </main>
</div>
<?php require dirname(__DIR__) . '/includes/footer.php'; ?>
