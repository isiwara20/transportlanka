<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/app/bootstrap.php';

$pdo = db();
$tab = $_GET['tab'] ?? 'self_drive';
$q = trim((string)($_GET['q'] ?? ''));

if ($tab === 'shared_seats') {
    $stmt = $pdo->prepare('SELECT id, trip_code, route_title, origin_city, destination_city, departure_datetime, passenger_total_fare FROM route_trips WHERE status IN ("approved","boarding") AND (origin_city LIKE ? OR destination_city LIKE ?) ORDER BY departure_datetime ASC LIMIT 12');
    $stmt->execute(['%' . $q . '%', '%' . $q . '%']);
    json_response(['success' => true, 'results' => $stmt->fetchAll()]);
}

$stmt = $pdo->prepare('SELECT v.id, v.title, v.base_location, v.daily_rate_override, vc.name AS category_name, vc.base_daily_rate FROM vehicles v INNER JOIN vehicle_categories vc ON vc.id = v.category_id WHERE v.admin_approved = 1 AND v.availability_status = "available" AND (v.title LIKE ? OR v.base_location LIKE ?) LIMIT 12');
$stmt->execute(['%' . $q . '%', '%' . $q . '%']);
json_response(['success' => true, 'results' => $stmt->fetchAll()]);
