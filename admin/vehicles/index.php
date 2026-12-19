<?php
declare(strict_types=1);
require_once dirname(__DIR__, 2) . '/app/bootstrap.php';

$u = require_permission('fleet.manage');
$pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $act = $_POST['action'] ?? '';
    if ($act === 'add_category') {
        $name = trim((string)$_POST['name']);
        $slug = strtolower(preg_replace('/[^a-z0-9]+/i', '-', $name));
        $pdo->prepare('INSERT INTO vehicle_categories (slug, name, description, base_daily_rate, is_active) VALUES (?, ?, ?, ?, 1)')
            ->execute([$slug, $name, trim((string)$_POST['description']), (float)$_POST['base_daily_rate']]);
        flash_set('success', 'Vehicle category added.');
    } elseif ($act === 'toggle_category') {
        $pdo->prepare('UPDATE vehicle_categories SET is_active = 1 - is_active WHERE id = ?')->execute([(int)$_POST['category_id']]);
        flash_set('info', 'Category active status toggled.');
    } elseif ($act === 'approve_vehicle') {
        $vid = (int)$_POST['vehicle_id'];
        $pdo->prepare('UPDATE vehicles SET admin_approved = ?, inspection_status = ? WHERE id = ?')
            ->execute([(int)$_POST['approved'], $_POST['inspection_status'], $vid]);
        audit_log('fleet.vehicle_reviewed', 'vehicle', $vid, ['approved' => $_POST['approved']]);
        flash_set('success', 'Vehicle approval & inspection updated.');
    }
    redirect('admin/vehicles/');
}

$categories = $pdo->query("SELECT * FROM vehicle_categories ORDER BY sort_order ASC, id ASC")->fetchAll();
$vehicles = $pdo->query("SELECT v.*, vc.name AS category_name, sp.business_name FROM vehicles v INNER JOIN vehicle_categories vc ON vc.id = v.category_id INNER JOIN supplier_profiles sp ON sp.id = v.supplier_id ORDER BY v.id DESC")->fetchAll();
$paged = paginate_collection($vehicles, 9);
$vehicles = $paged['rows'];
$pager = $paged['pager'];


$isPortalPage = true;
$portalType = 'admin';
$activeMenu = 'vehicles';
$pageTitle = 'Fleet & Vehicle Categories — ' . APP_NAME;
require dirname(__DIR__, 2) . '/includes/header.php';
?>
<div class="tl-portal-wrap">
    <?php require dirname(__DIR__, 2) . '/includes/sidebar.php'; ?>
    <main class="tl-main-content">
        <h3 class="fw-bold mb-4">Fleet Management, Inspections &amp; Vehicle Categories</h3>

        <div class="tl-card p-4 mb-4">
            <h5 class="fw-bold mb-3">Registered Fleet &amp; Inspections</h5>
            <div class="table-responsive">
                <table class="table table-sm small align-middle mb-0">
                    <thead><tr><th>Vehicle</th><th>Supplier</th><th>Category</th><th>Docs Expiry</th><th>Inspection</th><th>Approved</th><th>Actions</th></tr></thead>
                    <tbody>
                    <?php foreach ($vehicles as $v): ?>
                        <tr>
                            <td><strong><?= e($v['title']) ?></strong><div class="text-muted"><code><?= e($v['registration_no']) ?></code> &bull; <?= e($v['base_location']) ?></div></td>
                            <td><?= e($v['business_name']) ?></td>
                            <td><?= e($v['category_name']) ?></td>
                            <td>Ins: <?= e($v['insurance_expiry'] ?? '-') ?><br>Rev: <?= e($v['revenue_licence_expiry'] ?? '-') ?></td>
                            <td><?= status_badge($v['inspection_status']) ?></td>
                            <td><?= $v['admin_approved'] ? '<span class="badge bg-success">Approved</span>' : '<span class="badge bg-warning text-dark">Pending</span>' ?></td>
                            <td>
                                <form method="POST" class="d-inline-flex gap-1">
                                    <?= csrf_field() ?><input type="hidden" name="action" value="approve_vehicle"><input type="hidden" name="vehicle_id" value="<?= (int)$v['id'] ?>">
                                    <select name="inspection_status" class="form-select form-select-sm" style="width:105px;">
                                        <option value="passed" <?= $v['inspection_status']==='passed'?'selected':'' ?>>Passed</option>
                                        <option value="pending" <?= $v['inspection_status']==='pending'?'selected':'' ?>>Pending</option>
                                        <option value="failed" <?= $v['inspection_status']==='failed'?'selected':'' ?>>Failed</option>
                                    </select>
                                    <button name="approved" value="1" class="btn btn-sm btn-success">Approve</button>
                                    <button name="approved" value="0" class="btn btn-sm btn-outline-danger">Hold</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="row g-4">
            <div class="col-lg-4">
                <div class="tl-card p-4">
                    <h5 class="fw-bold mb-3">Add Vehicle Category</h5>
                    <form method="POST" class="d-grid gap-2">
                        <?= csrf_field() ?><input type="hidden" name="action" value="add_category">
                        <input type="text" name="name" class="form-control form-control-sm" placeholder="Category Name" required>
                        <input type="number" name="base_daily_rate" class="form-control form-control-sm" placeholder="Base Daily Rate (LKR)" required>
                        <textarea name="description" rows="2" class="form-control form-control-sm" placeholder="Description"></textarea>
                        <button class="btn btn-tl-teal btn-sm">Add Category</button>
                    </form>
                </div>
            </div>
            <div class="col-lg-8">
                <div class="tl-card p-4">
                    <h5 class="fw-bold mb-3">Vehicle Categories (<?= count($categories) ?>)</h5>
                    <div class="table-responsive">
                        <table class="table table-sm small mb-0">
                            <thead><tr><th>Name</th><th>Base Rate</th><th>Status</th><th>Action</th></tr></thead>
                            <tbody>
                            <?php foreach ($categories as $c): ?>
                                <tr>
                                    <td class="fw-bold"><?= e($c['name']) ?></td>
                                    <td><?= e(format_lkr($c['base_daily_rate'])) ?></td>
                                    <td><?= $c['is_active'] ? '<span class="badge bg-success">Active</span>' : '<span class="badge bg-secondary">Inactive</span>' ?></td>
                                    <td><form method="POST" class="d-inline"><?= csrf_field() ?><input type="hidden" name="action" value="toggle_category"><input type="hidden" name="category_id" value="<?= (int)$c['id'] ?>"><button class="btn btn-sm btn-outline-secondary">Toggle</button></form></td>
                                </tr>
                            <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
        <?php $pagerLabel = 'vehicles'; require dirname(__DIR__, 2) . '/includes/pagination_controls.php'; ?>
    </main>
</div>
<?php require dirname(__DIR__, 2) . '/includes/footer.php'; ?>
