<?php
declare(strict_types=1);
require_once dirname(__DIR__, 2) . '/app/bootstrap.php';

$u = require_role(['supplier', 'super_admin']);
$pdo = db();
$ids = user_profile_ids((int)$u['id']);
$supId = (int)($ids['supplier_id'] ?? 1);

$payouts = $pdo->prepare('SELECT * FROM payouts WHERE recipient_user_id = ? AND recipient_type = "supplier" ORDER BY created_at DESC');
$payouts->execute([$u['id']]);
$payoutList = $payouts->fetchAll();
$paged = paginate_collection($payoutList, 9);
$payoutList = $paged['rows'];
$pager = $paged['pager'];


$commissions = $pdo->prepare('SELECT jc.*, aj.job_ref FROM job_claims jc INNER JOIN agency_jobs aj ON aj.id = jc.agency_job_id WHERE jc.supplier_id = ? ORDER BY jc.claimed_at DESC');
$commissions->execute([$supId]);
$commList = $commissions->fetchAll();

$isPortalPage = true;
$portalType = 'supplier';
$activeMenu = 'earnings';
$pageTitle = 'Supplier Earnings & Payouts — ' . APP_NAME;
require dirname(__DIR__, 2) . '/includes/header.php';
?>
<div class="tl-portal-wrap">
    <?php require dirname(__DIR__, 2) . '/includes/sidebar.php'; ?>
    <main class="tl-main-content">
        <h3 class="fw-bold mb-4">Earnings, Commission Payments &amp; Payouts</h3>
        <div class="row g-4">
            <div class="col-lg-6">
                <div class="tl-card p-4 h-100">
                    <h5 class="fw-bold mb-3">Payout History</h5>
                    <table class="table table-sm small mb-0">
                        <thead><tr><th>Ref</th><th>Gross</th><th>Net</th><th>Status</th></tr></thead>
                        <tbody>
                        <?php if (empty($payoutList)): ?><tr><td colspan="4" class="text-muted">No payouts processed yet.</td></tr><?php endif; ?>
                        <?php foreach ($payoutList as $p): ?>
                            <tr><td><?= e($p['payout_ref']) ?></td><td><?= e(format_lkr($p['gross_amount'])) ?></td><td><?= e(format_lkr($p['net_amount'])) ?></td><td><?= status_badge($p['status']) ?></td></tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="col-lg-6">
                <div class="tl-card p-4 h-100">
                    <h5 class="fw-bold mb-3">Marketplace Commission Payments</h5>
                    <table class="table table-sm small mb-0">
                        <thead><tr><th>Job Ref</th><th>Commission</th><th>Paid</th><th>Status</th></tr></thead>
                        <tbody>
                        <?php foreach ($commList as $c): ?>
                            <tr><td><?= e($c['job_ref']) ?></td><td><?= e(format_lkr($c['commission_due'])) ?></td><td><?= $c['commission_paid'] ? 'Yes' : 'No' ?></td><td><?= status_badge($c['status']) ?></td></tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        <?php $pagerLabel = 'earnings'; require dirname(__DIR__, 2) . '/includes/pagination_controls.php'; ?>
    </main>
</div>
<?php require dirname(__DIR__, 2) . '/includes/footer.php'; ?>
