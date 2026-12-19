<?php
require_once __DIR__ . '/app/bootstrap.php';
$catalogConfig = [
    'title' => __('nav.airport'),
    'subtitle' => '24/7 flight-tracked pickups & drop-offs for Bandaranaike (BIA), Mattala (HRI), and Ratmalana (RML) via Southern & Katunayake Expressways.',
    'mode' => 'airport_transfer',
    'package_type' => 'airport',
    'banner_color' => '#28998D',
    'banner_image' => 'assets/images/page-banners/airport-transfers.jpg',
    'banner_eyebrow' => 'Airport transfers',
    'banner_icon' => 'fa-plane-arrival',
];
require __DIR__ . '/includes/vehicle_catalog_page.php';
