<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/app/bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_response(['success' => false, 'message' => 'Method not allowed'], 405);
}
require_csrf();

try {
    $vehicleId = (int)($_POST['vehicle_id'] ?? 0);
    $startDt = str_replace('T', ' ', (string)($_POST['start_datetime'] ?? ''));
    $endDt = str_replace('T', ' ', (string)($_POST['end_datetime'] ?? ''));
    if (strlen($startDt) === 16) $startDt .= ':00';
    if (strlen($endDt) === 16) $endDt .= ':00';

    $pricing = PricingService::calculateRental([
        'vehicle_id' => $vehicleId,
        'service_mode' => $_POST['service_mode'] ?? 'self_drive',
        'start_datetime' => $startDt,
        'end_datetime' => $endDt,
        'estimated_km' => (int)($_POST['estimated_km'] ?? 150),
        'extra_ids' => $_POST['extra_ids'] ?? [],
        'promo_code' => $_POST['promo_code'] ?? '',
        'delivery_required' => !empty($_POST['delivery_required']),
        'collection_required' => !empty($_POST['collection_required']),
    ]);

    $available = $vehicleId > 0 ? BookingService::isVehicleAvailable($vehicleId, $startDt, $endDt, $_SESSION['user_id'] ?? null) : true;

    json_response([
        'success' => true,
        'available' => $available,
        'pricing' => $pricing,
        'formatted' => [
            'base_rental' => format_lkr($pricing['base_rental_amount']),
            'fuel_driver' => format_lkr($pricing['fuel_driver_amount']),
            'extras_delivery' => format_lkr($pricing['extras_amount'] + $pricing['delivery_collection_fee']),
            'discount' => format_lkr($pricing['discount_amount']),
            'deposit' => format_lkr($pricing['security_deposit']),
            'total' => format_lkr($pricing['total_amount']),
            'advance' => format_lkr($pricing['advance_required']),
        ],
    ]);
} catch (Throwable $e) {
    json_response(['success' => false, 'message' => $e->getMessage()], 400);
}
