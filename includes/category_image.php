<?php
declare(strict_types=1);

/**
 * Category vehicle photo (dedicated downloaded category images).
 * Expects $slug and optional $alt, $class.
 */
$slug = (string)($slug ?? ($cat['slug'] ?? $c['slug'] ?? ''));
$class = (string)($class ?? 'tl-cat-photo');
$alt = (string)($alt ?? ($cat['name'] ?? $c['name'] ?? 'Vehicle category'));

$categoryImages = [
    'economy-cars' => 'assets/images/categories/economy.jpg',
    'hatchbacks' => 'assets/images/categories/hatchback.jpg',
    'sedans' => 'assets/images/categories/sedan.jpg',
    'premium-cars' => 'assets/images/categories/premium.jpg',
    'suvs' => 'assets/images/categories/suv.jpg',
    'luxury-vehicles' => 'assets/images/categories/luxury.jpg',
    'vans' => 'assets/images/categories/van.jpg',
    'mini-buses' => 'assets/images/categories/minibus.jpg',
    'passenger-buses' => 'assets/images/categories/bus.jpg',
    '4x4-vehicles' => 'assets/images/categories/4x4.jpg',
    'wedding-vehicles' => 'assets/images/categories/wedding.jpg',
    'goods-transport' => 'assets/images/categories/goods.jpg',
    'recovery-vehicles' => 'assets/images/categories/recovery.jpg',
];

$src = $categoryImages[$slug] ?? 'assets/images/categories/sedan.jpg';
$full = ROOT_PATH . DIRECTORY_SEPARATOR . str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $src);
if (!is_file($full)) {
    // Fallback to legacy local vehicle PNGs if a download is missing
    $fallbacks = [
        'economy-cars' => 'assets/images/vehicles/hatchback.png',
        'hatchbacks' => 'assets/images/vehicles/hatchback.png',
        'sedans' => 'assets/images/vehicles/sedan.png',
        'premium-cars' => 'assets/images/vehicles/sedan.png',
        'suvs' => 'assets/images/vehicles/suv.png',
        'luxury-vehicles' => 'assets/images/vehicles/luxury.png',
        'vans' => 'assets/images/vehicles/van.png',
        'mini-buses' => 'assets/images/vehicles/bus.png',
        'passenger-buses' => 'assets/images/vehicles/bus.png',
        '4x4-vehicles' => 'assets/images/vehicles/suv.png',
        'wedding-vehicles' => 'assets/images/vehicles/luxury.png',
        'goods-transport' => 'assets/images/vehicles/van.png',
        'recovery-vehicles' => 'assets/images/vehicles/suv.png',
    ];
    $src = $fallbacks[$slug] ?? 'assets/images/vehicles/sedan.png';
}

// Scene photos (Sri Lanka / on-road context) fill the tile; studio product shots use contain.
$sceneSlugs = [
    'economy-cars',
    'passenger-buses',
    '4x4-vehicles',
    'goods-transport',
    'recovery-vehicles',
    'wedding-vehicles',
];
$photoClass = $class . (in_array($slug, $sceneSlugs, true) ? ' is-scene' : '');
?>
<div class="<?= e($photoClass) ?>">
    <img src="<?= e(url($src)) ?>" alt="<?= e($alt) ?>" loading="lazy" decoding="async">
</div>
