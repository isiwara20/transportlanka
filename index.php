<?php
declare(strict_types=1);
require_once __DIR__ . '/app/bootstrap.php';

$pdo = db();

$pdo->exec(
    "CREATE TABLE IF NOT EXISTS `testimonials` (
      `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
      `author_name` VARCHAR(120) NOT NULL,
      `author_location` VARCHAR(120) NULL,
      `rating` TINYINT UNSIGNED NOT NULL DEFAULT 5,
      `comment` VARCHAR(600) NOT NULL,
      `is_published` TINYINT(1) NOT NULL DEFAULT 1,
      `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
      PRIMARY KEY (`id`),
      KEY `idx_tm_pub` (`is_published`, `created_at`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'submit_testimonial') {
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
            'INSERT INTO testimonials (author_name, author_location, rating, comment, is_published)
             VALUES (?,?,?,?,1)'
        )->execute([$name, $location !== '' ? $location : null, $rating, $comment]);
        flash_set('success', 'Thanks! Your review is now live on the homepage.');
    } catch (Throwable $e) {
        flash_set('danger', $e->getMessage());
    }
    redirect('index.php#testimonials');
}

$categories = $pdo->query(
    'SELECT vc.*,
      (SELECT COUNT(*) FROM vehicles v WHERE v.category_id = vc.id AND v.admin_approved = 1) AS vehicle_count,
      (SELECT v.primary_image FROM vehicles v
        WHERE v.category_id = vc.id AND v.admin_approved = 1
        ORDER BY v.is_featured DESC, v.rating_avg DESC, v.id ASC LIMIT 1) AS category_image
     FROM vehicle_categories vc
     WHERE vc.is_active = 1
     ORDER BY vc.sort_order ASC
     LIMIT 8'
)->fetchAll();

$featuredVehicles = $pdo->query(
    'SELECT v.*, vc.name AS category_name, vc.base_daily_rate, sp.business_name
     FROM vehicles v
     INNER JOIN vehicle_categories vc ON vc.id = v.category_id
     INNER JOIN supplier_profiles sp ON sp.id = v.supplier_id
     WHERE v.admin_approved = 1 AND v.availability_status = "available"
     ORDER BY v.is_featured DESC, v.rating_avg DESC LIMIT 6'
)->fetchAll();

$suppliers = $pdo->query(
    'SELECT * FROM supplier_profiles
     WHERE kyc_status = "verified" AND is_recommended = 1
     ORDER BY rating_avg DESC, total_completed_jobs DESC'
)->fetchAll();
$supplierSlides = array_chunk($suppliers, 5);
$offers = $pdo->query(
    'SELECT * FROM promotions
     WHERE is_active = 1 AND valid_until >= CURDATE()
     ORDER BY id DESC LIMIT 3'
)->fetchAll();
$routes = $pdo->query(
    'SELECT rt.*, v.title AS vehicle_title, sp.business_name,
     (SELECT COUNT(*) FROM seat_inventory si WHERE si.route_trip_id = rt.id AND si.status = "available") AS seats_left
     FROM route_trips rt
     INNER JOIN vehicles v ON v.id = rt.vehicle_id
     INNER JOIN supplier_profiles sp ON sp.id = rt.supplier_id
     WHERE rt.status IN ("approved","boarding") ORDER BY rt.departure_datetime ASC LIMIT 3'
)->fetchAll();

$totalApprovedVehicles = (int)$pdo->query('SELECT COUNT(*) FROM vehicles WHERE admin_approved = 1')->fetchColumn();
$totalVerifiedSuppliers = (int)$pdo->query('SELECT COUNT(*) FROM supplier_profiles WHERE kyc_status = "verified"')->fetchColumn();

$testimonials = $pdo->query(
    'SELECT * FROM testimonials WHERE is_published = 1 ORDER BY created_at DESC, id DESC LIMIT 24'
)->fetchAll();
if (!$testimonials) {
    $seedQuotes = [
        ['Ruwan Silva', 'Colombo', 5, 'Booked a Toyota Axio Hybrid from Colombo Fort for 3 days. Pricing breakdown in LKR was exact and deposit refund was smooth.'],
        ['Ceylon Voyages & Hotels', 'Colombo 07', 5, 'Our boutique hotel outsources all BIA airport transfers through the Agency Marketplace. Suppliers are vetted and punctual.'],
        ['Kavitha Rajendran', 'Jaffna', 5, 'Reserved window seats on the Colombo–Kandy express shuttle in 60 seconds and boarded directly with the QR ticket.'],
        ['Nimesha Perera', 'Kandy', 5, 'Chauffeur tour to Sigiriya was perfectly timed. Transparent fuel and bata charges — no surprise add-ons.'],
        ['Daniel Wright', 'United Kingdom', 5, 'Airport pickup at BIA was waiting with my name board. Clean SUV and professional English-speaking driver.'],
        ['Amaya Fernando', 'Galle', 4, 'Self-drive to Mirissa for a weekend. Easy collection in Galle and clear excess-km rates.'],
        ['Hotel Serendib South', 'Unawatuna', 5, 'We push guest transfers through TransportLanka daily. Settlements are clear and partners show up on time.'],
        ['Tharindu Jayasuriya', 'Negombo', 5, 'Long-term hybrid hire for my office commute. Monthly package saved us compared with ad-hoc rentals.'],
    ];
    $ins = $pdo->prepare(
        'INSERT INTO testimonials (author_name, author_location, rating, comment, is_published) VALUES (?,?,?,?,1)'
    );
    foreach ($seedQuotes as $sq) {
        $ins->execute($sq);
    }
    $testimonials = $pdo->query(
        'SELECT * FROM testimonials WHERE is_published = 1 ORDER BY created_at DESC, id DESC LIMIT 24'
    )->fetchAll();
}
$testimonialSlides = array_chunk($testimonials, 3);

$bannerSlides = [];
try {
    $bannerSlides = $pdo->query(
        'SELECT * FROM home_banners WHERE is_active = 1 ORDER BY sort_order ASC, id ASC'
    )->fetchAll();
} catch (Throwable $e) {
    $bannerSlides = [];
}

if (!$bannerSlides) {
    $bannerSlides = [
        [
            'media_type' => 'image',
            'media_path' => 'assets/images/banners/banner-coast.jpg',
            'poster_path' => null,
            'badge' => 'One Island. Every Journey.',
            'title' => 'Rent, Ride & Explore Sri Lanka',
            'subtitle' => 'Self-drive, chauffeur tours, airport transfers and shared seats with clear LKR pricing.',
            'cta_primary_label' => __('nav.self_drive'),
            'cta_primary_url' => 'self-drive.php',
            'cta_secondary_label' => __('nav.shared_routes'),
            'cta_secondary_url' => 'shared-routes.php',
        ],
        [
            'media_type' => 'image',
            'media_path' => 'assets/images/banners/banner-hills.jpg',
            'poster_path' => null,
            'badge' => 'Upcountry chauffeur tours',
            'title' => 'Travel Kandy, Ella & Galle',
            'subtitle' => 'Verified chauffeurs, fuel-aware quotes and highway transfers with no hidden surcharges.',
            'cta_primary_label' => 'With Driver',
            'cta_primary_url' => 'with-driver.php',
            'cta_secondary_label' => 'Airport Transfers',
            'cta_secondary_url' => 'airport-transfers.php',
        ],
        [
            'media_type' => 'image',
            'media_path' => 'assets/images/banners/banner-city.jpg',
            'poster_path' => null,
            'badge' => 'TransportLanka.com',
            'title' => 'Luxury Saloons & Intercity Seats',
            'subtitle' => 'Book bridal fleets, agency hires or exact seats with instant QR boarding passes.',
            'cta_primary_label' => 'Shared Routes',
            'cta_primary_url' => 'shared-routes.php',
            'cta_secondary_label' => 'Wedding & VIP',
            'cta_secondary_url' => 'wedding-vip.php',
        ],
    ];
}

/** Hero copy limits so text stays fully readable in the fixed banner height. */
const TL_BANNER_BADGE_WORDS = 8;
const TL_BANNER_TITLE_WORDS = 10;
const TL_BANNER_SUBTITLE_WORDS = 18;

$pageTitle = APP_NAME . ' — ' . __('site.tagline');
$bodyClass = 'page-home';
$extraCss = ['css/home.css'];
$extraJs = ['js/home.js'];
$firstHero = $bannerSlides[0] ?? null;
$preloadHero = null;
if ($firstHero && (($firstHero['media_type'] ?? 'image') !== 'video')) {
    $preloadHero = (string)($firstHero['media_path'] ?? '');
}
require __DIR__ . '/includes/header.php';
?>

<main class="tl-home">
<!-- CINEMATIC HERO -->
<?php
$heroHasVideo = false;
foreach ($bannerSlides as $slCheck) {
    if (($slCheck['media_type'] ?? 'image') === 'video') {
        $heroHasVideo = true;
        break;
    }
}
$heroClipSeconds = 7;
?>
<div id="tlHeroCarousel"
     class="carousel slide carousel-fade tl-hero-carousel"
     data-bs-ride="<?= $heroHasVideo ? 'false' : 'carousel' ?>"
     data-bs-interval="<?= $heroHasVideo ? 'false' : '6500' ?>"
     data-bs-pause="hover"
     data-tl-hero-clip="<?= (int)$heroClipSeconds ?>">
    <?php if (count($bannerSlides) > 1): ?>
    <div class="carousel-indicators">
        <?php foreach ($bannerSlides as $idx => $sl): ?>
        <button type="button" data-bs-target="#tlHeroCarousel" data-bs-slide-to="<?= $idx ?>" class="<?= $idx === 0 ? 'active' : '' ?>" aria-label="Slide <?= $idx + 1 ?>"></button>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>

    <div class="carousel-inner">
        <?php foreach ($bannerSlides as $idx => $sl):
            $isVideo = ($sl['media_type'] ?? 'image') === 'video';
            $mediaPath = (string)($sl['media_path'] ?? '');
            $posterPath = (string)($sl['poster_path'] ?? '');
            $mediaUrl = $mediaPath !== '' ? url($mediaPath) : '';
            $videoType = str_ends_with(strtolower($mediaPath), '.webm') ? 'video/webm' : 'video/mp4';
        ?>
        <div class="carousel-item <?= $idx === 0 ? 'active' : '' ?>" data-tl-slide-type="<?= $isVideo ? 'video' : 'image' ?>">
            <div class="tl-hero-slide">
                <?php if ($isVideo): ?>
                <?php
                    // iOS Safari: muted + playsinline + src on <video> (not only <source>) for reliable autoplay.
                    $videoAttrs = 'class="tl-hero-slide-media tl-hero-slide-video"'
                        . ' muted defaultMuted playsinline webkit-playsinline'
                        . ' preload="' . ($idx === 0 ? 'auto' : 'metadata') . '"'
                        . ' data-tl-video-src="' . e($mediaUrl) . '"'
                        . ' data-tl-video-type="' . e($videoType) . '"';
                    if ($posterPath !== '') {
                        $videoAttrs .= ' poster="' . e(url($posterPath)) . '"';
                    }
                    if ($idx === 0 && $mediaUrl !== '') {
                        $videoAttrs .= ' src="' . e($mediaUrl) . '" autoplay';
                    }
                ?>
                <video <?= $videoAttrs ?>></video>
                <?php elseif ($idx === 0): ?>
                <div class="tl-hero-slide-media tl-hero-slide-bg" style="background-image:url('<?= e($mediaUrl) ?>');"></div>
                <?php else: ?>
                <div class="tl-hero-slide-media tl-hero-slide-bg" data-tl-bg="<?= e($mediaUrl) ?>"></div>
                <?php endif; ?>
                <div class="tl-hero-orbs" aria-hidden="true">
                    <span class="tl-hero-orb o1"></span>
                    <span class="tl-hero-orb o2"></span>
                </div>
                <div class="container tl-hero-content">
                    <div class="tl-hero-copy">
                        <h1 class="display-5 fw-bold tl-hero-title"><?= e(limit_words((string)$sl['title'], TL_BANNER_TITLE_WORDS)) ?></h1>
                        <p class="lead text-white-50 tl-hero-subtitle"><?= e(limit_words((string)($sl['subtitle'] ?? ''), TL_BANNER_SUBTITLE_WORDS) ?: ' ') ?></p>
                        <div class="d-flex flex-wrap gap-3">
                            <?php if (!empty($sl['cta_primary_label']) && !empty($sl['cta_primary_url'])): ?>
                            <a href="<?= e(url($sl['cta_primary_url'])) ?>" class="btn btn-tl-amber btn-lg px-4 shadow-sm">
                                <?= e($sl['cta_primary_label']) ?> <i class="fa-solid fa-arrow-right ms-2"></i>
                            </a>
                            <?php endif; ?>
                            <?php if (!empty($sl['cta_secondary_label']) && !empty($sl['cta_secondary_url'])): ?>
                            <a href="<?= e(url($sl['cta_secondary_url'])) ?>" class="btn btn-outline-light btn-lg px-4">
                                <?= e($sl['cta_secondary_label']) ?>
                            </a>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
    </div>

    <?php if (count($bannerSlides) > 1): ?>
    <button class="carousel-control-prev" type="button" data-bs-target="#tlHeroCarousel" data-bs-slide="prev" aria-label="Previous Banner">
        <span class="hero-nav-btn"><i class="fa-solid fa-chevron-left"></i></span>
    </button>
    <button class="carousel-control-next" type="button" data-bs-target="#tlHeroCarousel" data-bs-slide="next" aria-label="Next Banner">
        <span class="hero-nav-btn"><i class="fa-solid fa-chevron-right"></i></span>
    </button>
    <?php endif; ?>
</div>
<?php if ($heroHasVideo): ?>
<script>
/* Immediate iOS/Safari hero kickstart — must not wait for deferred home.js */
(function () {
  var v = document.querySelector('#tlHeroCarousel .carousel-item.active video.tl-hero-slide-video');
  if (!v) return;
  var src = v.getAttribute('src') || v.getAttribute('data-tl-video-src') || '';
  try {
    v.muted = true;
    v.defaultMuted = true;
    v.playsInline = true;
    v.setAttribute('muted', '');
    v.setAttribute('playsinline', '');
    v.setAttribute('webkit-playsinline', '');
    if (src && v.getAttribute('src') !== src) {
      v.setAttribute('src', src);
      v.load();
    }
  } catch (e) {}
  function tryPlay() {
    try {
      v.muted = true;
      v.playsInline = true;
    } catch (e) {}
    var p = v.play();
    if (p && typeof p.catch === 'function') p.catch(function () {});
  }
  tryPlay();
  ['loadedmetadata', 'loadeddata', 'canplay', 'canplaythrough'].forEach(function (evt) {
    v.addEventListener(evt, tryPlay, { once: true });
  });
  document.addEventListener('touchstart', tryPlay, { once: true, passive: true });
  document.addEventListener('visibilitychange', function () {
    if (!document.hidden && v.paused) tryPlay();
  });
  window.addEventListener('pageshow', function (ev) {
    if (ev.persisted || v.paused) tryPlay();
  });
})();
</script>
<?php endif; ?>

<!-- SEARCH DOCK -->
<div class="container tl-home-search-wrap">
    <div class="tl-search-box">
        <div class="mb-3">
            <ul class="nav nav-pills tl-search-tabs gap-2 flex-wrap" id="heroSearchTabs" role="tablist">
                <li class="nav-item"><button class="nav-link active" data-bs-toggle="pill" data-bs-target="#tabSelfDrive" type="button"><i class="fa-solid fa-key me-1"></i>Self Drive</button></li>
                <li class="nav-item"><button class="nav-link" data-bs-toggle="pill" data-bs-target="#tabWithDriver" type="button"><i class="fa-solid fa-user-tie me-1"></i>With Driver</button></li>
                <li class="nav-item"><button class="nav-link" data-bs-toggle="pill" data-bs-target="#tabAirport" type="button"><i class="fa-solid fa-plane-arrival me-1"></i>Airport Transfer</button></li>
                <li class="nav-item"><button class="nav-link" data-bs-toggle="pill" data-bs-target="#tabWedding" type="button"><i class="fa-solid fa-heart me-1"></i>Wedding</button></li>
                <li class="nav-item"><button class="nav-link" data-bs-toggle="pill" data-bs-target="#tabSharedSeats" type="button"><i class="fa-solid fa-chair me-1"></i>Shared Seats</button></li>
                <li class="nav-item"><button class="nav-link" data-bs-toggle="pill" data-bs-target="#tabRecovery" type="button"><i class="fa-solid fa-truck-pickup me-1"></i>Recovery</button></li>
                <li class="nav-item"><button class="nav-link" data-bs-toggle="pill" data-bs-target="#tabDelivery" type="button"><i class="fa-solid fa-truck me-1"></i>Delivery</button></li>
            </ul>
        </div>

        <div class="tab-content">
            <div class="tab-pane fade show active" id="tabSelfDrive">
                <form action="<?= e(url('self-drive.php')) ?>" method="GET" class="row g-3 align-items-end" data-tl-search="self_drive">
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold"><i class="fa-solid fa-location-dot text-info me-1"></i><?= e(__('search.pickup')) ?></label>
                        <input type="text" name="location" class="form-control tl-field" data-tl-suggest autocomplete="off" placeholder="Colombo, Kandy, Negombo..." value="Colombo" required>
                    </div>
                    <div class="col-md-3 d-none tl-diff-drop-wrap">
                        <label class="form-label small fw-semibold"><i class="fa-solid fa-flag-checkered text-warning me-1"></i>Drop Location</label>
                        <input type="text" name="dropoff" class="form-control tl-field" data-tl-suggest autocomplete="off" placeholder="Drop-off city or address">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold"><i class="fa-regular fa-calendar me-1 text-info"></i><?= e(__('search.pickup_date')) ?></label>
                        <input type="datetime-local" name="start" class="form-control tl-field" value="<?= date('Y-m-d\T09:00', strtotime('+1 day')) ?>">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold"><i class="fa-regular fa-calendar-check me-1 text-info"></i><?= e(__('search.return_date')) ?></label>
                        <input type="datetime-local" name="end" class="form-control tl-field" value="<?= date('Y-m-d\T09:00', strtotime('+3 days')) ?>">
                    </div>
                    <div class="col-md-3">
                        <button type="submit" class="btn btn-tl-teal w-100 py-2 fw-bold"><i class="fa-solid fa-magnifying-glass me-1"></i><?= e(__('search.btn')) ?></button>
                    </div>
                    <div class="col-12 pt-0">
                        <div class="form-check">
                            <input class="form-check-input tl-diff-drop-toggle" type="checkbox" id="diffDropSelfDrive">
                            <label class="form-check-label small text-muted" for="diffDropSelfDrive">Different drop location</label>
                        </div>
                    </div>
                </form>
            </div>
            <div class="tab-pane fade" id="tabWithDriver">
                <form action="<?= e(url('with-driver.php')) ?>" method="GET" class="row g-3 align-items-end" data-tl-search="with_driver">
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold"><i class="fa-solid fa-location-dot text-info me-1"></i><?= e(__('search.pickup')) ?></label>
                        <input type="text" name="location" class="form-control tl-field" data-tl-suggest autocomplete="off" placeholder="Colombo / Galle / Kandy" value="Colombo" required>
                    </div>
                    <div class="col-md-3 d-none tl-diff-drop-wrap">
                        <label class="form-label small fw-semibold"><i class="fa-solid fa-flag-checkered text-warning me-1"></i>Drop Location</label>
                        <input type="text" name="dropoff" class="form-control tl-field" data-tl-suggest autocomplete="off" placeholder="Ella, Sigiriya, Yala...">
                    </div>
                    <div class="col-md-2">
                        <label class="form-label small fw-semibold"><?= e(__('search.passengers')) ?></label>
                        <input type="number" name="passengers" min="1" max="54" value="4" class="form-control tl-field">
                    </div>
                    <div class="col-md-2">
                        <label class="form-label small fw-semibold">Start Date</label>
                        <input type="date" name="start" class="form-control tl-field" value="<?= date('Y-m-d', strtotime('+2 days')) ?>">
                    </div>
                    <div class="col-md-2">
                        <button type="submit" class="btn btn-tl-primary w-100 py-2 fw-bold">Find Fleet</button>
                    </div>
                    <div class="col-12 pt-0">
                        <div class="form-check">
                            <input class="form-check-input tl-diff-drop-toggle" type="checkbox" id="diffDropDriver">
                            <label class="form-check-label small text-muted" for="diffDropDriver">Different drop location</label>
                        </div>
                    </div>
                </form>
            </div>
            <div class="tab-pane fade" id="tabAirport">
                <form action="<?= e(url('airport-transfers.php')) ?>" method="GET" class="row g-3 align-items-end" data-tl-search="airport">
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold">Airport</label>
                        <select name="airport" class="form-select tl-field">
                            <option value="BIA">Bandaranaike Intl (BIA / CMB)</option>
                            <option value="HRI">Mattala Rajapaksa (HRI)</option>
                            <option value="RML">Ratmalana Domestic (RML)</option>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold">Destination Hotel / City</label>
                        <input type="text" name="destination" class="form-control tl-field" data-tl-suggest autocomplete="off" placeholder="Colombo 03, Galle, Kandy..." required>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold">Arrival / Flight Time</label>
                        <input type="datetime-local" name="start" class="form-control tl-field" value="<?= date('Y-m-d\T10:30', strtotime('+1 day')) ?>">
                    </div>
                    <div class="col-md-3">
                        <button type="submit" class="btn btn-tl-amber w-100 py-2 fw-bold">Check Transfer Rates</button>
                    </div>
                </form>
            </div>
            <div class="tab-pane fade" id="tabWedding">
                <form action="<?= e(url('wedding-vip.php')) ?>" method="GET" class="row g-3 align-items-end" data-tl-search="wedding">
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold"><i class="fa-solid fa-location-dot text-info me-1"></i><?= e(__('search.pickup')) ?></label>
                        <input type="text" name="location" class="form-control tl-field" data-tl-suggest autocomplete="off" placeholder="Colombo, Kandy, Galle..." value="Colombo" required>
                    </div>
                    <div class="col-md-3 d-none tl-diff-drop-wrap">
                        <label class="form-label small fw-semibold"><i class="fa-solid fa-flag-checkered text-warning me-1"></i>Drop Location</label>
                        <input type="text" name="dropoff" class="form-control tl-field" data-tl-suggest autocomplete="off" placeholder="Hotel / Reception venue">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold">Event Date &amp; Time</label>
                        <input type="datetime-local" name="start" class="form-control tl-field" value="<?= date('Y-m-d\T09:00', strtotime('+7 days')) ?>">
                    </div>
                    <div class="col-md-3">
                        <button type="submit" class="btn btn-tl-teal w-100 py-2 fw-bold"><i class="fa-solid fa-heart me-1"></i>Browse Bridal Fleet</button>
                    </div>
                    <div class="col-12 pt-0">
                        <div class="form-check">
                            <input class="form-check-input tl-diff-drop-toggle" type="checkbox" id="diffDropWedding">
                            <label class="form-check-label small text-muted" for="diffDropWedding">Different drop location</label>
                        </div>
                    </div>
                </form>
            </div>
            <div class="tab-pane fade" id="tabSharedSeats">
                <form action="<?= e(url('shared-routes.php')) ?>" method="GET" class="row g-3 align-items-end" data-tl-search="shared">
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold"><?= e(__('search.origin')) ?></label>
                        <input type="text" name="origin" class="form-control tl-field" data-tl-suggest autocomplete="off" placeholder="Colombo, Kandy..." value="Colombo" required>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold"><?= e(__('search.destination')) ?></label>
                        <input type="text" name="destination" class="form-control tl-field" data-tl-suggest autocomplete="off" placeholder="Kandy, Galle, Matale..." value="Kandy" required>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold"><?= e(__('search.journey_date')) ?></label>
                        <input type="date" name="date" class="form-control tl-field" value="">
                    </div>
                    <div class="col-md-3">
                        <button type="submit" class="btn btn-tl-teal w-100 py-2 fw-bold"><i class="fa-solid fa-chair me-1"></i><?= e(__('btn.select_seats')) ?></button>
                    </div>
                </form>
            </div>
            <div class="tab-pane fade" id="tabRecovery">
                <form action="<?= e(url('self-drive.php')) ?>" method="GET" class="row g-3 align-items-end" data-tl-search="recovery">
                    <input type="hidden" name="category" value="13">
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold"><i class="fa-solid fa-location-dot text-info me-1"></i><?= e(__('search.pickup')) ?></label>
                        <input type="text" name="location" class="form-control tl-field" data-tl-suggest autocomplete="off" placeholder="Breakdown location..." required>
                    </div>
                    <div class="col-md-3 d-none tl-diff-drop-wrap">
                        <label class="form-label small fw-semibold"><i class="fa-solid fa-flag-checkered text-warning me-1"></i>Drop Location</label>
                        <input type="text" name="dropoff" class="form-control tl-field" data-tl-suggest autocomplete="off" placeholder="Service center / home">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold">Dispatch Time</label>
                        <input type="datetime-local" name="start" class="form-control tl-field" value="<?= date('Y-m-d\TH:i') ?>">
                    </div>
                    <div class="col-md-3">
                        <button type="submit" class="btn btn-tl-amber w-100 py-2 fw-bold"><i class="fa-solid fa-truck-pickup me-1"></i>Find Recovery Truck</button>
                    </div>
                    <div class="col-12 pt-0">
                        <div class="form-check">
                            <input class="form-check-input tl-diff-drop-toggle" type="checkbox" id="diffDropRecovery">
                            <label class="form-check-label small text-muted" for="diffDropRecovery">Different drop location</label>
                        </div>
                    </div>
                </form>
            </div>
            <div class="tab-pane fade" id="tabDelivery">
                <form action="<?= e(url('self-drive.php')) ?>" method="GET" class="row g-3 align-items-end" data-tl-search="delivery">
                    <input type="hidden" name="category" value="12">
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold"><i class="fa-solid fa-location-dot text-info me-1"></i><?= e(__('search.pickup')) ?></label>
                        <input type="text" name="location" class="form-control tl-field" data-tl-suggest autocomplete="off" placeholder="Cargo pickup city..." required>
                    </div>
                    <div class="col-md-3 d-none tl-diff-drop-wrap">
                        <label class="form-label small fw-semibold"><i class="fa-solid fa-flag-checkered text-warning me-1"></i>Drop Location</label>
                        <input type="text" name="dropoff" class="form-control tl-field" data-tl-suggest autocomplete="off" placeholder="Delivery destination">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold">Pickup Date &amp; Time</label>
                        <input type="datetime-local" name="start" class="form-control tl-field" value="<?= date('Y-m-d\T09:00', strtotime('+1 day')) ?>">
                    </div>
                    <div class="col-md-3">
                        <button type="submit" class="btn btn-tl-primary w-100 py-2 fw-bold"><i class="fa-solid fa-truck me-1"></i>Find Delivery Truck</button>
                    </div>
                    <div class="col-12 pt-0">
                        <div class="form-check">
                            <input class="form-check-input tl-diff-drop-toggle" type="checkbox" id="diffDropDelivery">
                            <label class="form-check-label small text-muted" for="diffDropDelivery">Different drop location</label>
                        </div>
                    </div>
                </form>
            </div>
        </div>
        <script>
        document.addEventListener('change', function (e) {
            if (!e.target.classList || !e.target.classList.contains('tl-diff-drop-toggle')) return;
            var form = e.target.closest('form');
            if (!form) return;
            var wrap = form.querySelector('.tl-diff-drop-wrap');
            if (!wrap) return;
            wrap.classList.toggle('d-none', !e.target.checked);
            var input = wrap.querySelector('input');
            if (input) {
                input.required = e.target.checked;
                if (e.target.checked) input.focus();
            }
        });
        </script>
    </div>
</div>

<!-- SERVICE MARQUEE -->
<div class="container" data-reveal>
    <div class="tl-marquee" aria-hidden="true">
        <div class="tl-marquee-track">
            <?php
            $chips = [
                ['fa-key', 'Self Drive Hybrids'],
                ['fa-user-tie', 'Chauffeur Tours'],
                ['fa-plane-arrival', 'BIA Airport Transfers'],
                ['fa-chair', 'Shared Route Seats'],
                ['fa-heart', 'Wedding & VIP'],
                ['fa-building', 'Corporate Fleet'],
                ['fa-map-location-dot', 'Island Tours'],
                ['fa-shield-check', 'KYC Verified Partners'],
            ];
            for ($loop = 0; $loop < 2; $loop++):
                foreach ($chips as [$icon, $label]): ?>
            <span class="tl-marquee-chip"><i class="fa-solid <?= e($icon) ?>"></i><?= e($label) ?></span>
            <?php endforeach; endfor; ?>
        </div>
    </div>
</div>

<!-- TRUST -->
<section class="tl-home-trust" data-reveal>
    <div class="container">
        <div class="tl-trust-bar">
            <div class="tl-trust-item">
                <span class="tl-trust-value"><span class="tl-count" data-count="<?= $totalApprovedVehicles ?>">0</span>+</span>
                <span class="tl-trust-label">Inspected fleet</span>
                <span class="tl-trust-note">No double books</span>
            </div>
            <div class="tl-trust-item">
                <span class="tl-trust-value"><span class="tl-count" data-count="<?= $totalVerifiedSuppliers ?>">0</span>+</span>
                <span class="tl-trust-label">KYC partners</span>
                <span class="tl-trust-note">Verified docs</span>
            </div>
            <div class="tl-trust-item">
                <span class="tl-trust-value">LKR</span>
                <span class="tl-trust-label">Escrow pricing</span>
                <span class="tl-trust-note">Verified totals</span>
            </div>
            <div class="tl-trust-item">
                <span class="tl-trust-value">24/7</span>
                <span class="tl-trust-label">Island dispatch</span>
                <span class="tl-trust-note">CMB · KDY · GAL</span>
            </div>
        </div>
    </div>
</section>

<!-- CATEGORIES -->
<section class="tl-home-section tl-categories-section">
    <div class="container">
        <div class="tl-section-head" data-reveal>
            <div>
                <span class="tl-eyebrow">Explore By Class</span>
                <h2 class="tl-section-title">Vehicle Categories</h2>
            </div>
            <a href="<?= e(url('categories.php')) ?>" class="tl-link-arrow">View All 13 Categories <i class="fa-solid fa-arrow-right"></i></a>
        </div>
        <div class="row g-2 g-md-3 tl-home-cat-grid">
            <?php foreach ($categories as $i => $cat): ?>
            <div class="col-6 col-lg-3" data-reveal style="--reveal-delay:<?= (int)($i * 60) ?>ms">
                <a href="<?= e(url('self-drive.php?category=' . (int)$cat['id'])) ?>" class="text-decoration-none h-100 d-block">
                    <div class="tl-bento-cat tl-bento-cat-icon h-100">
                        <?php
                        $slug = $cat['slug'];
                        $class = 'tl-cat-glyph';
                        $size = 'md';
                        require __DIR__ . '/includes/category_icon.php';
                        ?>
                        <div class="tl-bento-cat-body">
                            <div class="tl-bento-cat-top">
                                <div class="fw-bold text-dark tl-bento-cat-name"><?= e($cat['name']) ?></div>
                                <span class="badge bg-light text-dark border tl-bento-cat-live"><?= (int)$cat['vehicle_count'] ?> live</span>
                            </div>
                            <div class="small text-muted tl-bento-cat-rate">From <?= e(format_lkr($cat['base_daily_rate'])) ?>/day</div>
                        </div>
                    </div>
                </a>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- FEATURED -->
<section class="tl-home-section tl-home-band">
    <div class="container">
        <div class="tl-section-head" data-reveal>
            <div>
                <span class="tl-eyebrow">Ready for Instant Reservation</span>
                <h2 class="tl-section-title">Featured Fleet Across Sri Lanka</h2>
            </div>
            <div class="d-flex align-items-center gap-2">
                <?php if (count($featuredVehicles) > 1): ?>
                <div class="tl-supplier-nav d-md-none">
                    <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-target="#tlFeaturedCarousel" data-bs-slide="prev" aria-label="Previous vehicle"><i class="fa-solid fa-chevron-left"></i></button>
                    <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-target="#tlFeaturedCarousel" data-bs-slide="next" aria-label="Next vehicle"><i class="fa-solid fa-chevron-right"></i></button>
                </div>
                <?php endif; ?>
                <a href="<?= e(url('self-drive.php')) ?>" class="btn btn-tl-primary btn-sm rounded-pill px-3">Browse Full Fleet</a>
            </div>
        </div>

        <?php if ($featuredVehicles): ?>
        <div id="tlFeaturedCarousel" class="carousel slide carousel-fade d-md-none tl-mobile-swap" data-bs-ride="false" data-bs-touch="true" data-bs-interval="false">
            <div class="carousel-inner">
                <?php foreach ($featuredVehicles as $i => $v): ?>
                <div class="carousel-item <?= $i === 0 ? 'active' : '' ?>">
                    <?php
                    $vehicleCardBare = true;
                    require __DIR__ . '/includes/vehicle_card.php';
                    ?>
                </div>
                <?php endforeach; ?>
            </div>
            <?php if (count($featuredVehicles) > 1): ?>
            <div class="carousel-indicators tl-mobile-swap-dots">
                <?php foreach ($featuredVehicles as $dotIdx => $_): ?>
                <button type="button" data-bs-target="#tlFeaturedCarousel" data-bs-slide-to="<?= (int)$dotIdx ?>" class="<?= $dotIdx === 0 ? 'active' : '' ?>" aria-label="Vehicle <?= (int)($dotIdx + 1) ?>"></button>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
        </div>

        <div class="row g-3 g-lg-4 tl-home-featured-grid d-none d-md-flex">
            <?php foreach ($featuredVehicles as $i => $v):
                $revealDelay = (int)($i * 70);
                $vehicleColClass = 'col-md-6 col-xl-4';
                require __DIR__ . '/includes/vehicle_card.php';
                unset($revealDelay, $vehicleColClass);
            endforeach; ?>
        </div>
        <?php endif; ?>
    </div>
</section>

<!-- POPULAR DESTINATIONS -->
<section class="tl-home-section">
    <div class="container">
        <div class="tl-section-head" data-reveal>
            <div>
                <span class="tl-eyebrow">Islandwide Network</span>
                <h2 class="tl-section-title">Popular Destinations</h2>
            </div>
            <a href="<?= e(url('tours.php')) ?>" class="tl-link-arrow">Browse tours <i class="fa-solid fa-arrow-right"></i></a>
        </div>

        <div class="tl-popular-chips" data-reveal>
            <?php
            $popularChips = [
                ['airport-transfers.php?airport=BIA&destination=Colombo', 'fa-plane-arrival', 'BIA Airport'],
                ['self-drive.php?location=Colombo', 'fa-key', 'Colombo Self Drive'],
                ['with-driver.php?location=Kandy', 'fa-user-tie', 'Kandy Chauffeur'],
                ['shared-routes.php?origin=Colombo&destination=Galle', 'fa-chair', 'CMB → Galle Seats'],
                ['wedding-vip.php', 'fa-heart', 'Wedding & VIP'],
                ['long-term.php', 'fa-calendar-days', 'Long-Term Hire'],
                ['tours.php', 'fa-map-location-dot', 'Island Tours'],
                ['corporate-rentals.php', 'fa-building', 'Corporate Fleet'],
            ];
            foreach ($popularChips as [$chipUrl, $chipIcon, $chipLabel]): ?>
            <a href="<?= e(url($chipUrl)) ?>" class="tl-popular-chip">
                <i class="fa-solid <?= e($chipIcon) ?>"></i>
                <span><?= e($chipLabel) ?></span>
            </a>
            <?php endforeach; ?>
        </div>

        <div class="row g-3">
            <?php
            $destCards = [
                ['Colombo & BIA', 'Expressway transfers & city hybrids', 'airport-transfers.php?airport=BIA&destination=Colombo', 'assets/images/destinations/colombo.jpg', 'City'],
                ['Kandy Heritage', 'Temple city chauffeur tours', 'with-driver.php?location=Kandy', 'assets/images/destinations/kandy.jpg', 'Hill'],
                ['Galle & South', 'Coastal drives & expressway vans', 'self-drive.php?location=Galle', 'assets/images/destinations/galle.jpg', 'Coast'],
                ['Ella Escapes', 'Nine Arches, hikes & scenic vans', 'with-driver.php?location=Ella', 'assets/images/destinations/ella.jpg', 'Hill'],
                ['Sigiriya Rock', 'Cultural Triangle day tours', 'tours.php', 'assets/images/destinations/sigiriya.jpg', 'Heritage'],
                ['Nuwara Eliya', 'Tea country SUVs & chauffeurs', 'with-driver.php?location=Nuwara%20Eliya', 'assets/images/destinations/nuwara.jpg', 'Tea'],
                ['Trincomalee', 'East coast beaches & transfers', 'self-drive.php?location=Trincomalee', 'assets/images/destinations/trinco.jpg', 'Beach'],
                ['Anuradhapura', 'Ancient city heritage circuits', 'tours.php', 'assets/images/destinations/anuradhapura.jpg', 'Heritage'],
            ];
            foreach ($destCards as $i => [$dt, $ds, $dl, $db, $tag]): ?>
            <div class="col-6 col-md-4 col-xl-3" data-reveal style="--reveal-delay:<?= (int)($i * 50) ?>ms">
                <a href="<?= e(url($dl)) ?>" class="tl-dest-card">
                    <span class="tl-dest-bg" style="background-image:url('<?= e(url($db)) ?>');"></span>
                    <span class="tl-dest-tag"><?= e($tag) ?></span>
                    <h6 class="fw-bold mb-1"><?= e($dt) ?></h6>
                    <div class="small opacity-85"><?= e($ds) ?></div>
                </a>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- SEAT MARKETPLACE -->
<section class="tl-home-section tl-home-band">
    <div class="container">
        <div class="tl-section-head" data-reveal>
            <div>
                <span class="tl-eyebrow">Seat Marketplace</span>
                <h2 class="tl-section-title">Live Shared-Route Shuttles</h2>
            </div>
            <div class="d-flex align-items-center gap-2">
                <?php if (count($routes) > 1): ?>
                <div class="tl-supplier-nav d-md-none">
                    <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-target="#tlMarketCarousel" data-bs-slide="prev" aria-label="Previous shuttle"><i class="fa-solid fa-chevron-left"></i></button>
                    <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-target="#tlMarketCarousel" data-bs-slide="next" aria-label="Next shuttle"><i class="fa-solid fa-chevron-right"></i></button>
                </div>
                <?php endif; ?>
                <a href="<?= e(url('shared-routes.php')) ?>" class="btn btn-sm btn-tl-teal rounded-pill px-3">View all routes</a>
            </div>
        </div>

        <div class="tl-market-quick" data-reveal>
            <?php
            $marketQuick = [
                ['shared-routes.php?origin=Colombo&destination=Kandy', 'Colombo → Kandy'],
                ['shared-routes.php?origin=Colombo&destination=Galle', 'Colombo → Galle'],
                ['shared-routes.php?origin=Colombo&destination=Matara', 'Colombo → Matara'],
                ['shared-routes.php?origin=Negombo&destination=Kandy', 'Negombo → Kandy'],
                ['shared-routes.php?origin=Galle&destination=Colombo', 'Galle → Colombo'],
                ['shared-routes.php?origin=Kandy&destination=Colombo', 'Kandy → Colombo'],
                ['shared-routes.php?origin=Colombo&destination=Ella', 'Colombo → Ella'],
                ['shared-routes.php?origin=Colombo&destination=Anuradhapura', 'Colombo → Anuradhapura'],
            ];
            foreach ($marketQuick as [$mqUrl, $mqLabel]): ?>
            <a href="<?= e(url($mqUrl)) ?>" class="tl-market-chip"><?= e($mqLabel) ?></a>
            <?php endforeach; ?>
        </div>

        <?php if (!$routes): ?>
        <div class="tl-card p-4 text-center text-muted">No live shuttles right now. <a href="<?= e(url('shared-routes.php')) ?>">Browse the seat marketplace</a>.</div>
        <?php else: ?>
        <div id="tlMarketCarousel" class="carousel slide carousel-fade d-md-none tl-mobile-swap" data-bs-ride="false" data-bs-touch="true" data-bs-interval="false">
            <div class="carousel-inner">
                <?php foreach ($routes as $i => $rt): ?>
                <div class="carousel-item <?= $i === 0 ? 'active' : '' ?>">
                    <?php require __DIR__ . '/includes/market_route_card.php'; ?>
                </div>
                <?php endforeach; ?>
            </div>
            <?php if (count($routes) > 1): ?>
            <div class="carousel-indicators tl-mobile-swap-dots">
                <?php foreach ($routes as $dotIdx => $_): ?>
                <button type="button" data-bs-target="#tlMarketCarousel" data-bs-slide-to="<?= (int)$dotIdx ?>" class="<?= $dotIdx === 0 ? 'active' : '' ?>" aria-label="Shuttle <?= (int)($dotIdx + 1) ?>"></button>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
        </div>

        <div class="row g-3 d-none d-md-flex">
            <?php foreach ($routes as $i => $rt): ?>
            <div class="col-md-6 col-xl-4" data-reveal style="--reveal-delay:<?= (int)($i * 60) ?>ms">
                <?php require __DIR__ . '/includes/market_route_card.php'; ?>
            </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
    </div>
</section>

<!-- OFFERS + SUPPLIERS -->
<section class="tl-home-section tl-home-band tl-deals-section">
    <div class="container">
        <div class="tl-deals-grid">
            <div class="tl-deals-promos" data-reveal="left">
                <div class="tl-section-head mb-3">
                    <div>
                        <span class="tl-eyebrow">Save on bookings</span>
                        <h3 class="tl-section-title tl-section-title-sm mb-0">Active Promo Codes</h3>
                    </div>
                    <a href="<?= e(url('offers.php')) ?>" class="tl-link-arrow">All Offers <i class="fa-solid fa-arrow-right"></i></a>
                </div>
                <?php if (!$offers): ?>
                <p class="text-muted small mb-0">No active promo codes right now.</p>
                <?php else: ?>
                <div class="tl-promo-stack">
                    <?php foreach ($offers as $of): ?>
                    <article class="tl-promo-ticket">
                        <div class="tl-promo-ticket-main">
                            <div class="tl-promo-code"><?= e($of['promo_code']) ?></div>
                            <h4 class="tl-promo-title"><?= e($of['title']) ?></h4>
                            <p class="tl-promo-desc"><?= e($of['description']) ?></p>
                        </div>
                        <button type="button" class="tl-promo-copy copy-promo-btn" data-code="<?= e($of['promo_code']) ?>" aria-label="Copy <?= e($of['promo_code']) ?>">
                            <i class="fa-regular fa-copy"></i>
                            <span>Copy</span>
                        </button>
                    </article>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
            </div>

            <div class="tl-deals-suppliers" data-reveal="right">
                <div class="tl-section-head mb-3">
                    <div>
                        <span class="tl-eyebrow">Partner network</span>
                        <h3 class="tl-section-title tl-section-title-sm mb-0">Recommended Verified Suppliers</h3>
                    </div>
                    <?php if (count($supplierSlides) > 1): ?>
                    <div class="tl-supplier-nav">
                        <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-target="#tlSupplierCarousel" data-bs-slide="prev" aria-label="Previous suppliers"><i class="fa-solid fa-chevron-left"></i></button>
                        <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-target="#tlSupplierCarousel" data-bs-slide="next" aria-label="Next suppliers"><i class="fa-solid fa-chevron-right"></i></button>
                    </div>
                    <?php endif; ?>
                </div>
                <?php if (!$supplierSlides): ?>
                <p class="text-muted small mb-0">No recommended suppliers yet.</p>
                <?php else: ?>
                <div id="tlSupplierCarousel" class="carousel slide" data-bs-ride="false" data-bs-interval="false">
                    <div class="carousel-inner">
                        <?php foreach ($supplierSlides as $slideIdx => $slideSuppliers): ?>
                        <div class="carousel-item <?= $slideIdx === 0 ? 'active' : '' ?>">
                            <ul class="tl-supplier-dir">
                                <?php foreach ($slideSuppliers as $sup):
                                    $name = (string)$sup['business_name'];
                                    $parts = preg_split('/\s+/', trim($name)) ?: [];
                                    $initials = '';
                                    foreach (array_slice($parts, 0, 2) as $p) {
                                        $initials .= mb_strtoupper(mb_substr($p, 0, 1));
                                    }
                                    if ($initials === '') {
                                        $initials = 'TL';
                                    }
                                ?>
                                <li class="tl-supplier-row">
                                    <div class="tl-supplier-avatar" aria-hidden="true"><?= e($initials) ?></div>
                                    <div class="tl-supplier-meta">
                                        <div class="tl-supplier-top">
                                            <h4 class="tl-supplier-name"><?= e($name) ?></h4>
                                            <span class="tl-supplier-kyc" title="KYC verified"><i class="fa-solid fa-shield-halved"></i> KYC</span>
                                        </div>
                                        <div class="tl-supplier-sub">
                                            <span><i class="fa-solid fa-location-dot"></i> <?= e($sup['base_city']) ?></span>
                                            <span><i class="fa-solid fa-road"></i> <?= (int)$sup['total_completed_jobs'] ?> trips</span>
                                        </div>
                                    </div>
                                    <div class="tl-supplier-rating">
                                        <i class="fa-solid fa-star"></i>
                                        <strong><?= number_format((float)$sup['rating_avg'], 2) ?></strong>
                                    </div>
                                </li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</section>

<!-- HOW IT WORKS -->
<section class="tl-home-section tl-workflow-section">
    <div class="container">
        <div class="tl-workflow" data-reveal>
            <div class="tl-workflow-intro">
                <span class="tl-eyebrow">Seamless Workflow</span>
                <h2 class="tl-section-title mb-2">How TransportLanka.com Works</h2>
                <p class="tl-workflow-lead mb-0">From search to road — four clear steps, transparent LKR pricing, and support that stays with you.</p>
            </div>
            <ol class="tl-workflow-rail">
                <?php
                $steps = [
                    ['fa-magnifying-glass', 'Search or Inquire', 'Choose self-drive, chauffeur, airport transfer, or shared shuttle seats across 25 districts.'],
                    ['fa-file-invoice', 'Server-Verified Pricing', 'Review itemized LKR daily rates, fuel allowances, deposits, and discounts upfront.'],
                    ['fa-shield-halved', 'Secure Payment & KYC', 'Pay online or via bank transfer with instant receipt, invoice, or QR boarding ticket.'],
                    ['fa-route', 'Travel with Confidence', '24/7 operations support, vehicle replacement guarantee, and escrow deposit refunds.'],
                ];
                foreach ($steps as $i => [$icon, $st, $sd]): ?>
                <li class="tl-workflow-step" data-reveal style="--reveal-delay:<?= (int)($i * 100) ?>ms">
                    <div class="tl-workflow-marker">
                        <span class="tl-workflow-icon" aria-hidden="true"><i class="fa-solid <?= e($icon) ?>"></i></span>
                        <span class="tl-workflow-num"><?= str_pad((string)($i + 1), 2, '0', STR_PAD_LEFT) ?></span>
                    </div>
                    <div class="tl-workflow-body">
                        <h3 class="tl-workflow-title"><?= e($st) ?></h3>
                        <p class="tl-workflow-copy"><?= e($sd) ?></p>
                    </div>
                </li>
                <?php endforeach; ?>
            </ol>
        </div>
    </div>
</section>

<!-- TESTIMONIALS -->
<section class="tl-home-section tl-home-band tl-testimonials-section">
    <div class="container">
        <div id="testimonials" class="tl-testimonials" data-reveal>
            <div class="tl-section-head mb-3">
                <div>
                    <span class="tl-eyebrow">Traveller Voices</span>
                    <h3 class="tl-section-title tl-section-title-sm mb-0">What Customers Say</h3>
                </div>
                <div class="d-flex align-items-center gap-2">
                    <?php if (count($testimonialSlides) > 1): ?>
                    <div class="tl-supplier-nav">
                        <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-target="#tlTestimonialCarousel" data-bs-slide="prev" aria-label="Previous reviews"><i class="fa-solid fa-chevron-left"></i></button>
                        <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-target="#tlTestimonialCarousel" data-bs-slide="next" aria-label="Next reviews"><i class="fa-solid fa-chevron-right"></i></button>
                    </div>
                    <?php endif; ?>
                    <button type="button" class="btn btn-sm btn-tl-teal rounded-pill px-3" data-bs-toggle="modal" data-bs-target="#tlWriteReviewModal">
                        <i class="fa-solid fa-pen me-1"></i>Write a review
                    </button>
                </div>
            </div>

            <?php if (!$testimonialSlides): ?>
            <div class="tl-card p-4 text-muted text-center">Be the first to leave a review.</div>
            <?php else: ?>
            <div id="tlTestimonialCarousel" class="carousel slide carousel-fade" data-bs-ride="carousel" data-bs-interval="7000">
                <div class="carousel-inner">
                    <?php foreach ($testimonialSlides as $slideIdx => $slideQuotes): ?>
                    <div class="carousel-item <?= $slideIdx === 0 ? 'active' : '' ?>">
                        <div class="row g-3 g-md-4">
                            <?php foreach ($slideQuotes as $tm): ?>
                            <div class="col-md-4">
                                <div class="tl-card tl-quote-card h-100">
                                    <div class="tl-quote-mark">“</div>
                                    <div class="text-warning mb-2"><?= str_repeat('★', max(1, min(5, (int)$tm['rating']))) ?></div>
                                    <p class="small text-muted tl-quote-text"><?= e($tm['comment']) ?></p>
                                    <div class="fw-bold small mt-auto">
                                        <?= e($tm['author_name']) ?>
                                        <?php if (!empty($tm['author_location'])): ?>
                                        <span class="text-muted fw-normal"> — <?= e($tm['author_location']) ?></span>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php if (count($testimonialSlides) > 1): ?>
                <div class="carousel-indicators tl-testimonial-dots">
                    <?php foreach ($testimonialSlides as $dotIdx => $_): ?>
                    <button type="button" data-bs-target="#tlTestimonialCarousel" data-bs-slide-to="<?= (int)$dotIdx ?>" class="<?= $dotIdx === 0 ? 'active' : '' ?>" aria-label="Reviews slide <?= (int)($dotIdx + 1) ?>"></button>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
            </div>
            <?php endif; ?>
        </div>
    </div>
</section>

<div class="modal fade" id="tlWriteReviewModal" tabindex="-1" aria-labelledby="tlWriteReviewModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content border-0 shadow-lg tl-review-modal">
            <div class="modal-header border-0 pb-0">
                <div>
                    <span class="tl-eyebrow">Traveller Voices</span>
                    <h5 class="modal-title fw-bold mb-0" id="tlWriteReviewModalLabel">Write a review</h5>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body pt-3">
                <form method="POST" class="row g-3" id="tlWriteReviewForm">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="submit_testimonial">
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Your name</label>
                        <input type="text" name="author_name" class="form-control" maxlength="120" required placeholder="Full name or business">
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
                        <textarea name="comment" class="form-control" rows="4" maxlength="600" required placeholder="Share your booking experience (min 20 characters)"></textarea>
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

<!-- PARTNERS -->
<section class="tl-home-section tl-partner-section pb-5">
    <div class="container">
        <div class="tl-partner-band" data-reveal>
            <div class="tl-partner-intro">
                <span class="tl-eyebrow">Grow with TransportLanka</span>
                <h2 class="tl-section-title mb-2">Partner Pathways</h2>
                <p class="tl-partner-lead mb-0">Whether you run a fleet or book guest transfers — join the same verified marketplace used across Sri Lanka.</p>
            </div>

            <div class="tl-partner-split">
                <article class="tl-partner-path tl-partner-path-fleet" data-reveal="left">
                    <div class="tl-partner-icon" aria-hidden="true"><i class="fa-solid fa-car-side"></i></div>
                    <span class="tl-partner-label">For Vehicle Owners</span>
                    <h3 class="tl-partner-title">Become a Verified Supplier</h3>
                    <p class="tl-partner-copy">List cars, vans, SUVs, or coaches — claim hotel/agency hires and publish shared routes with automated settlements.</p>
                    <ul class="tl-partner-points">
                        <li><i class="fa-solid fa-check"></i> KYC-verified fleet listing</li>
                        <li><i class="fa-solid fa-check"></i> Agency hire claims</li>
                        <li><i class="fa-solid fa-check"></i> Shared-route publishing</li>
                    </ul>
                    <a href="<?= e(url('become-supplier.php')) ?>" class="btn btn-tl-teal tl-partner-cta">Register Fleet Now <i class="fa-solid fa-arrow-right ms-1"></i></a>
                </article>

                <article class="tl-partner-path tl-partner-path-agency" data-reveal="right">
                    <div class="tl-partner-icon" aria-hidden="true"><i class="fa-solid fa-hotel"></i></div>
                    <span class="tl-partner-label">For Hotels &amp; DMCs</span>
                    <h3 class="tl-partner-title">Agency Hire Partnership</h3>
                    <p class="tl-partner-copy">Submit client transfers and multi-day tours to vetted suppliers — track handovers and earn transparent commissions.</p>
                    <ul class="tl-partner-points">
                        <li><i class="fa-solid fa-check"></i> Guest transfer posting</li>
                        <li><i class="fa-solid fa-check"></i> Live handover tracking</li>
                        <li><i class="fa-solid fa-check"></i> Clear commission splits</li>
                    </ul>
                    <a href="<?= e(url('agency-registration.php')) ?>" class="btn btn-tl-amber tl-partner-cta">Partner With Us <i class="fa-solid fa-arrow-right ms-1"></i></a>
                </article>
            </div>
        </div>
    </div>
</section>
</main>

<script>
document.addEventListener('DOMContentLoaded', function () {
  function copyText(text) {
    if (navigator.clipboard && window.isSecureContext) {
      return navigator.clipboard.writeText(text);
    }
    return new Promise(function (resolve, reject) {
      var ta = document.createElement('textarea');
      ta.value = text;
      ta.setAttribute('readonly', '');
      ta.style.position = 'fixed';
      ta.style.left = '-9999px';
      document.body.appendChild(ta);
      ta.select();
      try {
        if (!document.execCommand('copy')) throw new Error('copy failed');
        resolve();
      } catch (err) {
        reject(err);
      } finally {
        document.body.removeChild(ta);
      }
    });
  }

  document.querySelectorAll('.copy-promo-btn').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var code = String(btn.getAttribute('data-code') || '').trim();
      if (!code) return;
      copyText(code).then(function () {
        if (window.tlToast) window.tlToast('success', 'Promo code ' + code + ' copied!');
      }).catch(function () {
        if (window.tlPopup) window.tlPopup('error', 'Could not copy code. Please copy it manually.');
      });
    });
  });
});
</script>
<?php require __DIR__ . '/includes/footer.php'; ?>
