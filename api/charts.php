<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/app/bootstrap.php';

$u = current_user();
if (!$u || !has_permission('admin.dashboard')) {
    json_response(['success' => false, 'message' => 'Forbidden'], 403);
}

$pdo = db();

// Monthly Bookings & Revenue (Bookings + Shared Route)
$monthly = $pdo->query(
    "SELECT DATE_FORMAT(created_at, '%Y-%m') AS ym, COUNT(*) AS cnt, COALESCE(SUM(paid_amount),0) AS total_rev
     FROM bookings
     GROUP BY ym ORDER BY ym ASC LIMIT 12"
)->fetchAll();

// Booking by Service Mode
$modes = $pdo->query(
    "SELECT service_mode, COUNT(*) AS cnt FROM bookings GROUP BY service_mode"
)->fetchAll();

// Supplier Performance
$suppliers = $pdo->query(
    "SELECT sp.business_name, COUNT(b.id) AS total_bookings, COALESCE(SUM(b.paid_amount),0) AS gross
     FROM supplier_profiles sp
     LEFT JOIN bookings b ON b.supplier_id = sp.id
     GROUP BY sp.id ORDER BY gross DESC LIMIT 6"
)->fetchAll();

// Vehicle Utilization
$util = $pdo->query(
    "SELECT availability_status, COUNT(*) AS cnt FROM vehicles GROUP BY availability_status"
)->fetchAll();

json_response([
    'success' => true,
    'monthly' => $monthly,
    'modes' => $modes,
    'suppliers' => $suppliers,
    'utilization' => $util,
]);
