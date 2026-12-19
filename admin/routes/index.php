<?php
declare(strict_types=1);
require_once dirname(__DIR__, 2) . '/app/bootstrap.php';

$u = require_permission('routes.manage');
$pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $tid = (int)$_POST['trip_id'];
    $status = $_POST['action'] === 'approve' ? 'approved' : 'rejected';
    $pdo->prepare('UPDATE route_trips SET status = ?, approved_by = ? WHERE id = ?')->execute([$status, $u['id'], $tid]);
    flash_set('success', 'Shared route status updated to ' . $status);
    redirect('admin/routes/');
}

$trips = $pdo->query("SELECT rt.*, sp.business_name, v.title AS vehicle_title, (SELECT COUNT(*) FROM seat_inventory si WHERE si.route_trip_id = rt.id AND si.status='booked') AS booked FROM route_trips rt INNER JOIN supplier_profiles sp ON sp.id = rt.supplier_id INNER JOIN vehicles v ON v.id = rt.vehicle_id ORDER BY FIELD(rt.status,'pending_approval','approved','boarding','completed'), rt.departure_datetime DESC")->fetchAll();
$paged = paginate_collection($trips, 9);
$trips = $paged['rows'];
$pager = $paged['pager'];


$isPortalPage = true;
$portalType = 'admin';
$activeMenu = 'routes';
$pageTitle = 'Shared Route Management — ' . APP_NAME;
require dirname(__DIR__, 2) . '/includes/header.php';
?>
<div class="tl-portal-wrap">
    <?php require dirname(__DIR__, 2) . '/includes/sidebar.php'; ?>
    <main class="tl-main-content">
        <h3 class="fw-bold mb-4">Shared-Route Approvals &amp; Seat Inventory</h3>
        <div class="tl-card p-4">
            <div class="table-responsive">
                <table class="table table-sm small align-middle mb-0">
                    <thead><tr><th>Code</th><th>Supplier &amp; Route</th><th>Departure</th><th>Supplier / Fee / Total</th><th>Seats Booked</th><th>Status</th><th>Action</th></tr></thead>
                    <tbody>
                    <?php foreach ($trips as $t): ?>
                        <tr>
                            <td class="fw-bold"><?= e($t['trip_code']) ?></td>
                            <td><?= e($t['route_title']) ?><div class="text-muted"><?= e($t['business_name']) ?> &bull; <?= e($t['vehicle_title']) ?></div></td>
                            <td><?= e(format_dt($t['departure_datetime'])) ?></td>
                            <td><?= e(format_lkr($t['supplier_seat_fare'])) ?> + <?= e(format_lkr($t['platform_service_fee'])) ?> = <strong><?= e(format_lkr($t['passenger_total_fare'])) ?></strong></td>
                            <td><?= (int)$t['booked'] ?> / <?= (int)$t['seat_capacity'] ?></td>
                            <td><?= status_badge($t['status']) ?></td>
                            <td>
                                <?php if ($t['status'] === 'pending_approval'): ?>
                                <form method="POST" class="d-inline"><?= csrf_field() ?><input type="hidden" name="trip_id" value="<?= (int)$t['id'] ?>"><button name="action" value="approve" class="btn btn-sm btn-success">Approve</button> <button name="action" value="reject" class="btn btn-sm btn-outline-danger">Reject</button></form>
                                <?php endif; ?>
                            </td>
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
