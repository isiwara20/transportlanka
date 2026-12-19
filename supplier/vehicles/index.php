<?php
declare(strict_types=1);
require_once dirname(__DIR__, 2) . '/app/bootstrap.php';

$u = require_role(['supplier', 'super_admin']);
$pdo = db();
$ids = user_profile_ids((int)$u['id']);
$supId = (int)($ids['supplier_id'] ?? 1);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $action = $_POST['action'] ?? '';
    try {
        if ($action === 'add_vehicle') {
            $imgPath = 'assets/images/vehicles/sedan.png';
            if (!empty($_FILES['vehicle_photo']['tmp_name'])) {
                $imgPath = secure_upload_public_image($_FILES['vehicle_photo'], 'vehicles');
            }
            $stmt = $pdo->prepare(
                'INSERT INTO vehicles (supplier_id, category_id, title, make, model, manufacture_year, registration_no, fuel_type, transmission, fuel_efficiency_km_l, passenger_capacity, luggage_capacity, has_ac, self_drive_allowed, with_driver_allowed, base_location, district, daily_rate_override, security_deposit, primary_image, admin_approved, availability_status)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 1, ?, ?, ?, ?, ?, ?, ?, 0, "available")'
            );
            $stmt->execute([
                $supId, (int)$_POST['category_id'], trim((string)$_POST['title']), trim((string)$_POST['make']), trim((string)$_POST['model']),
                (int)$_POST['manufacture_year'], strtoupper(trim((string)$_POST['registration_no'])), $_POST['fuel_type'], $_POST['transmission'],
                (float)$_POST['fuel_efficiency_km_l'], (int)$_POST['passenger_capacity'], (int)$_POST['luggage_capacity'],
                !empty($_POST['self_drive_allowed']) ? 1 : 0, !empty($_POST['with_driver_allowed']) ? 1 : 0,
                trim((string)$_POST['base_location']), trim((string)$_POST['base_location']),
                (float)$_POST['daily_rate_override'], (float)$_POST['security_deposit'], $imgPath
            ]);
            flash_set('success', 'Vehicle submitted for Admin inspection & approval!');
        } elseif ($action === 'add_blackout') {
            $pdo->prepare('INSERT INTO availability_blocks (vehicle_id, block_type, start_datetime, end_datetime, notes) VALUES (?, ?, ?, ?, ?)')
                ->execute([(int)$_POST['vehicle_id'], $_POST['block_type'], str_replace('T', ' ', $_POST['start_datetime']) . ':00', str_replace('T', ' ', $_POST['end_datetime']) . ':00', trim((string)$_POST['notes'])]);
            flash_set('success', 'Availability block saved.');
        }
    } catch (Throwable $e) {
        flash_set('danger', $e->getMessage());
    }
    redirect('supplier/vehicles/');
}

$cats = $pdo->query('SELECT id, name FROM vehicle_categories WHERE is_active = 1 ORDER BY sort_order ASC')->fetchAll();
$fleet = $pdo->query("SELECT v.*, vc.name AS category_name FROM vehicles v INNER JOIN vehicle_categories vc ON vc.id = v.category_id WHERE v.supplier_id = $supId ORDER BY v.created_at DESC")->fetchAll();
$paged = paginate_collection($fleet, 9);
$fleet = $paged['rows'];
$pager = $paged['pager'];

$blocks = $pdo->query("SELECT ab.*, v.title AS vehicle_title FROM availability_blocks ab INNER JOIN vehicles v ON v.id = ab.vehicle_id WHERE v.supplier_id = $supId ORDER BY ab.start_datetime DESC LIMIT 10")->fetchAll();

$isPortalPage = true;
$portalType = 'supplier';
$activeMenu = 'vehicles';
$pageTitle = 'Fleet & Availability — ' . APP_NAME;
require dirname(__DIR__, 2) . '/includes/header.php';
?>
<div class="tl-portal-wrap">
    <?php require dirname(__DIR__, 2) . '/includes/sidebar.php'; ?>
    <main class="tl-main-content">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h3 class="fw-bold mb-0">Fleet Management &amp; Availability Calendar</h3>
            <button class="btn btn-tl-teal btn-sm" data-bs-toggle="collapse" data-bs-target="#addVehCollapse"><i class="fa-solid fa-plus me-1"></i>Register Vehicle</button>
        </div>

        <div class="collapse mb-4" id="addVehCollapse">
            <div class="tl-card p-4">
                <h5 class="fw-bold mb-3">Register New Vehicle</h5>
                <form method="POST" enctype="multipart/form-data" class="row g-3">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="add_vehicle">
                    <div class="col-md-4"><label class="form-label small">Category</label><select name="category_id" class="form-select form-select-sm"><?php foreach ($cats as $c): ?><option value="<?= (int)$c['id'] ?>"><?= e($c['name']) ?></option><?php endforeach; ?></select></div>
                    <div class="col-md-4"><label class="form-label small">Listing Title</label><input type="text" name="title" class="form-control form-control-sm" placeholder="Toyota Aqua Hybrid 2020" required></div>
                    <div class="col-md-4"><label class="form-label small">Registration No.</label><input type="text" name="registration_no" class="form-control form-control-sm" placeholder="WP CBI-1234" required></div>
                    <div class="col-md-3"><label class="form-label small">Make</label><input type="text" name="make" class="form-control form-control-sm" required></div>
                    <div class="col-md-3"><label class="form-label small">Model</label><input type="text" name="model" class="form-control form-control-sm" required></div>
                    <div class="col-md-2"><label class="form-label small">Year</label><input type="number" name="manufacture_year" class="form-control form-control-sm" value="2021" required></div>
                    <div class="col-md-2"><label class="form-label small">Fuel</label><select name="fuel_type" class="form-select form-select-sm"><option value="petrol">Petrol</option><option value="hybrid">Hybrid</option><option value="diesel">Diesel</option><option value="electric">Electric</option></select></div>
                    <div class="col-md-2"><label class="form-label small">Gearbox</label><select name="transmission" class="form-select form-select-sm"><option value="automatic">Automatic</option><option value="manual">Manual</option></select></div>
                    <div class="col-md-2"><label class="form-label small">km/L</label><input type="number" step="0.1" name="fuel_efficiency_km_l" class="form-control form-control-sm" value="16.0"></div>
                    <div class="col-md-2"><label class="form-label small">Seats</label><input type="number" name="passenger_capacity" class="form-control form-control-sm" value="4"></div>
                    <div class="col-md-2"><label class="form-label small">Luggage</label><input type="number" name="luggage_capacity" class="form-control form-control-sm" value="2"></div>
                    <div class="col-md-2"><label class="form-label small">Base City</label><input type="text" name="base_location" class="form-control form-control-sm" value="Colombo"></div>
                    <div class="col-md-2"><label class="form-label small">Daily Rate (LKR)</label><input type="number" name="daily_rate_override" class="form-control form-control-sm" value="12500"></div>
                    <div class="col-md-2"><label class="form-label small">Deposit (LKR)</label><input type="number" name="security_deposit" class="form-control form-control-sm" value="25000"></div>
                    <div class="col-md-6"><label class="form-label small">Vehicle Photo</label><input type="file" name="vehicle_photo" class="form-control form-control-sm" accept=".jpg,.jpeg,.png,.webp"></div>
                    <div class="col-md-6 d-flex align-items-end gap-3">
                        <div class="form-check"><input class="form-check-input" type="checkbox" name="self_drive_allowed" value="1" checked id="sdChk"><label class="form-check-label small" for="sdChk">Self-Drive</label></div>
                        <div class="form-check"><input class="form-check-input" type="checkbox" name="with_driver_allowed" value="1" checked id="wdChk"><label class="form-check-label small" for="wdChk">With Driver</label></div>
                        <button class="btn btn-tl-primary btn-sm ms-auto">Submit Vehicle</button>
                    </div>
                </form>
            </div>
        </div>

        <div class="row g-4">
            <div class="col-lg-8">
                <div class="tl-card p-4">
                    <h5 class="fw-bold mb-3">My Fleet</h5>
                    <div class="table-responsive">
                        <table class="table table-hover small align-middle mb-0">
                            <thead><tr><th>Vehicle</th><th>Reg #</th><th>Category</th><th>Daily Rate</th><th>Approved</th><th>Status</th></tr></thead>
                            <tbody>
                            <?php foreach ($fleet as $fv): ?>
                                <tr>
                                    <td class="fw-bold"><?= e($fv['title']) ?></td>
                                    <td><code><?= e($fv['registration_no']) ?></code></td>
                                    <td><?= e($fv['category_name']) ?></td>
                                    <td><?= e(format_lkr($fv['daily_rate_override'])) ?></td>
                                    <td><?= $fv['admin_approved'] ? '<span class="badge bg-success">Approved</span>' : '<span class="badge bg-warning text-dark">Pending</span>' ?></td>
                                    <td><?= status_badge($fv['availability_status']) ?></td>
                                </tr>
                            <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
            <div class="col-lg-4">
                <div class="tl-card p-4">
                    <h6 class="fw-bold mb-3">Add Blackout / Maintenance Dates</h6>
                    <form method="POST" class="d-grid gap-2 mb-3">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="add_blackout">
                        <select name="vehicle_id" class="form-select form-select-sm"><?php foreach ($fleet as $fv): ?><option value="<?= (int)$fv['id'] ?>"><?= e($fv['title']) ?></option><?php endforeach; ?></select>
                        <select name="block_type" class="form-select form-select-sm"><option value="maintenance">Maintenance</option><option value="blackout">Owner Blackout</option></select>
                        <input type="datetime-local" name="start_datetime" class="form-control form-control-sm" required>
                        <input type="datetime-local" name="end_datetime" class="form-control form-control-sm" required>
                        <input type="text" name="notes" class="form-control form-control-sm" placeholder="Reason">
                        <button class="btn btn-sm btn-tl-primary">Block Dates</button>
                    </form>
                    <h6 class="fw-bold small">Recent Blocks</h6>
                    <?php foreach ($blocks as $bl): ?>
                    <div class="small border-bottom py-1"><strong><?= e($bl['vehicle_title']) ?></strong> (<?= e($bl['block_type']) ?>)<br><span class="text-muted"><?= e(format_dt($bl['start_datetime'], 'd M H:i')) ?> - <?= e(format_dt($bl['end_datetime'], 'd M H:i')) ?></span></div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
        <?php $pagerLabel = 'vehicles'; require dirname(__DIR__, 2) . '/includes/pagination_controls.php'; ?>
    </main>
</div>
<?php require dirname(__DIR__, 2) . '/includes/footer.php'; ?>
