<?php
declare(strict_types=1);
require_once dirname(__DIR__, 2) . '/app/bootstrap.php';

$u = require_permission('marketplace.manage');
$pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $jobId = (int)$_POST['job_id'];
    if ($_POST['action'] === 'approve') {
        $platPct = (float)$_POST['platform_commission_pct'];
        $job = $pdo->query("SELECT agreed_hire_fare, agency_commission_amount FROM agency_jobs WHERE id = $jobId")->fetch();
        $platAmt = round((float)$job['agreed_hire_fare'] * ($platPct / 100), 2);
        $totalComm = round((float)$job['agency_commission_amount'] + $platAmt, 2);
        $pdo->prepare('UPDATE agency_jobs SET platform_commission_pct = ?, platform_commission_amount = ?, total_supplier_commission = ?, status = "published", approved_by = ?, approved_at = NOW() WHERE id = ?')
            ->execute([$platPct, $platAmt, $totalComm, $u['id'], $jobId]);
        flash_set('success', 'Agency job approved & published to eligible suppliers!');
    } elseif ($_POST['action'] === 'reject') {
        $pdo->prepare('UPDATE agency_jobs SET status = "rejected" WHERE id = ?')->execute([$jobId]);
        flash_set('warning', 'Agency job rejected.');
    }
    redirect('admin/marketplace/');
}

$jobs = $pdo->query("SELECT aj.*, ap.organization_name, vc.name AS category_name, sp.business_name AS claimed_by, jc.commission_paid FROM agency_jobs aj INNER JOIN agency_profiles ap ON ap.id = aj.agency_id INNER JOIN vehicle_categories vc ON vc.id = aj.category_id LEFT JOIN job_claims jc ON jc.agency_job_id = aj.id LEFT JOIN supplier_profiles sp ON sp.id = jc.supplier_id ORDER BY FIELD(aj.status,'pending_approval','published','claimed_pending_payment','assigned','completed'), aj.created_at DESC")->fetchAll();
$paged = paginate_collection($jobs, 9);
$jobs = $paged['rows'];
$pager = $paged['pager'];


$isPortalPage = true;
$portalType = 'admin';
$activeMenu = 'marketplace';
$pageTitle = 'Agency Marketplace Admin — ' . APP_NAME;
require dirname(__DIR__, 2) . '/includes/header.php';
?>
<div class="tl-portal-wrap">
    <?php require dirname(__DIR__, 2) . '/includes/sidebar.php'; ?>
    <main class="tl-main-content">
        <h3 class="fw-bold mb-4">Agency Job Marketplace Approval &amp; Commission Control</h3>
        <?php foreach ($jobs as $j): ?>
        <div class="tl-card p-4 mb-3">
            <div class="d-flex flex-wrap justify-content-between align-items-start gap-2">
                <div>
                    <span class="badge bg-dark"><?= e($j['job_ref']) ?></span> <?= status_badge($j['status']) ?>
                    <h6 class="fw-bold mt-2 mb-0"><?= e($j['organization_name']) ?>: <?= e($j['pickup_location']) ?> &rarr; <?= e($j['dropoff_location']) ?></h6>
                    <div class="small text-muted"><?= e($j['category_name']) ?> &bull; Agreed Fare: <strong><?= e(format_lkr($j['agreed_hire_fare'])) ?></strong> &bull; Agency Comm: <?= e(format_lkr($j['agency_commission_amount'])) ?> (<?= (float)$j['agency_commission_pct'] ?>%)</div>
                    <?php if ($j['claimed_by']): ?><div class="small text-info mt-1">Claimed by: <strong><?= e($j['claimed_by']) ?></strong> (Paid: <?= $j['commission_paid'] ? 'Yes' : 'Pending' ?>)</div><?php endif; ?>
                </div>
                <?php if ($j['status'] === 'pending_approval'): ?>
                <form method="POST" class="d-flex gap-2 align-items-end">
                    <?= csrf_field() ?><input type="hidden" name="job_id" value="<?= (int)$j['id'] ?>">
                    <div><label class="form-label small mb-0">Platform %</label><input type="number" step="0.5" name="platform_commission_pct" value="<?= e((string)$j['platform_commission_pct']) ?>" class="form-control form-control-sm" style="width:80px;"></div>
                    <button name="action" value="approve" class="btn btn-sm btn-success">Approve &amp; Publish</button>
                    <button name="action" value="reject" class="btn btn-sm btn-outline-danger">Reject</button>
                </form>
                <?php endif; ?>
            </div>
        </div>
        <?php endforeach; ?>
        <?php $pagerLabel = 'jobs'; require dirname(__DIR__, 2) . '/includes/pagination_controls.php'; ?>
    </main>
</div>
<?php require dirname(__DIR__, 2) . '/includes/footer.php'; ?>
