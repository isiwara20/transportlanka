<?php
declare(strict_types=1);
require_once dirname(__DIR__, 2) . '/app/bootstrap.php';

$u = require_permission('admin.dashboard');
$pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $cid = (int)$_POST['customer_id'];
    if ($_POST['action'] === 'kyc') {
        $pdo->prepare('UPDATE customer_profiles SET kyc_status = ? WHERE id = ?')->execute([$_POST['kyc_status'], $cid]);
        flash_set('success', 'Customer KYC status updated.');
    } elseif ($_POST['action'] === 'loyalty') {
        $delta = (int)$_POST['points_delta'];
        $uid = (int)$_POST['user_id'];
        $pdo->prepare('UPDATE customer_profiles SET loyalty_points = loyalty_points + ? WHERE id = ?')->execute([$delta, $cid]);
        $pdo->prepare('INSERT INTO loyalty_transactions (user_id, points_delta, reason) VALUES (?, ?, "Admin Manual Adjustment")')->execute([$uid, $delta]);
        flash_set('success', 'Loyalty points adjusted.');
    }
    redirect('admin/customers/');
}

$rows = $pdo->query("SELECT cp.*, u.full_name, u.email, u.phone FROM customer_profiles cp INNER JOIN users u ON u.id = cp.user_id ORDER BY cp.id DESC")->fetchAll();
$paged = paginate_collection($rows, 9);
$rows = $paged['rows'];
$pager = $paged['pager'];


$isPortalPage = true;
$portalType = 'admin';
$activeMenu = 'customers';
$pageTitle = 'Customer Management — ' . APP_NAME;
require dirname(__DIR__, 2) . '/includes/header.php';
?>
<div class="tl-portal-wrap">
    <?php require dirname(__DIR__, 2) . '/includes/sidebar.php'; ?>
    <main class="tl-main-content">
        <h3 class="fw-bold mb-4">Customer &amp; Loyalty Management</h3>
        <div class="tl-card p-4">
            <div class="table-responsive">
                <table class="table table-sm small align-middle mb-0">
                    <thead><tr><th>Customer</th><th>NIC / Licence</th><th>City</th><th>Loyalty</th><th>KYC</th><th>Actions</th></tr></thead>
                    <tbody>
                    <?php foreach ($rows as $r): ?>
                        <tr>
                            <td><strong><?= e($r['full_name']) ?></strong><div class="text-muted"><?= e($r['email']) ?> &bull; <?= e($r['phone']) ?></div></td>
                            <td>NIC: <?= e(mask_string($r['nic_or_passport'], 4)) ?><br>DL: <?= e($r['driving_licence_no'] ?? '-') ?></td>
                            <td><?= e($r['city'] ?? '-') ?></td>
                            <td><strong><?= (int)$r['loyalty_points'] ?> pts</strong></td>
                            <td><?= status_badge($r['kyc_status']) ?></td>
                            <td>
                                <form method="POST" class="d-inline-flex gap-1">
                                    <?= csrf_field() ?><input type="hidden" name="action" value="kyc"><input type="hidden" name="customer_id" value="<?= (int)$r['id'] ?>">
                                    <button name="kyc_status" value="verified" class="btn btn-xs btn-sm btn-success">Verify</button>
                                    <button name="kyc_status" value="rejected" class="btn btn-xs btn-sm btn-outline-danger">Reject</button>
                                </form>
                                <form method="POST" class="d-inline-flex gap-1 ms-1">
                                    <?= csrf_field() ?><input type="hidden" name="action" value="loyalty"><input type="hidden" name="customer_id" value="<?= (int)$r['id'] ?>"><input type="hidden" name="user_id" value="<?= (int)$r['user_id'] ?>">
                                    <input type="number" name="points_delta" value="50" class="form-control form-control-sm" style="width:70px;">
                                    <button class="btn btn-sm btn-outline-primary">+Pts</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
        <?php $pagerLabel = 'customers'; require dirname(__DIR__, 2) . '/includes/pagination_controls.php'; ?>
    </main>
</div>
<?php require dirname(__DIR__, 2) . '/includes/footer.php'; ?>
