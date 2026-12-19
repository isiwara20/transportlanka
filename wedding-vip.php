<?php
require_once __DIR__ . '/app/bootstrap.php';
$catalogConfig = [
    'title' => __('nav.wedding'),
    'subtitle' => 'Executive Mercedes-Benz, BMW and bridal fleets with uniformed chauffeurs, orchid décor options, and timed ceremony logistics.',
    'mode' => 'with_driver',
    'package_type' => 'wedding',
    'category_slugs' => ['luxury-vehicles', 'wedding-vehicles', 'premium-cars'],
    'banner_color' => '#C45B7A',
    'banner_image' => 'assets/images/page-banners/wedding-vip.jpg',
    'banner_position' => 'center 40%',
    'banner_eyebrow' => 'Wedding & VIP',
    'banner_icon' => 'fa-heart',
    'page_theme' => 'wedding',
    'fleet_title' => 'Bridal & VIP fleet',
    'fleet_subtitle' => 'Premium cars dressed for poruwa, church, and hotel arrivals.',
    'highlights' => [
        ['fa-car-side', 'Luxury saloons & decorated bridal cars'],
        ['fa-spray-can-sparkles', 'Fresh orchid décor packages'],
        ['fa-user-tie', 'Uniformed chauffeurs on timed schedules'],
        ['fa-camera', 'Photo-ready vehicles for your album'],
    ],
];
require __DIR__ . '/includes/vehicle_catalog_page.php';
