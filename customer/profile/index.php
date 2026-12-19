<?php
declare(strict_types=1);
require_once dirname(__DIR__, 2) . '/app/bootstrap.php';

$u = require_role(['customer', 'super_admin']);
$pdo = db();
$uid = (int)$u['id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $action = $_POST['action'] ?? '';
    try {
        if ($action === 'update_profile') {
            $pdo->prepare('UPDATE users SET full_name = ?, phone = ?, preferred_lang = ? WHERE id = ?')
                ->execute([trim((string)$_POST['full_name']), trim((string)$_POST['phone']), $_POST['preferred_lang'] ?? 'en', $uid]);
            $pdo->prepare('UPDATE customer_profiles SET nic_or_passport = ?, driving_licence_no = ?, licence_expiry = ?, city = ?, address_line = ? WHERE user_id = ?')
                ->execute([trim((string)$_POST['nic']), trim((string)$_POST['licence_no']), $_POST['licence_expiry'] ?: null, trim((string)$_POST['city']), trim((string)$_POST['address']), $uid]);
            $_SESSION['lang'] = $_POST['preferred_lang'] ?? 'en';
            flash_set('success', 'Profile updated.');
        } elseif ($action === 'upload_doc') {
            $profId = (int)$pdo->query("SELECT id FROM customer_profiles WHERE user_id = $uid")->fetchColumn();
            KycService::uploadDocument($uid, 'customer', $profId ?: $uid, $_POST['doc_type'], $_FILES['doc_file'], $_POST['doc_number'] ?? null, $_POST['expiry_date'] ?? null);
            $pdo->prepare('UPDATE customer_profiles SET kyc_status = "pending" WHERE user_id = ?')->execute([$uid]);
            flash_set('success', 'Document uploaded securely to private storage and queued for KYC review.');
        }
    } catch (Throwable $e) {
        flash_set('danger', $e->getMessage());
    }
    redirect('customer/profile/');
}

$profStmt = $pdo->prepare('SELECT * FROM customer_profiles WHERE user_id = ?');
$profStmt->execute([$uid]);
$prof = $profStmt->fetch() ?: [];

$docsStmt = $pdo->prepare('SELECT * FROM documents WHERE user_id = ? ORDER BY created_at DESC');
$docsStmt->execute([$uid]);
$docs = $docsStmt->fetchAll();

$isPortalPage = true;
$portalType = 'customer';
$activeMenu = 'profile';
$pageTitle = 'Profile & KYC Documents — ' . APP_NAME;
require dirname(__DIR__, 2) . '/includes/header.php';
?>
<div class="tl-portal-wrap">
    <?php require dirname(__DIR__, 2) . '/includes/sidebar.php'; ?>
    <main class="tl-main-content">
        <h3 class="fw-bold mb-4">Profile &amp; Eligibility Verification (KYC)</h3>
        <div class="row g-4">
            <div class="col-lg-6">
                <div class="tl-card p-4">
                    <h5 class="fw-bold mb-3">Personal Details</h5>
                    <form method="POST" class="row g-3">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="update_profile">
                        <div class="col-md-6"><label class="form-label small">Full Name</label><input type="text" name="full_name" class="form-control form-control-sm" value="<?= e($u['full_name']) ?>" required></div>
                        <div class="col-md-6"><label class="form-label small">Phone</label><input type="text" name="phone" class="form-control form-control-sm" value="<?= e($u['phone']) ?>" required></div>
                        <div class="col-md-6"><label class="form-label small">NIC / Passport</label><input type="text" name="nic" class="form-control form-control-sm" value="<?= e($prof['nic_or_passport'] ?? '') ?>"></div>
                        <div class="col-md-6"><label class="form-label small">Driving Licence No.</label><input type="text" name="licence_no" class="form-control form-control-sm" value="<?= e($prof['driving_licence_no'] ?? '') ?>"></div>
                        <div class="col-md-6"><label class="form-label small">Licence Expiry</label><input type="date" name="licence_expiry" class="form-control form-control-sm" value="<?= e($prof['licence_expiry'] ?? '') ?>"></div>
                        <div class="col-md-6"><label class="form-label small">Preferred Language</label><select name="preferred_lang" class="form-select form-select-sm"><option value="en" <?= $u['preferred_lang']==='en'?'selected':'' ?>>English</option><option value="si" <?= $u['preferred_lang']==='si'?'selected':'' ?>>සිංහල</option><option value="ta" <?= $u['preferred_lang']==='ta'?'selected':'' ?>>தமிழ்</option></select></div>
                        <div class="col-md-6"><label class="form-label small">City</label><input type="text" name="city" class="form-control form-control-sm" value="<?= e($prof['city'] ?? '') ?>"></div>
                        <div class="col-md-6"><label class="form-label small">Address</label><input type="text" name="address" class="form-control form-control-sm" value="<?= e($prof['address_line'] ?? '') ?>"></div>
                        <div class="col-12"><button class="btn btn-tl-primary btn-sm">Save Profile</button></div>
                    </form>
                </div>
            </div>
            <div class="col-lg-6">
                <div class="tl-card p-4 mb-4">
                    <h5 class="fw-bold mb-3">Upload Verification Document (Private Storage)</h5>
                    <form method="POST" enctype="multipart/form-data" class="row g-2">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="upload_doc">
                        <div class="col-md-6"><label class="form-label small">Document Type</label><select name="doc_type" class="form-select form-select-sm"><option value="nic">NIC</option><option value="passport">Passport</option><option value="driving_licence">Driving Licence</option></select></div>
                        <div class="col-md-6"><label class="form-label small">Document Number</label><input type="text" name="doc_number" class="form-control form-control-sm" required></div>
                        <div class="col-md-6"><label class="form-label small">Expiry Date</label><input type="date" name="expiry_date" class="form-control form-control-sm"></div>
                        <div class="col-md-6"><label class="form-label small">File (JPG/PNG/PDF)</label><input type="file" name="doc_file" class="form-control form-control-sm" required></div>
                        <div class="col-12 mt-2"><button class="btn btn-tl-teal btn-sm">Upload &amp; Run Pre-Check</button></div>
                    </form>
                </div>
                <div class="tl-card p-4">
                    <h6 class="fw-bold mb-2">Uploaded Documents</h6>
                    <?php foreach ($docs as $d): ?>
                    <div class="d-flex justify-content-between align-items-center small border-bottom py-2">
                        <div><strong><?= e(strtoupper($d['doc_type'])) ?></strong> (<?= e($d['doc_number']) ?>) &bull; AI Flag: <code><?= e($d['ai_quality_flag']) ?></code></div>
                        <div class="d-flex gap-2 align-items-center"><?= status_badge($d['review_status']) ?> <a href="<?= e(url('document-view.php?id=' . (int)$d['id'])) ?>" target="_blank" class="btn btn-xs btn-sm btn-outline-secondary">View</a></div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </main>
</div>
<?php require dirname(__DIR__, 2) . '/includes/footer.php'; ?>
