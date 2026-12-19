<?php
declare(strict_types=1);
require_once dirname(__DIR__, 2) . '/app/bootstrap.php';

$u = require_role(['supplier', 'super_admin']);
$pdo = db();
$ids = user_profile_ids((int)$u['id']);
$supId = (int)($ids['supplier_id'] ?? 1);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $action = $_POST['action'] ?? '';
    try {
        if ($action === 'upload_kyc') {
            KycService::uploadDocument((int)$u['id'], 'supplier', $supId, $_POST['doc_type'], $_FILES['doc_file'], $_POST['doc_number'] ?? null, null);
            flash_set('success', 'Supplier document uploaded securely to private storage.');
        } elseif ($action === 'add_bank') {
            $accNo = trim((string)$_POST['account_number']);
            $pdo->prepare('INSERT INTO bank_accounts (user_id, account_holder, bank_name, branch_name, account_number_masked, account_number_enc) VALUES (?, ?, ?, ?, ?, ?)')
                ->execute([$u['id'], trim((string)$_POST['account_holder']), trim((string)$_POST['bank_name']), trim((string)$_POST['branch_name']), mask_string($accNo, 4), encrypt_secret($accNo)]);
            flash_set('success', 'Bank account saved (encrypted & masked).');
        }
    } catch (Throwable $e) {
        flash_set('danger', $e->getMessage());
    }
    redirect('supplier/profile/');
}

$docs = $pdo->query("SELECT * FROM documents WHERE user_id = {$u['id']} ORDER BY created_at DESC")->fetchAll();
$banks = $pdo->query("SELECT * FROM bank_accounts WHERE user_id = {$u['id']}")->fetchAll();

$isPortalPage = true;
$portalType = 'supplier';
$activeMenu = 'profile';
$pageTitle = 'Supplier KYC & Bank Profile — ' . APP_NAME;
require dirname(__DIR__, 2) . '/includes/header.php';
?>
<div class="tl-portal-wrap">
    <?php require dirname(__DIR__, 2) . '/includes/sidebar.php'; ?>
    <main class="tl-main-content">
        <h3 class="fw-bold mb-4">Business Verification &amp; Bank Accounts</h3>
        <div class="row g-4">
            <div class="col-lg-6">
                <div class="tl-card p-4 mb-4">
                    <h5 class="fw-bold mb-3">Upload KYC / Business Docs</h5>
                    <form method="POST" enctype="multipart/form-data" class="row g-2">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="upload_kyc">
                        <div class="col-md-6"><select name="doc_type" class="form-select form-select-sm"><option value="business_reg">Business Registration (BR)</option><option value="nic">Owner NIC</option><option value="insurance">Fleet Insurance</option></select></div>
                        <div class="col-md-6"><input type="text" name="doc_number" class="form-control form-control-sm" placeholder="Document No." required></div>
                        <div class="col-12"><input type="file" name="doc_file" class="form-control form-control-sm" required></div>
                        <div class="col-12"><button class="btn btn-tl-teal btn-sm">Upload Privately</button></div>
                    </form>
                </div>
                <div class="tl-card p-4">
                    <h6 class="fw-bold mb-2">Submitted Documents</h6>
                    <?php foreach ($docs as $d): ?>
                    <div class="d-flex justify-content-between small border-bottom py-2">
                        <span><?= e(strtoupper($d['doc_type'])) ?> (<?= e($d['doc_number']) ?>)</span>
                        <span><?= status_badge($d['review_status']) ?> <a href="<?= e(url('document-view.php?id=' . (int)$d['id'])) ?>" target="_blank">View</a></span>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
            <div class="col-lg-6">
                <div class="tl-card p-4">
                    <h5 class="fw-bold mb-3">Payout Bank Accounts</h5>
                    <form method="POST" class="row g-2 mb-3">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="add_bank">
                        <div class="col-md-6"><input type="text" name="account_holder" class="form-control form-control-sm" placeholder="Account Holder" required></div>
                        <div class="col-md-6"><input type="text" name="bank_name" class="form-control form-control-sm" placeholder="Bank Name" required></div>
                        <div class="col-md-6"><input type="text" name="branch_name" class="form-control form-control-sm" placeholder="Branch" required></div>
                        <div class="col-md-6"><input type="text" name="account_number" class="form-control form-control-sm" placeholder="Account Number" required></div>
                        <div class="col-12"><button class="btn btn-tl-primary btn-sm">Save Bank Account</button></div>
                    </form>
                    <?php foreach ($banks as $b): ?>
                    <div class="small border-bottom py-2"><strong><?= e($b['bank_name']) ?></strong> (<?= e($b['branch_name']) ?>) &bull; <?= e($b['account_number_masked']) ?> <?= $b['is_verified'] ? '<span class="badge bg-success">Verified</span>' : '<span class="badge bg-warning text-dark">Pending</span>' ?></div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </main>
</div>
<?php require dirname(__DIR__, 2) . '/includes/footer.php'; ?>
