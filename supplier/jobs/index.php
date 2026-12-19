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
        if ($action === 'claim_job') {
            $res = MarketplaceService::claimJob((int)$_POST['job_id'], $supId, (int)$_POST['vehicle_id']);
            flash_set('success', 'Job ' . $res['job_ref'] . ' claimed! Pay combined commission (' . format_lkr($res['commission_due']) . ') to unlock customer contacts.');
            redirect('checkout.php?type=agency_commission&id=' . $res['claim_id']);
        } elseif ($action === 'complete_job') {
            $claimId = (int)$_POST['claim_id'];
            $pdo->prepare('UPDATE job_claims jc INNER JOIN agency_jobs aj ON aj.id = jc.agency_job_id SET jc.status = "completed", aj.status = "completed", aj.completed_at = NOW() WHERE jc.id = ? AND jc.supplier_id = ? AND jc.commission_paid = 1')
                ->execute([$claimId, $supId]);
            flash_set('success', 'Agency hire marked completed!');
        }
    } catch (Throwable $e) {
        flash_set('danger', $e->getMessage());
    }
    redirect('supplier/jobs/');
}

// Available approved jobs (NEVER select private customer phone/name in open marketplace!)
$openJobs = $pdo->query(
    'SELECT aj.id, aj.job_ref, aj.service_mode, aj.pickup_location, aj.dropoff_location, aj.start_datetime, aj.end_datetime,
     aj.passenger_count, aj.agreed_hire_fare, aj.agency_commission_pct, aj.platform_commission_pct,
     aj.agency_commission_amount, aj.platform_commission_amount, aj.total_supplier_commission, aj.special_requirements,
     vc.name AS category_name, ap.organization_name
     FROM agency_jobs aj
     INNER JOIN vehicle_categories vc ON vc.id = aj.category_id
     INNER JOIN agency_profiles ap ON ap.id = aj.agency_id
     WHERE aj.status = "published" ORDER BY aj.start_datetime ASC'
)->fetchAll();
$paged = paginate_collection($openJobs, 9);
$openJobs = $paged['rows'];
$pager = $paged['pager'];


// Supplier's own vehicles
$myVehicles = $pdo->query("SELECT id, title, registration_no FROM vehicles WHERE supplier_id = $supId AND admin_approved = 1")->fetchAll();

// Claimed jobs (customer contacts only returned when contacts_unlocked = 1 AND commission_paid = 1)
$myClaims = $pdo->prepare(
    'SELECT jc.*, aj.job_ref, aj.pickup_location, aj.dropoff_location, aj.start_datetime, aj.end_datetime, aj.agreed_hire_fare, aj.status AS job_status,
     CASE WHEN jc.commission_paid = 1 AND jc.contacts_unlocked = 1 THEN aj.customer_name_private ELSE "[LOCKED UNTIL COMMISSION PAID]" END AS customer_name,
     CASE WHEN jc.commission_paid = 1 AND jc.contacts_unlocked = 1 THEN aj.customer_phone_private ELSE "[LOCKED]" END AS customer_phone,
     CASE WHEN jc.commission_paid = 1 AND jc.contacts_unlocked = 1 THEN aj.customer_notes_private ELSE NULL END AS customer_notes,
     v.title AS vehicle_title, ap.organization_name
     FROM job_claims jc
     INNER JOIN agency_jobs aj ON aj.id = jc.agency_job_id
     INNER JOIN vehicles v ON v.id = jc.vehicle_id
     INNER JOIN agency_profiles ap ON ap.id = aj.agency_id
     WHERE jc.supplier_id = ? ORDER BY jc.claimed_at DESC'
);
$myClaims->execute([$supId]);
$claims = $myClaims->fetchAll();

$isPortalPage = true;
$portalType = 'supplier';
$activeMenu = 'jobs';
$pageTitle = 'Agency Job Marketplace — ' . APP_NAME;
require dirname(__DIR__, 2) . '/includes/header.php';
?>
<div class="tl-portal-wrap">
    <?php require dirname(__DIR__, 2) . '/includes/sidebar.php'; ?>
    <main class="tl-main-content">
        <h3 class="fw-bold mb-1">Agency Hire Marketplace</h3>
        <p class="small text-muted mb-4">Claim verified hotel &amp; agency hires atomically. Customer contact info unlocks strictly after commission payment verification.</p>

        <h5 class="fw-bold mb-3">Open Published Jobs</h5>
        <div class="row g-3 mb-5">
            <?php if (empty($openJobs)): ?>
            <div class="col-12"><div class="tl-card p-4 text-center text-muted">No open agency jobs available right now.</div></div>
            <?php else: foreach ($openJobs as $j): ?>
            <div class="col-lg-6">
                <div class="tl-card p-4 h-100">
                    <div class="d-flex justify-content-between align-items-start mb-2">
                        <div>
                            <span class="badge bg-primary"><?= e($j['job_ref']) ?></span>
                            <span class="badge bg-light text-dark border"><?= e($j['category_name']) ?></span>
                        </div>
                        <div class="text-end">
                            <div class="fw-bold fs-5 text-success"><?= e(format_lkr($j['agreed_hire_fare'])) ?></div>
                            <div class="small text-muted">Agreed Customer Fare</div>
                        </div>
                    </div>
                    <h6 class="fw-bold mb-1"><?= e($j['pickup_location']) ?> &rarr; <?= e($j['dropoff_location']) ?></h6>
                    <div class="small text-muted mb-2">Agency: <?= e($j['organization_name']) ?> &bull; <?= (int)$j['passenger_count'] ?> Pax &bull; <?= e(format_dt($j['start_datetime'])) ?></div>
                    <p class="small text-muted mb-3"><?= e($j['special_requirements']) ?></p>

                    <div class="bg-light p-2 rounded border small mb-3">
                        Agency Comm (<?= (float)$j['agency_commission_pct'] ?>%): <strong><?= e(format_lkr($j['agency_commission_amount'])) ?></strong> +
                        Platform Comm (<?= (float)$j['platform_commission_pct'] ?>%): <strong><?= e(format_lkr($j['platform_commission_amount'])) ?></strong> =
                        <strong class="text-danger">Total Due: <?= e(format_lkr($j['total_supplier_commission'])) ?></strong>
                    </div>

                    <form method="POST" class="d-flex gap-2">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="claim_job">
                        <input type="hidden" name="job_id" value="<?= (int)$j['id'] ?>">
                        <select name="vehicle_id" class="form-select form-select-sm" required>
                            <?php foreach ($myVehicles as $mv): ?>
                            <option value="<?= (int)$mv['id'] ?>"><?= e($mv['title']) ?> (<?= e($mv['registration_no']) ?>)</option>
                            <?php endforeach; ?>
                        </select>
                        <button class="btn btn-sm btn-tl-teal flex-shrink-0">Claim &amp; Pay Commission</button>
                    </form>
                </div>
            </div>
            <?php endforeach; endif; ?>
        </div>

        <h5 class="fw-bold mb-3">My Claimed &amp; Assigned Jobs</h5>
        <div class="row g-3">
            <?php foreach ($claims as $c): ?>
            <div class="col-12">
                <div class="tl-card p-4">
                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
                        <div>
                            <span class="badge bg-dark"><?= e($c['job_ref']) ?></span> <?= status_badge($c['job_status']) ?>
                            <h6 class="fw-bold mt-2 mb-0"><?= e($c['pickup_location']) ?> &rarr; <?= e($c['dropoff_location']) ?></h6>
                            <div class="small text-muted">Vehicle: <?= e($c['vehicle_title']) ?> &bull; Agency: <?= e($c['organization_name']) ?></div>
                        </div>
                        <div class="text-end small">
                            <div>Commission Due: <strong><?= e(format_lkr($c['commission_due'])) ?></strong></div>
                            <div><?= $c['commission_paid'] ? '<span class="badge bg-success">Commission Verified</span>' : '<span class="badge bg-warning text-dark">Commission Unpaid</span>' ?></div>
                        </div>
                    </div>
                    <div class="mt-3 p-3 rounded <?= $c['contacts_unlocked'] ? 'bg-success bg-opacity-10 border border-success' : 'bg-light border' ?> small">
                        <strong>Customer Contact:</strong> <?= e($c['customer_name']) ?> &bull; <?= e($c['customer_phone']) ?>
                        <?php if ($c['customer_notes']): ?><div class="text-muted mt-1"><?= e($c['customer_notes']) ?></div><?php endif; ?>
                    </div>
                    <div class="mt-3 d-flex gap-2">
                        <?php if (!$c['commission_paid']): ?>
                        <a href="<?= e(url('checkout.php?type=agency_commission&id=' . (int)$c['id'])) ?>" class="btn btn-sm btn-tl-amber">Pay Commission &amp; Unlock Contacts</a>
                        <?php elseif ($c['job_status'] === 'assigned' || $c['job_status'] === 'handover_confirmed'): ?>
                        <form method="POST">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="complete_job">
                            <input type="hidden" name="claim_id" value="<?= (int)$c['id'] ?>">
                            <button class="btn btn-sm btn-success">Mark Hire Completed</button>
                        </form>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        <?php $pagerLabel = 'jobs'; require dirname(__DIR__, 2) . '/includes/pagination_controls.php'; ?>
    </main>
</div>
<?php require dirname(__DIR__, 2) . '/includes/footer.php'; ?>
