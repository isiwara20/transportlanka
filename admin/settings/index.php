<?php
declare(strict_types=1);
require_once dirname(__DIR__, 2) . '/app/bootstrap.php';

$u = require_permission('admin.dashboard');
$pdo = db();

ensure_site_contact_settings();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $act = $_POST['action'] ?? '';
    if ($act === 'save_cms') {
        require_permission('cms.manage');
        $pdo->prepare('UPDATE cms_pages SET title_en=?, title_si=?, title_ta=?, content_en=? WHERE id=?')
            ->execute([trim((string)$_POST['title_en']), trim((string)$_POST['title_si']), trim((string)$_POST['title_ta']), trim((string)$_POST['content_en']), (int)$_POST['page_id']]);
        flash_set('success', 'CMS page updated.');
    } elseif ($act === 'save_translation') {
        require_permission('cms.manage');
        $pdo->prepare('INSERT INTO translations (lang_key, en_text, si_text, ta_text) VALUES (?, ?, ?, ?) ON DUPLICATE KEY UPDATE en_text=VALUES(en_text), si_text=VALUES(si_text), ta_text=VALUES(ta_text)')
            ->execute([trim((string)$_POST['lang_key']), trim((string)$_POST['en_text']), trim((string)$_POST['si_text']), trim((string)$_POST['ta_text'])]);
        flash_set('success', 'Multilingual translation saved.');
    } elseif ($act === 'save_settings') {
        require_permission('settings.manage');
        foreach (($_POST['settings'] ?? []) as $k => $v) {
            $key = (string)$k;
            $grp = $pdo->prepare('SELECT setting_group FROM system_settings WHERE setting_key = ? LIMIT 1');
            $grp->execute([$key]);
            $group = (string)($grp->fetchColumn() ?: 'general');
            set_setting($key, trim((string)$v), $group);
        }
        flash_set('success', 'System settings updated.');
    } elseif ($act === 'save_contact_social') {
        require_permission('settings.manage');
        set_setting('support_hotline', trim((string)($_POST['support_hotline'] ?? '')), 'contact');
        set_setting('support_email', trim((string)($_POST['support_email'] ?? '')), 'contact');
        set_setting('social_facebook', trim((string)($_POST['social_facebook'] ?? '')), 'social');
        set_setting('social_instagram', trim((string)($_POST['social_instagram'] ?? '')), 'social');
        set_setting('social_whatsapp', trim((string)($_POST['social_whatsapp'] ?? '')), 'social');
        set_setting('social_tiktok', trim((string)($_POST['social_tiktok'] ?? '')), 'social');
        flash_set('success', 'Contact number and social links updated.');
    }
    redirect('admin/settings/');
}

if (isset($_GET['download_sql']) && has_permission('settings.manage')) {
    $file = ROOT_PATH . '/database/transportlanka.sql';
    if (is_file($file)) {
        header('Content-Type: application/sql');
        header('Content-Disposition: attachment; filename="transportlanka-backup-' . date('Ymd') . '.sql"');
        readfile($file);
        exit;
    }
}

$cmsPages = $pdo->query("SELECT * FROM cms_pages ORDER BY id ASC")->fetchAll();
$contactSocialKeys = ['support_hotline', 'support_email', 'social_facebook', 'social_instagram', 'social_whatsapp', 'social_tiktok'];
$settings = array_values(array_filter(
    $pdo->query("SELECT * FROM system_settings ORDER BY setting_group, setting_key")->fetchAll(),
    static fn(array $row): bool => !in_array((string)$row['setting_key'], $contactSocialKeys, true)
));
$translations = $pdo->query("SELECT * FROM translations ORDER BY id DESC LIMIT 20")->fetchAll();

$isPortalPage = true;
$portalType = 'admin';
$activeMenu = 'settings';
$pageTitle = 'CMS, Multilingual & Settings — ' . APP_NAME;
require dirname(__DIR__, 2) . '/includes/header.php';
?>
<div class="tl-portal-wrap">
    <?php require dirname(__DIR__, 2) . '/includes/sidebar.php'; ?>
    <main class="tl-main-content">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h3 class="fw-bold mb-0">CMS, Multilingual Content &amp; System Settings</h3>
            <a href="?download_sql=1" class="btn btn-sm btn-outline-primary"><i class="fa-solid fa-database me-1"></i>Download SQL Schema</a>
        </div>

        <div class="tl-card p-4 mb-4">
            <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-3">
                <div>
                    <h5 class="fw-bold mb-1">Contact &amp; Social Media</h5>
                    <p class="small text-muted mb-0">Footer phone number and social icon links (leave blank to hide an icon).</p>
                </div>
            </div>
            <form method="POST" class="row g-3">
                <?= csrf_field() ?><input type="hidden" name="action" value="save_contact_social">
                <div class="col-md-6">
                    <label class="form-label small fw-semibold">Support hotline</label>
                    <input type="text" name="support_hotline" class="form-control form-control-sm" value="<?= e(get_setting('support_hotline', '+94 775 61 68 69')) ?>" placeholder="+94 775 61 68 69">
                </div>
                <div class="col-md-6">
                    <label class="form-label small fw-semibold">Support email</label>
                    <input type="email" name="support_email" class="form-control form-control-sm" value="<?= e(get_setting('support_email', 'support@transportlanka.com')) ?>">
                </div>
                <div class="col-md-6">
                    <label class="form-label small fw-semibold"><i class="fa-brands fa-facebook-f me-1"></i>Facebook URL</label>
                    <input type="url" name="social_facebook" class="form-control form-control-sm" value="<?= e(get_setting('social_facebook')) ?>" placeholder="https://facebook.com/...">
                </div>
                <div class="col-md-6">
                    <label class="form-label small fw-semibold"><i class="fa-brands fa-instagram me-1"></i>Instagram URL</label>
                    <input type="url" name="social_instagram" class="form-control form-control-sm" value="<?= e(get_setting('social_instagram')) ?>" placeholder="https://instagram.com/...">
                </div>
                <div class="col-md-6">
                    <label class="form-label small fw-semibold"><i class="fa-brands fa-whatsapp me-1"></i>WhatsApp link</label>
                    <input type="url" name="social_whatsapp" class="form-control form-control-sm" value="<?= e(get_setting('social_whatsapp')) ?>" placeholder="https://wa.me/94775616869">
                </div>
                <div class="col-md-6">
                    <label class="form-label small fw-semibold"><i class="fa-brands fa-tiktok me-1"></i>TikTok URL</label>
                    <input type="url" name="social_tiktok" class="form-control form-control-sm" value="<?= e(get_setting('social_tiktok')) ?>" placeholder="https://www.tiktok.com/@...">
                </div>
                <div class="col-12">
                    <button class="btn btn-sm btn-tl-teal"><i class="fa-solid fa-floppy-disk me-1"></i>Save contact &amp; social links</button>
                </div>
            </form>
        </div>

        <div class="row g-4 mb-4">
            <div class="col-lg-6">
                <div class="tl-card p-4 h-100">
                    <h5 class="fw-bold mb-3">System &amp; Integration Settings</h5>
                    <form method="POST">
                        <?= csrf_field() ?><input type="hidden" name="action" value="save_settings">
                        <?php foreach ($settings as $st): ?>
                        <div class="mb-2 row align-items-center small">
                            <label class="col-6 col-form-label text-muted"><?= e($st['setting_key']) ?></label>
                            <div class="col-6"><input type="text" name="settings[<?= e($st['setting_key']) ?>]" value="<?= e($st['setting_value']) ?>" class="form-control form-control-sm"></div>
                        </div>
                        <?php endforeach; ?>
                        <button class="btn btn-sm btn-tl-primary mt-2">Save Settings</button>
                    </form>
                </div>
            </div>
            <div class="col-lg-6">
                <div class="tl-card p-4 h-100">
                    <h5 class="fw-bold mb-3">Custom Multilingual Overrides (EN / SI / TA)</h5>
                    <form method="POST" class="row g-2 mb-3">
                        <?= csrf_field() ?><input type="hidden" name="action" value="save_translation">
                        <div class="col-6"><input type="text" name="lang_key" class="form-control form-control-sm" placeholder="Key (e.g. hero.title)" required></div>
                        <div class="col-6"><input type="text" name="en_text" class="form-control form-control-sm" placeholder="English" required></div>
                        <div class="col-6"><input type="text" name="si_text" class="form-control form-control-sm" placeholder="සිංහල"></div>
                        <div class="col-6"><input type="text" name="ta_text" class="form-control form-control-sm" placeholder="தமிழ்"></div>
                        <div class="col-12"><button class="btn btn-sm btn-tl-teal">Save Translation Override</button></div>
                    </form>
                    <?php foreach ($translations as $tr): ?>
                    <div class="small border-bottom py-1"><code><?= e($tr['lang_key']) ?></code>: <?= e($tr['en_text']) ?></div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>

        <div class="tl-card p-4">
            <h5 class="fw-bold mb-3">CMS Pages (About, Terms, Privacy)</h5>
            <?php foreach ($cmsPages as $pg): ?>
            <form method="POST" class="border rounded p-3 mb-3">
                <?= csrf_field() ?><input type="hidden" name="action" value="save_cms"><input type="hidden" name="page_id" value="<?= (int)$pg['id'] ?>">
                <div class="row g-2 mb-2">
                    <div class="col-md-4"><label class="small">Title (EN)</label><input type="text" name="title_en" class="form-control form-control-sm" value="<?= e($pg['title_en']) ?>"></div>
                    <div class="col-md-4"><label class="small">Title (SI)</label><input type="text" name="title_si" class="form-control form-control-sm" value="<?= e($pg['title_si']) ?>"></div>
                    <div class="col-md-4"><label class="small">Title (TA)</label><input type="text" name="title_ta" class="form-control form-control-sm" value="<?= e($pg['title_ta']) ?>"></div>
                </div>
                <textarea name="content_en" rows="2" class="form-control form-control-sm mb-2"><?= e($pg['content_en']) ?></textarea>
                <button class="btn btn-sm btn-outline-primary">Update Page (<?= e($pg['slug']) ?>)</button>
            </form>
            <?php endforeach; ?>
        </div>
    </main>
</div>
<?php require dirname(__DIR__, 2) . '/includes/footer.php'; ?>
