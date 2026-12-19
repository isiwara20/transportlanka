<?php
declare(strict_types=1);
require_once dirname(__DIR__, 2) . '/app/bootstrap.php';

$u = require_role(['corporate', 'super_admin']);
$pdo = db();
$ids = user_profile_ids((int)$u['id']);
$corpId = (int)($ids['corporate_id'] ?? 1);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $action = $_POST['action'] ?? '';
    try {
        if ($action === 'new_corp_booking') {
            $res = BookingService::createInstantBooking((int)$u['id'], [
                'vehicle_id' => (int)$_POST['vehicle_id'],
                'corporate_id' => $corpId,
                'cost_center' => trim((string)$_POST['cost_center']),
                'service_mode' => $_POST['service_mode'] ?? 'with_driver',
                'start_datetime' => str_replace('T', ' ', $_POST['start_datetime']) . ':00',
                'end_datetime' => str_replace('T', ' ', $_POST['end_datetime']) . ':00',
                'pickup_location' => trim((string)$_POST['pickup_location']),
                'dropoff_location' => trim((string)$_POST['dropoff_location']),
                'estimated_km' => (int)$_POST['estimated_km'],
                'passenger_count' => 2,
                'notes' => 'Corporate booking request',
            ]);
            flash_set('success', 'Corporate booking request ' . $res['booking_ref'] . ' submitted for Manager Approval.');
        } elseif ($action === 'approve_bk') {
            $pdo->prepare('UPDATE bookings SET corporate_approval_status = "approved", approved_by = ?, status = "confirmed" WHERE id = ? AND corporate_id = ?')->execute([$u['id'], (int)$_POST['booking_id'], $corpId]);
            flash_set('success', 'Corporate booking approved & confirmed for dispatch.');
        } elseif ($action === 'reject_bk') {
            $pdo->prepare('UPDATE bookings SET corporate_approval_status = "rejected", status = "cancelled" WHERE id = ? AND corporate_id = ?')->execute([(int)$_POST['booking_id'], $corpId]);
            flash_set('info', 'Corporate booking rejected.');
        }
    } catch (Throwable $e) {
        flash_set('danger', $e->getMessage());
    }
    redirect('corporate/bookings/');
}

$vehicles = $pdo->query('SELECT id, title FROM vehicles WHERE admin_approved = 1 AND availability_status = "available"')->fetchAll();
$costCenters = $pdo->query("SELECT DISTINCT cost_center FROM organization_members WHERE corporate_id = $corpId")->fetchAll();
$bookings = $pdo->query("SELECT b.*, v.title AS vehicle_title FROM bookings b INNER JOIN vehicles v ON v.id = b.vehicle_id WHERE b.corporate_id = $corpId ORDER BY b.created_at DESC")->fetchAll();
$paged = paginate_collection($bookings, 9);
$bookings = $paged['rows'];
$pager = $paged['pager'];


$isPortalPage = true;
$portalType = 'corporate';
$activeMenu = 'bookings';
$pageTitle = 'Corporate Bookings & Invoices — ' . APP_NAME;
require dirname(__DIR__, 2) . '/includes/header.php';
?>
<div class="tl-portal-wrap">
    <?php require dirname(__DIR__, 2) . '/includes/sidebar.php'; ?>
    <main class="tl-main-content">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h3 class="fw-bold mb-0">Corporate Bookings, Approvals &amp; Monthly Statements</h3>
            <button onclick="window.print()" class="btn btn-sm btn-outline-secondary no-print"><i class="fa-solid fa-print me-1"></i>Print Monthly Report</button>
        </div>

        <div class="tl-card p-4 mb-4 no-print">
            <h5 class="fw-bold mb-3">Request Corporate Vehicle</h5>
            <form method="POST" class="row g-2">
                <?= csrf_field() ?><input type="hidden" name="action" value="new_corp_booking">
                <div class="col-md-3"><label class="form-label small">Vehicle</label><select name="vehicle_id" class="form-select form-select-sm"><?php foreach ($vehicles as $v): ?><option value="<?= (int)$v['id'] ?>"><?= e($v['title']) ?></option><?php endforeach; ?></select></div>
                <div class="col-md-2"><label class="form-label small">Cost Center</label><select name="cost_center" class="form-select form-select-sm"><?php foreach ($costCenters as $cc): ?><option value="<?= e($cc['cost_center']) ?>"><?= e($cc['cost_center']) ?></option><?php endforeach; ?></select></div>
                <div class="col-md-2"><label class="form-label small">Mode</label><select name="service_mode" class="form-select form-select-sm"><option value="with_driver">With Driver</option><option value="self_drive">Self Drive</option></select></div>
                <div class="col-md-2"><label class="form-label small">Pickup</label><input type="text" name="pickup_location" class="form-control form-control-sm" value="WTC Colombo 01" required></div>
                <div class="col-md-3"><label class="form-label small">Drop-off</label><input type="text" name="dropoff_location" class="form-control form-control-sm" value="Kandy" required></div>
                <div class="col-md-3"><label class="form-label small">Start</label><input type="datetime-local" name="start_datetime" class="form-control form-control-sm" value="<?= date('Y-m-d\T08:00', strtotime('+2 days')) ?>" required></div>
                <div class="col-md-3"><label class="form-label small">End</label><input type="datetime-local" name="end_datetime" class="form-control form-control-sm" value="<?= date('Y-m-d\T18:00', strtotime('+2 days')) ?>" required></div>
                <div class="col-md-2"><label class="form-label small">Est. KM</label><input type="number" name="estimated_km" class="form-control form-control-sm" value="240"></div>
                <div class="col-md-4 d-flex align-items-end"><button class="btn btn-tl-teal btn-sm w-100">Submit Request</button></div>
            </form>
        </div>

        <div class="tl-card p-4">
            <h5 class="fw-bold mb-3">Corporate Booking Queue</h5>
            <table class="table table-sm small align-middle mb-0">
                <thead><tr><th>Ref</th><th>Cost Center</th><th>Vehicle</th><th>Route</th><th>Total</th><th>Manager Approval</th><th>Status</th><th>Action</th></tr></thead>
                <tbody>
                <?php foreach ($bookings as $b): ?>
                    <tr>
                        <td class="fw-bold"><?= e($b['booking_ref']) ?></td>
                        <td><code><?= e($b['cost_center']) ?></code></td>
                        <td><?= e($b['vehicle_title']) ?></td>
                        <td><?= e($b['pickup_location']) ?> &rarr; <?= e($b['dropoff_location']) ?></td>
                        <td><?= e(format_lkr($b['total_amount'])) ?></td>
                        <td><?= status_badge($b['corporate_approval_status']) ?></td>
                        <td><?= status_badge($b['status']) ?></td>
                        <td class="no-print">
                            <?php if ($b['corporate_approval_status'] === 'pending'): ?>
                            <form method="POST" class="d-inline"><?= csrf_field() ?><input type="hidden" name="action" value="approve_bk"><input type="hidden" name="booking_id" value="<?= (int)$b['id'] ?>"><button class="btn btn-xs btn-sm btn-success">Approve</button></form>
                            <form method="POST" class="d-inline"><?= csrf_field() ?><input type="hidden" name="action" value="reject_bk"><input type="hidden" name="booking_id" value="<?= (int)$b['id'] ?>"><button class="btn btn-xs btn-sm btn-danger">Reject</button></form>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php $pagerLabel = 'bookings'; require dirname(__DIR__, 2) . '/includes/pagination_controls.php'; ?>
    </main>
</div>
<?php require dirname(__DIR__, 2) . '/includes/footer.php'; ?>
