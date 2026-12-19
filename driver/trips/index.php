<?php
declare(strict_types=1);
require_once dirname(__DIR__, 2) . '/app/bootstrap.php';

$u = require_role(['driver', 'super_admin']);
$pdo = db();
$ids = user_profile_ids((int)$u['id']);
$drvId = (int)($ids['driver_id'] ?? 1);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $action = $_POST['action'] ?? '';
    $bkId = (int)($_POST['booking_id'] ?? 0);
    if ($action === 'acknowledge') {
        $pdo->prepare('UPDATE assignments SET driver_acknowledged = 1, acknowledged_at = NOW(), status = "acknowledged" WHERE booking_id = ?')->execute([$bkId]);
        $pdo->prepare('UPDATE bookings SET status = "handover_ready" WHERE id = ? AND status = "assigned"')->execute([$bkId]);
        flash_set('success', 'Journey acknowledged.');
    } elseif ($action === 'handover_pickup') {
        $pdo->prepare('INSERT INTO handovers (booking_id, handover_type, odometer_km, fuel_level_pct, condition_notes, recorded_by) VALUES (?, "pickup", ?, ?, ?, ?)')
            ->execute([$bkId, (int)$_POST['odometer_km'], (int)$_POST['fuel_pct'], trim((string)$_POST['notes']), $u['id']]);
        $pdo->prepare('UPDATE bookings SET status = "active_rental" WHERE id = ?')->execute([$bkId]);
        flash_set('success', 'Pickup handover recorded! Trip is now active.');
    } elseif ($action === 'complete_trip') {
        $pdo->prepare('INSERT INTO handovers (booking_id, handover_type, odometer_km, fuel_level_pct, condition_notes, recorded_by) VALUES (?, "return", ?, ?, ?, ?)')
            ->execute([$bkId, (int)$_POST['odometer_km'], (int)$_POST['fuel_pct'], trim((string)$_POST['notes']), $u['id']]);
        $pdo->prepare('UPDATE bookings SET status = "completed" WHERE id = ?')->execute([$bkId]);
        flash_set('success', 'Trip completed and return odometer recorded.');
    } elseif ($action === 'report_incident') {
        $pdo->prepare('INSERT INTO incidents (booking_id, reported_by, incident_type, severity, description, location_text) VALUES (?, ?, ?, ?, ?, ?)')
            ->execute([$bkId, $u['id'], $_POST['incident_type'], $_POST['severity'], trim((string)$_POST['description']), trim((string)$_POST['location'])]);
        flash_set('warning', 'Incident reported to Operations Desk.');
    }
    redirect('driver/trips/');
}

$trips = $pdo->query("SELECT b.*, v.title AS vehicle_title, v.registration_no, cu.full_name AS customer_name, cu.phone AS customer_phone, a.driver_acknowledged FROM bookings b INNER JOIN vehicles v ON v.id = b.vehicle_id INNER JOIN users cu ON cu.id = b.customer_user_id LEFT JOIN assignments a ON a.booking_id = b.id WHERE b.driver_id = $drvId ORDER BY b.start_datetime DESC")->fetchAll();
$paged = paginate_collection($trips, 9);
$trips = $paged['rows'];
$pager = $paged['pager'];


$isPortalPage = true;
$portalType = 'driver';
$activeMenu = 'trips';
$pageTitle = 'Assigned Trips — ' . APP_NAME;
require dirname(__DIR__, 2) . '/includes/header.php';
?>
<div class="tl-portal-wrap">
    <?php require dirname(__DIR__, 2) . '/includes/sidebar.php'; ?>
    <main class="tl-main-content">
        <h3 class="fw-bold mb-4">Assigned Journeys &amp; Handover Controls</h3>
        <?php foreach ($trips as $t): ?>
        <div class="tl-card p-4 mb-3">
            <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-2">
                <div>
                    <span class="badge bg-dark"><?= e($t['booking_ref']) ?></span> <?= status_badge($t['status']) ?>
                    <h5 class="fw-bold mt-2 mb-0"><?= e($t['pickup_location']) ?> &rarr; <?= e($t['dropoff_location']) ?></h5>
                    <div class="small text-muted">Customer: <?= e($t['customer_name']) ?> (<?= e($t['customer_phone']) ?>) &bull; Vehicle: <?= e($t['vehicle_title']) ?> (<?= e($t['registration_no']) ?>)</div>
                </div>
                <div class="small text-muted"><?= e(format_dt($t['start_datetime'])) ?></div>
            </div>
            <div class="d-flex flex-wrap gap-2 mt-3">
                <?php if (!$t['driver_acknowledged']): ?>
                <form method="POST"><?= csrf_field() ?><input type="hidden" name="booking_id" value="<?= (int)$t['id'] ?>"><input type="hidden" name="action" value="acknowledge"><button class="btn btn-sm btn-tl-teal">Acknowledge Trip</button></form>
                <?php endif; ?>
                <?php if (in_array($t['status'], ['assigned', 'handover_ready'], true)): ?>
                <button class="btn btn-sm btn-primary" data-bs-toggle="collapse" data-bs-target="#hoPick<?= (int)$t['id'] ?>">Confirm Pickup Handover</button>
                <?php endif; ?>
                <?php if ($t['status'] === 'active_rental'): ?>
                <button class="btn btn-sm btn-success" data-bs-toggle="collapse" data-bs-target="#hoRet<?= (int)$t['id'] ?>">Complete Trip &amp; Return</button>
                <?php endif; ?>
                <button class="btn btn-sm btn-outline-danger" data-bs-toggle="collapse" data-bs-target="#inc<?= (int)$t['id'] ?>">Report Incident</button>
            </div>

            <div class="collapse mt-3" id="hoPick<?= (int)$t['id'] ?>">
                <form method="POST" class="row g-2 bg-light p-3 rounded">
                    <?= csrf_field() ?><input type="hidden" name="booking_id" value="<?= (int)$t['id'] ?>"><input type="hidden" name="action" value="handover_pickup">
                    <div class="col-md-3"><input type="number" name="odometer_km" class="form-control form-control-sm" placeholder="Start Odometer (km)" required></div>
                    <div class="col-md-2"><input type="number" name="fuel_pct" class="form-control form-control-sm" value="100" placeholder="Fuel %"></div>
                    <div class="col-md-5"><input type="text" name="notes" class="form-control form-control-sm" placeholder="Condition notes"></div>
                    <div class="col-md-2"><button class="btn btn-sm btn-primary w-100">Start Trip</button></div>
                </form>
            </div>

            <div class="collapse mt-3" id="hoRet<?= (int)$t['id'] ?>">
                <form method="POST" class="row g-2 bg-light p-3 rounded">
                    <?= csrf_field() ?><input type="hidden" name="booking_id" value="<?= (int)$t['id'] ?>"><input type="hidden" name="action" value="complete_trip">
                    <div class="col-md-3"><input type="number" name="odometer_km" class="form-control form-control-sm" placeholder="End Odometer (km)" required></div>
                    <div class="col-md-2"><input type="number" name="fuel_pct" class="form-control form-control-sm" value="80" placeholder="Fuel %"></div>
                    <div class="col-md-5"><input type="text" name="notes" class="form-control form-control-sm" placeholder="Return notes"></div>
                    <div class="col-md-2"><button class="btn btn-sm btn-success w-100">Complete</button></div>
                </form>
            </div>

            <div class="collapse mt-3" id="inc<?= (int)$t['id'] ?>">
                <form method="POST" class="row g-2 bg-light p-3 rounded">
                    <?= csrf_field() ?><input type="hidden" name="booking_id" value="<?= (int)$t['id'] ?>"><input type="hidden" name="action" value="report_incident">
                    <div class="col-md-3"><select name="incident_type" class="form-select form-select-sm"><option value="breakdown">Breakdown</option><option value="accident">Accident</option><option value="late_pickup">Traffic Delay</option></select></div>
                    <div class="col-md-2"><select name="severity" class="form-select form-select-sm"><option value="medium">Medium</option><option value="high">High</option><option value="critical">Critical</option></select></div>
                    <div class="col-md-3"><input type="text" name="location" class="form-control form-control-sm" placeholder="Current Location"></div>
                    <div class="col-md-4 d-flex gap-2"><input type="text" name="description" class="form-control form-control-sm" placeholder="Incident details" required><button class="btn btn-sm btn-danger">Report</button></div>
                </form>
            </div>
        </div>
        <?php endforeach; ?>
        <?php $pagerLabel = 'trips'; require dirname(__DIR__, 2) . '/includes/pagination_controls.php'; ?>
    </main>
</div>
<?php require dirname(__DIR__, 2) . '/includes/footer.php'; ?>
