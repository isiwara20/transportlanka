<?php
require_once __DIR__ . '/app/bootstrap.php';
$catalogConfig = [
    'title' => __('nav.tours'),
    'subtitle' => 'Curated islandwide fleets for Kandy, Sigiriya, Ella, Nuwara Eliya, Yala & Galle — chauffeur-driven multi-day packages with clear LKR quotes.',
    'mode' => 'with_driver',
    'package_type' => 'tour',
    'category_slugs' => ['suvs', 'vans', 'mini-buses', 'passenger-buses', '4x4-vehicles', 'sedans'],
    'banner_color' => '#35B7A9',
    'banner_image' => 'assets/images/page-banners/tours.jpg',
    'banner_position' => 'center 35%',
    'banner_eyebrow' => 'Island tours',
    'banner_icon' => 'fa-map-location-dot',
    'page_theme' => 'tour',
    'fleet_title' => 'Tour-ready vehicles',
    'fleet_subtitle' => 'SUVs, vans and coaches matched to multi-day itineraries.',
    'highlights' => [
        ['fa-route', 'Cultural triangle & hill-country routes'],
        ['fa-user-tie', 'Verified English-speaking chauffeurs'],
        ['fa-receipt', 'Fuel, bata & night-out in one quote'],
        ['fa-calendar-days', 'Custom 1–10 day itineraries'],
    ],
];
require __DIR__ . '/includes/vehicle_catalog_page.php';
