<?php
declare(strict_types=1);

class NotificationService
{
    /**
     * Dispatch in-app notification and log external channel hooks (Email/SMS/WhatsApp).
     */
    public static function send(int $userId, string $eventType, string $title, string $message, ?string $linkUrl = null, array $channels = ['in_app']): void
    {
        $pdo = db();
        $stmt = $pdo->prepare('INSERT INTO notifications (user_id, channel, event_type, title, message, link_url, dispatch_status) VALUES (?, ?, ?, ?, ?, ?, ?)');

        foreach ($channels as $channel) {
            $status = 'delivered';
            if ($channel === 'sms' && SMS_API_KEY === '') {
                $status = 'simulated_no_credentials';
            } elseif ($channel === 'whatsapp' && WHATSAPP_API_TOKEN === '') {
                $status = 'simulated_no_credentials';
            } elseif ($channel === 'email') {
                $status = 'queued';
            }
            $stmt->execute([$userId, $channel, $eventType, $title, $message, $linkUrl, $status]);
        }
    }

    public static function markAllRead(int $userId): void
    {
        db()->prepare('UPDATE notifications SET is_read = 1 WHERE user_id = ?')->execute([$userId]);
    }

    public static function clearAll(int $userId): void
    {
        db()->prepare('DELETE FROM notifications WHERE user_id = ?')->execute([$userId]);
    }

    public static function clearOne(int $userId, int $notificationId): void
    {
        db()->prepare('DELETE FROM notifications WHERE user_id = ? AND id = ?')->execute([$userId, $notificationId]);
    }
}
