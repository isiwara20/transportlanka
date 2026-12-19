<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/app/bootstrap.php';

$u = require_role(['supplier', 'super_admin']);
$pdo = db();
$ids = user_profile_ids((int)$u['id']);
$supId = (int)($ids['supplier_id'] ?? 1);

$sup = $pdo->query("SELECT * FROM supplier_profiles WHERE id = $supId")->fetch();
$fleetCount = (int)$pdo->query("SELECT COUNT(*) FROM vehicles WHERE supplier_id = $supId")->fetchColumn();
$activeBookings = (int)$pdo->query("SELECT COUNT(*) FROM bookings WHERE supplier_id = $supId AND status IN ('confirmed','assigned','active_rental')")->fetchColumn();
$openJobs = (int)$pdo->query("SELECT COUNT(*) FROM agency_jobs WHERE status = 'published'")->fetchColumn();
$totalEarned = (float)$pdo->query("SELECT COALESCE(SUM(paid_amount),0) FROM bookings WHERE supplier_id = $supId")->fetchColumn();

$upcoming = $pdo->query("SELECT b.*, v.title AS vehicle_title FROM bookings b INNER JOIN vehicles v ON v.id = b.vehicle_id WHERE b.supplier_id = $supId ORDER BY b.start_datetime DESC LIMIT 6")->fetchAll();

$isPortalPage = true;
$portalType = 'supplier';
$activeMenu = 'overview';
$pageTitle = 'Supplier Dashboard — ' . APP_NAME;
$bodyClass = 'page-portal page-supplier-dash';
require dirname(__DIR__) . '/includes/header.php';
?>
<div class="tl-portal-wrap">
    <?php require dirname(__DIR__) . '/includes/sidebar.php'; ?>
    <main class="tl-main-content">
        <header class="tl-dash-hero">
            <div>
                <div class="tl-dash-eyebrow"><i class="fa-solid fa-warehouse"></i> Supplier portal</div>
                <h1 class="tl-dash-title"><?= e($sup['business_name'] ?? 'Supplier Portal') ?></h1>
                <p class="tl-dash-sub">KYC <?= status_badge($sup['kyc_status'] ?? 'pending') ?> · Rating <strong><?= number_format((float)($sup['rating_avg'] ?? 5), 2) ?> ★</strong></p>
            </div>
            <div class="tl-dash-actions">
                <a href="<?= e(url('supplier/jobs/')) ?>" class="btn btn-tl-amber btn-sm"><i class="fa-solid fa-briefcase me-1"></i>Jobs (<?= $openJobs ?>)</a>
                <a href="<?= e(url('supplier/vehicles/')) ?>" class="btn btn-tl-teal btn-sm"><i class="fa-solid fa-plus me-1"></i>Add vehicle</a>
            </div>
        </header>

        <?php require dirname(__DIR__) . '/includes/portal_shortcuts.php'; ?>

        <div class="tl-kpi-grid">
            <div class="tl-kpi">
                <div>
                    <div class="tl-kpi-label">Registered fleet</div>
                    <div class="tl-kpi-value"><?= $fleetCount ?></div>
                </div>
                <div class="tl-kpi-icon is-blue"><i class="fa-solid fa-car"></i></div>
            </div>
            <div class="tl-kpi">
                <div>
                    <div class="tl-kpi-label">Active rentals</div>
                    <div class="tl-kpi-value"><?= $activeBookings ?></div>
                </div>
                <div class="tl-kpi-icon"><i class="fa-solid fa-road"></i></div>
            </div>
            <div class="tl-kpi">
                <div>
                    <div class="tl-kpi-label">Open agency jobs</div>
                    <div class="tl-kpi-value"><?= $openJobs ?></div>
                </div>
                <div class="tl-kpi-icon is-amber"><i class="fa-solid fa-handshake"></i></div>
            </div>
            <div class="tl-kpi">
                <div>
                    <div class="tl-kpi-label">Gross booking value</div>
                    <div class="tl-kpi-value is-sm"><?= e(format_lkr($totalEarned)) ?></div>
                </div>
                <div class="tl-kpi-icon is-violet"><i class="fa-solid fa-coins"></i></div>
            </div>
        </div>

        <section class="tl-dash-panel">
            <div class="tl-dash-panel-head">
                <h2 class="tl-dash-panel-title">Recent fleet bookings</h2>
                <a href="<?= e(url('supplier/vehicles/')) ?>" class="small fw-semibold text-decoration-none">Fleet calendar</a>
            </div>
            <div class="table-responsive">
                <table class="table tl-dash-table mb-0">
                    <thead>
                        <tr><th>Ref</th><th>Vehicle</th><th>Route</th><th>Schedule</th><th>Total</th><th>Status</th></tr>
                    </thead>
                    <tbody>
                    <?php if (!$upcoming): ?>
                        <tr><td colspan="6" class="tl-dash-empty">No fleet bookings yet.</td></tr>
                    <?php else: foreach ($upcoming as $b): ?>
                        <tr>
                            <td class="fw-bold"><?= e($b['booking_ref']) ?></td>
                            <td><?= e($b['vehicle_title']) ?></td>
                            <td><?= e($b['pickup_location']) ?> → <?= e($b['dropoff_location']) ?></td>
                            <td><?= e(format_dt($b['start_datetime'], 'd M, H:i')) ?></td>
                            <td><?= e(format_lkr($b['total_amount'])) ?></td>
                            <td><?= status_badge($b['status']) ?></td>
                        </tr>
                    <?php endforeach; endif; ?>
                    </tbody>
                </table>
            </div>
        </section>
    </main>
</div>
<?php require dirname(__DIR__) . '/includes/footer.php'; ?>
