<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/app/bootstrap.php';

$u = require_role(['agency', 'super_admin']);
$pdo = db();
$ids = user_profile_ids((int)$u['id']);
$agId = (int)($ids['agency_id'] ?? 1);

$agency = $pdo->query("SELECT * FROM agency_profiles WHERE id = $agId")->fetch();
$totalJobs = (int)$pdo->query("SELECT COUNT(*) FROM agency_jobs WHERE agency_id = $agId")->fetchColumn();
$assignedJobs = (int)$pdo->query("SELECT COUNT(*) FROM agency_jobs WHERE agency_id = $agId AND status IN ('assigned','handover_confirmed')")->fetchColumn();
$completedJobs = (int)$pdo->query("SELECT COUNT(*) FROM agency_jobs WHERE agency_id = $agId AND status = 'completed'")->fetchColumn();
$earnedComm = (float)$pdo->query("SELECT COALESCE(SUM(aj.agency_commission_amount),0) FROM agency_jobs aj INNER JOIN job_claims jc ON jc.agency_job_id = aj.id WHERE aj.agency_id = $agId AND jc.commission_paid = 1")->fetchColumn();

$recent = $pdo->query("SELECT aj.*, vc.name AS category_name FROM agency_jobs aj INNER JOIN vehicle_categories vc ON vc.id = aj.category_id WHERE aj.agency_id = $agId ORDER BY aj.created_at DESC LIMIT 5")->fetchAll();

$isPortalPage = true;
$portalType = 'agency';
$activeMenu = 'overview';
$pageTitle = 'Agency Dashboard — ' . APP_NAME;
$bodyClass = 'page-portal page-agency-dash';
require dirname(__DIR__) . '/includes/header.php';
?>
<div class="tl-portal-wrap">
    <?php require dirname(__DIR__) . '/includes/sidebar.php'; ?>
    <main class="tl-main-content">
        <header class="tl-dash-hero">
            <div>
                <div class="tl-dash-eyebrow"><i class="fa-solid fa-hotel"></i> Agency / hotel portal</div>
                <h1 class="tl-dash-title"><?= e($agency['organization_name'] ?? 'Agency Portal') ?></h1>
                <p class="tl-dash-sub">SLTDA <?= e($agency['sltda_reg_no'] ?? 'Verified partner') ?> · KYC <?= status_badge($agency['kyc_status'] ?? 'verified') ?></p>
            </div>
            <div class="tl-dash-actions">
                <a href="<?= e(url('agency/submit-job.php')) ?>" class="btn btn-tl-teal btn-sm"><i class="fa-solid fa-plus me-1"></i>Submit hire job</a>
            </div>
        </header>

        <?php require dirname(__DIR__) . '/includes/portal_shortcuts.php'; ?>

        <div class="tl-kpi-grid">
            <div class="tl-kpi">
                <div>
                    <div class="tl-kpi-label">Submitted hires</div>
                    <div class="tl-kpi-value"><?= $totalJobs ?></div>
                </div>
                <div class="tl-kpi-icon is-blue"><i class="fa-solid fa-briefcase"></i></div>
            </div>
            <div class="tl-kpi">
                <div>
                    <div class="tl-kpi-label">Assigned / active</div>
                    <div class="tl-kpi-value"><?= $assignedJobs ?></div>
                </div>
                <div class="tl-kpi-icon"><i class="fa-solid fa-car-side"></i></div>
            </div>
            <div class="tl-kpi">
                <div>
                    <div class="tl-kpi-label">Completed hires</div>
                    <div class="tl-kpi-value"><?= $completedJobs ?></div>
                </div>
                <div class="tl-kpi-icon is-amber"><i class="fa-solid fa-check-double"></i></div>
            </div>
            <div class="tl-kpi">
                <div>
                    <div class="tl-kpi-label">Verified commissions</div>
                    <div class="tl-kpi-value is-sm"><?= e(format_lkr($earnedComm)) ?></div>
                </div>
                <div class="tl-kpi-icon is-violet"><i class="fa-solid fa-coins"></i></div>
            </div>
        </div>

        <section class="tl-dash-panel">
            <div class="tl-dash-panel-head">
                <h2 class="tl-dash-panel-title">Recent hire submissions</h2>
                <a href="<?= e(url('agency/jobs.php')) ?>" class="small fw-semibold text-decoration-none">All jobs</a>
            </div>
            <div class="table-responsive">
                <table class="table tl-dash-table mb-0">
                    <thead>
                        <tr><th>Ref</th><th>Route</th><th>Category</th><th>Agreed fare</th><th>Agency comm.</th><th>Status</th></tr>
                    </thead>
                    <tbody>
                    <?php if (!$recent): ?>
                        <tr><td colspan="6" class="tl-dash-empty">No hire jobs submitted yet.</td></tr>
                    <?php else: foreach ($recent as $j): ?>
                        <tr>
                            <td class="fw-bold"><?= e($j['job_ref']) ?></td>
                            <td><?= e($j['pickup_location']) ?> → <?= e($j['dropoff_location']) ?></td>
                            <td><?= e($j['category_name']) ?></td>
                            <td><?= e(format_lkr($j['agreed_hire_fare'])) ?></td>
                            <td><?= e(format_lkr($j['agency_commission_amount'])) ?> (<?= (float)$j['agency_commission_pct'] ?>%)</td>
                            <td><?= status_badge($j['status']) ?></td>
                        </tr>
                    <?php endforeach; endif; ?>
                    </tbody>
                </table>
            </div>
        </section>
    </main>
</div>
<?php require dirname(__DIR__) . '/includes/footer.php'; ?>
