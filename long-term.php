<?php
require_once __DIR__ . '/app/bootstrap.php';
$catalogConfig = [
    'title' => __('nav.long_term'),
    'subtitle' => 'Discounted 30-day monthly and 365-day yearly rentals for expats, projects, and families with full maintenance included.',
    'mode' => 'self_drive',
    'package_type' => 'long_term',
    'banner_color' => '#35B7A9',
    'banner_image' => 'assets/images/page-banners/long-term.jpg',
    'banner_position' => 'center 55%',
    'banner_eyebrow' => 'Long-term hire',
    'banner_icon' => 'fa-calendar-check',
    'fleet_title' => 'Monthly & yearly fleet',
    'fleet_subtitle' => 'Reliable vehicles for extended stays, projects, and family use.',
];
require __DIR__ . '/includes/vehicle_catalog_page.php';
