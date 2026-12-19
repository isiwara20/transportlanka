<?php
declare(strict_types=1);
require_once dirname(__DIR__, 2) . '/app/bootstrap.php';

$u = require_role(['driver', 'super_admin']);
$pdo = db();
$ids = user_profile_ids((int)$u['id']);
$drvId = (int)($ids['driver_id'] ?? 1);

$trips = $pdo->query("SELECT * FROM route_trips WHERE driver_id = $drvId AND status IN ('approved','boarding','departed') ORDER BY departure_datetime ASC")->fetchAll();
$paged = paginate_collection($trips, 9);
$trips = $paged['rows'];
$pager = $paged['pager'];

$selectedTripId = (int)($_GET['trip_id'] ?? ($trips[0]['id'] ?? 0));

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $act = $_POST['action'] ?? '';
    $tId = (int)($_POST['trip_id'] ?? $selectedTripId);
    try {
        if ($act === 'scan_qr') {
            $res = SharedRouteService::verifyAndBoardTicket((string)$_POST['ticket_code'], $tId, (int)$u['id']);
            flash_set($res['ok'] ? 'success' : 'danger', $res['message']);
        } elseif ($act === 'mark_no_show') {
            $tktId = (int)$_POST['ticket_id'];
            $pdo->prepare('UPDATE tickets SET boarding_status = "no_show" WHERE id = ? AND boarding_status = "valid"')->execute([$tktId]);
            $pdo->prepare('INSERT INTO boarding_events (ticket_id, route_trip_id, driver_user_id, event_type) VALUES (?, ?, ?, "no_show")')->execute([$tktId, $tId, $u['id']]);
            flash_set('warning', 'Passenger marked as No-Show.');
        } elseif ($act === 'trip_depart') {
            $pdo->prepare('UPDATE route_trips SET status = "departed" WHERE id = ?')->execute([$tId]);
            flash_set('info', 'Trip departure recorded.');
        } elseif ($act === 'trip_complete') {
            $pdo->prepare('UPDATE route_trips SET status = "completed" WHERE id = ?')->execute([$tId]);
            flash_set('success', 'Shared-route arrival & completion recorded.');
        }
    } catch (Throwable $e) {
        flash_set('danger', $e->getMessage());
    }
    redirect('driver/manifest/?trip_id=' . $tId);
}

$manifest = [];
if ($selectedTripId > 0) {
    $ms = $pdo->prepare(
        'SELECT t.id AS ticket_id, t.ticket_code, t.qr_payload, t.boarding_status, t.boarded_at,
         pb.booking_ref, pb.passenger_name, pb.passenger_phone, pb.seat_numbers_csv, bs.stop_name AS boarding_stop, ds.stop_name AS dropoff_stop
         FROM tickets t
         INNER JOIN passenger_bookings pb ON pb.id = t.passenger_booking_id
         INNER JOIN route_stops bs ON bs.id = pb.boarding_stop_id
         INNER JOIN route_stops ds ON ds.id = pb.dropoff_stop_id
         WHERE pb.route_trip_id = ? ORDER BY pb.seat_numbers_csv ASC'
    );
    $ms->execute([$selectedTripId]);
    $manifest = $ms->fetchAll();
}

$isPortalPage = true;
$portalType = 'driver';
$activeMenu = 'manifest';
$pageTitle = 'Passenger Manifest & QR Boarding — ' . APP_NAME;
require dirname(__DIR__, 2) . '/includes/header.php';
?>
<div class="tl-portal-wrap">
    <?php require dirname(__DIR__, 2) . '/includes/sidebar.php'; ?>
    <main class="tl-main-content">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
            <h3 class="fw-bold mb-0">Shared-Route Passenger Manifest &amp; QR Scan</h3>
            <form method="GET" class="d-flex gap-2">
                <select name="trip_id" class="form-select form-select-sm" onchange="this.form.submit()">
                    <?php foreach ($trips as $tr): ?>
                    <option value="<?= (int)$tr['id'] ?>" <?= $selectedTripId===(int)$tr['id']?'selected':'' ?>><?= e($tr['trip_code'] . ' — ' . $tr['origin_city'] . ' -> ' . $tr['destination_city']) ?></option>
                    <?php endforeach; ?>
                </select>
            </form>
        </div>

        <div class="row g-4">
            <div class="col-lg-4">
                <div class="tl-card p-4">
                    <h5 class="fw-bold mb-2"><i class="fa-solid fa-qrcode text-info me-2"></i>QR Boarding Scanner</h5>
                    <p class="small text-muted">Enter or scan ticket code / QR payload to verify passenger &amp; block duplicate boarding.</p>
                    <form method="POST" class="d-grid gap-2 mb-3">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="scan_qr">
                        <input type="hidden" name="trip_id" value="<?= $selectedTripId ?>">
                        <input type="text" name="ticket_code" class="form-control" placeholder="e.g. TKT-261201-A1" required>
                        <button class="btn btn-tl-teal">Verify &amp; Board Passenger</button>
                    </form>
                    <hr>
                    <div class="d-flex gap-2">
                        <form method="POST" class="flex-fill"><?= csrf_field() ?><input type="hidden" name="action" value="trip_depart"><input type="hidden" name="trip_id" value="<?= $selectedTripId ?>"><button class="btn btn-sm btn-outline-primary w-100">Record Departure</button></form>
                        <form method="POST" class="flex-fill"><?= csrf_field() ?><input type="hidden" name="action" value="trip_complete"><input type="hidden" name="trip_id" value="<?= $selectedTripId ?>"><button class="btn btn-sm btn-success w-100">Record Arrival</button></form>
                    </div>
                </div>
            </div>
            <div class="col-lg-8">
                <div class="tl-card p-4">
                    <h5 class="fw-bold mb-3">Passenger Manifest</h5>
                    <div class="table-responsive">
                        <table class="table table-sm small align-middle mb-0">
                            <thead><tr><th>Ticket</th><th>Passenger</th><th>Seat</th><th>Boarding &rarr; Drop-off</th><th>Status</th><th>Action</th></tr></thead>
                            <tbody>
                            <?php if (empty($manifest)): ?><tr><td colspan="6" class="text-muted text-center py-3">No confirmed passengers on this trip yet.</td></tr><?php endif; ?>
                            <?php foreach ($manifest as $m): ?>
                                <tr>
                                    <td><code><?= e($m['ticket_code']) ?></code></td>
                                    <td><?= e($m['passenger_name']) ?><div class="text-muted"><?= e($m['passenger_phone']) ?></div></td>
                                    <td class="fw-bold"><?= e($m['seat_numbers_csv']) ?></td>
                                    <td><?= e($m['boarding_stop']) ?> &rarr; <?= e($m['dropoff_stop']) ?></td>
                                    <td><?= status_badge($m['boarding_status']) ?></td>
                                    <td>
                                        <?php if ($m['boarding_status'] === 'valid'): ?>
                                        <form method="POST" class="d-inline"><?= csrf_field() ?><input type="hidden" name="action" value="scan_qr"><input type="hidden" name="trip_id" value="<?= $selectedTripId ?>"><input type="hidden" name="ticket_code" value="<?= e($m['ticket_code']) ?>"><button class="btn btn-xs btn-sm btn-success">Board</button></form>
                                        <form method="POST" class="d-inline"><?= csrf_field() ?><input type="hidden" name="action" value="mark_no_show"><input type="hidden" name="trip_id" value="<?= $selectedTripId ?>"><input type="hidden" name="ticket_id" value="<?= (int)$m['ticket_id'] ?>"><button class="btn btn-xs btn-sm btn-outline-danger">No-Show</button></form>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
        <?php $pagerLabel = 'trips'; require dirname(__DIR__, 2) . '/includes/pagination_controls.php'; ?>
    </main>
</div>
<?php require dirname(__DIR__, 2) . '/includes/footer.php'; ?>
