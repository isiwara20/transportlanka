<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/app/bootstrap.php';

$u = require_permission('admin.dashboard');
$pdo = db();

$kpi = [
    'customers' => (int)$pdo->query("SELECT COUNT(*) FROM customer_profiles")->fetchColumn(),
    'suppliers' => (int)$pdo->query("SELECT COUNT(*) FROM supplier_profiles")->fetchColumn(),
    'agencies' => (int)$pdo->query("SELECT COUNT(*) FROM agency_profiles")->fetchColumn(),
    'drivers' => (int)$pdo->query("SELECT COUNT(*) FROM driver_profiles")->fetchColumn(),
    'vehicles' => (int)$pdo->query("SELECT COUNT(*) FROM vehicles")->fetchColumn(),
    'avail_vehicles' => (int)$pdo->query("SELECT COUNT(*) FROM vehicles WHERE admin_approved=1 AND availability_status='available'")->fetchColumn(),
    'active_bookings' => (int)$pdo->query("SELECT COUNT(*) FROM bookings WHERE status IN ('confirmed','assigned','handover_ready','active_rental')")->fetchColumn(),
    'pending_bookings' => (int)$pdo->query("SELECT COUNT(*) FROM bookings WHERE status='pending_payment'")->fetchColumn(),
    'today_pickups' => (int)$pdo->query("SELECT COUNT(*) FROM bookings WHERE DATE(start_datetime)=CURDATE()")->fetchColumn(),
    'today_returns' => (int)$pdo->query("SELECT COUNT(*) FROM bookings WHERE DATE(end_datetime)=CURDATE()")->fetchColumn(),
    'unassigned' => (int)$pdo->query("SELECT COUNT(*) FROM bookings WHERE service_mode IN ('with_driver','airport_transfer') AND driver_id IS NULL AND status IN ('confirmed','pending_payment')")->fetchColumn(),
    'pending_quotes' => (int)$pdo->query("SELECT COUNT(*) FROM inquiries WHERE status IN ('submitted','under_review','revision_requested')")->fetchColumn(),
    'pending_kyc' => (int)$pdo->query("SELECT COUNT(*) FROM verification_cases WHERE status IN ('pending','in_review')")->fetchColumn(),
    'pending_jobs' => (int)$pdo->query("SELECT COUNT(*) FROM agency_jobs WHERE status='pending_approval'")->fetchColumn(),
    'pending_routes' => (int)$pdo->query("SELECT COUNT(*) FROM route_trips WHERE status='pending_approval'")->fetchColumn(),
    'pending_payments' => (int)$pdo->query("SELECT COUNT(*) FROM payment_intents WHERE status IN ('created','pending_verification')")->fetchColumn(),
    'pending_sup_payouts' => (int)$pdo->query("SELECT COUNT(*) FROM payouts WHERE recipient_type='supplier' AND status IN ('pending_checker','approved')")->fetchColumn(),
    'pending_ag_comm' => (int)$pdo->query("SELECT COUNT(*) FROM agency_jobs aj INNER JOIN job_claims jc ON jc.agency_job_id=aj.id WHERE jc.commission_paid=1 AND aj.status='completed'")->fetchColumn(),
    'open_complaints' => (int)$pdo->query("SELECT COUNT(*) FROM support_tickets WHERE status IN ('open','in_progress')")->fetchColumn(),
    'collections' => (float)$pdo->query("SELECT COALESCE(SUM(amount),0) FROM payment_intents WHERE status='paid'")->fetchColumn(),
    'platform_rev' => (float)$pdo->query("SELECT COALESCE(SUM(CASE WHEN entry_type='credit' THEN amount ELSE -amount END),0) FROM ledger_entries WHERE account_id=5")->fetchColumn(),
    'sup_liabilities' => (float)$pdo->query("SELECT COALESCE(SUM(CASE WHEN entry_type='credit' THEN amount ELSE -amount END),0) FROM ledger_entries WHERE account_id=3")->fetchColumn(),
];

$isPortalPage = true;
$needsCharts = true;
$portalType = 'admin';
$activeMenu = 'overview';
$pageTitle = 'Admin Control Centre — ' . APP_NAME;
$bodyClass = 'page-portal page-admin-dash';
require dirname(__DIR__) . '/includes/header.php';

$cards = [
    ['Total customers', $kpi['customers'], 'admin/customers/', '#1D4ED8', 'admin.dashboard'],
    ['Total suppliers', $kpi['suppliers'], 'admin/suppliers/', '#0F766E', 'kyc.review'],
    ['Total agencies', $kpi['agencies'], 'admin/agencies/', '#64748B', 'admin.dashboard'],
    ['Total drivers', $kpi['drivers'], 'admin/drivers/', '#102C43', 'admin.dashboard'],
    ['Registered vehicles', $kpi['vehicles'], 'admin/vehicles/', '#1D4ED8', 'fleet.manage'],
    ['Available vehicles', $kpi['avail_vehicles'], 'admin/vehicles/', '#059669', 'fleet.manage'],
    ['Active bookings', $kpi['active_bookings'], 'admin/bookings/', '#0F766E', 'bookings.manage'],
    ['Pending bookings', $kpi['pending_bookings'], 'admin/bookings/', '#D97706', 'bookings.manage'],
    ["Today's pickups", $kpi['today_pickups'], 'admin/bookings/', '#059669', 'bookings.manage'],
    ["Today's returns", $kpi['today_returns'], 'admin/bookings/', '#64748B', 'bookings.manage'],
    ['Unassigned drivers', $kpi['unassigned'], 'admin/bookings/', '#BE123C', 'bookings.manage'],
    ['Pending quotations', $kpi['pending_quotes'], 'admin/quotations/', '#D97706', 'bookings.manage'],
    ['Pending KYC reviews', $kpi['pending_kyc'], 'admin/suppliers/', '#BE123C', 'kyc.review'],
    ['Jobs awaiting approval', $kpi['pending_jobs'], 'admin/marketplace/', '#D97706', 'marketplace.manage'],
    ['Routes awaiting approval', $kpi['pending_routes'], 'admin/routes/', '#D97706', 'routes.manage'],
    ['Pending payments', $kpi['pending_payments'], 'admin/finance/', '#D97706', 'finance.view'],
    ['Pending sup. payouts', $kpi['pending_sup_payouts'], 'admin/finance/', '#1D4ED8', 'finance.view'],
    ['Agency comm. due', $kpi['pending_ag_comm'], 'admin/finance/', '#0F766E', 'finance.view'],
    ['Open complaints', $kpi['open_complaints'], 'admin/support/', '#BE123C', 'support.manage'],
];
?>
<div class="tl-portal-wrap">
    <?php require dirname(__DIR__) . '/includes/sidebar.php'; ?>
    <main class="tl-main-content">
        <header class="tl-dash-hero">
            <div>
                <div class="tl-dash-eyebrow"><i class="fa-solid fa-shield-halved"></i> Admin control centre</div>
                <h1 class="tl-dash-title">Platform operations</h1>
                <p class="tl-dash-sub">Live bookings, compliance queues, and LKR financial telemetry</p>
            </div>
            <div class="tl-dash-actions">
                <a href="<?= e(url('admin/reports/')) ?>" class="btn btn-light btn-sm"<?= permission_denied_attr('audit.view') ?>><i class="fa-solid fa-file-csv me-1"></i>Reports</a>
                <a href="<?= e(url('admin/finance/')) ?>" class="btn btn-tl-teal btn-sm"<?= permission_denied_attr('finance.view') ?>><i class="fa-solid fa-coins me-1"></i>Finance</a>
                <a href="<?= e(url('admin/settings/')) ?>" class="btn btn-outline-light btn-sm"<?= permission_denied_attr('settings.manage') ?>><i class="fa-solid fa-share-nodes me-1"></i>Social links</a>
            </div>
        </header>

        <?php require dirname(__DIR__) . '/includes/portal_shortcuts.php'; ?>

        <div class="tl-card p-3 mb-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
            <div>
                <div class="small text-muted fw-semibold">Public contact &amp; social</div>
                <div class="fw-bold"><?= e(site_phone_display()) ?></div>
                <div class="small text-muted">Footer icons: Facebook, Instagram, WhatsApp, TikTok</div>
            </div>
            <a href="<?= e(url('admin/settings/')) ?>" class="btn btn-sm btn-tl-primary"<?= permission_denied_attr('settings.manage') ?>>
                <i class="fa-solid fa-pen-to-square me-1"></i>Edit links
            </a>
        </div>

        <div class="tl-finance-strip">
            <div class="tl-finance-card">
                <div class="tl-finance-card-label">Total verified collections</div>
                <div class="tl-finance-card-value"><?= e(format_lkr($kpi['collections'])) ?></div>
            </div>
            <div class="tl-finance-card is-success">
                <div class="tl-finance-card-label">Platform net revenue (Ledger #4010)</div>
                <div class="tl-finance-card-value" style="color:#059669"><?= e(format_lkr($kpi['platform_rev'])) ?></div>
            </div>
            <div class="tl-finance-card is-warn">
                <div class="tl-finance-card-label">Supplier liabilities (Ledger #2020)</div>
                <div class="tl-finance-card-value" style="color:#D97706"><?= e(format_lkr($kpi['sup_liabilities'])) ?></div>
            </div>
        </div>

        <div class="tl-admin-kpi-grid">
            <?php foreach ($cards as [$lbl, $val, $lnk, $clr, $perm]): ?>
            <a href="<?= e(url($lnk)) ?>" class="tl-admin-kpi<?= !has_permission($perm) ? ' is-denied' : '' ?>"<?= permission_denied_attr($perm) ?>>
                <div class="tl-admin-kpi-label"><?= e($lbl) ?></div>
                <div class="tl-admin-kpi-value" style="color:<?= e($clr) ?>"><?= (int)$val ?></div>
            </a>
            <?php endforeach; ?>
        </div>

        <div class="tl-chart-grid">
            <section class="tl-dash-panel">
                <div class="tl-dash-panel-head"><h2 class="tl-dash-panel-title">Monthly bookings &amp; revenue (LKR)</h2></div>
                <div class="tl-dash-panel-body is-pad"><canvas id="chartMonthly" height="140"></canvas></div>
            </section>
            <section class="tl-dash-panel">
                <div class="tl-dash-panel-head"><h2 class="tl-dash-panel-title">Booking categories breakdown</h2></div>
                <div class="tl-dash-panel-body is-pad"><canvas id="chartModes" height="140"></canvas></div>
            </section>
            <section class="tl-dash-panel">
                <div class="tl-dash-panel-head"><h2 class="tl-dash-panel-title">Top supplier performance (gross LKR)</h2></div>
                <div class="tl-dash-panel-body is-pad"><canvas id="chartSuppliers" height="140"></canvas></div>
            </section>
            <section class="tl-dash-panel">
                <div class="tl-dash-panel-head"><h2 class="tl-dash-panel-title">Vehicle utilization status</h2></div>
                <div class="tl-dash-panel-body is-pad"><canvas id="chartUtil" height="140"></canvas></div>
            </section>
        </div>
    </main>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    $.getJSON('<?= e(url('api/charts.php')) ?>', function (res) {
        if (!res.success) return;
        new Chart(document.getElementById('chartMonthly'), {
            type: 'bar',
            data: {
                labels: res.monthly.map(r => r.ym),
                datasets: [{ label: 'Revenue (LKR)', data: res.monthly.map(r => Number(r.total_rev)), backgroundColor: '#35B7A9', borderRadius: 6 }]
            },
            options: { plugins: { legend: { display: false } }, scales: { x: { grid: { display: false } }, y: { beginAtZero: true } } }
        });
        new Chart(document.getElementById('chartModes'), {
            type: 'doughnut',
            data: {
                labels: res.modes.map(r => r.service_mode),
                datasets: [{ data: res.modes.map(r => Number(r.cnt)), backgroundColor: ['#102C43','#35B7A9','#F5A45D','#64748B'] }]
            },
            options: { plugins: { legend: { position: 'bottom' } } }
        });
        new Chart(document.getElementById('chartSuppliers'), {
            type: 'bar',
            data: {
                labels: res.suppliers.map(r => r.business_name),
                datasets: [{ label: 'Gross Bookings (LKR)', data: res.suppliers.map(r => Number(r.gross)), backgroundColor: '#102C43', borderRadius: 6 }]
            },
            options: { plugins: { legend: { display: false } }, scales: { x: { grid: { display: false } }, y: { beginAtZero: true } } }
        });
        new Chart(document.getElementById('chartUtil'), {
            type: 'pie',
            data: {
                labels: res.utilization.map(r => r.availability_status),
                datasets: [{ data: res.utilization.map(r => Number(r.cnt)), backgroundColor: ['#35B7A9','#F5A45D','#64748B','#EF4444'] }]
            },
            options: { plugins: { legend: { position: 'bottom' } } }
        });
    });
});
</script>
<?php require dirname(__DIR__) . '/includes/footer.php'; ?>
