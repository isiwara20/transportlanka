<?php
declare(strict_types=1);
require_once dirname(__DIR__, 2) . '/app/bootstrap.php';

$u = require_permission('bookings.manage');
$pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $act = $_POST['action'] ?? '';
    $bkId = (int)$_POST['booking_id'];
    if ($act === 'assign_driver') {
        $drvId = (int)$_POST['driver_id'];
        $bk = $pdo->query("SELECT vehicle_id, customer_user_id, booking_ref FROM bookings WHERE id = $bkId")->fetch();
        $pdo->prepare('UPDATE bookings SET driver_id = ?, status = IF(status="confirmed","assigned",status) WHERE id = ?')->execute([$drvId, $bkId]);
        $pdo->prepare('INSERT INTO assignments (booking_id, vehicle_id, driver_id, assigned_by, status) VALUES (?, ?, ?, ?, "assigned")')->execute([$bkId, $bk['vehicle_id'], $drvId, $u['id']]);
        NotificationService::send((int)$bk['customer_user_id'], 'driver_assigned', 'Driver Assigned: ' . $bk['booking_ref'], 'A verified driver has been assigned to your booking.');
        flash_set('success', 'Driver assigned and customer notified.');
    } elseif ($act === 'record_return_settle') {
        $excessKm = max(0, (int)$_POST['excess_km']);
        $damageFee = max(0, (float)$_POST['damage_fee']);
        $bk = $pdo->query("SELECT * FROM bookings WHERE id = $bkId")->fetch();
        $extraCost = ($excessKm * 95) + $damageFee;
        $pdo->prepare('INSERT INTO handovers (booking_id, handover_type, odometer_km, excess_km, damage_fee, recorded_by) VALUES (?, "return", ?, ?, ?, ?)')->execute([$bkId, (int)$_POST['odometer_km'], $excessKm, $damageFee, $u['id']]);
        $pdo->prepare('UPDATE bookings SET extra_charges_final = ?, status = "completed" WHERE id = ?')->execute([$extraCost, $bkId]);
        flash_set('success', 'Return recorded, final invoice settled (Extra charges: ' . format_lkr($extraCost) . ').');
    } elseif ($act === 'replace_vehicle') {
        $newVehId = (int)$_POST['new_vehicle_id'];
        $bk = $pdo->query("SELECT vehicle_id, booking_ref FROM bookings WHERE id = $bkId")->fetch();
        $pdo->prepare('INSERT INTO replacements (booking_id, old_vehicle_id, new_vehicle_id, reason, approved_by) VALUES (?, ?, ?, ?, ?)')->execute([$bkId, $bk['vehicle_id'], $newVehId, trim((string)$_POST['reason']), $u['id']]);
        $pdo->prepare('UPDATE bookings SET vehicle_id = ? WHERE id = ?')->execute([$newVehId, $bkId]);
        flash_set('warning', 'Vehicle replaced on ' . $bk['booking_ref']);
    }
    redirect('admin/bookings/');
}

$bookings = $pdo->query("SELECT b.*, cu.full_name AS customer_name, v.title AS vehicle_title, du.full_name AS driver_name FROM bookings b INNER JOIN users cu ON cu.id = b.customer_user_id INNER JOIN vehicles v ON v.id = b.vehicle_id LEFT JOIN driver_profiles dp ON dp.id = b.driver_id LEFT JOIN users du ON du.id = dp.user_id ORDER BY b.created_at DESC")->fetchAll();
$paged = paginate_collection($bookings, 9);
$bookings = $paged['rows'];
$pager = $paged['pager'];

$drivers = $pdo->query("SELECT dp.id, u.full_name FROM driver_profiles dp INNER JOIN users u ON u.id = dp.user_id WHERE dp.kyc_status='verified'")->fetchAll();
$vehicles = $pdo->query("SELECT id, title, registration_no FROM vehicles WHERE admin_approved = 1")->fetchAll();

$isPortalPage = true;
$portalType = 'admin';
$activeMenu = 'bookings';
$pageTitle = 'Booking Operations — ' . APP_NAME;
require dirname(__DIR__, 2) . '/includes/header.php';
?>
<div class="tl-portal-wrap">
    <?php require dirname(__DIR__, 2) . '/includes/sidebar.php'; ?>
    <main class="tl-main-content">
        <h3 class="fw-bold mb-4">Booking Operations, Assignments, Returns &amp; Replacements</h3>

        <?php foreach ($bookings as $b): ?>
        <div class="tl-card p-4 mb-3">
            <div class="d-flex flex-wrap justify-content-between align-items-start gap-2">
                <div>
                    <span class="badge bg-dark"><?= e($b['booking_ref']) ?></span>
                    <span class="badge bg-light text-dark border"><?= e($b['booking_model']) ?> / <?= e($b['service_mode']) ?></span>
                    <?= status_badge($b['status']) ?>
                    <h6 class="fw-bold mt-2 mb-0"><?= e($b['vehicle_title']) ?> &mdash; <?= e($b['customer_name']) ?></h6>
                    <div class="small text-muted"><?= e($b['pickup_location']) ?> &rarr; <?= e($b['dropoff_location']) ?> &bull; <?= e(format_dt($b['start_datetime'])) ?> to <?= e(format_dt($b['end_datetime'])) ?></div>
                </div>
                <div class="text-end small">
                    <div class="fw-bold fs-6 text-info"><?= e(format_lkr($b['total_amount'])) ?></div>
                    <div>Paid: <?= e(format_lkr($b['paid_amount'])) ?> &bull; Driver: <strong><?= e($b['driver_name'] ?? 'Unassigned') ?></strong></div>
                </div>
            </div>

            <div class="row g-2 mt-3 pt-3 border-top">
                <div class="col-md-4">
                    <form method="POST" class="d-flex gap-1">
                        <?= csrf_field() ?><input type="hidden" name="action" value="assign_driver"><input type="hidden" name="booking_id" value="<?= (int)$b['id'] ?>">
                        <select name="driver_id" class="form-select form-select-sm"><?php foreach ($drivers as $d): ?><option value="<?= (int)$d['id'] ?>"><?= e($d['full_name']) ?></option><?php endforeach; ?></select>
                        <button class="btn btn-sm btn-outline-primary flex-shrink-0">Assign Driver</button>
                    </form>
                </div>
                <div class="col-md-4">
                    <form method="POST" class="d-flex gap-1">
                        <?= csrf_field() ?><input type="hidden" name="action" value="replace_vehicle"><input type="hidden" name="booking_id" value="<?= (int)$b['id'] ?>">
                        <select name="new_vehicle_id" class="form-select form-select-sm"><?php foreach ($vehicles as $v): ?><option value="<?= (int)$v['id'] ?>"><?= e($v['title']) ?></option><?php endforeach; ?></select>
                        <input type="hidden" name="reason" value="Operations fleet swap">
                        <button class="btn btn-sm btn-outline-warning flex-shrink-0">Swap Vehicle</button>
                    </form>
                </div>
                <div class="col-md-4">
                    <?php if ($b['status'] !== 'completed' && $b['status'] !== 'cancelled'): ?>
                    <form method="POST" class="d-flex gap-1">
                        <?= csrf_field() ?><input type="hidden" name="action" value="record_return_settle"><input type="hidden" name="booking_id" value="<?= (int)$b['id'] ?>">
                        <input type="number" name="odometer_km" class="form-control form-control-sm" placeholder="Odo" value="45200">
                        <input type="number" name="excess_km" class="form-control form-control-sm" placeholder="ExKm" value="0">
                        <input type="number" name="damage_fee" class="form-control form-control-sm" placeholder="Dmg" value="0">
                        <button class="btn btn-sm btn-success flex-shrink-0">Settle Return</button>
                    </form>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
        <?php $pagerLabel = 'bookings'; require dirname(__DIR__, 2) . '/includes/pagination_controls.php'; ?>
    </main>
</div>
<?php require dirname(__DIR__, 2) . '/includes/footer.php'; ?>
