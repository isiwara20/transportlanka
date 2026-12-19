<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/app/bootstrap.php';

SharedRouteService::expireStaleSeatHolds();
$tripId = (int)($_GET['trip_id'] ?? 0);
$stmt = db()->prepare('SELECT seat_number, row_no, col_no, seat_type, status FROM seat_inventory WHERE route_trip_id = ? ORDER BY row_no ASC, col_no ASC');
$stmt->execute([$tripId]);
json_response(['success' => true, 'seats' => $stmt->fetchAll()]);
