<?php
declare(strict_types=1);
require_once __DIR__ . '/app/bootstrap.php';

$pdo = db();

$pdo->exec(
    "CREATE TABLE IF NOT EXISTS `vehicle_reviews` (
      `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
      `vehicle_id` BIGINT UNSIGNED NOT NULL,
      `author_name` VARCHAR(120) NOT NULL,
      `author_location` VARCHAR(120) NULL,
      `rating` TINYINT UNSIGNED NOT NULL DEFAULT 5,
      `comment` VARCHAR(600) NOT NULL,
      `is_published` TINYINT(1) NOT NULL DEFAULT 1,
      `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
      PRIMARY KEY (`id`),
      KEY `idx_vr_vehicle` (`vehicle_id`, `is_published`, `created_at`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
);

$refreshVehicleRating = static function (PDO $pdo, int $vehicleId): void {
    $avg = $pdo->prepare(
        'SELECT AVG(rating) FROM vehicle_reviews WHERE vehicle_id = ? AND is_published = 1'
    );
    $avg->execute([$vehicleId]);
    $value = $avg->fetchColumn();
    if ($value === null) {
        return;
    }
    $pdo->prepare('UPDATE vehicles SET rating_avg = ? WHERE id = ?')
        ->execute([round((float)$value, 2), $vehicleId]);
};

$vehicleId = (int)($_GET['id'] ?? $_POST['vehicle_id'] ?? 0);
$stmt = $pdo->prepare(
    'SELECT v.*, vc.name AS category_name, vc.base_daily_rate, sp.business_name, sp.base_city AS supplier_city, sp.rating_avg AS supplier_rating
     FROM vehicles v
     INNER JOIN vehicle_categories vc ON vc.id = v.category_id
     INNER JOIN supplier_profiles sp ON sp.id = v.supplier_id
     WHERE v.id = ? AND v.admin_approved = 1 LIMIT 1'
);
$stmt->execute([$vehicleId]);
$v = $stmt->fetch();
if (!$v) {
    flash_set('warning', 'Vehicle not found or pending approval.');
    redirect('self-drive.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'submit_vehicle_review') {
    require_csrf();
    try {
        $name = trim((string)($_POST['author_name'] ?? ''));
        $location = trim((string)($_POST['author_location'] ?? ''));
        $comment = trim((string)($_POST['comment'] ?? ''));
        $rating = max(1, min(5, (int)($_POST['rating'] ?? 5)));
        if ($name === '' || mb_strlen($name) > 120) {
            throw new RuntimeException('Please enter your name.');
        }
        if ($comment === '' || mb_strlen($comment) < 20) {
            throw new RuntimeException('Review must be at least 20 characters.');
        }
        if (mb_strlen($comment) > 600) {
            throw new RuntimeException('Review is too long (max 600 characters).');
        }
        $pdo->prepare(
            'INSERT INTO vehicle_reviews (vehicle_id, author_name, author_location, rating, comment, is_published)
             VALUES (?,?,?,?,?,1)'
        )->execute([$vehicleId, $name, $location !== '' ? $location : null, $rating, $comment]);
        $refreshVehicleRating($pdo, $vehicleId);
        flash_set('success', 'Thanks! Your review is now live on this vehicle page.');
    } catch (Throwable $e) {
        flash_set('danger', $e->getMessage());
    }
    redirect('vehicle.php?id=' . $vehicleId . '#vehicle-reviews');
}

$extras = $pdo->query('SELECT * FROM extras WHERE is_active = 1')->fetchAll();

$reviews = $pdo->prepare(
    'SELECT author_name AS full_name, author_location, rating, comment, created_at
     FROM vehicle_reviews
     WHERE vehicle_id = ? AND is_published = 1
     ORDER BY created_at DESC, id DESC
     LIMIT 30'
);
$reviews->execute([$vehicleId]);
$reviewsList = $reviews->fetchAll();
$reviewSlides = array_chunk($reviewsList, 3);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $u = require_login();
    $action = $_POST['booking_action'] ?? 'instant';

    try {
        if ($action === 'inquiry') {
            $res = QuotationService::submitInquiry((int)$u['id'], [
                'category_id' => $v['category_id'],
                'preferred_vehicle_id' => $v['id'],
                'service_type' => $_POST['service_mode'] ?? 'with_driver',
                'pickup_location' => $_POST['pickup_location'] ?? $v['base_location'],
                'dropoff_location' => $_POST['dropoff_location'] ?? $v['base_location'],
                'start_datetime' => $_POST['start_datetime'],
                'end_datetime' => $_POST['end_datetime'],
                'estimated_km' => $_POST['estimated_km'] ?? 200,
                'passenger_count' => $_POST['passenger_count'] ?? 2,
                'special_requirements' => $_POST['notes'] ?? '',
            ]);
            flash_set('success', 'Inquiry ' . $res['inquiry_ref'] . ' submitted! Track quotes in your portal.');
            redirect('customer/quotations/');
        }

        $res = BookingService::createInstantBooking((int)$u['id'], [
            'vehicle_id' => $v['id'],
            'service_mode' => $_POST['service_mode'] ?? 'self_drive',
            'start_datetime' => $_POST['start_datetime'],
            'end_datetime' => $_POST['end_datetime'],
            'pickup_location' => $_POST['pickup_location'] ?? $v['base_location'],
            'dropoff_location' => $_POST['dropoff_location'] ?? $v['base_location'],
            'estimated_km' => $_POST['estimated_km'] ?? 150,
            'passenger_count' => $_POST['passenger_count'] ?? 2,
            'extra_ids' => $_POST['extra_ids'] ?? [],
            'promo_code' => $_POST['promo_code'] ?? '',
            'delivery_required' => !empty($_POST['delivery_required']),
            'collection_required' => !empty($_POST['collection_required']),
            'payment_option' => $_POST['payment_option'] ?? 'full',
            'notes' => $_POST['notes'] ?? '',
        ]);
        redirect('checkout.php?type=booking&id=' . $res['booking_id'] . '&amount=' . $res['payable_now']);
    } catch (Throwable $e) {
        flash_set('danger', $e->getMessage());
    }
}

$viewer = current_user();

$defaultMode = $_GET['mode'] ?? ($v['self_drive_allowed'] ? 'self_drive' : 'with_driver');
$dailyRate = (float)($v['daily_rate_override'] ?: $v['base_daily_rate']);
$backHref = match ($defaultMode) {
    'with_driver' => 'with-driver.php',
    'airport_transfer' => 'airport-transfers.php',
    default => 'self-drive.php',
};
$pageTitle = $v['title'] . ' — ' . APP_NAME;
require __DIR__ . '/includes/header.php';
?>
<div class="tl-vehicle-page">
    <div class="container py-3 py-lg-4">
        <nav aria-label="breadcrumb" class="tl-vehicle-crumb mb-3">
            <ol class="breadcrumb mb-0">
                <li class="breadcrumb-item"><a href="<?= e(url()) ?>">Home</a></li>
                <li class="breadcrumb-item"><a href="<?= e(url($backHref)) ?>">Fleet</a></li>
                <li class="breadcrumb-item active"><?= e($v['title']) ?></li>
            </ol>
        </nav>

        <div class="row g-4 align-items-start">
            <div class="col-lg-7">
                <div class="tl-vehicle-gallery">
                    <div class="tl-vehicle-hero">
                        <img src="<?= e(url($v['primary_image'])) ?>" alt="<?= e($v['title']) ?>">
                        <div class="tl-vehicle-hero-badges">
                            <span class="tl-vehicle-chip"><?= e($v['category_name']) ?></span>
                            <span class="tl-vehicle-chip is-rating"><i class="fa-solid fa-star"></i> <?= number_format((float)$v['rating_avg'], 2) ?></span>
                        </div>
                    </div>

                    <div class="tl-vehicle-head">
                        <div>
                            <h1 class="tl-vehicle-title"><?= e($v['title']) ?></h1>
                            <p class="tl-vehicle-meta mb-0">
                                <span><i class="fa-solid fa-building"></i><?= e($v['business_name']) ?></span>
                                <span><i class="fa-solid fa-location-dot"></i><?= e($v['base_location']) ?></span>
                                <span class="notranslate"><i class="fa-solid fa-id-card"></i><?= e($v['registration_no']) ?></span>
                            </p>
                        </div>
                        <div class="tl-vehicle-rate-box">
                            <div class="tl-vehicle-rate"><?= e(format_lkr($dailyRate)) ?></div>
                            <div class="tl-vehicle-rate-note">per day · <?= (int)$v['included_km_per_day'] ?> km incl.</div>
                        </div>
                    </div>

                    <div class="tl-vehicle-specs">
                        <div class="tl-vehicle-spec"><i class="fa-solid fa-users"></i><strong><?= (int)$v['passenger_capacity'] ?></strong><span>Seats</span></div>
                        <div class="tl-vehicle-spec"><i class="fa-solid fa-suitcase"></i><strong><?= (int)$v['luggage_capacity'] ?></strong><span>Bags</span></div>
                        <div class="tl-vehicle-spec"><i class="fa-solid fa-gears"></i><strong><?= e(ucfirst($v['transmission'])) ?></strong><span>Gearbox</span></div>
                        <div class="tl-vehicle-spec"><i class="fa-solid fa-gas-pump"></i><strong><?= e(ucfirst($v['fuel_type'])) ?></strong><span>Fuel</span></div>
                        <div class="tl-vehicle-spec"><i class="fa-solid fa-gauge-high"></i><strong><?= e((string)$v['fuel_efficiency_km_l']) ?></strong><span>km/L</span></div>
                        <div class="tl-vehicle-spec"><i class="fa-solid fa-shield-halved"></i><strong><?= e(ucfirst($v['inspection_status'])) ?></strong><span>Inspection</span></div>
                    </div>

                    <div class="tl-vehicle-panel">
                        <h2 class="tl-vehicle-panel-title">Included &amp; Features</h2>
                        <ul class="tl-vehicle-feature-list">
                            <li><i class="fa-solid fa-check"></i>Air conditioning <?= $v['has_ac'] ? 'with full climate control' : 'standard' ?></li>
                            <li><i class="fa-solid fa-check"></i><?= (int)$v['included_km_per_day'] ?> km/day included · excess <?= e(format_lkr($v['excess_km_rate'])) ?>/km</li>
                            <li><i class="fa-solid fa-check"></i>Security deposit <?= e(format_lkr($v['security_deposit'])) ?> (refundable)</li>
                            <?php if (!empty($v['accessibility_features'])): ?>
                            <li><i class="fa-solid fa-check"></i><?= e($v['accessibility_features']) ?></li>
                            <?php endif; ?>
                            <?php if ($v['self_drive_allowed']): ?><li><i class="fa-solid fa-check"></i>Self-drive eligible</li><?php endif; ?>
                            <?php if ($v['with_driver_allowed']): ?><li><i class="fa-solid fa-check"></i>Chauffeur / transfer ready</li><?php endif; ?>
                        </ul>
                    </div>

                    <div class="tl-vehicle-panel" id="vehicle-reviews">
                        <div class="tl-vehicle-panel-head">
                            <div>
                                <h2 class="tl-vehicle-panel-title mb-0">Customer Reviews</h2>
                                <?php if ($reviewsList): ?>
                                <p class="tl-vehicle-empty mb-0 mt-1"><?= count($reviewsList) ?> review<?= count($reviewsList) === 1 ? '' : 's' ?> · showing 3 at a time</p>
                                <?php endif; ?>
                            </div>
                            <div class="d-flex align-items-center gap-2">
                                <?php if (count($reviewSlides) > 1): ?>
                                <div class="tl-vehicle-review-nav">
                                    <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-target="#tlVehicleReviewCarousel" data-bs-slide="prev" aria-label="Previous reviews"><i class="fa-solid fa-chevron-left"></i></button>
                                    <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-target="#tlVehicleReviewCarousel" data-bs-slide="next" aria-label="Next reviews"><i class="fa-solid fa-chevron-right"></i></button>
                                </div>
                                <?php endif; ?>
                                <button type="button" class="btn btn-sm btn-tl-teal rounded-pill px-3" data-bs-toggle="modal" data-bs-target="#tlVehicleReviewModal">
                                    <i class="fa-solid fa-pen me-1"></i>Write a review
                                </button>
                            </div>
                        </div>
                        <?php if (!$reviewSlides): ?>
                        <p class="tl-vehicle-empty mb-0">No reviews yet — be the first to share your trip experience.</p>
                        <?php else: ?>
                        <div id="tlVehicleReviewCarousel" class="carousel slide" data-bs-ride="false" data-bs-interval="false">
                            <div class="carousel-inner">
                                <?php foreach ($reviewSlides as $slideIdx => $slideReviews): ?>
                                <div class="carousel-item <?= $slideIdx === 0 ? 'active' : '' ?>">
                                    <div class="tl-vehicle-reviews">
                                        <?php foreach ($slideReviews as $rev): ?>
                                        <article class="tl-vehicle-review">
                                            <div class="tl-vehicle-review-top">
                                                <div>
                                                    <strong><?= e($rev['full_name']) ?></strong>
                                                    <?php if (!empty($rev['author_location'])): ?>
                                                    <span class="tl-vehicle-review-loc"><?= e($rev['author_location']) ?></span>
                                                    <?php endif; ?>
                                                </div>
                                                <span class="text-warning"><?= str_repeat('★', max(1, min(5, (int)$rev['rating']))) ?></span>
                                            </div>
                                            <p class="mb-0"><?= e($rev['comment']) ?></p>
                                            <?php if (!empty($rev['created_at'])): ?>
                                            <div class="tl-vehicle-review-date"><?= e(format_dt($rev['created_at'], 'd M Y')) ?></div>
                                            <?php endif; ?>
                                        </article>
                                        <?php endforeach; ?>
                                    </div>
                                </div>
                                <?php endforeach; ?>
                            </div>
                            <?php if (count($reviewSlides) > 1): ?>
                            <div class="carousel-indicators tl-vehicle-review-dots">
                                <?php foreach ($reviewSlides as $dotIdx => $_): ?>
                                <button type="button" data-bs-target="#tlVehicleReviewCarousel" data-bs-slide-to="<?= (int)$dotIdx ?>" class="<?= $dotIdx === 0 ? 'active' : '' ?>" aria-label="Review set <?= (int)$dotIdx + 1 ?>" <?= $dotIdx === 0 ? 'aria-current="true"' : '' ?>></button>
                                <?php endforeach; ?>
                            </div>
                            <?php endif; ?>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <div class="col-lg-5">
                <div class="tl-booking-card sticky-top">
                    <div class="tl-booking-card-head">
                        <span class="tl-eyebrow mb-1">Server-verified pricing</span>
                        <h2 class="tl-booking-title">Reserve or Request Quote</h2>
                        <p class="tl-booking-lead mb-0">Live LKR breakdown updates as you change dates, extras, and promo codes.</p>
                    </div>

                    <form method="POST" id="bookingCalcForm" class="tl-booking-form">
                        <?= csrf_field() ?>
                        <input type="hidden" name="vehicle_id" value="<?= (int)$v['id'] ?>">

                        <div class="tl-booking-section">
                            <label class="form-label small fw-semibold">Service Mode</label>
                            <select name="service_mode" id="calcMode" class="form-select">
                                <?php if ($v['self_drive_allowed']): ?><option value="self_drive" <?= $defaultMode === 'self_drive' ? 'selected' : '' ?>>Self-Drive Rental</option><?php endif; ?>
                                <?php if ($v['with_driver_allowed']): ?><option value="with_driver" <?= $defaultMode === 'with_driver' ? 'selected' : '' ?>>With Professional Driver</option><?php endif; ?>
                                <?php if ($v['with_driver_allowed']): ?><option value="airport_transfer" <?= $defaultMode === 'airport_transfer' ? 'selected' : '' ?>>Airport Transfer</option><?php endif; ?>
                            </select>
                        </div>

                        <div class="tl-booking-section">
                            <div class="row g-2">
                                <div class="col-6">
                                    <label class="form-label small fw-semibold">Pickup</label>
                                    <input type="text" name="pickup_location" class="form-control form-control-sm" data-tl-suggest autocomplete="off" value="<?= e($v['base_location']) ?>" required>
                                </div>
                                <div class="col-6">
                                    <label class="form-label small fw-semibold">Drop-off</label>
                                    <input type="text" name="dropoff_location" class="form-control form-control-sm" data-tl-suggest autocomplete="off" value="<?= e($v['base_location']) ?>" required>
                                </div>
                                <div class="col-6">
                                    <label class="form-label small fw-semibold">Pickup Date/Time</label>
                                    <input type="datetime-local" name="start_datetime" id="calcStart" class="form-control form-control-sm" value="<?= date('Y-m-d\T09:00', strtotime('+2 days')) ?>" required>
                                </div>
                                <div class="col-6">
                                    <label class="form-label small fw-semibold">Return Date/Time</label>
                                    <input type="datetime-local" name="end_datetime" id="calcEnd" class="form-control form-control-sm" value="<?= date('Y-m-d\T09:00', strtotime('+4 days')) ?>" required>
                                </div>
                                <div class="col-6">
                                    <label class="form-label small fw-semibold">Est. Distance (km)</label>
                                    <input type="number" name="estimated_km" id="calcKm" class="form-control form-control-sm" value="200" min="10">
                                </div>
                                <div class="col-6">
                                    <label class="form-label small fw-semibold">Passengers</label>
                                    <input type="number" name="passenger_count" class="form-control form-control-sm" value="2" min="1" max="<?= (int)$v['passenger_capacity'] ?>">
                                </div>
                            </div>
                        </div>

                        <?php if ($extras): ?>
                        <div class="tl-booking-section">
                            <label class="form-label small fw-semibold">Optional Extras</label>
                            <div class="tl-booking-extras">
                                <?php foreach ($extras as $ex): ?>
                                <label class="tl-booking-extra" for="ex<?= (int)$ex['id'] ?>">
                                    <input class="form-check-input calc-trigger" type="checkbox" name="extra_ids[]" value="<?= (int)$ex['id'] ?>" id="ex<?= (int)$ex['id'] ?>">
                                    <span>
                                        <strong><?= e($ex['name']) ?></strong>
                                        <small><?= e(format_lkr($ex['price'])) ?> / <?= $ex['pricing_unit'] === 'per_day' ? 'day' : 'trip' ?></small>
                                    </span>
                                </label>
                                <?php endforeach; ?>
                            </div>
                        </div>
                        <?php endif; ?>

                        <div class="tl-booking-section">
                            <div class="row g-2">
                                <div class="col-6">
                                    <label class="tl-booking-check" for="calcDel">
                                        <input class="form-check-input calc-trigger" type="checkbox" name="delivery_required" id="calcDel">
                                        <span>Deliver vehicle</span>
                                    </label>
                                </div>
                                <div class="col-6">
                                    <label class="tl-booking-check" for="calcCol">
                                        <input class="form-check-input calc-trigger" type="checkbox" name="collection_required" id="calcCol">
                                        <span>Collect vehicle</span>
                                    </label>
                                </div>
                            </div>
                        </div>

                        <div class="tl-booking-section">
                            <label class="form-label small fw-semibold">Promo Code</label>
                            <div class="input-group input-group-sm">
                                <input type="text" name="promo_code" id="calcPromo" class="form-control" placeholder="e.g. LANKA10">
                                <button class="btn btn-outline-secondary" type="button" id="applyPromoBtn">Apply</button>
                            </div>
                        </div>

                        <div class="tl-price-box" id="priceBreakdownBox">
                            <div class="tl-price-row"><span>Duration</span><strong id="pbDays">-</strong></div>
                            <div class="tl-price-row"><span>Base Rental</span><span id="pbBase">-</span></div>
                            <div class="tl-price-row"><span>Fuel &amp; Driver</span><span id="pbDriver">-</span></div>
                            <div class="tl-price-row"><span>Extras &amp; Delivery</span><span id="pbExtras">-</span></div>
                            <div class="tl-price-row is-discount"><span>Discount</span><span id="pbDiscount">-</span></div>
                            <div class="tl-price-row"><span>Security Deposit</span><span id="pbDeposit">-</span></div>
                            <div class="tl-price-total"><span>Total Payable</span><strong id="pbTotal">Calculating...</strong></div>
                            <div class="tl-price-row is-muted"><span>Minimum Advance</span><span id="pbAdvance">-</span></div>
                            <div class="mt-2" id="pbAvailBadge"></div>
                        </div>

                        <div class="tl-booking-section">
                            <label class="form-label small fw-semibold">Payment Option</label>
                            <select name="payment_option" class="form-select form-select-sm">
                                <option value="full">Pay Full Amount Now</option>
                                <option value="advance">Pay Minimum Advance Deposit</option>
                            </select>
                        </div>

                        <div class="tl-booking-section">
                            <textarea name="notes" rows="2" class="form-control form-control-sm" placeholder="Special requirements or flight number (optional)"></textarea>
                        </div>

                        <label class="tl-booking-check mb-3" for="acceptRentCond">
                            <input class="form-check-input" type="checkbox" required id="acceptRentCond">
                            <span>I accept TransportLanka <a href="<?= e(url('terms.php')) ?>" target="_blank" rel="noopener">rental conditions &amp; cancellation policy</a>.</span>
                        </label>

                        <div class="d-grid gap-2">
                            <button type="submit" name="booking_action" value="instant" class="btn btn-tl-teal fw-bold">
                                <i class="fa-solid fa-bolt me-1"></i><?= e(__('btn.book_now')) ?>
                            </button>
                            <button type="submit" name="booking_action" value="inquiry" class="btn btn-outline-secondary btn-sm">
                                <i class="fa-solid fa-file-invoice me-1"></i><?= e(__('btn.request_quote')) ?> (Custom Itinerary)
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="tlVehicleReviewModal" tabindex="-1" aria-labelledby="tlVehicleReviewModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content border-0 shadow-lg tl-review-modal">
            <div class="modal-header border-0 pb-0">
                <div>
                    <span class="tl-eyebrow">Vehicle Feedback</span>
                    <h5 class="modal-title fw-bold mb-0" id="tlVehicleReviewModalLabel">Write a review</h5>
                    <p class="small text-muted mb-0 mt-1"><?= e($v['title']) ?></p>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body pt-3">
                <form method="POST" class="row g-3">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="submit_vehicle_review">
                    <input type="hidden" name="vehicle_id" value="<?= (int)$v['id'] ?>">
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Your name</label>
                        <input type="text" name="author_name" class="form-control" maxlength="120" required
                               value="<?= e($viewer['full_name'] ?? '') ?>" placeholder="Full name or business">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Location</label>
                        <input type="text" name="author_location" class="form-control" maxlength="120" placeholder="Colombo, Galle, UK...">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Rating</label>
                        <select name="rating" class="form-select" required>
                            <option value="5">★★★★★ Excellent</option>
                            <option value="4">★★★★☆ Great</option>
                            <option value="3">★★★☆☆ Good</option>
                            <option value="2">★★☆☆☆ Fair</option>
                            <option value="1">★☆☆☆☆ Poor</option>
                        </select>
                    </div>
                    <div class="col-12">
                        <label class="form-label small fw-semibold">Your review</label>
                        <textarea name="comment" class="form-control" rows="4" maxlength="600" required placeholder="Share your rental experience with this vehicle (min 20 characters)"></textarea>
                    </div>
                    <div class="col-12 d-flex gap-2 justify-content-end">
                        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-tl-primary">Publish review</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
<script>
document.addEventListener('DOMContentLoaded', function () {
    function refreshQuote() {
        const extraIds = Array.from(document.querySelectorAll('input[name="extra_ids[]"]:checked')).map(el => el.value);
        $.ajax({
            url: '<?= e(url('api/pricing.php')) ?>',
            method: 'POST',
            data: {
                vehicle_id: <?= (int)$v['id'] ?>,
                service_mode: $('#calcMode').val(),
                start_datetime: $('#calcStart').val(),
                end_datetime: $('#calcEnd').val(),
                estimated_km: $('#calcKm').val(),
                promo_code: $('#calcPromo').val(),
                delivery_required: $('#calcDel').is(':checked') ? 1 : 0,
                collection_required: $('#calcCol').is(':checked') ? 1 : 0,
                extra_ids: extraIds
            },
            success: function (res) {
                if (!res.success) return;
                const d = res.pricing;
                $('#pbDays').text(d.days + ' Day(s) (' + d.included_km + ' km incl.)');
                $('#pbBase').text(res.formatted.base_rental);
                $('#pbDriver').text(res.formatted.fuel_driver);
                $('#pbExtras').text(res.formatted.extras_delivery);
                $('#pbDiscount').text('- ' + res.formatted.discount);
                $('#pbDeposit').text(res.formatted.deposit);
                $('#pbTotal').text(res.formatted.total);
                $('#pbAdvance').text(res.formatted.advance);
                $('#pbAvailBadge').html(res.available
                    ? '<span class="badge bg-success w-100 py-2"><i class="fa-solid fa-check me-1"></i>Available for Selected Dates</span>'
                    : '<span class="badge bg-danger w-100 py-2"><i class="fa-solid fa-xmark me-1"></i>Dates Unavailable (Conflict)</span>');
            }
        });
    }
    $('#calcMode, #calcStart, #calcEnd, #calcKm, .calc-trigger').on('change', refreshQuote);
    $('#applyPromoBtn').on('click', refreshQuote);
    refreshQuote();
});
</script>
<?php require __DIR__ . '/includes/footer.php'; ?>
