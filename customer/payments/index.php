<?php
declare(strict_types=1);
require_once dirname(__DIR__, 2) . '/app/bootstrap.php';

$u = require_role(['customer', 'super_admin']);
$pdo = db();
$uid = (int)$u['id'];

$payments = $pdo->prepare('SELECT * FROM payment_intents WHERE payer_user_id = ? ORDER BY created_at DESC');
$payments->execute([$uid]);
$payList = $payments->fetchAll();
$paged = paginate_collection($payList, 9);
$payList = $paged['rows'];
$pager = $paged['pager'];


$invoices = $pdo->prepare('SELECT * FROM invoices WHERE user_id = ? ORDER BY issued_at DESC');
$invoices->execute([$uid]);
$invList = $invoices->fetchAll();

$receipts = $pdo->prepare('SELECT r.*, pi.payment_ref FROM receipts r INNER JOIN payment_intents pi ON pi.id = r.payment_intent_id WHERE r.user_id = ? ORDER BY r.issued_at DESC');
$receipts->execute([$uid]);
$recList = $receipts->fetchAll();

$loyalty = $pdo->prepare('SELECT * FROM loyalty_transactions WHERE user_id = ? ORDER BY created_at DESC LIMIT 10');
$loyalty->execute([$uid]);
$loyaltyList = $loyalty->fetchAll();

$isPortalPage = true;
$portalType = 'customer';
$activeMenu = 'payments';
$pageTitle = 'Payments, Invoices & Loyalty — ' . APP_NAME;
require dirname(__DIR__, 2) . '/includes/header.php';
?>
<div class="tl-portal-wrap">
    <?php require dirname(__DIR__, 2) . '/includes/sidebar.php'; ?>
    <main class="tl-main-content">
        <div class="d-flex justify-content-between align-items-center mb-4 no-print">
            <h3 class="fw-bold mb-0">Payments, Invoices, Receipts &amp; Loyalty</h3>
            <button onclick="window.print()" class="btn btn-sm btn-outline-secondary"><i class="fa-solid fa-print me-1"></i>Print Statement</button>
        </div>

        <div class="row g-4">
            <div class="col-lg-6">
                <div class="tl-card p-4 h-100">
                    <h5 class="fw-bold mb-3">Payment Receipts</h5>
                    <div class="table-responsive">
                        <table class="table table-sm small mb-0">
                            <thead><tr><th>Receipt #</th><th>Payment Ref</th><th>Amount</th><th>Date</th></tr></thead>
                            <tbody>
                            <?php foreach ($recList as $r): ?>
                                <tr><td class="fw-bold"><?= e($r['receipt_no']) ?></td><td><?= e($r['payment_ref']) ?></td><td><?= e(format_lkr($r['amount'])) ?></td><td><?= e(format_dt($r['issued_at'], 'd M Y')) ?></td></tr>
                            <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
            <div class="col-lg-6">
                <div class="tl-card p-4 h-100">
                    <h5 class="fw-bold mb-3">Invoices</h5>
                    <div class="table-responsive">
                        <table class="table table-sm small mb-0">
                            <thead><tr><th>Invoice #</th><th>Total</th><th>Paid</th><th>Status</th></tr></thead>
                            <tbody>
                            <?php foreach ($invList as $inv): ?>
                                <tr><td class="fw-bold"><?= e($inv['invoice_no']) ?></td><td><?= e(format_lkr($inv['total_amount'])) ?></td><td><?= e(format_lkr($inv['paid_amount'])) ?></td><td><?= status_badge($inv['status']) ?></td></tr>
                            <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
            <div class="col-lg-8">
                <div class="tl-card p-4">
                    <h5 class="fw-bold mb-3">Payment History</h5>
                    <div class="table-responsive">
                        <table class="table table-sm small mb-0">
                            <thead><tr><th>Ref</th><th>Type</th><th>Method</th><th>Amount</th><th>Status</th></tr></thead>
                            <tbody>
                            <?php foreach ($payList as $p): ?>
                                <tr><td><?= e($p['payment_ref']) ?></td><td><?= e($p['payable_type']) ?></td><td><?= e($p['payment_method']) ?></td><td><?= e(format_lkr($p['amount'])) ?></td><td><?= status_badge($p['status']) ?></td></tr>
                            <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
            <div class="col-lg-4">
                <div class="tl-card p-4">
                    <h5 class="fw-bold mb-3">Loyalty Points History</h5>
                    <?php if (empty($loyaltyList)): ?><p class="small text-muted">Earn 1 point per LKR 500 spent on rentals.</p><?php endif; ?>
                    <?php foreach ($loyaltyList as $l): ?>
                        <div class="d-flex justify-content-between small border-bottom py-2">
                            <span><?= e($l['reason']) ?></span>
                            <strong class="text-success">+<?= (int)$l['points_delta'] ?> pts</strong>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
        <?php $pagerLabel = 'payments'; require dirname(__DIR__, 2) . '/includes/pagination_controls.php'; ?>
    </main>
</div>
<?php require dirname(__DIR__, 2) . '/includes/footer.php'; ?>
