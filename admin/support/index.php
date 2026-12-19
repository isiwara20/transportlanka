<?php
declare(strict_types=1);
require_once dirname(__DIR__, 2) . '/app/bootstrap.php';

$u = require_permission('support.manage');
$pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $act = $_POST['action'] ?? '';
    if ($act === 'reply_ticket') {
        $tid = (int)$_POST['ticket_id'];
        $pdo->prepare('INSERT INTO support_messages (ticket_id, sender_user_id, is_internal_note, message) VALUES (?, ?, ?, ?)')
            ->execute([$tid, $u['id'], !empty($_POST['is_internal']) ? 1 : 0, trim((string)$_POST['message'])]);
        $pdo->prepare('UPDATE support_tickets SET status = ?, assigned_agent_id = ? WHERE id = ?')->execute([$_POST['status'], $u['id'], $tid]);
        flash_set('success', 'Ticket updated.');
    } elseif ($act === 'resolve_dispute') {
        $did = (int)$_POST['dispute_id'];
        $pdo->prepare('UPDATE disputes SET status = ?, resolution_notes = ?, resolved_by = ? WHERE id = ?')
            ->execute([$_POST['status'], trim((string)$_POST['resolution_notes']), $u['id'], $did]);
        flash_set('success', 'Dispute updated.');
    }
    redirect('admin/support/');
}

$tickets = $pdo->query("SELECT st.*, u.full_name, u.email FROM support_tickets st INNER JOIN users u ON u.id = st.user_id ORDER BY FIELD(st.status,'open','in_progress','waiting_customer','resolved','closed'), st.created_at DESC")->fetchAll();
$paged = paginate_collection($tickets, 9);
$tickets = $paged['rows'];
$pager = $paged['pager'];

$disputes = $pdo->query("SELECT d.*, u.full_name FROM disputes d INNER JOIN users u ON u.id = d.opened_by_user_id ORDER BY d.created_at DESC")->fetchAll();

$isPortalPage = true;
$portalType = 'admin';
$activeMenu = 'support';
$pageTitle = 'Support & Disputes — ' . APP_NAME;
require dirname(__DIR__, 2) . '/includes/header.php';
?>
<div class="tl-portal-wrap">
    <?php require dirname(__DIR__, 2) . '/includes/sidebar.php'; ?>
    <main class="tl-main-content">
        <h3 class="fw-bold mb-4">Customer Support Tickets &amp; Dispute Resolution</h3>
        <?php foreach ($tickets as $t): ?>
        <div class="tl-card p-4 mb-3">
            <div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-2">
                <div>
                    <span class="badge bg-dark"><?= e($t['ticket_ref']) ?></span>
                    <span class="badge bg-light text-dark border"><?= e($t['category']) ?> &bull; <?= e($t['severity']) ?></span>
                    <?= status_badge($t['status']) ?>
                    <h6 class="fw-bold mt-2 mb-0"><?= e($t['subject']) ?> <small class="text-muted">by <?= e($t['full_name']) ?></small></h6>
                    <p class="small text-muted mb-0 mt-1"><?= e($t['description']) ?></p>
                </div>
            </div>
            <form method="POST" class="row g-2 mt-2 bg-light p-2 rounded">
                <?= csrf_field() ?><input type="hidden" name="action" value="reply_ticket"><input type="hidden" name="ticket_id" value="<?= (int)$t['id'] ?>">
                <div class="col-md-6"><input type="text" name="message" class="form-control form-control-sm" placeholder="Add reply or internal note" required></div>
                <div class="col-md-2"><select name="status" class="form-select form-select-sm"><option value="in_progress">In Progress</option><option value="waiting_customer">Waiting Customer</option><option value="resolved">Resolved</option><option value="closed">Closed</option></select></div>
                <div class="col-md-2 d-flex align-items-center"><div class="form-check small"><input class="form-check-input" type="checkbox" name="is_internal" value="1" id="int<?= (int)$t['id'] ?>"><label class="form-check-label" for="int<?= (int)$t['id'] ?>">Internal Note</label></div></div>
                <div class="col-md-2"><button class="btn btn-sm btn-tl-primary w-100">Update</button></div>
            </form>
        </div>
        <?php endforeach; ?>
        <?php $pagerLabel = 'tickets'; require dirname(__DIR__, 2) . '/includes/pagination_controls.php'; ?>
    </main>
</div>
<?php require dirname(__DIR__, 2) . '/includes/footer.php'; ?>
