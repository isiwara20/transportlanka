<?php
/**
 * Reusable Vehicle Card Component
 * Expects $v (vehicle row joined with category_name, business_name, rating_avg)
 * Optional: $vehicleColClass, $revealDelay, $vehicleCardBare (skip column wrapper)
 */
$modeParam = $catalogMode ?? 'self_drive';
$rate = (float)($v['daily_rate_override'] ?: $v['base_daily_rate']);
$revealAttr = isset($revealDelay) ? ' data-reveal style="--reveal-delay:' . (int)$revealDelay . 'ms"' : '';
$bare = !empty($vehicleCardBare);
?>
<?php if (!$bare): ?>
<div class="<?= e($vehicleColClass ?? 'col-md-6 col-xl-4') ?>"<?= $revealAttr ?>>
<?php endif; ?>
    <div class="tl-card tl-card-hover h-100 d-flex flex-column">
        <div class="vehicle-img-wrap">
            <img src="<?= e(url($v['primary_image'])) ?>" alt="<?= e($v['title']) ?>" loading="lazy" decoding="async">
            <span class="badge bg-dark bg-opacity-75 position-absolute top-0 start-0 m-3"><?= e($v['category_name']) ?></span>
            <span class="badge bg-warning text-dark position-absolute top-0 end-0 m-3">
                <i class="fa-solid fa-star me-1"></i><?= number_format((float)$v['rating_avg'], 1) ?>
            </span>
        </div>
        <div class="p-3 p-lg-4 d-flex flex-column flex-grow-1">
            <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                <h5 class="fw-bold mb-0"><?= e($v['title']) ?></h5>
            </div>
            <p class="text-muted small mb-3 text-truncate" title="<?= e($v['base_location'] . ' · ' . $v['business_name']) ?>">
                <i class="fa-solid fa-location-dot text-info me-1"></i><?= e($v['base_location']) ?>
                &bull; <i class="fa-solid fa-building ms-1 me-1"></i><?= e($v['business_name']) ?>
            </p>
            <div class="d-flex flex-wrap gap-2 mb-3 small">
                <span class="badge bg-light text-dark border"><i class="fa-solid fa-users me-1"></i><?= (int)$v['passenger_capacity'] ?> Seats</span>
                <span class="badge bg-light text-dark border"><i class="fa-solid fa-suitcase me-1"></i><?= (int)$v['luggage_capacity'] ?> Bags</span>
                <span class="badge bg-light text-dark border"><i class="fa-solid fa-gears me-1"></i><?= e(ucfirst($v['transmission'])) ?></span>
                <span class="badge bg-light text-dark border"><i class="fa-solid fa-gas-pump me-1"></i><?= e(ucfirst($v['fuel_type'])) ?></span>
            </div>
            <div class="mt-auto pt-3 border-top d-flex flex-wrap justify-content-between align-items-center gap-2">
                <div class="min-w-0">
                    <div class="vehicle-price-tag"><?= e(format_lkr($rate)) ?></div>
                    <div class="text-muted" style="font-size:0.75rem;">per day &bull; <?= (int)$v['included_km_per_day'] ?> km incl.</div>
                </div>
                <a href="<?= e(url('vehicle.php?id=' . (int)$v['id'] . '&mode=' . urlencode($modeParam))) ?>" class="btn btn-tl-primary btn-sm flex-shrink-0">
                    View &amp; Book <i class="fa-solid fa-arrow-right ms-1"></i>
                </a>
            </div>
        </div>
    </div>
<?php if (!$bare): ?>
</div>
<?php endif; ?>
<?php
unset($vehicleCardBare);
?>
