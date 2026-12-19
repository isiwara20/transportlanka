<?php
declare(strict_types=1);
require_once dirname(__DIR__, 2) . '/app/bootstrap.php';
require_once APP_PATH . '/helpers/qr.php';

$u = require_role(['customer', 'super_admin']);
$pdo = db();
$uid = (int)$u['id'];

$stmt = $pdo->prepare(
    'SELECT t.*, pb.booking_ref, pb.passenger_name, pb.seat_numbers_csv, pb.total_paid, pb.status AS pb_status,
     rt.route_title, rt.origin_city, rt.destination_city, rt.departure_datetime,
     bs.stop_name AS boarding_stop, ds.stop_name AS dropoff_stop
     FROM tickets t
     INNER JOIN passenger_bookings pb ON pb.id = t.passenger_booking_id
     INNER JOIN route_trips rt ON rt.id = pb.route_trip_id
     INNER JOIN route_stops bs ON bs.id = pb.boarding_stop_id
     INNER JOIN route_stops ds ON ds.id = pb.dropoff_stop_id
     WHERE pb.customer_user_id = ?
     ORDER BY t.created_at DESC'
);
$stmt->execute([$uid]);
$tickets = $stmt->fetchAll();
$paged = paginate_collection($tickets, 9);
$tickets = $paged['rows'];
$pager = $paged['pager'];


$isPortalPage = true;
$portalType = 'customer';
$activeMenu = 'tickets';
$pageTitle = 'Shared Route QR Tickets — ' . APP_NAME;
require dirname(__DIR__, 2) . '/includes/header.php';
?>
<div class="tl-portal-wrap">
    <?php require dirname(__DIR__, 2) . '/includes/sidebar.php'; ?>
    <main class="tl-main-content">
        <div class="d-flex justify-content-between align-items-center mb-4 no-print">
            <h3 class="fw-bold mb-0">Shared-Route QR Boarding Passes</h3>
            <a href="<?= e(url('shared-routes.php')) ?>" class="btn btn-tl-teal btn-sm">Book More Seats</a>
        </div>

        <div class="row g-4">
            <?php if (empty($tickets)): ?>
            <div class="col-12"><div class="tl-card p-5 text-center text-muted">No shared-route tickets yet.</div></div>
            <?php else: foreach ($tickets as $t): ?>
            <div class="col-lg-6">
                <div class="tl-card p-4">
                    <div class="d-flex justify-content-between align-items-start gap-3">
                        <div>
                            <span class="badge bg-primary mb-1"><?= e($t['booking_ref']) ?></span>
                            <?= status_badge($t['boarding_status']) ?>
                            <h5 class="fw-bold mt-2 mb-1"><?= e($t['origin_city']) ?> &rarr; <?= e($t['destination_city']) ?></h5>
                            <div class="small text-muted mb-2"><?= e($t['route_title']) ?></div>
                            <div class="small">
                                <div><strong>Ticket Code:</strong> <code><?= e($t['ticket_code']) ?></code></div>
                                <div><strong>Passenger:</strong> <?= e($t['passenger_name']) ?></div>
                                <div><strong>Seat(s):</strong> <?= e($t['seat_numbers_csv']) ?></div>
                                <div><strong>Boarding:</strong> <?= e($t['boarding_stop']) ?></div>
                                <div><strong>Drop-off:</strong> <?= e($t['dropoff_stop']) ?></div>
                                <div><strong>Departure:</strong> <?= e(format_dt($t['departure_datetime'])) ?></div>
                            </div>
                        </div>
                        <div class="text-center flex-shrink-0">
                            <?= render_qr_svg($t['qr_payload'], 132) ?>
                            <div class="text-muted mt-1" style="font-size:0.7rem;">Show Driver at Boarding</div>
                        </div>
                    </div>
                    <div class="mt-3 pt-2 border-top d-flex justify-content-between align-items-center no-print">
                        <span class="small fw-bold text-info">Paid: <?= e(format_lkr($t['total_paid'])) ?></span>
                        <button onclick="window.print()" class="btn btn-sm btn-outline-primary"><i class="fa-solid fa-download me-1"></i>Print / Download Ticket</button>
                    </div>
                </div>
            </div>
            <?php endforeach; endif; ?>
        </div>
        <?php $pagerLabel = 'tickets'; require dirname(__DIR__, 2) . '/includes/pagination_controls.php'; ?>
    </main>
</div>
<?php require dirname(__DIR__, 2) . '/includes/footer.php'; ?>
