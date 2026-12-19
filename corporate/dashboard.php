<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/app/bootstrap.php';

$u = require_role(['corporate', 'super_admin']);
$pdo = db();
$ids = user_profile_ids((int)$u['id']);
$corpId = (int)($ids['corporate_id'] ?? 1);

$corp = $pdo->query("SELECT * FROM corporate_profiles WHERE id = $corpId")->fetch();
$empCount = (int)$pdo->query("SELECT COUNT(*) FROM organization_members WHERE corporate_id = $corpId")->fetchColumn();
$pendingApp = (int)$pdo->query("SELECT COUNT(*) FROM bookings WHERE corporate_id = $corpId AND corporate_approval_status = 'pending'")->fetchColumn();
$monthSpend = (float)$pdo->query("SELECT COALESCE(SUM(total_amount),0) FROM bookings WHERE corporate_id = $corpId AND MONTH(created_at) = MONTH(CURDATE())")->fetchColumn();

$isPortalPage = true;
$portalType = 'corporate';
$activeMenu = 'overview';
$pageTitle = 'Corporate Dashboard — ' . APP_NAME;
$bodyClass = 'page-portal page-corporate-dash';
require dirname(__DIR__) . '/includes/header.php';
?>
<div class="tl-portal-wrap">
    <?php require dirname(__DIR__) . '/includes/sidebar.php'; ?>
    <main class="tl-main-content">
        <header class="tl-dash-hero">
            <div>
                <div class="tl-dash-eyebrow"><i class="fa-solid fa-building"></i> Corporate portal</div>
                <h1 class="tl-dash-title"><?= e($corp['company_name'] ?? 'Corporate Organization') ?></h1>
                <p class="tl-dash-sub">Negotiated discount <strong><?= (float)($corp['negotiated_discount_pct'] ?? 12) ?>%</strong> · Billing <?= e(ucfirst($corp['billing_cycle'] ?? 'monthly')) ?></p>
            </div>
            <div class="tl-dash-actions">
                <a href="<?= e(url('corporate/bookings/')) ?>" class="btn btn-tl-teal btn-sm">New corporate booking</a>
                <a href="<?= e(url('corporate/employees/')) ?>" class="btn btn-light btn-sm">Employees</a>
            </div>
        </header>

        <?php require dirname(__DIR__) . '/includes/portal_shortcuts.php'; ?>

        <div class="tl-kpi-grid">
            <div class="tl-kpi">
                <div>
                    <div class="tl-kpi-label">Employees</div>
                    <div class="tl-kpi-value"><?= $empCount ?></div>
                </div>
                <div class="tl-kpi-icon is-blue"><i class="fa-solid fa-users"></i></div>
            </div>
            <div class="tl-kpi">
                <div>
                    <div class="tl-kpi-label">Pending approvals</div>
                    <div class="tl-kpi-value"><?= $pendingApp ?></div>
                </div>
                <div class="tl-kpi-icon is-amber"><i class="fa-solid fa-clock"></i></div>
            </div>
            <div class="tl-kpi">
                <div>
                    <div class="tl-kpi-label">Monthly spend</div>
                    <div class="tl-kpi-value is-sm"><?= e(format_lkr($monthSpend)) ?></div>
                </div>
                <div class="tl-kpi-icon"><i class="fa-solid fa-chart-pie"></i></div>
            </div>
            <div class="tl-kpi">
                <div>
                    <div class="tl-kpi-label">Credit limit</div>
                    <div class="tl-kpi-value is-sm"><?= e(format_lkr($corp['monthly_credit_limit'] ?? 1500000)) ?></div>
                </div>
                <div class="tl-kpi-icon is-violet"><i class="fa-solid fa-credit-card"></i></div>
            </div>
        </div>
    </main>
</div>
<?php require dirname(__DIR__) . '/includes/footer.php'; ?>
