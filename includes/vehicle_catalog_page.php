<?php
/**
 * Shared DB-driven Vehicle Catalog Renderer
 * Expects $catalogConfig = ['title','subtitle','mode','category_slugs'=>[],'package_type'=>null,'banner_color'=>'#102C43']
 */
$pdo = db();
$location = trim((string)($_GET['location'] ?? ''));
if ($location === '') {
    $location = trim((string)($_GET['destination'] ?? ''));
}
$dropoff = trim((string)($_GET['dropoff'] ?? ''));
$airport = strtoupper(trim((string)($_GET['airport'] ?? '')));
$start = trim((string)($_GET['start'] ?? ''));
$end = trim((string)($_GET['end'] ?? ''));
$catId = (int)($_GET['category'] ?? 0);
$transmission = trim((string)($_GET['transmission'] ?? ''));
$fuel = trim((string)($_GET['fuel'] ?? ''));
$minSeats = (int)($_GET['passengers'] ?? 0);
$catalogMode = $catalogConfig['mode'] ?? 'self_drive';

// Normalize common destination shorthand for catalog matching.
$locationKey = $location;
if ($locationKey !== '') {
    if (preg_match('/\bBIA\b|Bandaranaike|Katunayake/i', $locationKey)) {
        $locationKey = 'Negombo';
    } elseif (preg_match('/\bHRI\b|Mattala/i', $locationKey)) {
        $locationKey = 'Hambantota';
    } elseif (preg_match('/\bRML\b|Ratmalana/i', $locationKey)) {
        $locationKey = 'Colombo';
    } elseif (preg_match('/^Colombo\s*\d+/i', $locationKey)) {
        $locationKey = 'Colombo';
    }
}

$where = ['v.admin_approved = 1', 'v.availability_status = "available"'];
$params = [];

if ($catalogMode === 'self_drive') {
    $where[] = 'v.self_drive_allowed = 1';
} elseif (in_array($catalogMode, ['with_driver', 'airport_transfer', 'tour', 'wedding'], true)) {
    $where[] = 'v.with_driver_allowed = 1';
}

if (!empty($catalogConfig['category_slugs'])) {
    $ph = implode(',', array_fill(0, count($catalogConfig['category_slugs']), '?'));
    $where[] = "vc.slug IN ($ph)";
    foreach ($catalogConfig['category_slugs'] as $slug) $params[] = $slug;
}
if ($catId > 0) {
    $where[] = 'v.category_id = ?';
    $params[] = $catId;
}
if ($locationKey !== '') {
    $where[] = '(v.base_location LIKE ? OR v.district LIKE ?)';
    $params[] = '%' . $locationKey . '%';
    $params[] = '%' . $locationKey . '%';
} elseif ($airport === 'BIA') {
    // Prefer Negombo / Gampaha hubs when only airport is selected.
    $where[] = '(v.base_location LIKE ? OR v.district LIKE ? OR v.base_location LIKE ? OR v.district LIKE ? OR v.base_location LIKE ? OR v.district LIKE ?)';
    array_push($params, '%Negombo%', '%Negombo%', '%Gampaha%', '%Gampaha%', '%Colombo%', '%Colombo%');
}
if ($transmission !== '') {
    $where[] = 'v.transmission = ?';
    $params[] = $transmission;
}
if ($fuel !== '') {
    $where[] = 'v.fuel_type = ?';
    $params[] = $fuel;
}
if ($minSeats > 0) {
    $where[] = 'v.passenger_capacity >= ?';
    $params[] = $minSeats;
}

$whereSql = implode(' AND ', $where);
$countStmt = $pdo->prepare(
    'SELECT COUNT(*)
     FROM vehicles v
     INNER JOIN vehicle_categories vc ON vc.id = v.category_id
     INNER JOIN supplier_profiles sp ON sp.id = v.supplier_id
     WHERE ' . $whereSql
);
$countStmt->execute($params);
$totalVehicles = (int)$countStmt->fetchColumn();

$pagerReq = pagination_from_request(9);
$pager = pagination_meta($totalVehicles, $pagerReq['page'], $pagerReq['per_page']);

$sql = 'SELECT v.*, vc.name AS category_name, vc.base_daily_rate, sp.business_name
        FROM vehicles v
        INNER JOIN vehicle_categories vc ON vc.id = v.category_id
        INNER JOIN supplier_profiles sp ON sp.id = v.supplier_id
        WHERE ' . $whereSql . '
        ORDER BY v.is_featured DESC, v.rating_avg DESC
        LIMIT ' . (int)$pager['per_page'] . ' OFFSET ' . (int)$pager['offset'];
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$vehicles = $stmt->fetchAll();

$allCats = $pdo->query('SELECT id, name FROM vehicle_categories WHERE is_active = 1 ORDER BY sort_order ASC')->fetchAll();
$packages = [];
if (!empty($catalogConfig['package_type'])) {
    $ps = $pdo->prepare('SELECT * FROM package_rules WHERE package_type = ? AND is_active = 1');
    $ps->execute([$catalogConfig['package_type']]);
    $packages = $ps->fetchAll();
}

$pageTitle = $catalogConfig['title'] . ' — ' . APP_NAME;
$bannerImage = (string)($catalogConfig['banner_image'] ?? '');
$bannerColor = (string)($catalogConfig['banner_color'] ?? '#35B7A9');
$bannerPosition = (string)($catalogConfig['banner_position'] ?? 'center');
$bannerEyebrow = (string)($catalogConfig['banner_eyebrow'] ?? 'Fleet catalog');
$bannerIcon = (string)($catalogConfig['banner_icon'] ?? 'fa-car-side');
$pageTheme = (string)($catalogConfig['page_theme'] ?? '');
$fleetTitle = (string)($catalogConfig['fleet_title'] ?? 'Available vehicles');
$fleetSubtitle = (string)($catalogConfig['fleet_subtitle'] ?? '');
$highlights = $catalogConfig['highlights'] ?? [];
require __DIR__ . '/header.php';
?>
<section class="tl-page-banner<?= $pageTheme !== '' ? ' is-' . e($pageTheme) : '' ?>" style="--tl-page-banner-accent: <?= e($bannerColor) ?>; --tl-page-banner-position: <?= e($bannerPosition) ?>;<?= $bannerImage !== '' ? " --tl-page-banner-image: url('" . e(url($bannerImage)) . "');" : '' ?>">
    <div class="tl-page-banner-media" aria-hidden="true"></div>
    <div class="tl-page-banner-shade" aria-hidden="true"></div>
    <div class="container tl-page-banner-inner">
        <div class="tl-page-banner-copy">
            <span class="tl-page-banner-eyebrow"><i class="fa-solid <?= e($bannerIcon) ?>"></i><?= e($bannerEyebrow) ?></span>
            <h1 class="tl-page-banner-title"><?= e($catalogConfig['title']) ?></h1>
            <p class="tl-page-banner-subtitle"><?= e($catalogConfig['subtitle']) ?></p>
        </div>
    </div>
</section>

<div class="tl-catalog-page<?= $pageTheme !== '' ? ' is-' . e($pageTheme) : '' ?>">
<div class="container py-4">

    <?php if (!empty($highlights)): ?>
    <div class="tl-catalog-highlights">
        <?php foreach ($highlights as [$hiIcon, $hiText]): ?>
        <div class="tl-catalog-highlight">
            <i class="fa-solid <?= e($hiIcon) ?>"></i>
            <span><?= e($hiText) ?></span>
        </div>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>

    <?php if (!empty($packages)): ?>
    <div class="tl-package-section">
        <div class="tl-package-section-head">
            <div>
                <span class="tl-eyebrow">Featured packages</span>
                <h2 class="tl-package-section-title">Ready-made <?= e(str_replace('_', ' ', (string)$catalogConfig['package_type'])) ?> options</h2>
            </div>
            <p class="tl-package-section-lead mb-0">Transparent LKR packages — customise duration and vehicle after you enquire.</p>
        </div>
        <div class="tl-package-grid">
            <?php foreach ($packages as $pkg): ?>
            <article class="tl-package-card">
                <div class="tl-package-card-top">
                    <span class="tl-package-pill"><?= e(ucfirst(str_replace('_', ' ', (string)$pkg['package_type']))) ?></span>
                    <?php if ((float)$pkg['discount_pct'] > 0): ?>
                    <span class="tl-package-save"><?= rtrim(rtrim(number_format((float)$pkg['discount_pct'], 1), '0'), '.') ?>% save</span>
                    <?php endif; ?>
                </div>
                <h3 class="tl-package-title"><?= e($pkg['title']) ?></h3>
                <p class="tl-package-desc"><?= e($pkg['description']) ?></p>
                <ul class="tl-package-meta">
                    <li><i class="fa-solid fa-calendar-day"></i><?= (int)$pkg['min_days'] ?> day<?= (int)$pkg['min_days'] === 1 ? '' : 's' ?> min</li>
                    <li><i class="fa-solid fa-road"></i><?= (int)$pkg['included_km'] ?> km incl.</li>
                </ul>
                <div class="tl-package-foot">
                    <?php if ($pkg['base_package_price']): ?>
                    <div>
                        <div class="tl-package-price"><?= e(format_lkr($pkg['base_package_price'])) ?></div>
                        <div class="tl-package-price-note">package from</div>
                    </div>
                    <?php else: ?>
                    <div>
                        <div class="tl-package-price"><?= rtrim(rtrim(number_format((float)$pkg['discount_pct'], 1), '0'), '.') ?>% OFF</div>
                        <div class="tl-package-price-note">on daily rates</div>
                    </div>
                    <?php endif; ?>
                    <a href="#fleet-list" class="btn btn-sm btn-tl-teal">Browse fleet</a>
                </div>
            </article>
            <?php endforeach; ?>
        </div>
    </div>
    <?php endif; ?>

    <?php if ($location !== '' || $dropoff !== '' || $airport !== '' || $minSeats > 0): ?>
    <div class="alert alert-light border mb-3 d-flex flex-wrap gap-2 align-items-center">
        <span class="small text-muted fw-semibold me-1">Active filters:</span>
        <?php if ($location !== ''): ?><span class="badge text-bg-info">Pickup: <?= e($location) ?></span><?php endif; ?>
        <?php if ($dropoff !== ''): ?><span class="badge text-bg-secondary">Drop-off: <?= e($dropoff) ?></span><?php endif; ?>
        <?php if ($airport !== ''): ?><span class="badge text-bg-warning">Airport: <?= e($airport) ?></span><?php endif; ?>
        <?php if ($minSeats > 0): ?><span class="badge text-bg-primary"><?= (int)$minSeats ?>+ seats</span><?php endif; ?>
        <?php if ($start !== ''): ?><span class="badge text-bg-light border">Start: <?= e($start) ?></span><?php endif; ?>
        <span class="ms-auto small text-muted"><?= (int)$pager['total'] ?> vehicle<?= (int)$pager['total'] === 1 ? '' : 's' ?></span>
    </div>
    <?php endif; ?>

    <div class="tl-fleet-head" id="fleet-list">
        <div>
            <h2 class="tl-fleet-title"><?= e($fleetTitle) ?></h2>
            <?php if ($fleetSubtitle !== ''): ?>
            <p class="tl-fleet-sub mb-0"><?= e($fleetSubtitle) ?></p>
            <?php endif; ?>
        </div>
        <span class="tl-fleet-count"><?= (int)$pager['total'] ?> available</span>
    </div>

    <!-- Filter Bar -->
    <form class="tl-catalog-filter row g-2 align-items-end" method="GET">
        <?php if ($dropoff !== ''): ?><input type="hidden" name="dropoff" value="<?= e($dropoff) ?>"><?php endif; ?>
        <?php if ($airport !== ''): ?><input type="hidden" name="airport" value="<?= e($airport) ?>"><?php endif; ?>
        <?php if ($start !== ''): ?><input type="hidden" name="start" value="<?= e($start) ?>"><?php endif; ?>
        <?php if ($end !== ''): ?><input type="hidden" name="end" value="<?= e($end) ?>"><?php endif; ?>
        <?php if ($minSeats > 0): ?><input type="hidden" name="passengers" value="<?= (int)$minSeats ?>"><?php endif; ?>
        <input type="hidden" name="per_page" value="<?= (int)$pager['per_page'] ?>">
        <div class="col-md-3">
            <label class="form-label small fw-semibold">City / District</label>
            <input type="text" name="location" class="form-control form-control-sm" data-tl-suggest autocomplete="off" value="<?= e($location) ?>" placeholder="Colombo, Kandy, Galle...">
        </div>
        <div class="col-md-3">
            <label class="form-label small fw-semibold">Category</label>
            <select name="category" class="form-select form-select-sm">
                <option value="0">All Categories</option>
                <?php foreach ($allCats as $c): ?>
                <option value="<?= (int)$c['id'] ?>" <?= $catId===(int)$c['id']?'selected':'' ?>><?= e($c['name']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-2">
            <label class="form-label small fw-semibold">Transmission</label>
            <select name="transmission" class="form-select form-select-sm">
                <option value="">Any</option>
                <option value="automatic" <?= $transmission==='automatic'?'selected':'' ?>>Automatic</option>
                <option value="manual" <?= $transmission==='manual'?'selected':'' ?>>Manual</option>
            </select>
        </div>
        <div class="col-md-2">
            <label class="form-label small fw-semibold">Fuel</label>
            <select name="fuel" class="form-select form-select-sm">
                <option value="">Any</option>
                <option value="petrol" <?= $fuel==='petrol'?'selected':'' ?>>Petrol</option>
                <option value="hybrid" <?= $fuel==='hybrid'?'selected':'' ?>>Hybrid</option>
                <option value="diesel" <?= $fuel==='diesel'?'selected':'' ?>>Diesel</option>
                <option value="electric" <?= $fuel==='electric'?'selected':'' ?>>Electric</option>
            </select>
        </div>
        <div class="col-md-2 d-flex gap-2">
            <button type="submit" class="btn btn-tl-primary btn-sm flex-grow-1">Filter</button>
            <a href="<?= e(url(basename((string)($_SERVER['SCRIPT_NAME'] ?? 'self-drive.php')))) ?>" class="btn btn-outline-secondary btn-sm">Clear</a>
        </div>
    </form>

    <div class="row g-4">
        <?php if (empty($vehicles)): ?>
            <div class="col-12"><div class="tl-card p-5 text-center text-muted">No vehicles matched your exact filters. Try clearing filters or <a href="<?= e(url('support.php')) ?>">submit a custom inquiry</a>.</div></div>
        <?php else: foreach ($vehicles as $v): require __DIR__ . '/vehicle_card.php'; endforeach; endif; ?>
    </div>

    <?php if (!empty($vehicles)): ?>
    <div class="mt-4">
        <?php
        $pagerLabel = 'vehicles';
        require __DIR__ . '/pagination_controls.php';
        ?>
    </div>
    <?php endif; ?>
</div>
</div>
<?php require __DIR__ . '/footer.php'; ?>
