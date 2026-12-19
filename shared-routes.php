<?php
declare(strict_types=1);
require_once __DIR__ . '/app/bootstrap.php';

$pdo = db();
SharedRouteService::expireStaleSeatHolds();

$origin = trim((string)($_GET['origin'] ?? ''));
$destination = trim((string)($_GET['destination'] ?? ''));
$date = trim((string)($_GET['date'] ?? ''));
$selectedTripId = (int)($_GET['trip'] ?? 0);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $u = require_login();
    try {
        $tripId = (int)$_POST['route_trip_id'];
        $seatCsv = trim((string)($_POST['selected_seats'] ?? ''));
        $seats = $seatCsv === '' ? [] : explode(',', $seatCsv);
        $res = SharedRouteService::reserveSeats(
            $tripId,
            (int)$u['id'],
            $seats,
            (int)$_POST['boarding_stop_id'],
            (int)$_POST['dropoff_stop_id'],
            (string)$_POST['passenger_name'],
            (string)$_POST['passenger_phone'],
            (string)($_POST['passenger_nic'] ?? '')
        );
        redirect('checkout.php?type=shared_seat&id=' . $res['passenger_booking_id'] . '&amount=' . $res['total_amount']);
    } catch (Throwable $e) {
        flash_set('danger', $e->getMessage());
        redirect('shared-routes.php?trip=' . (int)($_POST['route_trip_id'] ?? 0));
    }
}

$where = ['rt.status IN ("approved","boarding")'];
$params = [];
if ($origin !== '') {
    $where[] = 'rt.origin_city LIKE ?';
    $params[] = '%' . $origin . '%';
}
if ($destination !== '') {
    $where[] = 'rt.destination_city LIKE ?';
    $params[] = '%' . $destination . '%';
}
if ($date !== '') {
    $where[] = 'DATE(rt.departure_datetime) = ?';
    $params[] = $date;
}
$whereSql = implode(' AND ', $where);

$countStmt = $pdo->prepare(
    'SELECT COUNT(*)
     FROM route_trips rt
     INNER JOIN vehicles v ON v.id = rt.vehicle_id
     INNER JOIN supplier_profiles sp ON sp.id = rt.supplier_id
     WHERE ' . $whereSql
);
$countStmt->execute($params);
$totalTrips = (int)$countStmt->fetchColumn();

$pagerReq = pagination_from_request(9);
$pager = pagination_meta($totalTrips, $pagerReq['page'], $pagerReq['per_page']);

$sql = 'SELECT rt.*, v.title AS vehicle_title, v.primary_image, sp.business_name,
        (SELECT COUNT(*) FROM seat_inventory si WHERE si.route_trip_id = rt.id AND si.status = "available") AS seats_available
        FROM route_trips rt
        INNER JOIN vehicles v ON v.id = rt.vehicle_id
        INNER JOIN supplier_profiles sp ON sp.id = rt.supplier_id
        WHERE ' . $whereSql . '
        ORDER BY rt.departure_datetime ASC
        LIMIT ' . (int)$pager['per_page'] . ' OFFSET ' . (int)$pager['offset'];
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$trips = $stmt->fetchAll();

$activeTrip = null;
$activeStops = [];
$activeSeats = [];
if ($selectedTripId > 0) {
    $ts = $pdo->prepare(
        'SELECT rt.*, v.title AS vehicle_title, sp.business_name
         FROM route_trips rt
         INNER JOIN vehicles v ON v.id = rt.vehicle_id
         INNER JOIN supplier_profiles sp ON sp.id = rt.supplier_id
         WHERE rt.id = ? LIMIT 1'
    );
    $ts->execute([$selectedTripId]);
    $activeTrip = $ts->fetch();
    if ($activeTrip) {
        $st = $pdo->prepare('SELECT * FROM route_stops WHERE route_trip_id = ? ORDER BY stop_order ASC');
        $st->execute([$selectedTripId]);
        $activeStops = $st->fetchAll();

        $ss = $pdo->prepare('SELECT * FROM seat_inventory WHERE route_trip_id = ? ORDER BY row_no ASC, col_no ASC');
        $ss->execute([$selectedTripId]);
        $activeSeats = $ss->fetchAll();
    }
}

$quickRoutes = [
    ['Colombo', 'Kandy'],
    ['Colombo', 'Galle'],
    ['Colombo', 'Matara'],
    ['Negombo', 'Kandy'],
    ['Galle', 'Colombo'],
    ['Kandy', 'Colombo'],
];

$pageTitle = __('nav.shared_routes') . ' — ' . APP_NAME;
require __DIR__ . '/includes/header.php';
?>
<section class="tl-page-banner" style="--tl-page-banner-accent: #35B7A9; --tl-page-banner-position: center 45%; --tl-page-banner-image: url('<?= e(url('assets/images/page-banners/shared-routes.jpg')) ?>');">
    <div class="tl-page-banner-media" aria-hidden="true"></div>
    <div class="tl-page-banner-shade" aria-hidden="true"></div>
    <div class="container tl-page-banner-inner">
        <div class="tl-page-banner-copy">
            <span class="tl-page-banner-eyebrow"><i class="fa-solid fa-chair"></i>Seat marketplace</span>
            <h1 class="tl-page-banner-title"><?= e(__('nav.shared_routes')) ?></h1>
            <p class="tl-page-banner-subtitle">Compare intercity shuttles, pick your exact seat on the live map, and board with an instant QR ticket.</p>
        </div>
    </div>
</section>

<div class="tl-shared-page">
    <div class="container py-4">
        <form class="tl-shared-search" method="GET">
            <input type="hidden" name="per_page" value="<?= (int)$pager['per_page'] ?>">
            <div class="tl-shared-search-grid">
                <div>
                    <label class="form-label small fw-semibold"><?= e(__('search.origin')) ?></label>
                    <input type="text" name="origin" class="form-control" data-tl-suggest autocomplete="off" value="<?= e($origin) ?>" placeholder="Colombo, Kandy...">
                </div>
                <div>
                    <label class="form-label small fw-semibold"><?= e(__('search.destination')) ?></label>
                    <input type="text" name="destination" class="form-control" data-tl-suggest autocomplete="off" value="<?= e($destination) ?>" placeholder="Kandy, Galle, Matale...">
                </div>
                <div>
                    <label class="form-label small fw-semibold"><?= e(__('search.journey_date')) ?></label>
                    <input type="date" name="date" class="form-control" value="<?= e($date) ?>">
                </div>
                <div class="tl-shared-search-actions">
                    <button type="submit" class="btn btn-tl-primary flex-grow-1">Search Trips</button>
                    <a href="<?= e(url('shared-routes.php')) ?>" class="btn btn-outline-secondary">Reset</a>
                </div>
            </div>
            <div class="tl-shared-quick">
                <span class="tl-shared-quick-label">Popular</span>
                <?php foreach ($quickRoutes as [$from, $to]): ?>
                <a class="tl-shared-chip" href="<?= e(url('shared-routes.php?origin=' . rawurlencode($from) . '&destination=' . rawurlencode($to))) ?>">
                    <?= e($from) ?> <i class="fa-solid fa-arrow-right"></i> <?= e($to) ?>
                </a>
                <?php endforeach; ?>
            </div>
        </form>

        <?php if ($activeTrip): ?>
        <div class="tl-shared-booking" id="seat-booking">
            <div class="tl-shared-booking-head">
                <div>
                    <span class="tl-shared-trip-code"><?= e($activeTrip['trip_code']) ?></span>
                    <h2 class="tl-shared-booking-title"><?= e($activeTrip['route_title']) ?></h2>
                    <p class="tl-shared-booking-meta mb-0">
                        <span><i class="fa-solid fa-route"></i><?= e($activeTrip['origin_city']) ?> → <?= e($activeTrip['destination_city']) ?></span>
                        <span><i class="fa-regular fa-clock"></i><?= e(format_dt($activeTrip['departure_datetime'])) ?></span>
                        <span><i class="fa-solid fa-van-shuttle"></i><?= e($activeTrip['vehicle_title']) ?></span>
                    </p>
                </div>
                <a href="<?= e(url('shared-routes.php' . (($origin || $destination || $date) ? ('?' . http_build_query(array_filter(['origin' => $origin, 'destination' => $destination, 'date' => $date]))) : ''))) ?>" class="btn btn-sm btn-outline-secondary">
                    Close seat map
                </a>
            </div>

            <form method="POST" class="tl-shared-booking-body">
                <?= csrf_field() ?>
                <input type="hidden" name="route_trip_id" value="<?= (int)$activeTrip['id'] ?>">
                <input type="hidden" name="selected_seats" id="selectedSeatsInput" value="">

                <div class="tl-shared-seat-col">
                    <div class="tl-shared-step">
                        <span class="tl-shared-step-num">1</span>
                        <h3 class="tl-shared-step-title">Choose your seats</h3>
                    </div>
                    <div class="tl-shared-legend">
                        <span><i class="is-available"></i>Available</span>
                        <span><i class="is-selected"></i>Selected</span>
                        <span><i class="is-held"></i>Held</span>
                        <span><i class="is-booked"></i>Booked</span>
                    </div>
                    <?php
                    $maxCol = 3;
                    foreach ($activeSeats as $s) {
                        if ((int)$s['col_no'] > $maxCol) {
                            $maxCol = (int)$s['col_no'];
                        }
                    }
                    ?>
                    <div class="tl-shared-cabin">
                        <div class="tl-shared-driver">Driver</div>
                        <div class="seat-grid" style="grid-template-columns: repeat(<?= (int)$maxCol ?>, 54px);">
                            <?php foreach ($activeSeats as $seat):
                                $st = $seat['status'];
                                $disabled = ($st !== 'available') ? 'disabled' : '';
                            ?>
                            <button type="button" class="seat-btn <?= e($st) ?>" data-seat="<?= e($seat['seat_number']) ?>" <?= $disabled ?>>
                                <?= e($seat['seat_number']) ?>
                            </button>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <p class="tl-shared-policy mb-0">
                        <i class="fa-solid fa-suitcase me-1"></i><?= e($activeTrip['luggage_allowance']) ?>
                        <span class="mx-2">·</span>
                        <i class="fa-solid fa-rotate-left me-1"></i><?= e($activeTrip['cancellation_policy']) ?>
                    </p>
                </div>

                <div class="tl-shared-form-col">
                    <div class="tl-shared-step">
                        <span class="tl-shared-step-num">2</span>
                        <h3 class="tl-shared-step-title">Boarding &amp; passenger</h3>
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Boarding Point</label>
                            <select name="boarding_stop_id" class="form-select form-select-sm" required>
                                <?php foreach ($activeStops as $st): if ($st['stop_type'] !== 'dropoff'): ?>
                                <option value="<?= (int)$st['id'] ?>"><?= e($st['stop_name']) ?> (<?= e(substr((string)$st['scheduled_time'], 0, 5)) ?>)</option>
                                <?php endif; endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Drop-off Point</label>
                            <select name="dropoff_stop_id" class="form-select form-select-sm" required>
                                <?php foreach ($activeStops as $st): if ($st['stop_type'] !== 'boarding'): ?>
                                <option value="<?= (int)$st['id'] ?>"><?= e($st['stop_name']) ?> (<?= e(substr((string)$st['scheduled_time'], 0, 5)) ?>)</option>
                                <?php endif; endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Passenger Name</label>
                            <input type="text" name="passenger_name" class="form-control form-control-sm" value="<?= e(current_user()['full_name'] ?? '') ?>" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Mobile Phone</label>
                            <input type="text" name="passenger_phone" class="form-control form-control-sm" value="<?= e(current_user()['phone'] ?? '') ?>" required>
                        </div>
                        <div class="col-12">
                            <label class="form-label small fw-semibold">NIC / Passport (Optional)</label>
                            <input type="text" name="passenger_nic" class="form-control form-control-sm">
                        </div>
                    </div>

                    <div class="tl-shared-fare">
                        <div class="tl-shared-fare-row"><span>Selected seats</span><strong id="seatListLbl">None</strong></div>
                        <div class="tl-shared-fare-row"><span>Supplier fare / seat</span><span><?= e(format_lkr($activeTrip['supplier_seat_fare'])) ?></span></div>
                        <div class="tl-shared-fare-row"><span>Platform fee / seat</span><span><?= e(format_lkr($activeTrip['platform_service_fee'])) ?></span></div>
                        <div class="tl-shared-fare-total"><span>Total payable</span><strong id="seatTotalLbl">LKR 0.00</strong></div>
                    </div>
                    <button type="submit" class="btn btn-tl-teal w-100 fw-bold" id="reserveSeatsBtn" disabled>
                        <i class="fa-solid fa-ticket me-1"></i>Hold Seats &amp; Proceed to Payment
                    </button>
                </div>
            </form>
        </div>
        <?php endif; ?>

        <div class="tl-shared-results-head">
            <div>
                <h2 class="tl-shared-results-title">Available shuttles</h2>
                <p class="tl-shared-results-sub mb-0"><?= (int)$pager['total'] ?> trip<?= (int)$pager['total'] === 1 ? '' : 's' ?> found</p>
            </div>
        </div>

        <?php if (empty($trips)): ?>
        <div class="tl-shared-empty">
            <i class="fa-solid fa-bus"></i>
            <p class="mb-2">No scheduled shared routes match your filter.</p>
            <p class="small text-muted mb-0">Try clearing the date or searching Colombo / Kandy / Galle.</p>
        </div>
        <?php else: ?>
        <div class="tl-shared-trip-list">
            <?php foreach ($trips as $t):
                $isActive = $activeTrip && (int)$activeTrip['id'] === (int)$t['id'];
                $seatsLeft = (int)$t['seats_available'];
                $tripQs = array_filter([
                    'trip' => (int)$t['id'],
                    'origin' => $origin !== '' ? $origin : null,
                    'destination' => $destination !== '' ? $destination : null,
                    'date' => $date !== '' ? $date : null,
                    'page' => (int)$pager['page'] > 1 ? (int)$pager['page'] : null,
                    'per_page' => (int)$pager['per_page'] !== 9 ? (int)$pager['per_page'] : null,
                ], static fn($v) => $v !== null && $v !== '');
            ?>
            <article class="tl-shared-trip<?= $isActive ? ' is-active' : '' ?>">
                <div class="tl-shared-trip-route">
                    <div class="tl-shared-trip-cities">
                        <div class="tl-shared-city">
                            <span class="tl-market-dot"></span>
                            <div>
                                <strong><?= e($t['origin_city']) ?></strong>
                                <small><?= e(format_dt($t['departure_datetime'], 'h:i A')) ?></small>
                            </div>
                        </div>
                        <div class="tl-shared-trip-line" aria-hidden="true"></div>
                        <div class="tl-shared-city">
                            <span class="tl-market-dot is-end"></span>
                            <div>
                                <strong><?= e($t['destination_city']) ?></strong>
                                <small><?= e(format_dt($t['estimated_arrival_datetime'], 'h:i A')) ?></small>
                            </div>
                        </div>
                    </div>
                    <div class="tl-shared-trip-info">
                        <span class="tl-shared-trip-code"><?= e($t['trip_code']) ?></span>
                        <h3 class="tl-shared-trip-title"><?= e($t['route_title']) ?></h3>
                        <div class="tl-shared-trip-meta">
                            <span><i class="fa-regular fa-calendar"></i><?= e(format_dt($t['departure_datetime'], 'd M Y')) ?></span>
                            <span><i class="fa-solid fa-van-shuttle"></i><?= e($t['vehicle_title']) ?></span>
                            <span><i class="fa-solid fa-building"></i><?= e($t['business_name']) ?></span>
                        </div>
                    </div>
                </div>
                <div class="tl-shared-trip-side">
                    <div class="tl-shared-seats <?= $seatsLeft <= 3 ? 'is-low' : '' ?>">
                        <?= $seatsLeft ?> / <?= (int)$t['seat_capacity'] ?> seats
                    </div>
                    <div class="tl-shared-trip-price"><?= e(format_lkr($t['passenger_total_fare'])) ?></div>
                    <div class="tl-shared-trip-fee">incl. fee · per seat</div>
                    <a href="<?= e(url('shared-routes.php?' . http_build_query($tripQs))) ?>#seat-booking"
                       class="btn btn-sm <?= $isActive ? 'btn-tl-teal' : 'btn-tl-primary' ?>">
                        <?= $isActive ? 'Viewing seats' : e(__('btn.select_seats')) ?>
                    </a>
                </div>
            </article>
            <?php endforeach; ?>
        </div>
        <div class="mt-3">
            <?php
            $pagerLabel = 'trips';
            require __DIR__ . '/includes/pagination_controls.php';
            ?>
        </div>
        <?php endif; ?>
    </div>
</div>

<?php if ($activeTrip): ?>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const perSeat = <?= (float)$activeTrip['passenger_total_fare'] ?>;
    const selected = new Set();
    $('.seat-btn.available').on('click', function () {
        const s = $(this).data('seat');
        if (selected.has(s)) {
            selected.delete(s);
            $(this).removeClass('selected');
        } else {
            selected.add(s);
            $(this).addClass('selected');
        }
        const arr = Array.from(selected);
        $('#selectedSeatsInput').val(arr.join(','));
        $('#seatListLbl').text(arr.length ? arr.join(', ') : 'None');
        $('#seatTotalLbl').text('LKR ' + (arr.length * perSeat).toLocaleString('en-US', {minimumFractionDigits: 2}));
        $('#reserveSeatsBtn').prop('disabled', arr.length === 0);
    });
});
</script>
<?php endif; ?>
<?php require __DIR__ . '/includes/footer.php'; ?>
