<?php
/**
 * Shared-route marketplace card. Expects $rt trip row with seats_left, vehicle_title, business_name.
 */
?>
<article class="tl-market-card h-100">
    <div class="tl-market-card-top">
        <span class="tl-market-pill"><?= e($rt['trip_code'] ?? 'SHUTTLE') ?></span>
        <span class="tl-market-seats"><?= (int)$rt['seats_left'] ?> seats left</span>
    </div>
    <div class="tl-market-route">
        <div class="tl-market-city">
            <span class="tl-market-dot"></span>
            <strong><?= e($rt['origin_city']) ?></strong>
        </div>
        <div class="tl-market-line" aria-hidden="true"></div>
        <div class="tl-market-city">
            <span class="tl-market-dot is-end"></span>
            <strong><?= e($rt['destination_city']) ?></strong>
        </div>
    </div>
    <div class="tl-market-meta">
        <span><i class="fa-regular fa-clock me-1"></i><?= e(format_dt($rt['departure_datetime'])) ?></span>
        <span class="tl-market-vehicle"><i class="fa-solid fa-van-shuttle me-1"></i><?= e($rt['vehicle_title']) ?></span>
    </div>
    <div class="tl-market-foot">
        <div class="min-w-0">
            <div class="tl-market-price"><?= e(format_lkr($rt['passenger_total_fare'])) ?></div>
            <div class="small text-muted text-truncate">per seat · <?= e($rt['business_name']) ?></div>
        </div>
        <a href="<?= e(url('shared-routes.php?trip=' . (int)$rt['id'])) ?>" class="btn btn-sm btn-tl-primary flex-shrink-0">Select Seat</a>
    </div>
</article>
