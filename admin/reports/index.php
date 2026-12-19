<?php
declare(strict_types=1);
require_once dirname(__DIR__, 2) . '/app/bootstrap.php';

$u = require_permission('audit.view');
$pdo = db();

if (isset($_GET['export']) && $_GET['export'] === 'bookings_csv') {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="transportlanka-bookings-' . date('Ymd') . '.csv"');
    $out = fopen('php://output', 'w');
    fputcsv($out, ['Booking Ref', 'Model', 'Mode', 'Pickup', 'Dropoff', 'Total LKR', 'Paid LKR', 'Status', 'Created']);
    $rows = $pdo->query('SELECT booking_ref, booking_model, service_mode, pickup_location, dropoff_location, total_amount, paid_amount, status, created_at FROM bookings ORDER BY id DESC');
    foreach ($rows as $r) {
        fputcsv($out, $r);
    }
    fclose($out);
    exit;
}

$revenueByModel = $pdo->query("SELECT payable_type, COUNT(*) AS tx_count, SUM(amount) AS total_collected FROM payment_intents WHERE status='paid' GROUP BY payable_type")->fetchAll();
$topVehicles = $pdo->query("SELECT v.title, COUNT(b.id) AS bookings_count, COALESCE(SUM(b.paid_amount),0) AS rev FROM vehicles v LEFT JOIN bookings b ON b.vehicle_id = v.id GROUP BY v.id ORDER BY rev DESC LIMIT 8")->fetchAll();

$isPortalPage = true;
$portalType = 'admin';
$activeMenu = 'reports';
$pageTitle = 'Reports & Analytics — ' . APP_NAME;
require dirname(__DIR__, 2) . '/includes/header.php';
?>
<div class="tl-portal-wrap">
    <?php require dirname(__DIR__, 2) . '/includes/sidebar.php'; ?>
    <main class="tl-main-content">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h3 class="fw-bold mb-0">Reports &amp; Financial Analytics</h3>
            <a href="?export=bookings_csv" class="btn btn-sm btn-tl-teal"><i class="fa-solid fa-file-csv me-1"></i>Export Bookings CSV</a>
        </div>

        <div class="row g-4">
            <div class="col-lg-6">
                <div class="tl-card p-4 h-100">
                    <h5 class="fw-bold mb-3">Verified Collections by Business Model</h5>
                    <table class="table table-sm small mb-0">
                        <thead><tr><th>Business Model</th><th>Transactions</th><th>Total Collected</th></tr></thead>
                        <tbody>
                        <?php foreach ($revenueByModel as $rm): ?>
                            <tr><td><?= e(ucwords(str_replace('_', ' ', $rm['payable_type']))) ?></td><td><?= (int)$rm['tx_count'] ?></td><td class="fw-bold"><?= e(format_lkr($rm['total_collected'])) ?></td></tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="col-lg-6">
                <div class="tl-card p-4 h-100">
                    <h5 class="fw-bold mb-3">Vehicle Utilization &amp; Revenue</h5>
                    <table class="table table-sm small mb-0">
                        <thead><tr><th>Vehicle</th><th>Bookings</th><th>Revenue</th></tr></thead>
                        <tbody>
                        <?php foreach ($topVehicles as $tv): ?>
                            <tr><td><?= e($tv['title']) ?></td><td><?= (int)$tv['bookings_count'] ?></td><td class="fw-bold"><?= e(format_lkr($tv['rev'])) ?></td></tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </main>
</div>
<?php require dirname(__DIR__, 2) . '/includes/footer.php'; ?>
