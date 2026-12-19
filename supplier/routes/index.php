<?php
declare(strict_types=1);
require_once dirname(__DIR__, 2) . '/app/bootstrap.php';

$u = require_role(['supplier', 'super_admin']);
$pdo = db();
$ids = user_profile_ids((int)$u['id']);
$supId = (int)($ids['supplier_id'] ?? 1);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    try {
        $cap = max(2, (int)$_POST['seat_capacity']);
        $layout = $_POST['seat_layout_type'] ?? 'van_3x4';
        $supFare = (float)$_POST['supplier_seat_fare'];
        $platFee = round(max(30.00, $supFare * 0.10), 2);
        $totalFare = round($supFare + $platFee, 2);
        $code = generate_ref('TL-RT');

        $pdo->beginTransaction();
        $pdo->prepare(
            'INSERT INTO route_trips (trip_code, supplier_id, vehicle_id, route_title, origin_city, destination_city, departure_datetime, estimated_arrival_datetime, seat_capacity, seat_layout_type, supplier_seat_fare, platform_service_fee, passenger_total_fare, luggage_allowance, status)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, "pending_approval")'
        )->execute([
            $code, $supId, (int)$_POST['vehicle_id'], trim((string)$_POST['route_title']),
            trim((string)$_POST['origin_city']), trim((string)$_POST['destination_city']),
            str_replace('T', ' ', $_POST['departure_datetime']) . ':00',
            str_replace('T', ' ', $_POST['estimated_arrival_datetime']) . ':00',
            $cap, $layout, $supFare, $platFee, $totalFare, trim((string)$_POST['luggage_allowance'])
        ]);
        $tripId = (int)$pdo->lastInsertId();

        // Boarding & Dropoff stops
        $pdo->prepare('INSERT INTO route_stops (route_trip_id, stop_order, stop_name, stop_type, scheduled_time) VALUES (?, 1, ?, "boarding", ?)')
            ->execute([$tripId, trim((string)$_POST['boarding_stop']), substr((string)$_POST['departure_datetime'], 11, 5) . ':00']);
        $pdo->prepare('INSERT INTO route_stops (route_trip_id, stop_order, stop_name, stop_type, scheduled_time) VALUES (?, 2, ?, "dropoff", ?)')
            ->execute([$tripId, trim((string)$_POST['dropoff_stop']), substr((string)$_POST['estimated_arrival_datetime'], 11, 5) . ':00']);

        SharedRouteService::generateSeatsForTrip($tripId, $cap, $layout);
        $pdo->commit();
        flash_set('success', 'Shared route ' . $code . ' submitted for Admin approval!');
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        flash_set('danger', $e->getMessage());
    }
    redirect('supplier/routes/');
}

$vehicles = $pdo->query("SELECT id, title, passenger_capacity FROM vehicles WHERE supplier_id = $supId AND admin_approved = 1")->fetchAll();
$routes = $pdo->query("SELECT rt.*, (SELECT COUNT(*) FROM seat_inventory si WHERE si.route_trip_id = rt.id AND si.status = 'booked') AS booked_seats FROM route_trips rt WHERE rt.supplier_id = $supId ORDER BY rt.departure_datetime DESC")->fetchAll();
$paged = paginate_collection($routes, 9);
$routes = $paged['rows'];
$pager = $paged['pager'];


$isPortalPage = true;
$portalType = 'supplier';
$activeMenu = 'routes';
$pageTitle = 'Supplier Shared Routes — ' . APP_NAME;
require dirname(__DIR__, 2) . '/includes/header.php';
?>
<div class="tl-portal-wrap">
    <?php require dirname(__DIR__, 2) . '/includes/sidebar.php'; ?>
    <main class="tl-main-content">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h3 class="fw-bold mb-0">Shared-Route Publishing &amp; Passenger Bookings</h3>
            <button class="btn btn-tl-teal btn-sm" data-bs-toggle="collapse" data-bs-target="#newRouteBox"><i class="fa-solid fa-plus me-1"></i>Publish Shared Route</button>
        </div>

        <div class="collapse mb-4" id="newRouteBox">
            <div class="tl-card p-4">
                <form method="POST" class="row g-3">
                    <?= csrf_field() ?>
                    <div class="col-md-4"><label class="form-label small">Route Title</label><input type="text" name="route_title" class="form-control form-control-sm" placeholder="Colombo to Galle Morning Express" required></div>
                    <div class="col-md-4"><label class="form-label small">Vehicle</label><select name="vehicle_id" class="form-select form-select-sm"><?php foreach ($vehicles as $v): ?><option value="<?= (int)$v['id'] ?>"><?= e($v['title']) ?> (<?= (int)$v['passenger_capacity'] ?> pax)</option><?php endforeach; ?></select></div>
                    <div class="col-md-2"><label class="form-label small">Seats</label><input type="number" name="seat_capacity" class="form-control form-control-sm" value="12" min="3" max="54"></div>
                    <div class="col-md-2"><label class="form-label small">Layout</label><select name="seat_layout_type" class="form-select form-select-sm"><option value="van_3x4">Van 3x4</option><option value="2x2">Coach 2x2</option><option value="2x1">VIP 2x1</option></select></div>
                    <div class="col-md-3"><label class="form-label small">Origin City</label><input type="text" name="origin_city" class="form-control form-control-sm" required></div>
                    <div class="col-md-3"><label class="form-label small">Destination City</label><input type="text" name="destination_city" class="form-control form-control-sm" required></div>
                    <div class="col-md-3"><label class="form-label small">Boarding Stop</label><input type="text" name="boarding_stop" class="form-control form-control-sm" required></div>
                    <div class="col-md-3"><label class="form-label small">Drop-off Stop</label><input type="text" name="dropoff_stop" class="form-control form-control-sm" required></div>
                    <div class="col-md-3"><label class="form-label small">Departure</label><input type="datetime-local" name="departure_datetime" class="form-control form-control-sm" required></div>
                    <div class="col-md-3"><label class="form-label small">Est. Arrival</label><input type="datetime-local" name="estimated_arrival_datetime" class="form-control form-control-sm" required></div>
                    <div class="col-md-3"><label class="form-label small">Supplier Seat Fare (LKR)</label><input type="number" name="supplier_seat_fare" class="form-control form-control-sm" value="300" required></div>
                    <div class="col-md-3"><label class="form-label small">Luggage Allowance</label><input type="text" name="luggage_allowance" class="form-control form-control-sm" value="1 Suitcase + 1 Carry-on"></div>
                    <div class="col-12"><button class="btn btn-tl-primary btn-sm">Submit Route for Approval</button></div>
                </form>
            </div>
        </div>

        <div class="tl-card p-4">
            <div class="table-responsive">
                <table class="table table-hover small align-middle mb-0">
                    <thead><tr><th>Code</th><th>Route</th><th>Departure</th><th>Fare (Supplier / Total)</th><th>Booked Seats</th><th>Status</th></tr></thead>
                    <tbody>
                    <?php foreach ($routes as $r): ?>
                        <tr>
                            <td class="fw-bold"><?= e($r['trip_code']) ?></td>
                            <td><?= e($r['origin_city']) ?> &rarr; <?= e($r['destination_city']) ?><div class="text-muted"><?= e($r['route_title']) ?></div></td>
                            <td><?= e(format_dt($r['departure_datetime'])) ?></td>
                            <td><?= e(format_lkr($r['supplier_seat_fare'])) ?> / <strong><?= e(format_lkr($r['passenger_total_fare'])) ?></strong></td>
                            <td><?= (int)$r['booked_seats'] ?> / <?= (int)$r['seat_capacity'] ?></td>
                            <td><?= status_badge($r['status']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
        <?php $pagerLabel = 'routes'; require dirname(__DIR__, 2) . '/includes/pagination_controls.php'; ?>
    </main>
</div>
<?php require dirname(__DIR__, 2) . '/includes/footer.php'; ?>
