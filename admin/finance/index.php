<?php
declare(strict_types=1);
require_once dirname(__DIR__, 2) . '/app/bootstrap.php';

$u = require_permission('finance.view');
$pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $act = $_POST['action'] ?? '';
    try {
        if ($act === 'verify_bank_payment') {
            require_permission('finance.approve');
            $piId = (int)$_POST['intent_id'];
            FinanceService::verifyAndSettlePayment($piId, 'BANK_VERIFIED_BY_' . $u['id'], (int)$u['id']);
            flash_set('success', 'Bank transfer verified & ledger entries posted.');
        } elseif ($act === 'create_payout') {
            require_permission('finance.approve');
            $ref = generate_ref('PO');
            $gross = (float)$_POST['gross_amount'];
            $ded = (float)$_POST['deductions'];
            $net = max(0, round($gross - $ded, 2));
            $pdo->prepare('INSERT INTO payouts (payout_ref, recipient_type, recipient_user_id, gross_amount, deductions, net_amount, source_summary, maker_user_id, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, "pending_checker")')
                ->execute([$ref, $_POST['recipient_type'], (int)$_POST['recipient_user_id'], $gross, $ded, $net, trim((string)$_POST['summary']), $u['id']]);
            audit_log('finance.payout_maker_created', 'payout', (int)$pdo->lastInsertId(), ['ref' => $ref, 'net' => $net]);
            flash_set('info', 'Payout ' . $ref . ' created (Maker step). Requires Checker approval.');
        } elseif ($act === 'checker_payout') {
            require_permission('finance.approve');
            $poId = (int)$_POST['payout_id'];
            $po = $pdo->query("SELECT * FROM payouts WHERE id = $poId")->fetch();
            if (!$po) throw new RuntimeException('Payout not found.');
            if ((int)$po['maker_user_id'] === (int)$u['id'] && !has_role('super_admin')) {
                throw new RuntimeException('Maker/Checker Violation: The same finance user cannot approve their own payout.');
            }
            $decision = $_POST['decision'] === 'paid' ? 'paid' : 'rejected';
            $pdo->beginTransaction();
            $pdo->prepare('UPDATE payouts SET status = ?, checker_user_id = ?, paid_at = IF(?="paid", NOW(), NULL) WHERE id = ?')->execute([$decision, $u['id'], $decision, $poId]);
            if ($decision === 'paid') {
                $grp = generate_uuid();
                $acctId = $po['recipient_type'] === 'supplier' ? 3 : 4;
                FinanceService::postLedger($pdo, $grp, $acctId, 'debit', (float)$po['net_amount'], 'payout', $poId, 'Payout settled ' . $po['payout_ref']);
                FinanceService::postLedger($pdo, $grp, 1, 'credit', (float)$po['net_amount'], 'payout', $poId, 'Cash disbursed ' . $po['payout_ref']);
                NotificationService::send((int)$po['recipient_user_id'], 'payout_paid', 'Payout ' . $po['payout_ref'] . ' Disbursed', 'Net settlement of ' . format_lkr($po['net_amount']) . ' has been processed.');
            }
            $pdo->commit();
            flash_set('success', 'Payout ' . $po['payout_ref'] . ' marked ' . $decision . '.');
        } elseif ($act === 'create_refund') {
            require_permission('finance.approve');
            $ref = generate_ref('REF');
            $pdo->prepare('INSERT INTO refunds (refund_ref, payment_intent_id, user_id, refund_type, amount, reason, maker_user_id, status) VALUES (?, ?, ?, ?, ?, ?, ?, "pending_checker")')
                ->execute([$ref, (int)$_POST['payment_intent_id'], (int)$_POST['user_id'], $_POST['refund_type'], (float)$_POST['amount'], trim((string)$_POST['reason']), $u['id']]);
            flash_set('info', 'Refund ' . $ref . ' queued for Checker approval.');
        } elseif ($act === 'checker_refund') {
            require_permission('finance.approve');
            $rfId = (int)$_POST['refund_id'];
            $rf = $pdo->query("SELECT * FROM refunds WHERE id = $rfId")->fetch();
            if ($rf && ((int)$rf['maker_user_id'] !== (int)$u['id'] || has_role('super_admin'))) {
                $pdo->prepare('UPDATE refunds SET status = "processed", checker_user_id = ?, processed_at = NOW() WHERE id = ?')->execute([$u['id'], $rfId]);
                $grp = generate_uuid();
                FinanceService::postLedger($pdo, $grp, 2, 'debit', (float)$rf['amount'], 'refund', $rfId, 'Deposit/Refund processed ' . $rf['refund_ref']);
                FinanceService::postLedger($pdo, $grp, 1, 'credit', (float)$rf['amount'], 'refund', $rfId, 'Cash refunded ' . $rf['refund_ref']);
                NotificationService::send((int)$rf['user_id'], 'refund_processed', 'Refund ' . $rf['refund_ref'] . ' Processed', format_lkr($rf['amount']) . ' refunded.');
                flash_set('success', 'Refund processed & posted to ledger.');
            }
        }
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        flash_set('danger', $e->getMessage());
    }
    redirect('admin/finance/');
}

$pendingIntents = $pdo->query("SELECT pi.*, u.full_name FROM payment_intents pi INNER JOIN users u ON u.id = pi.payer_user_id WHERE pi.status = 'pending_verification' ORDER BY pi.created_at DESC")->fetchAll();
$paged = paginate_collection($pendingIntents, 9);
$pendingIntents = $paged['rows'];
$pager = $paged['pager'];

$accounts = $pdo->query("SELECT la.*, COALESCE(SUM(CASE WHEN le.entry_type='debit' THEN le.amount ELSE 0 END),0) AS debits, COALESCE(SUM(CASE WHEN le.entry_type='credit' THEN le.amount ELSE 0 END),0) AS credits FROM ledger_accounts la LEFT JOIN ledger_entries le ON le.account_id = la.id GROUP BY la.id ORDER BY la.code ASC")->fetchAll();
$payouts = $pdo->query("SELECT p.*, u.full_name AS recipient_name FROM payouts p INNER JOIN users u ON u.id = p.recipient_user_id ORDER BY p.created_at DESC LIMIT 20")->fetchAll();
$refunds = $pdo->query("SELECT r.*, u.full_name FROM refunds r INNER JOIN users u ON u.id = r.user_id ORDER BY r.created_at DESC LIMIT 15")->fetchAll();
$partners = $pdo->query("SELECT u.id, u.full_name FROM users u INNER JOIN user_roles ur ON ur.user_id=u.id INNER JOIN roles r ON r.id=ur.role_id WHERE r.slug IN ('supplier','agency')")->fetchAll();
$paidIntents = $pdo->query("SELECT pi.id, pi.payment_ref, pi.payer_user_id, pi.amount, u.full_name FROM payment_intents pi INNER JOIN users u ON u.id = pi.payer_user_id WHERE pi.status='paid' ORDER BY pi.id DESC LIMIT 20")->fetchAll();
$entries = $pdo->query("SELECT le.*, la.code, la.name AS acct_name FROM ledger_entries le INNER JOIN ledger_accounts la ON la.id = le.account_id ORDER BY le.id DESC LIMIT 25")->fetchAll();

$isPortalPage = true;
$portalType = 'admin';
$activeMenu = 'finance';
$pageTitle = 'Finance, Ledger & Maker/Checker Payouts — ' . APP_NAME;
require dirname(__DIR__, 2) . '/includes/header.php';
?>
<div class="tl-portal-wrap">
    <?php require dirname(__DIR__, 2) . '/includes/sidebar.php'; ?>
    <main class="tl-main-content">
        <h3 class="fw-bold mb-4">Financial Control, Balanced Ledger &amp; Maker/Checker Settlements</h3>

        <?php if (!empty($pendingIntents)): ?>
        <div class="tl-card p-4 mb-4 border-warning">
            <h5 class="fw-bold text-warning mb-3">Pending Bank Transfer Verifications</h5>
            <table class="table table-sm small mb-0">
                <thead><tr><th>Pay Ref</th><th>Payer</th><th>Type</th><th>Amount</th><th>Slip</th><th>Action</th></tr></thead>
                <tbody>
                <?php foreach ($pendingIntents as $pi): ?>
                    <tr>
                        <td class="fw-bold"><?= e($pi['payment_ref']) ?></td>
                        <td><?= e($pi['full_name']) ?></td>
                        <td><?= e($pi['payable_type']) ?> #<?= (int)$pi['payable_id'] ?></td>
                        <td><?= e(format_lkr($pi['amount'])) ?></td>
                        <td><?= $pi['bank_slip_path'] ? e($pi['bank_slip_path']) : '-' ?></td>
                        <td><form method="POST"><?= csrf_field() ?><input type="hidden" name="action" value="verify_bank_payment"><input type="hidden" name="intent_id" value="<?= (int)$pi['id'] ?>"><button class="btn btn-sm btn-success">Verify &amp; Post</button></form></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>

        <!-- Chart of Accounts Trial Balance -->
        <div class="tl-card p-4 mb-4">
            <h5 class="fw-bold mb-3">General Ledger Account Balances (LKR)</h5>
            <div class="table-responsive">
                <table class="table table-sm small mb-0">
                    <thead><tr><th>Code</th><th>Account Name</th><th>Type</th><th>Total Debits</th><th>Total Credits</th><th>Net Balance</th></tr></thead>
                    <tbody>
                    <?php foreach ($accounts as $ac): $net = (float)$ac['credits'] - (float)$ac['debits']; ?>
                        <tr>
                            <td><code><?= e($ac['code']) ?></code></td>
                            <td class="fw-semibold"><?= e($ac['name']) ?></td>
                            <td><?= e(ucfirst($ac['account_type'])) ?></td>
                            <td><?= e(format_lkr($ac['debits'])) ?></td>
                            <td><?= e(format_lkr($ac['credits'])) ?></td>
                            <td class="fw-bold"><?= e(format_lkr($ac['account_type']==='asset'||$ac['account_type']==='expense' ? -$net : $net)) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Maker / Checker Payouts & Refunds -->
        <div class="row g-4 mb-4">
            <div class="col-lg-6">
                <div class="tl-card p-4 h-100">
                    <h5 class="fw-bold mb-3">Partner Payouts (Maker / Checker)</h5>
                    <form method="POST" class="row g-2 bg-light p-3 rounded mb-3">
                        <?= csrf_field() ?><input type="hidden" name="action" value="create_payout">
                        <div class="col-md-4"><select name="recipient_type" class="form-select form-select-sm"><option value="supplier">Supplier</option><option value="agency">Agency</option></select></div>
                        <div class="col-md-8"><select name="recipient_user_id" class="form-select form-select-sm"><?php foreach ($partners as $pt): ?><option value="<?= (int)$pt['id'] ?>"><?= e($pt['full_name']) ?></option><?php endforeach; ?></select></div>
                        <div class="col-md-4"><input type="number" step="0.01" name="gross_amount" class="form-control form-control-sm" placeholder="Gross LKR" required></div>
                        <div class="col-md-4"><input type="number" step="0.01" name="deductions" class="form-control form-control-sm" value="0" placeholder="Deductions"></div>
                        <div class="col-md-4"><input type="text" name="summary" class="form-control form-control-sm" placeholder="Settlement note" required></div>
                        <div class="col-12"><button class="btn btn-sm btn-tl-primary">Initiate Payout (Maker)</button></div>
                    </form>
                    <table class="table table-sm small mb-0">
                        <thead><tr><th>Ref</th><th>Recipient</th><th>Net</th><th>Status</th><th>Checker</th></tr></thead>
                        <tbody>
                        <?php foreach ($payouts as $po): ?>
                            <tr>
                                <td><?= e($po['payout_ref']) ?></td>
                                <td><?= e($po['recipient_name']) ?></td>
                                <td><?= e(format_lkr($po['net_amount'])) ?></td>
                                <td><?= status_badge($po['status']) ?></td>
                                <td>
                                    <?php if ($po['status'] === 'pending_checker'): ?>
                                    <form method="POST" class="d-inline"><?= csrf_field() ?><input type="hidden" name="action" value="checker_payout"><input type="hidden" name="payout_id" value="<?= (int)$po['id'] ?>"><button name="decision" value="paid" class="btn btn-xs btn-sm btn-success">Approve &amp; Pay</button></form>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="col-lg-6">
                <div class="tl-card p-4 h-100">
                    <h5 class="fw-bold mb-3">Security Deposit &amp; Customer Refunds</h5>
                    <form method="POST" class="row g-2 bg-light p-3 rounded mb-3">
                        <?= csrf_field() ?><input type="hidden" name="action" value="create_refund">
                        <div class="col-md-7"><select name="payment_intent_id" id="refundPiSel" class="form-select form-select-sm"><?php foreach ($paidIntents as $pi): ?><option value="<?= (int)$pi['id'] ?>" data-uid="<?= (int)$pi['payer_user_id'] ?>"><?= e($pi['payment_ref'] . ' - ' . $pi['full_name'] . ' (' . format_lkr($pi['amount']) . ')') ?></option><?php endforeach; ?></select></div>
                        <input type="hidden" name="user_id" id="refundUid" value="<?= (int)($paidIntents[0]['payer_user_id'] ?? 3) ?>">
                        <div class="col-md-5"><select name="refund_type" class="form-select form-select-sm"><option value="security_deposit">Security Deposit</option><option value="cancellation">Cancellation</option><option value="partial_adjustment">Partial Adjustment</option></select></div>
                        <div class="col-md-4"><input type="number" step="0.01" name="amount" class="form-control form-control-sm" placeholder="Refund LKR" required></div>
                        <div class="col-md-8"><input type="text" name="reason" class="form-control form-control-sm" placeholder="Reason (e.g. Clean return)" required></div>
                        <div class="col-12"><button class="btn btn-sm btn-tl-amber">Initiate Refund (Maker)</button></div>
                    </form>
                    <table class="table table-sm small mb-0">
                        <thead><tr><th>Ref</th><th>Customer</th><th>Amount</th><th>Status</th><th>Checker</th></tr></thead>
                        <tbody>
                        <?php foreach ($refunds as $rf): ?>
                            <tr>
                                <td><?= e($rf['refund_ref']) ?></td>
                                <td><?= e($rf['full_name']) ?></td>
                                <td><?= e(format_lkr($rf['amount'])) ?></td>
                                <td><?= status_badge($rf['status']) ?></td>
                                <td>
                                    <?php if ($rf['status'] === 'pending_checker'): ?>
                                    <form method="POST" class="d-inline"><?= csrf_field() ?><input type="hidden" name="action" value="checker_refund"><input type="hidden" name="refund_id" value="<?= (int)$rf['id'] ?>"><button class="btn btn-xs btn-sm btn-success">Process</button></form>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="tl-card p-4">
            <h5 class="fw-bold mb-3">Recent Immutable Ledger Entries</h5>
            <table class="table table-sm small mb-0">
                <thead><tr><th>Time</th><th>Group</th><th>Account</th><th>Debit / Credit</th><th>Amount</th><th>Description</th></tr></thead>
                <tbody>
                <?php foreach ($entries as $eRow): ?>
                    <tr><td><?= e(format_dt($eRow['created_at'])) ?></td><td><code><?= e(substr($eRow['transaction_group'], 0, 8)) ?></code></td><td><?= e($eRow['code']) ?></td><td><?= e(strtoupper($eRow['entry_type'])) ?></td><td><?= e(format_lkr($eRow['amount'])) ?></td><td><?= e($eRow['description']) ?></td></tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php $pagerLabel = 'payments'; require dirname(__DIR__, 2) . '/includes/pagination_controls.php'; ?>
    </main>
</div>
<script>
document.getElementById('refundPiSel')?.addEventListener('change', function () {
    const opt = this.options[this.selectedIndex];
    if (opt) document.getElementById('refundUid').value = opt.dataset.uid;
});
</script>
<?php require dirname(__DIR__, 2) . '/includes/footer.php'; ?>
