<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/app/bootstrap.php';

$u = require_role(['customer', 'super_admin']);
$pdo = db();
$uid = (int)$u['id'];

$prof = $pdo->prepare('SELECT * FROM customer_profiles WHERE user_id = ? LIMIT 1');
$prof->execute([$uid]);
$profile = $prof->fetch() ?: ['kyc_status' => 'unverified', 'loyalty_points' => 0];

$stats = [
    'upcoming' => (int)$pdo->query("SELECT COUNT(*) FROM bookings WHERE customer_user_id = $uid AND status IN ('confirmed','assigned','handover_ready')")->fetchColumn(),
    'active' => (int)$pdo->query("SELECT COUNT(*) FROM bookings WHERE customer_user_id = $uid AND status = 'active_rental'")->fetchColumn(),
    'quotes' => (int)$pdo->query("SELECT COUNT(*) FROM inquiries WHERE customer_user_id = $uid AND status IN ('submitted','quoted')")->fetchColumn(),
    'tickets' => (int)$pdo->query("SELECT COUNT(*) FROM passenger_bookings WHERE customer_user_id = $uid AND status = 'confirmed'")->fetchColumn(),
];

$recentBookings = $pdo->prepare(
    'SELECT b.*, v.title AS vehicle_title, v.registration_no
     FROM bookings b INNER JOIN vehicles v ON v.id = b.vehicle_id
     WHERE b.customer_user_id = ? ORDER BY b.created_at DESC LIMIT 5'
);
$recentBookings->execute([$uid]);
$bookings = $recentBookings->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['notif_action'])) {
    require_csrf();
    $action = (string)$_POST['notif_action'];
    if ($action === 'clear_all') {
        NotificationService::clearAll($uid);
        flash_set('success', 'All notifications cleared.');
    } elseif ($action === 'mark_read') {
        NotificationService::markAllRead($uid);
        flash_set('success', 'Notifications marked as read.');
    } elseif ($action === 'clear_one') {
        NotificationService::clearOne($uid, (int)($_POST['notif_id'] ?? 0));
        flash_set('success', 'Notification removed.');
    }
    redirect('customer/dashboard.php');
}

$notifs = $pdo->prepare('SELECT * FROM notifications WHERE user_id = ? ORDER BY created_at DESC LIMIT 8');
$notifs->execute([$uid]);
$notifications = $notifs->fetchAll();
$unreadNotifs = (int)$pdo->query("SELECT COUNT(*) FROM notifications WHERE user_id = $uid AND is_read = 0")->fetchColumn();

$isPortalPage = true;
$portalType = 'customer';
$activeMenu = 'overview';
$pageTitle = 'Customer Dashboard — ' . APP_NAME;
$bodyClass = 'page-portal page-customer-dash';
require dirname(__DIR__) . '/includes/header.php';
?>
<div class="tl-portal-wrap">
    <?php require dirname(__DIR__) . '/includes/sidebar.php'; ?>
    <main class="tl-main-content">
        <header class="tl-dash-hero">
            <div>
                <div class="tl-dash-eyebrow"><i class="fa-solid fa-gauge-high"></i> Customer portal</div>
                <h1 class="tl-dash-title">Welcome, <?= e($u['full_name']) ?></h1>
                <p class="tl-dash-sub">KYC <?= status_badge($profile['kyc_status']) ?> · Loyalty <strong><?= (int)$profile['loyalty_points'] ?> pts</strong></p>
            </div>
            <div class="tl-dash-actions">
                <a href="<?= e(url('self-drive.php')) ?>" class="btn btn-tl-teal btn-sm"><i class="fa-solid fa-plus me-1"></i>New booking</a>
                <a href="<?= e(url('shared-routes.php')) ?>" class="btn btn-light btn-sm"><i class="fa-solid fa-bus me-1"></i>Book seat</a>
            </div>
        </header>

        <?php require dirname(__DIR__) . '/includes/portal_shortcuts.php'; ?>

        <div class="tl-kpi-grid">
            <div class="tl-kpi">
                <div>
                    <div class="tl-kpi-label">Upcoming rentals</div>
                    <div class="tl-kpi-value"><?= $stats['upcoming'] ?></div>
                </div>
                <div class="tl-kpi-icon is-blue"><i class="fa-solid fa-calendar-check"></i></div>
            </div>
            <div class="tl-kpi">
                <div>
                    <div class="tl-kpi-label">Active rentals</div>
                    <div class="tl-kpi-value"><?= $stats['active'] ?></div>
                </div>
                <div class="tl-kpi-icon"><i class="fa-solid fa-car-side"></i></div>
            </div>
            <div class="tl-kpi">
                <div>
                    <div class="tl-kpi-label">Open quotes</div>
                    <div class="tl-kpi-value"><?= $stats['quotes'] ?></div>
                </div>
                <div class="tl-kpi-icon is-amber"><i class="fa-solid fa-file-invoice"></i></div>
            </div>
            <div class="tl-kpi">
                <div>
                    <div class="tl-kpi-label">Route tickets</div>
                    <div class="tl-kpi-value"><?= $stats['tickets'] ?></div>
                </div>
                <div class="tl-kpi-icon is-violet"><i class="fa-solid fa-qrcode"></i></div>
            </div>
        </div>

        <div class="tl-dash-grid">
            <section class="tl-dash-panel">
                <div class="tl-dash-panel-head">
                    <h2 class="tl-dash-panel-title">Recent bookings</h2>
                    <a href="<?= e(url('customer/bookings/')) ?>" class="small fw-semibold text-decoration-none">View all</a>
                </div>
                <div class="table-responsive">
                    <table class="table tl-dash-table mb-0">
                        <thead>
                            <tr><th>Ref</th><th>Vehicle</th><th>Dates</th><th>Total</th><th>Status</th></tr>
                        </thead>
                        <tbody>
                        <?php if (!$bookings): ?>
                            <tr><td colspan="5" class="tl-dash-empty">No bookings yet — start with a self-drive or shared route.</td></tr>
                        <?php else: foreach ($bookings as $b): ?>
                            <tr>
                                <td class="fw-bold"><?= e($b['booking_ref']) ?></td>
                                <td><?= e($b['vehicle_title']) ?></td>
                                <td><?= e(format_dt($b['start_datetime'], 'd M')) ?> – <?= e(format_dt($b['end_datetime'], 'd M')) ?></td>
                                <td><?= e(format_lkr($b['total_amount'])) ?></td>
                                <td><?= status_badge($b['status']) ?></td>
                            </tr>
                        <?php endforeach; endif; ?>
                        </tbody>
                    </table>
                </div>
            </section>

            <section class="tl-dash-panel">
                <div class="tl-dash-panel-head">
                    <h2 class="tl-dash-panel-title">
                        Notifications
                        <?php if ($unreadNotifs > 0): ?>
                        <span class="tl-dash-notif-count"><?= $unreadNotifs ?></span>
                        <?php endif; ?>
                    </h2>
                    <?php if ($notifications): ?>
                    <div class="tl-dash-notif-actions">
                        <form method="POST" class="d-inline">
                            <?= csrf_field() ?>
                            <input type="hidden" name="notif_action" value="mark_read">
                            <button type="submit" class="btn btn-sm btn-link text-decoration-none px-1">Mark read</button>
                        </form>
                        <form method="POST" class="d-inline" data-confirm="Clear all notifications? This cannot be undone.">
                            <?= csrf_field() ?>
                            <input type="hidden" name="notif_action" value="clear_all">
                            <button type="submit" class="btn btn-sm btn-outline-secondary">Clear all</button>
                        </form>
                    </div>
                    <?php endif; ?>
                </div>
                <?php if (!$notifications): ?>
                <div class="tl-dash-empty">You are all caught up.</div>
                <?php else: foreach ($notifications as $n): ?>
                <div class="tl-dash-notif<?= empty($n['is_read']) ? ' is-unread' : '' ?>">
                    <div class="tl-dash-notif-body">
                        <div class="tl-dash-notif-title"><?= e($n['title']) ?></div>
                        <div class="tl-dash-notif-msg"><?= e($n['message']) ?></div>
                    </div>
                    <form method="POST" class="tl-dash-notif-clear">
                        <?= csrf_field() ?>
                        <input type="hidden" name="notif_action" value="clear_one">
                        <input type="hidden" name="notif_id" value="<?= (int)$n['id'] ?>">
                        <button type="submit" class="tl-dash-notif-x" title="Clear" aria-label="Clear notification">
                            <i class="fa-solid fa-xmark"></i>
                        </button>
                    </form>
                </div>
                <?php endforeach; endif; ?>
            </section>
        </div>
    </main>
</div>
<?php require dirname(__DIR__) . '/includes/footer.php'; ?>
