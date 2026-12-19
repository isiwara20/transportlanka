<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/app/bootstrap.php';

$u = require_role(['agency', 'super_admin']);
$pdo = db();
$ids = user_profile_ids((int)$u['id']);
$agId = (int)($ids['agency_id'] ?? 1);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $jobId = (int)$_POST['job_id'];
    $act = $_POST['action'] ?? '';
    if ($act === 'confirm_handover') {
        $pdo->prepare('UPDATE agency_jobs SET status = "handover_confirmed" WHERE id = ? AND agency_id = ? AND status = "assigned"')->execute([$jobId, $agId]);
        flash_set('success', 'Handover confirmed.');
    } elseif ($act === 'confirm_completion') {
        $pdo->prepare('UPDATE agency_jobs SET status = "completed", completed_at = NOW() WHERE id = ? AND agency_id = ? AND status IN ("assigned","handover_confirmed")')->execute([$jobId, $agId]);
        flash_set('success', 'Journey completion confirmed!');
    }
    redirect('agency/jobs.php');
}

$jobs = $pdo->query(
    "SELECT aj.*, vc.name AS category_name, jc.commission_paid, sp.business_name AS supplier_name, v.title AS vehicle_title, v.registration_no
     FROM agency_jobs aj
     INNER JOIN vehicle_categories vc ON vc.id = aj.category_id
     LEFT JOIN job_claims jc ON jc.agency_job_id = aj.id
     LEFT JOIN supplier_profiles sp ON sp.id = jc.supplier_id
     LEFT JOIN vehicles v ON v.id = jc.vehicle_id
     WHERE aj.agency_id = $agId ORDER BY aj.created_at DESC"
)->fetchAll();
$paged = paginate_collection($jobs, 9);
$jobs = $paged['rows'];
$pager = $paged['pager'];


$isPortalPage = true;
$portalType = 'agency';
$activeMenu = 'jobs';
$pageTitle = 'My Hire Jobs — ' . APP_NAME;
require dirname(__DIR__) . '/includes/header.php';
?>
<div class="tl-portal-wrap">
    <?php require dirname(__DIR__) . '/includes/sidebar.php'; ?>
    <main class="tl-main-content">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h3 class="fw-bold mb-0">Submitted Hire Jobs &amp; Supplier Assignments</h3>
            <a href="<?= e(url('agency/submit-job.php')) ?>" class="btn btn-tl-teal btn-sm">New Hire Job</a>
        </div>
        <?php foreach ($jobs as $j): ?>
        <div class="tl-card p-4 mb-3">
            <div class="d-flex flex-wrap justify-content-between align-items-start gap-2">
                <div>
                    <span class="badge bg-dark"><?= e($j['job_ref']) ?></span> <?= status_badge($j['status']) ?>
                    <h5 class="fw-bold mt-2 mb-1"><?= e($j['pickup_location']) ?> &rarr; <?= e($j['dropoff_location']) ?></h5>
                    <div class="small text-muted"><?= e($j['category_name']) ?> &bull; <?= e(format_dt($j['start_datetime'])) ?> &bull; Guest: <?= e($j['customer_name_private']) ?></div>
                </div>
                <div class="text-end small">
                    <div class="fw-bold fs-5 text-info"><?= e(format_lkr($j['agreed_hire_fare'])) ?></div>
                    <div>Agency Comm: <strong><?= e(format_lkr($j['agency_commission_amount'])) ?></strong></div>
                </div>
            </div>
            <?php if ($j['supplier_name']): ?>
            <div class="mt-2 p-2 bg-light rounded border small">
                Assigned Supplier: <strong><?= e($j['supplier_name']) ?></strong> &bull; Vehicle: <?= e($j['vehicle_title']) ?> (<?= e($j['registration_no']) ?>)
            </div>
            <?php endif; ?>
            <div class="mt-3 d-flex gap-2">
                <?php if ($j['status'] === 'assigned'): ?>
                <form method="POST"><?= csrf_field() ?><input type="hidden" name="job_id" value="<?= (int)$j['id'] ?>"><input type="hidden" name="action" value="confirm_handover"><button class="btn btn-sm btn-info text-white">Confirm Handover</button></form>
                <?php endif; ?>
                <?php if (in_array($j['status'], ['assigned', 'handover_confirmed'], true)): ?>
                <form method="POST"><?= csrf_field() ?><input type="hidden" name="job_id" value="<?= (int)$j['id'] ?>"><input type="hidden" name="action" value="confirm_completion"><button class="btn btn-sm btn-success">Confirm Completion</button></form>
                <?php endif; ?>
            </div>
        </div>
        <?php endforeach; ?>
        <?php $pagerLabel = 'jobs'; require dirname(__DIR__) . '/includes/pagination_controls.php'; ?>
    </main>
</div>
<?php require dirname(__DIR__) . '/includes/footer.php'; ?>
