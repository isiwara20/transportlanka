<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/app/bootstrap.php';

$u = require_role(['driver', 'super_admin']);
$pdo = db();
$ids = user_profile_ids((int)$u['id']);
$drvId = (int)($ids['driver_id'] ?? 1);

$drv = $pdo->query("SELECT * FROM driver_profiles WHERE id = $drvId")->fetch();
$assignedBookings = $pdo->query("SELECT b.*, v.title AS vehicle_title, v.registration_no, cu.full_name AS customer_name FROM bookings b INNER JOIN vehicles v ON v.id = b.vehicle_id INNER JOIN users cu ON cu.id = b.customer_user_id WHERE b.driver_id = $drvId ORDER BY b.start_datetime ASC")->fetchAll();
$sharedTrips = $pdo->query("SELECT rt.*, v.title AS vehicle_title FROM route_trips rt INNER JOIN vehicles v ON v.id = rt.vehicle_id WHERE rt.driver_id = $drvId ORDER BY rt.departure_datetime ASC")->fetchAll();

$isPortalPage = true;
$portalType = 'driver';
$activeMenu = 'overview';
$pageTitle = 'Driver Dashboard — ' . APP_NAME;
$bodyClass = 'page-portal page-driver-dash';
require dirname(__DIR__) . '/includes/header.php';
?>
<div class="tl-portal-wrap">
    <?php require dirname(__DIR__) . '/includes/sidebar.php'; ?>
    <main class="tl-main-content">
        <header class="tl-dash-hero">
            <div>
                <div class="tl-dash-eyebrow"><i class="fa-solid fa-id-card"></i> Driver portal</div>
                <h1 class="tl-dash-title">Today &amp; assigned journeys</h1>
                <p class="tl-dash-sub">Licence <code class="text-white"><?= e($drv['licence_no'] ?? '-') ?></code> · KYC <?= status_badge($drv['kyc_status'] ?? 'verified') ?></p>
            </div>
            <div class="tl-dash-actions">
                <a href="<?= e(url('driver/manifest/')) ?>" class="btn btn-tl-teal btn-sm"><i class="fa-solid fa-qrcode me-1"></i>QR manifest</a>
                <a href="<?= e(url('driver/trips/')) ?>" class="btn btn-light btn-sm">Manage trips</a>
            </div>
        </header>

        <?php require dirname(__DIR__) . '/includes/portal_shortcuts.php'; ?>

        <div class="tl-kpi-grid tl-kpi-grid-3">
            <div class="tl-kpi">
                <div>
                    <div class="tl-kpi-label">Assigned rental trips</div>
                    <div class="tl-kpi-value"><?= count($assignedBookings) ?></div>
                </div>
                <div class="tl-kpi-icon is-blue"><i class="fa-solid fa-car-side"></i></div>
            </div>
            <div class="tl-kpi">
                <div>
                    <div class="tl-kpi-label">Shared route trips</div>
                    <div class="tl-kpi-value"><?= count($sharedTrips) ?></div>
                </div>
                <div class="tl-kpi-icon"><i class="fa-solid fa-bus"></i></div>
            </div>
            <div class="tl-kpi">
                <div>
                    <div class="tl-kpi-label">Driver rating</div>
                    <div class="tl-kpi-value"><?= number_format((float)($drv['rating_avg'] ?? 4.95), 2) ?> ★</div>
                </div>
                <div class="tl-kpi-icon is-amber"><i class="fa-solid fa-star"></i></div>
            </div>
        </div>

        <section class="tl-dash-panel">
            <div class="tl-dash-panel-head">
                <h2 class="tl-dash-panel-title">Upcoming assigned journeys</h2>
                <a href="<?= e(url('driver/trips/')) ?>" class="small fw-semibold text-decoration-none">All trips</a>
            </div>
            <div class="table-responsive">
                <table class="table tl-dash-table mb-0">
                    <thead>
                        <tr><th>Ref</th><th>Customer</th><th>Vehicle</th><th>Pickup → Drop-off</th><th>Schedule</th><th>Status</th><th></th></tr>
                    </thead>
                    <tbody>
                    <?php if (!$assignedBookings): ?>
                        <tr><td colspan="7" class="tl-dash-empty">No assigned journeys right now.</td></tr>
                    <?php else: foreach ($assignedBookings as $b): ?>
                        <tr>
                            <td class="fw-bold"><?= e($b['booking_ref']) ?></td>
                            <td><?= e($b['customer_name']) ?></td>
                            <td><?= e($b['vehicle_title']) ?></td>
                            <td><?= e($b['pickup_location']) ?> → <?= e($b['dropoff_location']) ?></td>
                            <td><?= e(format_dt($b['start_datetime'])) ?></td>
                            <td><?= status_badge($b['status']) ?></td>
                            <td><a href="<?= e(url('driver/trips/')) ?>" class="btn btn-sm btn-outline-secondary">Manage</a></td>
                        </tr>
                    <?php endforeach; endif; ?>
                    </tbody>
                </table>
            </div>
        </section>
    </main>
</div>
<?php require dirname(__DIR__) . '/includes/footer.php'; ?>
