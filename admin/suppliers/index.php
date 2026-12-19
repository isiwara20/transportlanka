<?php
declare(strict_types=1);
require_once dirname(__DIR__, 2) . '/app/bootstrap.php';

$u = require_permission('kyc.review');
$pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $act = $_POST['action'] ?? '';
    if ($act === 'verify_supplier') {
        $sid = (int)$_POST['supplier_id'];
        $status = $_POST['status'] === 'verified' ? 'verified' : 'rejected';
        $pdo->prepare('UPDATE supplier_profiles SET kyc_status = ?, bank_verified = ? WHERE id = ?')->execute([$status, $status === 'verified' ? 1 : 0, $sid]);
        audit_log('kyc.supplier_reviewed', 'supplier', $sid, ['status' => $status]);
        flash_set('success', 'Supplier KYC updated to ' . $status);
    } elseif ($act === 'review_doc') {
        $did = (int)$_POST['doc_id'];
        $status = $_POST['doc_status'] === 'approved' ? 'approved' : 'rejected';
        $reason = trim((string)($_POST['rejection_reason'] ?? ''));
        $pdo->prepare('UPDATE documents SET review_status = ?, rejection_reason = ?, reviewed_by = ?, reviewed_at = NOW() WHERE id = ?')
            ->execute([$status, $reason ?: null, $u['id'], $did]);
        $docRow = $pdo->query("SELECT user_id, entity_type, entity_id FROM documents WHERE id = $did")->fetch();
        if ($docRow) {
            if ($docRow['entity_type'] === 'customer') {
                $pdo->prepare('UPDATE customer_profiles SET kyc_status = ? WHERE user_id = ?')->execute([$status === 'approved' ? 'verified' : 'rejected', $docRow['user_id']]);
            } elseif ($docRow['entity_type'] === 'supplier') {
                $pdo->prepare('UPDATE supplier_profiles SET kyc_status = ? WHERE user_id = ?')->execute([$status === 'approved' ? 'verified' : 'rejected', $docRow['user_id']]);
            }
            NotificationService::send((int)$docRow['user_id'], 'kyc_status', 'KYC Document ' . ucfirst($status), $reason ?: 'Your uploaded verification document has been ' . $status . '.');
        }
        flash_set('success', 'Document review saved.');
    }
    redirect('admin/suppliers/');
}

$suppliers = $pdo->query("SELECT sp.*, u.full_name, u.email, u.phone FROM supplier_profiles sp INNER JOIN users u ON u.id = sp.user_id ORDER BY sp.id DESC")->fetchAll();
$paged = paginate_collection($suppliers, 9);
$suppliers = $paged['rows'];
$pager = $paged['pager'];

$docs = $pdo->query("SELECT d.*, u.full_name, u.email FROM documents d INNER JOIN users u ON u.id = d.user_id ORDER BY FIELD(d.review_status,'pending','rejected','approved'), d.created_at DESC")->fetchAll();

$isPortalPage = true;
$portalType = 'admin';
$activeMenu = 'suppliers';
$pageTitle = 'Suppliers & AI-Assisted KYC Queue — ' . APP_NAME;
require dirname(__DIR__, 2) . '/includes/header.php';
?>
<div class="tl-portal-wrap">
    <?php require dirname(__DIR__, 2) . '/includes/sidebar.php'; ?>
    <main class="tl-main-content">
        <h3 class="fw-bold mb-4">Suppliers &amp; AI-Assisted KYC Document Verification</h3>

        <div class="tl-card p-4 mb-4">
            <h5 class="fw-bold mb-3">Registered Suppliers</h5>
            <div class="table-responsive">
                <table class="table table-sm small align-middle mb-0">
                    <thead><tr><th>Business</th><th>BR #</th><th>City</th><th>Bank</th><th>KYC</th><th>Action</th></tr></thead>
                    <tbody>
                    <?php foreach ($suppliers as $s): ?>
                        <tr>
                            <td><strong><?= e($s['business_name']) ?></strong><div class="text-muted"><?= e($s['full_name']) ?> &bull; <?= e($s['email']) ?></div></td>
                            <td><?= e($s['business_reg_no'] ?? '-') ?></td>
                            <td><?= e($s['base_city']) ?></td>
                            <td><?= $s['bank_verified'] ? '<span class="badge bg-success">Verified</span>' : '<span class="badge bg-warning text-dark">Pending</span>' ?></td>
                            <td><?= status_badge($s['kyc_status']) ?></td>
                            <td>
                                <form method="POST" class="d-inline-flex gap-1">
                                    <?= csrf_field() ?><input type="hidden" name="action" value="verify_supplier"><input type="hidden" name="supplier_id" value="<?= (int)$s['id'] ?>">
                                    <button name="status" value="verified" class="btn btn-sm btn-success">Approve</button>
                                    <button name="status" value="rejected" class="btn btn-sm btn-outline-danger">Reject</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="tl-card p-4">
            <h5 class="fw-bold mb-2">KYC Document Queue (AI Pre-Check Assisted)</h5>
            <p class="small text-muted mb-3">AI flags quality, expiry, and Sri Lankan NIC syntax to assist reviewers; human reviewer decision is mandatory.</p>
            <div class="table-responsive">
                <table class="table table-sm small align-middle mb-0">
                    <thead><tr><th>User</th><th>Doc Type &amp; #</th><th>AI Confidence &amp; Flag</th><th>Status</th><th>Private File</th><th>Decision</th></tr></thead>
                    <tbody>
                    <?php if (empty($docs)): ?><tr><td colspan="6" class="text-muted text-center py-3">No KYC documents pending review.</td></tr><?php endif; ?>
                    <?php foreach ($docs as $d): ?>
                        <tr>
                            <td><?= e($d['full_name']) ?><div class="text-muted"><?= e($d['entity_type']) ?></div></td>
                            <td><strong><?= e(strtoupper($d['doc_type'])) ?></strong><div class="text-muted"><?= e($d['doc_number']) ?></div></td>
                            <td><?= e((string)$d['ai_confidence']) ?>% &bull; <code><?= e($d['ai_quality_flag']) ?></code></td>
                            <td><?= status_badge($d['review_status']) ?></td>
                            <td><a href="<?= e(url('document-view.php?id=' . (int)$d['id'])) ?>" target="_blank" class="btn btn-sm btn-outline-secondary">Open Private Doc</a></td>
                            <td>
                                <form method="POST" class="d-flex gap-1">
                                    <?= csrf_field() ?><input type="hidden" name="action" value="review_doc"><input type="hidden" name="doc_id" value="<?= (int)$d['id'] ?>">
                                    <input type="text" name="rejection_reason" class="form-control form-control-sm" placeholder="Reason if rejecting" style="width:140px;">
                                    <button name="doc_status" value="approved" class="btn btn-sm btn-success">Approve</button>
                                    <button name="doc_status" value="rejected" class="btn btn-sm btn-danger">Reject</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
        <?php $pagerLabel = 'suppliers'; require dirname(__DIR__, 2) . '/includes/pagination_controls.php'; ?>
    </main>
</div>
<?php require dirname(__DIR__, 2) . '/includes/footer.php'; ?>
