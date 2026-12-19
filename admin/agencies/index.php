<?php
declare(strict_types=1);
require_once dirname(__DIR__, 2) . '/app/bootstrap.php';

$u = require_permission('admin.dashboard');
$pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    if ($_POST['action'] === 'verify_agency') {
        $pdo->prepare('UPDATE agency_profiles SET kyc_status = ? WHERE id = ?')->execute([$_POST['status'], (int)$_POST['id']]);
        flash_set('success', 'Agency KYC status updated.');
    } elseif ($_POST['action'] === 'verify_corp') {
        $pdo->prepare('UPDATE corporate_profiles SET kyc_status = ? WHERE id = ?')->execute([$_POST['status'], (int)$_POST['id']]);
        flash_set('success', 'Corporate KYC status updated.');
    }
    redirect('admin/agencies/');
}

$agencies = $pdo->query("SELECT ap.*, u.email, u.phone FROM agency_profiles ap INNER JOIN users u ON u.id = ap.user_id ORDER BY ap.id DESC")->fetchAll();
$paged = paginate_collection($agencies, 9);
$agencies = $paged['rows'];
$pager = $paged['pager'];

$corps = $pdo->query("SELECT cp.*, u.email, u.phone FROM corporate_profiles cp INNER JOIN users u ON u.id = cp.user_id ORDER BY cp.id DESC")->fetchAll();

$isPortalPage = true;
$portalType = 'admin';
$activeMenu = 'agencies';
$pageTitle = 'Agencies & Corporate Accounts — ' . APP_NAME;
require dirname(__DIR__, 2) . '/includes/header.php';
?>
<div class="tl-portal-wrap">
    <?php require dirname(__DIR__, 2) . '/includes/sidebar.php'; ?>
    <main class="tl-main-content">
        <h3 class="fw-bold mb-4">Agencies, Hotels &amp; Corporate Organizations</h3>
        <div class="tl-card p-4 mb-4">
            <h5 class="fw-bold mb-3">Travel Agencies &amp; Hotels</h5>
            <table class="table table-sm small align-middle mb-0">
                <thead><tr><th>Organization</th><th>SLTDA #</th><th>Default Comm.</th><th>KYC</th><th>Action</th></tr></thead>
                <tbody>
                <?php foreach ($agencies as $a): ?>
                    <tr>
                        <td><strong><?= e($a['organization_name']) ?></strong><div class="text-muted"><?= e($a['email']) ?></div></td>
                        <td><?= e($a['sltda_reg_no'] ?? '-') ?></td>
                        <td><?= (float)$a['default_agency_commission_pct'] ?>%</td>
                        <td><?= status_badge($a['kyc_status']) ?></td>
                        <td><form method="POST" class="d-inline"><?= csrf_field() ?><input type="hidden" name="action" value="verify_agency"><input type="hidden" name="id" value="<?= (int)$a['id'] ?>"><button name="status" value="verified" class="btn btn-sm btn-success">Verify</button> <button name="status" value="rejected" class="btn btn-sm btn-outline-danger">Reject</button></form></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <div class="tl-card p-4">
            <h5 class="fw-bold mb-3">Corporate Organizations</h5>
            <table class="table table-sm small align-middle mb-0">
                <thead><tr><th>Company</th><th>Credit Limit</th><th>Negotiated Disc.</th><th>KYC</th><th>Action</th></tr></thead>
                <tbody>
                <?php foreach ($corps as $c): ?>
                    <tr>
                        <td><strong><?= e($c['company_name']) ?></strong><div class="text-muted"><?= e($c['email']) ?></div></td>
                        <td><?= e(format_lkr($c['monthly_credit_limit'])) ?></td>
                        <td><?= (float)$c['negotiated_discount_pct'] ?>%</td>
                        <td><?= status_badge($c['kyc_status']) ?></td>
                        <td><form method="POST" class="d-inline"><?= csrf_field() ?><input type="hidden" name="action" value="verify_corp"><input type="hidden" name="id" value="<?= (int)$c['id'] ?>"><button name="status" value="verified" class="btn btn-sm btn-success">Verify</button></form></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php $pagerLabel = 'agencies'; require dirname(__DIR__, 2) . '/includes/pagination_controls.php'; ?>
    </main>
</div>
<?php require dirname(__DIR__, 2) . '/includes/footer.php'; ?>
