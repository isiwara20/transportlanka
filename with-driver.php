<?php
require_once __DIR__ . '/app/bootstrap.php';
$catalogConfig = [
    'title' => __('nav.with_driver'),
    'subtitle' => 'Relax with verified, multilingual Sri Lankan chauffeurs. Pricing dynamically calculates fuel efficiency, driver salary & allowances.',
    'mode' => 'with_driver',
    'banner_color' => '#35B7A9',
    'banner_image' => 'assets/images/page-banners/with-driver.jpg',
    'banner_position' => 'center 40%',
    'banner_eyebrow' => 'Chauffeur service',
    'banner_icon' => 'fa-user-tie',
];
require __DIR__ . '/includes/vehicle_catalog_page.php';
