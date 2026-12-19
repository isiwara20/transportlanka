<?php
declare(strict_types=1);
require_once dirname(__DIR__, 2) . '/app/bootstrap.php';

$u = require_permission('pricing.manage');
$pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $act = $_POST['action'] ?? '';
    if ($act === 'update_fuel') {
        $pdo->prepare('UPDATE fuel_prices SET price_per_unit = ?, updated_by = ? WHERE id = ?')->execute([(float)$_POST['price'], $u['id'], (int)$_POST['fuel_id']]);
        flash_set('success', 'Fuel price updated.');
    } elseif ($act === 'add_rate_version') {
        $catId = (int)$_POST['category_id'];
        $mode = $_POST['service_mode'];
        $pdo->prepare('UPDATE rate_versions SET is_active = 0 WHERE category_id = ? AND service_mode = ?')->execute([$catId, $mode]);
        $ver = 'RV-' . strtoupper(substr($mode, 0, 3)) . '-' . date('ymdHi');
        $pdo->prepare('INSERT INTO rate_versions (category_id, service_mode, version_code, daily_rate, weekly_rate, monthly_rate, yearly_rate, included_km_daily, excess_km_charge, security_deposit, pricing_method, markup_or_margin_pct, effective_from, is_active) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, CURDATE(), 1)')
            ->execute([$catId, $mode, $ver, (float)$_POST['daily_rate'], (float)$_POST['weekly_rate'], (float)$_POST['monthly_rate'], (float)$_POST['yearly_rate'], (int)$_POST['included_km'], (float)$_POST['excess_km'], (float)$_POST['deposit'], $_POST['pricing_method'], (float)$_POST['pct']]);
        flash_set('success', 'New rate version ' . $ver . ' activated! Existing confirmed bookings remain price-locked.');
    } elseif ($act === 'add_promo') {
        $pdo->prepare('INSERT INTO promotions (promo_code, title, description, discount_type, discount_value, min_booking_amount, applicable_model, valid_from, valid_until, is_active) VALUES (?, ?, ?, ?, ?, ?, ?, CURDATE(), ?, 1)')
            ->execute([strtoupper(trim((string)$_POST['promo_code'])), trim((string)$_POST['title']), trim((string)$_POST['description']), $_POST['discount_type'], (float)$_POST['discount_value'], (float)$_POST['min_booking_amount'], $_POST['applicable_model'], $_POST['valid_until']]);
        flash_set('success', 'Promotion added.');
    }
    redirect('admin/pricing/');
}

$fuels = $pdo->query("SELECT * FROM fuel_prices ORDER BY id ASC")->fetchAll();
$salaries = $pdo->query("SELECT * FROM salary_rules ORDER BY id ASC")->fetchAll();
$rates = $pdo->query("SELECT rv.*, vc.name AS category_name FROM rate_versions rv INNER JOIN vehicle_categories vc ON vc.id = rv.category_id WHERE rv.is_active = 1 ORDER BY rv.id DESC")->fetchAll();
$cats = $pdo->query("SELECT id, name FROM vehicle_categories WHERE is_active = 1 ORDER BY sort_order ASC")->fetchAll();
$promos = $pdo->query("SELECT * FROM promotions ORDER BY id DESC")->fetchAll();
$paged = paginate_collection($promos, 9);
$promos = $paged['rows'];
$pager = $paged['pager'];


$isPortalPage = true;
$portalType = 'admin';
$activeMenu = 'pricing';
$pageTitle = 'Centralized Pricing Engine — ' . APP_NAME;
require dirname(__DIR__, 2) . '/includes/header.php';
?>
<div class="tl-portal-wrap">
    <?php require dirname(__DIR__, 2) . '/includes/sidebar.php'; ?>
    <main class="tl-main-content">
        <h3 class="fw-bold mb-4">Centralized Dynamic Pricing Engine</h3>

        <div class="row g-4 mb-4">
            <div class="col-lg-5">
                <div class="tl-card p-4 h-100">
                    <h5 class="fw-bold mb-3">Fuel Prices (LKR)</h5>
                    <?php foreach ($fuels as $f): ?>
                    <form method="POST" class="d-flex justify-content-between align-items-center gap-2 border-bottom py-2 small">
                        <?= csrf_field() ?><input type="hidden" name="action" value="update_fuel"><input type="hidden" name="fuel_id" value="<?= (int)$f['id'] ?>">
                        <span><strong><?= e($f['grade_name']) ?></strong> (<?= e($f['fuel_type']) ?>)</span>
                        <div class="d-flex gap-1"><input type="number" step="0.5" name="price" value="<?= e((string)$f['price_per_unit']) ?>" class="form-control form-control-sm" style="width:95px;"><button class="btn btn-sm btn-tl-primary">Save</button></div>
                    </form>
                    <?php endforeach; ?>
                </div>
            </div>
            <div class="col-lg-7">
                <div class="tl-card p-4 h-100">
                    <h5 class="fw-bold mb-3">Driver Salary &amp; Allowance Rules</h5>
                    <table class="table table-sm small mb-0">
                        <thead><tr><th>Tier</th><th>Daily Salary</th><th>Bata</th><th>Night-Out</th><th>OT/hr</th></tr></thead>
                        <tbody>
                        <?php foreach ($salaries as $s): ?>
                            <tr><td class="fw-bold"><?= e($s['vehicle_tier']) ?></td><td><?= e(format_lkr($s['daily_salary'])) ?></td><td><?= e(format_lkr($s['bata_meal_allowance'])) ?></td><td><?= e(format_lkr($s['night_out_allowance'])) ?></td><td><?= e(format_lkr($s['overtime_hourly_rate'])) ?></td></tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="tl-card p-4 mb-4">
            <h5 class="fw-bold mb-3">Create New Rate Version (Preserves Existing Booking Snapshots)</h5>
            <form method="POST" class="row g-2 mb-4 bg-light p-3 rounded">
                <?= csrf_field() ?><input type="hidden" name="action" value="add_rate_version">
                <div class="col-md-3"><label class="form-label small">Category</label><select name="category_id" class="form-select form-select-sm"><?php foreach ($cats as $c): ?><option value="<?= (int)$c['id'] ?>"><?= e($c['name']) ?></option><?php endforeach; ?></select></div>
                <div class="col-md-2"><label class="form-label small">Mode</label><select name="service_mode" class="form-select form-select-sm"><option value="self_drive">Self Drive</option><option value="with_driver">With Driver</option></select></div>
                <div class="col-md-2"><label class="form-label small">Method</label><select name="pricing_method" class="form-select form-select-sm"><option value="markup">Markup %</option><option value="gross_margin">Gross Margin %</option></select></div>
                <div class="col-md-1"><label class="form-label small">%</label><input type="number" step="0.5" name="pct" class="form-control form-control-sm" value="18"></div>
                <div class="col-md-2"><label class="form-label small">Daily Rate</label><input type="number" name="daily_rate" class="form-control form-control-sm" value="12500"></div>
                <div class="col-md-2"><label class="form-label small">Weekly Rate</label><input type="number" name="weekly_rate" class="form-control form-control-sm" value="78000"></div>
                <div class="col-md-2"><label class="form-label small">Monthly Rate</label><input type="number" name="monthly_rate" class="form-control form-control-sm" value="275000"></div>
                <div class="col-md-2"><label class="form-label small">Yearly Rate</label><input type="number" name="yearly_rate" class="form-control form-control-sm" value="2950000"></div>
                <div class="col-md-2"><label class="form-label small">Incl. KM/day</label><input type="number" name="included_km" class="form-control form-control-sm" value="100"></div>
                <div class="col-md-2"><label class="form-label small">Excess KM</label><input type="number" name="excess_km" class="form-control form-control-sm" value="95"></div>
                <div class="col-md-2"><label class="form-label small">Deposit</label><input type="number" name="deposit" class="form-control form-control-sm" value="30000"></div>
                <div class="col-md-2 d-flex align-items-end"><button class="btn btn-tl-teal btn-sm w-100">Publish Version</button></div>
            </form>

            <table class="table table-sm small mb-0">
                <thead><tr><th>Version</th><th>Category</th><th>Mode</th><th>Daily / Monthly</th><th>Method</th><th>Deposit</th></tr></thead>
                <tbody>
                <?php foreach ($rates as $r): ?>
                    <tr><td><code><?= e($r['version_code']) ?></code></td><td><?= e($r['category_name']) ?></td><td><?= e($r['service_mode']) ?></td><td><?= e(format_lkr($r['daily_rate'])) ?> / <?= e(format_lkr($r['monthly_rate'])) ?></td><td><?= e($r['pricing_method']) ?> (<?= (float)$r['markup_or_margin_pct'] ?>%)</td><td><?= e(format_lkr($r['security_deposit'])) ?></td></tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <div class="tl-card p-4">
            <h5 class="fw-bold mb-3">Promotions &amp; Discount Codes</h5>
            <form method="POST" class="row g-2 mb-3">
                <?= csrf_field() ?><input type="hidden" name="action" value="add_promo">
                <div class="col-md-2"><input type="text" name="promo_code" class="form-control form-control-sm" placeholder="Code" required></div>
                <div class="col-md-2"><input type="text" name="title" class="form-control form-control-sm" placeholder="Title" required></div>
                <div class="col-md-2"><select name="discount_type" class="form-select form-select-sm"><option value="percentage">Percent %</option><option value="fixed">Fixed LKR</option></select></div>
                <div class="col-md-1"><input type="number" name="discount_value" class="form-control form-control-sm" value="10"></div>
                <div class="col-md-2"><input type="number" name="min_booking_amount" class="form-control form-control-sm" value="10000" placeholder="Min LKR"></div>
                <div class="col-md-2"><input type="date" name="valid_until" class="form-control form-control-sm" value="2027-12-31"></div>
                <input type="hidden" name="applicable_model" value="all"><input type="hidden" name="description" value="Platform promotional offer">
                <div class="col-md-1"><button class="btn btn-sm btn-tl-primary w-100">Add</button></div>
            </form>
            <div class="small"><?php foreach ($promos as $p): ?><span class="badge bg-warning text-dark me-2 mb-1"><?= e($p['promo_code']) ?>: <?= e($p['title']) ?> (Used: <?= (int)$p['used_count'] ?>)</span><?php endforeach; ?></div>
        </div>
        <?php $pagerLabel = 'promotions'; require dirname(__DIR__, 2) . '/includes/pagination_controls.php'; ?>
    </main>
</div>
<?php require dirname(__DIR__, 2) . '/includes/footer.php'; ?>
