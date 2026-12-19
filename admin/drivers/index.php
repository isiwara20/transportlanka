<?php
declare(strict_types=1);
require_once dirname(__DIR__, 2) . '/app/bootstrap.php';

$u = require_permission('admin.dashboard');
$pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $pdo->prepare('UPDATE driver_profiles SET kyc_status = ? WHERE id = ?')->execute([$_POST['status'], (int)$_POST['driver_id']]);
    flash_set('success', 'Driver KYC status updated.');
    redirect('admin/drivers/');
}

$drivers = $pdo->query("SELECT dp.*, u.full_name, u.phone, sp.business_name FROM driver_profiles dp INNER JOIN users u ON u.id = dp.user_id LEFT JOIN supplier_profiles sp ON sp.id = dp.supplier_id ORDER BY dp.id DESC")->fetchAll();
$paged = paginate_collection($drivers, 9);
$drivers = $paged['rows'];
$pager = $paged['pager'];


$isPortalPage = true;
$portalType = 'admin';
$activeMenu = 'drivers';
$pageTitle = 'Driver Management — ' . APP_NAME;
require dirname(__DIR__, 2) . '/includes/header.php';
?>
<div class="tl-portal-wrap">
    <?php require dirname(__DIR__, 2) . '/includes/sidebar.php'; ?>
    <main class="tl-main-content">
        <h3 class="fw-bold mb-4">Driver Management &amp; Verification</h3>
        <div class="tl-card p-4">
            <table class="table table-sm small align-middle mb-0">
                <thead><tr><th>Driver</th><th>Licence &amp; Expiry</th><th>Languages</th><th>Supplier</th><th>Status</th><th>KYC</th><th>Action</th></tr></thead>
                <tbody>
                <?php foreach ($drivers as $d): ?>
                    <tr>
                        <td><strong><?= e($d['full_name']) ?></strong><div class="text-muted"><?= e($d['phone']) ?></div></td>
                        <td><code><?= e($d['licence_no']) ?></code> (<?= e($d['licence_classes']) ?>)<br>Exp: <?= e($d['licence_expiry']) ?></td>
                        <td><?= e($d['languages_spoken']) ?></td>
                        <td><?= e($d['business_name'] ?? 'Independent') ?></td>
                        <td><?= status_badge($d['availability_status']) ?></td>
                        <td><?= status_badge($d['kyc_status']) ?></td>
                        <td><form method="POST" class="d-inline"><?= csrf_field() ?><input type="hidden" name="driver_id" value="<?= (int)$d['id'] ?>"><button name="status" value="verified" class="btn btn-sm btn-success">Verify</button> <button name="status" value="rejected" class="btn btn-sm btn-outline-danger">Reject</button></form></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php $pagerLabel = 'drivers'; require dirname(__DIR__, 2) . '/includes/pagination_controls.php'; ?>
    </main>
</div>
<?php require dirname(__DIR__, 2) . '/includes/footer.php'; ?>
