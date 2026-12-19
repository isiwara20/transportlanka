<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/app/bootstrap.php';

$u = require_role(['agency', 'super_admin']);
$pdo = db();
$ids = user_profile_ids((int)$u['id']);
$agId = (int)($ids['agency_id'] ?? 1);

$commJobs = $pdo->query("SELECT aj.job_ref, aj.agreed_hire_fare, aj.agency_commission_pct, aj.agency_commission_amount, aj.status, jc.commission_paid, jc.payment_verified_at FROM agency_jobs aj LEFT JOIN job_claims jc ON jc.agency_job_id = aj.id WHERE aj.agency_id = $agId ORDER BY aj.created_at DESC")->fetchAll();
$paged = paginate_collection($commJobs, 9);
$commJobs = $paged['rows'];
$pager = $paged['pager'];

$payouts = $pdo->prepare('SELECT * FROM payouts WHERE recipient_user_id = ? AND recipient_type = "agency" ORDER BY created_at DESC');
$payouts->execute([$u['id']]);
$payoutList = $payouts->fetchAll();

$isPortalPage = true;
$portalType = 'agency';
$activeMenu = 'commissions';
$pageTitle = 'Agency Commissions — ' . APP_NAME;
require dirname(__DIR__) . '/includes/header.php';
?>
<div class="tl-portal-wrap">
    <?php require dirname(__DIR__) . '/includes/sidebar.php'; ?>
    <main class="tl-main-content">
        <h3 class="fw-bold mb-4">Agency Commissions &amp; Payout Statements</h3>
        <div class="tl-card p-4 mb-4">
            <h5 class="fw-bold mb-3">Commission Ledger by Hire</h5>
            <table class="table table-sm small mb-0">
                <thead><tr><th>Job Ref</th><th>Agreed Fare</th><th>Rate</th><th>Agency Commission</th><th>Supplier Paid</th><th>Job Status</th></tr></thead>
                <tbody>
                <?php foreach ($commJobs as $c): ?>
                    <tr>
                        <td class="fw-bold"><?= e($c['job_ref']) ?></td>
                        <td><?= e(format_lkr($c['agreed_hire_fare'])) ?></td>
                        <td><?= (float)$c['agency_commission_pct'] ?>%</td>
                        <td class="fw-bold text-success"><?= e(format_lkr($c['agency_commission_amount'])) ?></td>
                        <td><?= $c['commission_paid'] ? '<span class="badge bg-success">Verified</span>' : '<span class="badge bg-secondary">Pending</span>' ?></td>
                        <td><?= status_badge($c['status']) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <div class="tl-card p-4">
            <h5 class="fw-bold mb-3">Agency Payout History</h5>
            <?php if (empty($payoutList)): ?><p class="small text-muted mb-0">Commission payouts are released after hire completion and Finance maker/checker approval.</p><?php endif; ?>
            <?php foreach ($payoutList as $p): ?>
            <div class="d-flex justify-content-between small border-bottom py-2">
                <span><?= e($p['payout_ref']) ?> &bull; <?= e($p['source_summary']) ?></span>
                <span><strong><?= e(format_lkr($p['net_amount'])) ?></strong> <?= status_badge($p['status']) ?></span>
            </div>
            <?php endforeach; ?>
        </div>
        <?php $pagerLabel = 'commissions'; require dirname(__DIR__) . '/includes/pagination_controls.php'; ?>
    </main>
</div>
<?php require dirname(__DIR__) . '/includes/footer.php'; ?>
