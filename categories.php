<?php
declare(strict_types=1);
require_once __DIR__ . '/app/bootstrap.php';

$pdo = db();
$totalCats = (int)$pdo->query(
    'SELECT COUNT(*) FROM vehicle_categories WHERE is_active = 1'
)->fetchColumn();

$pagerReq = pagination_from_request(12);
$pager = pagination_meta($totalCats, $pagerReq['page'], $pagerReq['per_page']);

$cats = $pdo->query(
    'SELECT vc.*,
      (SELECT COUNT(*) FROM vehicles v WHERE v.category_id = vc.id AND v.admin_approved = 1) AS total_vehicles
     FROM vehicle_categories vc
     WHERE vc.is_active = 1
     ORDER BY vc.sort_order ASC
     LIMIT ' . (int)$pager['per_page'] . ' OFFSET ' . (int)$pager['offset']
)->fetchAll();

$pageTitle = __('nav.categories') . ' — ' . APP_NAME;
require __DIR__ . '/includes/header.php';
?>
<section class="tl-page-banner is-categories" style="--tl-page-banner-accent: #35B7A9; --tl-page-banner-position: center 40%; --tl-page-banner-image: url('<?= e(url('assets/images/page-banners/categories.jpg')) ?>');">
    <div class="tl-page-banner-media" aria-hidden="true"></div>
    <div class="tl-page-banner-shade" aria-hidden="true"></div>
    <div class="container tl-page-banner-inner">
        <div class="tl-page-banner-copy">
            <span class="tl-page-banner-eyebrow"><i class="fa-solid fa-layer-group"></i>Fleet classes</span>
            <h1 class="tl-page-banner-title"><?= e(__('nav.categories')) ?></h1>
            <p class="tl-page-banner-subtitle">Browse every fleet class with transparent daily LKR rates — from economy hatchbacks to luxury bridal cars.</p>
        </div>
    </div>
</section>

<div class="tl-categories-page">
    <div class="container py-4 py-lg-5">
        <div class="tl-categories-toolbar">
            <div>
                <h2 class="tl-categories-toolbar-title">Choose a class</h2>
                <p class="tl-categories-toolbar-sub mb-0"><?= (int)$pager['total'] ?> active categories · rates shown from base daily LKR</p>
            </div>
            <div class="tl-categories-quick">
                <a href="<?= e(url('self-drive.php')) ?>" class="tl-shared-chip"><i class="fa-solid fa-key"></i> Self-Drive</a>
                <a href="<?= e(url('with-driver.php')) ?>" class="tl-shared-chip"><i class="fa-solid fa-user-tie"></i> With Driver</a>
                <a href="<?= e(url('airport-transfers.php')) ?>" class="tl-shared-chip"><i class="fa-solid fa-plane-arrival"></i> Airport</a>
            </div>
        </div>

        <div class="tl-categories-grid">
            <?php if (!$cats): ?>
            <div class="tl-shared-empty">
                <i class="fa-solid fa-layer-group"></i>
                <p class="mb-0">No categories found.</p>
            </div>
            <?php endif; ?>
            <?php foreach ($cats as $c): ?>
            <a href="<?= e(url('self-drive.php?category=' . (int)$c['id'])) ?>" class="tl-category-card is-icon-only text-decoration-none">
                <div class="tl-category-card-icon-wrap">
                    <?php
                    $slug = $c['slug'];
                    $class = 'tl-cat-glyph';
                    $size = 'lg';
                    require __DIR__ . '/includes/category_icon.php';
                    ?>
                    <span class="tl-category-card-live"><?= (int)$c['total_vehicles'] ?> live</span>
                </div>
                <div class="tl-category-card-body">
                    <h3 class="tl-category-card-title"><?= e($c['name']) ?></h3>
                    <p class="tl-category-card-desc"><?= e($c['description']) ?></p>
                    <div class="tl-category-card-foot">
                        <span class="tl-category-card-price">From <?= e(format_lkr($c['base_daily_rate'])) ?><small>/day</small></span>
                        <span class="tl-category-card-cta">Browse <i class="fa-solid fa-arrow-right"></i></span>
                    </div>
                </div>
            </a>
            <?php endforeach; ?>
        </div>

        <?php if ($cats): ?>
        <div class="mt-4">
            <?php
            $pagerLabel = 'categories';
            require __DIR__ . '/includes/pagination_controls.php';
            ?>
        </div>
        <?php endif; ?>
    </div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
