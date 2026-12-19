<?php
require_once __DIR__ . '/app/bootstrap.php';
$catalogConfig = [
    'title' => __('nav.self_drive'),
    'subtitle' => 'Drive yourself across Sri Lanka with transparent daily/weekly/monthly rates, 100 km/day included, and instant availability verification.',
    'mode' => 'self_drive',
    'banner_color' => '#35B7A9',
    'banner_image' => 'assets/images/page-banners/self-drive.jpg',
    'banner_eyebrow' => 'Self-drive rentals',
    'banner_icon' => 'fa-key',
];
require __DIR__ . '/includes/vehicle_catalog_page.php';
