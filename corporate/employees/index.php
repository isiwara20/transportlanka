<?php
declare(strict_types=1);
require_once dirname(__DIR__, 2) . '/app/bootstrap.php';

$u = require_role(['corporate', 'super_admin']);
$pdo = db();
$ids = user_profile_ids((int)$u['id']);
$corpId = (int)($ids['corporate_id'] ?? 1);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $pdo->prepare('INSERT INTO organization_members (corporate_id, employee_name, employee_email, department, cost_center, member_role, monthly_limit) VALUES (?, ?, ?, ?, ?, ?, ?)')
        ->execute([$corpId, trim((string)$_POST['employee_name']), trim((string)$_POST['employee_email']), trim((string)$_POST['department']), strtoupper(trim((string)$_POST['cost_center'])), $_POST['member_role'], (float)$_POST['monthly_limit']]);
    flash_set('success', 'Corporate employee & cost center added.');
    redirect('corporate/employees/');
}

$members = $pdo->query("SELECT * FROM organization_members WHERE corporate_id = $corpId ORDER BY id DESC")->fetchAll();
$paged = paginate_collection($members, 9);
$members = $paged['rows'];
$pager = $paged['pager'];


$isPortalPage = true;
$portalType = 'corporate';
$activeMenu = 'employees';
$pageTitle = 'Corporate Employees & Cost Centers — ' . APP_NAME;
require dirname(__DIR__, 2) . '/includes/header.php';
?>
<div class="tl-portal-wrap">
    <?php require dirname(__DIR__, 2) . '/includes/sidebar.php'; ?>
    <main class="tl-main-content">
        <h3 class="fw-bold mb-4">Employees, Cost Centers &amp; Spending Limits</h3>
        <div class="row g-4">
            <div class="col-lg-4">
                <div class="tl-card p-4">
                    <h5 class="fw-bold mb-3">Add Employee</h5>
                    <form method="POST" class="d-grid gap-2">
                        <?= csrf_field() ?>
                        <input type="text" name="employee_name" class="form-control form-control-sm" placeholder="Full Name" required>
                        <input type="email" name="employee_email" class="form-control form-control-sm" placeholder="Work Email" required>
                        <input type="text" name="department" class="form-control form-control-sm" placeholder="Department" required>
                        <input type="text" name="cost_center" class="form-control form-control-sm" placeholder="Cost Center (e.g. CC-FIN-01)" required>
                        <select name="member_role" class="form-select form-select-sm"><option value="employee">Employee</option><option value="manager">Manager (Approver)</option><option value="admin">Admin</option></select>
                        <input type="number" name="monthly_limit" class="form-control form-control-sm" value="150000" placeholder="Monthly Limit (LKR)">
                        <button class="btn btn-tl-teal btn-sm">Add Employee</button>
                    </form>
                </div>
            </div>
            <div class="col-lg-8">
                <div class="tl-card p-4">
                    <table class="table table-sm small mb-0">
                        <thead><tr><th>Name</th><th>Department</th><th>Cost Center</th><th>Role</th><th>Monthly Limit</th></tr></thead>
                        <tbody>
                        <?php foreach ($members as $m): ?>
                            <tr><td><strong><?= e($m['employee_name']) ?></strong><div class="text-muted"><?= e($m['employee_email']) ?></div></td><td><?= e($m['department']) ?></td><td><code><?= e($m['cost_center']) ?></code></td><td><?= e(ucfirst($m['member_role'])) ?></td><td><?= e(format_lkr($m['monthly_limit'])) ?></td></tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        <?php $pagerLabel = 'employees'; require dirname(__DIR__, 2) . '/includes/pagination_controls.php'; ?>
    </main>
</div>
<?php require dirname(__DIR__, 2) . '/includes/footer.php'; ?>
