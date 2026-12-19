<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/app/bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_response(['success' => false, 'message' => 'Method not allowed'], 405);
}

try {
    $intentId = (int)($_POST['payment_intent_id'] ?? 0);
    $signature = (string)($_POST['signature'] ?? '');
    $res = FinanceService::verifyAndSettlePayment($intentId, $signature, null);
    json_response(['success' => true, 'result' => $res]);
} catch (Throwable $e) {
    json_response(['success' => false, 'message' => $e->getMessage()], 400);
}
