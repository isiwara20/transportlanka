<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/app/bootstrap.php';

$u = current_user();
if (!$u) {
    json_response(['success' => false, 'message' => 'Unauthorized'], 401);
}

$userId = (int)$u['id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $action = (string)($_POST['action'] ?? $_GET['action'] ?? 'mark_read');
    $id = (int)($_POST['id'] ?? 0);

    if ($action === 'clear' || $action === 'clear_all') {
        NotificationService::clearAll($userId);
        json_response(['success' => true, 'message' => 'All notifications cleared.', 'cleared' => true]);
    }

    if ($action === 'clear_one' && $id > 0) {
        NotificationService::clearOne($userId, $id);
        json_response(['success' => true, 'message' => 'Notification removed.', 'cleared' => true]);
    }

    NotificationService::markAllRead($userId);
    json_response(['success' => true, 'message' => 'Notifications marked as read.']);
}

$stmt = db()->prepare('SELECT * FROM notifications WHERE user_id = ? ORDER BY created_at DESC LIMIT 20');
$stmt->execute([$userId]);
json_response(['success' => true, 'notifications' => $stmt->fetchAll()]);
