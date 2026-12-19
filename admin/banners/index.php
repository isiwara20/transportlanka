<?php
declare(strict_types=1);
require_once dirname(__DIR__, 2) . '/app/bootstrap.php';

$u = require_permission('cms.manage');
$pdo = db();

/**
 * Ensure home_banners exists on older installs that have not re-imported the full schema.
 */
function ensure_home_banners_table(PDO $pdo): void
{
    $pdo->exec(
        "CREATE TABLE IF NOT EXISTS `home_banners` (
          `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
          `sort_order` INT NOT NULL DEFAULT 0,
          `is_active` TINYINT(1) NOT NULL DEFAULT 1,
          `media_type` ENUM('image','video') NOT NULL DEFAULT 'image',
          `media_path` VARCHAR(255) NOT NULL,
          `poster_path` VARCHAR(255) NULL,
          `badge` VARCHAR(160) NULL,
          `title` VARCHAR(220) NOT NULL,
          `subtitle` VARCHAR(500) NULL,
          `cta_primary_label` VARCHAR(80) NULL,
          `cta_primary_url` VARCHAR(255) NULL,
          `cta_secondary_label` VARCHAR(80) NULL,
          `cta_secondary_url` VARCHAR(255) NULL,
          `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
          `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
          PRIMARY KEY (`id`),
          KEY `idx_hb_active_sort` (`is_active`, `sort_order`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
    );
}

function delete_uploaded_banner_file(?string $relativePath): void
{
    if (!$relativePath || !str_starts_with($relativePath, 'uploads/banners/')) {
        return;
    }
    $full = ROOT_PATH . DIRECTORY_SEPARATOR . str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $relativePath);
    if (is_file($full)) {
        @unlink($full);
    }
}

ensure_home_banners_table($pdo);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $act = $_POST['action'] ?? '';

    try {
        if ($act === 'save_banner') {
            $id = (int)($_POST['banner_id'] ?? 0);
            $mediaType = ($_POST['media_type'] ?? 'image') === 'video' ? 'video' : 'image';
            // Keep hero copy short so it always fits the fixed homepage banner height.
            $badge = limit_words(trim((string)($_POST['badge'] ?? '')), 8);
            $title = limit_words(trim((string)($_POST['title'] ?? '')), 10);
            $subtitle = limit_words(trim((string)($_POST['subtitle'] ?? '')), 18);
            if ($title === '') {
                throw new RuntimeException('Banner title is required (max 10 words).');
            }

            $payload = [
                'sort_order' => (int)($_POST['sort_order'] ?? 0),
                'is_active' => isset($_POST['is_active']) ? 1 : 0,
                'media_type' => $mediaType,
                'badge' => $badge !== '' ? $badge : null,
                'title' => $title,
                'subtitle' => $subtitle !== '' ? $subtitle : null,
                'cta_primary_label' => trim((string)($_POST['cta_primary_label'] ?? '')) ?: null,
                'cta_primary_url' => trim((string)($_POST['cta_primary_url'] ?? '')) ?: null,
                'cta_secondary_label' => trim((string)($_POST['cta_secondary_label'] ?? '')) ?: null,
                'cta_secondary_url' => trim((string)($_POST['cta_secondary_url'] ?? '')) ?: null,
            ];

            $existing = null;
            if ($id > 0) {
                $stmt = $pdo->prepare('SELECT * FROM home_banners WHERE id = ?');
                $stmt->execute([$id]);
                $existing = $stmt->fetch() ?: null;
                if (!$existing) {
                    throw new RuntimeException('Banner not found.');
                }
            }

            $mediaPath = $existing['media_path'] ?? '';
            $posterPath = $existing['poster_path'] ?? null;

            $hasNewMedia = isset($_FILES['media_file']) && ($_FILES['media_file']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE;
            if ($hasNewMedia) {
                if ($mediaType === 'video') {
                    $newMedia = secure_upload_public_video($_FILES['media_file'], 'banners');
                } else {
                    $newMedia = secure_upload_public_image($_FILES['media_file'], 'banners');
                }
                if ($existing) {
                    delete_uploaded_banner_file($existing['media_path'] ?? null);
                }
                $mediaPath = $newMedia;
            } elseif (!$existing) {
                throw new RuntimeException('Please upload a wide landscape banner image or video.');
            } elseif ($mediaType !== ($existing['media_type'] ?? 'image') && !$hasNewMedia) {
                throw new RuntimeException('Switching media type requires uploading a new file.');
            }

            $hasNewPoster = isset($_FILES['poster_file']) && ($_FILES['poster_file']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE;
            if ($mediaType === 'video' && $hasNewPoster) {
                $newPoster = secure_upload_public_image($_FILES['poster_file'], 'banners');
                if ($existing) {
                    delete_uploaded_banner_file($existing['poster_path'] ?? null);
                }
                $posterPath = $newPoster;
            } elseif ($mediaType === 'image') {
                if ($existing) {
                    delete_uploaded_banner_file($existing['poster_path'] ?? null);
                }
                $posterPath = null;
            }

            if ($mediaPath === '') {
                throw new RuntimeException('Banner media path is missing.');
            }

            if ($id > 0) {
                $pdo->prepare(
                    'UPDATE home_banners SET sort_order=?, is_active=?, media_type=?, media_path=?, poster_path=?,
                     badge=?, title=?, subtitle=?, cta_primary_label=?, cta_primary_url=?,
                     cta_secondary_label=?, cta_secondary_url=? WHERE id=?'
                )->execute([
                    $payload['sort_order'], $payload['is_active'], $payload['media_type'], $mediaPath, $posterPath,
                    $payload['badge'], $payload['title'], $payload['subtitle'],
                    $payload['cta_primary_label'], $payload['cta_primary_url'],
                    $payload['cta_secondary_label'], $payload['cta_secondary_url'], $id,
                ]);
                flash_set('success', 'Home banner updated.');
            } else {
                $pdo->prepare(
                    'INSERT INTO home_banners
                     (sort_order, is_active, media_type, media_path, poster_path, badge, title, subtitle,
                      cta_primary_label, cta_primary_url, cta_secondary_label, cta_secondary_url)
                     VALUES (?,?,?,?,?,?,?,?,?,?,?,?)'
                )->execute([
                    $payload['sort_order'], $payload['is_active'], $payload['media_type'], $mediaPath, $posterPath,
                    $payload['badge'], $payload['title'], $payload['subtitle'],
                    $payload['cta_primary_label'], $payload['cta_primary_url'],
                    $payload['cta_secondary_label'], $payload['cta_secondary_url'],
                ]);
                flash_set('success', 'Home banner created.');
            }
            audit_log('cms.banner_saved', 'home_banner', $id ?: (int)$pdo->lastInsertId(), [
                'media_type' => $mediaType,
                'title' => $title,
            ]);
        } elseif ($act === 'toggle_banner') {
            $id = (int)($_POST['banner_id'] ?? 0);
            $pdo->prepare('UPDATE home_banners SET is_active = 1 - is_active WHERE id = ?')->execute([$id]);
            flash_set('info', 'Banner visibility toggled.');
        } elseif ($act === 'delete_banner') {
            $id = (int)($_POST['banner_id'] ?? 0);
            $stmt = $pdo->prepare('SELECT * FROM home_banners WHERE id = ?');
            $stmt->execute([$id]);
            $row = $stmt->fetch();
            if ($row) {
                delete_uploaded_banner_file($row['media_path'] ?? null);
                delete_uploaded_banner_file($row['poster_path'] ?? null);
                $pdo->prepare('DELETE FROM home_banners WHERE id = ?')->execute([$id]);
                audit_log('cms.banner_deleted', 'home_banner', $id);
                flash_set('success', 'Banner deleted.');
            }
        }
    } catch (Throwable $e) {
        flash_set('danger', $e->getMessage());
    }

    redirect('admin/banners/');
}

$banners = $pdo->query('SELECT * FROM home_banners ORDER BY sort_order ASC, id ASC')->fetchAll();
$paged = paginate_collection($banners, 9);
$banners = $paged['rows'];
$pager = $paged['pager'];

$editId = (int)($_GET['edit'] ?? 0);
$editing = null;
foreach ($banners as $b) {
    if ((int)$b['id'] === $editId) {
        $editing = $b;
        break;
    }
}

$isPortalPage = true;
$portalType = 'admin';
$activeMenu = 'banners';
$pageTitle = 'Home Banners — ' . APP_NAME;
require dirname(__DIR__, 2) . '/includes/header.php';
?>
<div class="tl-portal-wrap">
    <?php require dirname(__DIR__, 2) . '/includes/sidebar.php'; ?>
    <main class="tl-main-content">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
            <div>
                <h3 class="fw-bold mb-1">Home Page Banners</h3>
                <p class="text-muted mb-0 small">Upload wide cinematic landscape images or videos for the homepage hero. Do not use square car studio photos here.</p>
            </div>
            <a href="<?= e(url('index.php')) ?>" target="_blank" class="btn btn-sm btn-outline-secondary">
                <i class="fa-solid fa-arrow-up-right-from-square me-1"></i>Preview Homepage
            </a>
        </div>

        <div class="row g-4">
            <div class="col-lg-5">
                <div class="tl-card p-4">
                    <h5 class="fw-bold mb-3"><?= $editing ? 'Edit Banner #' . (int)$editing['id'] : 'Add New Banner' ?></h5>
                    <form method="POST" enctype="multipart/form-data" class="row g-3">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="save_banner">
                        <input type="hidden" name="banner_id" value="<?= (int)($editing['id'] ?? 0) ?>">

                        <div class="col-6">
                            <label class="form-label small fw-semibold">Sort Order</label>
                            <input type="number" name="sort_order" class="form-control" value="<?= (int)($editing['sort_order'] ?? (count($banners) + 1)) ?>">
                        </div>
                        <div class="col-6">
                            <label class="form-label small fw-semibold">Media Type</label>
                            <select name="media_type" id="bannerMediaType" class="form-select">
                                <option value="image" <?= ($editing['media_type'] ?? 'image') === 'image' ? 'selected' : '' ?>>Image (JPG / PNG / WebP)</option>
                                <option value="video" <?= ($editing['media_type'] ?? '') === 'video' ? 'selected' : '' ?>>Video (MP4 / WebM)</option>
                            </select>
                        </div>

                        <div class="col-12">
                            <label class="form-label small fw-semibold">Title <span class="text-muted fw-normal">(max 10 words)</span></label>
                            <input type="text" name="title" class="form-control" required maxlength="90" value="<?= e($editing['title'] ?? '') ?>" placeholder="Hero headline">
                        </div>
                        <div class="col-12">
                            <label class="form-label small fw-semibold">Badge / Eyebrow <span class="text-muted fw-normal">(max 8 words)</span></label>
                            <input type="text" name="badge" class="form-control" maxlength="70" value="<?= e($editing['badge'] ?? '') ?>" placeholder="Short highlight label">
                        </div>
                        <div class="col-12">
                            <label class="form-label small fw-semibold">Subtitle <span class="text-muted fw-normal">(max 18 words)</span></label>
                            <textarea name="subtitle" rows="2" class="form-control" maxlength="160" placeholder="Supporting sentence"><?= e($editing['subtitle'] ?? '') ?></textarea>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Primary CTA Label</label>
                            <input type="text" name="cta_primary_label" class="form-control" value="<?= e($editing['cta_primary_label'] ?? '') ?>">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Primary CTA URL</label>
                            <input type="text" name="cta_primary_url" class="form-control" value="<?= e($editing['cta_primary_url'] ?? '') ?>" placeholder="self-drive.php">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Secondary CTA Label</label>
                            <input type="text" name="cta_secondary_label" class="form-control" value="<?= e($editing['cta_secondary_label'] ?? '') ?>">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Secondary CTA URL</label>
                            <input type="text" name="cta_secondary_url" class="form-control" value="<?= e($editing['cta_secondary_url'] ?? '') ?>" placeholder="shared-routes.php">
                        </div>

                        <div class="col-12">
                            <label class="form-label small fw-semibold">
                                Banner Media File
                                <span class="text-muted fw-normal">(wide landscape 16:9 / 21:9 — not square car photos)</span>
                            </label>
                            <input type="file" name="media_file" id="bannerMediaFile" class="form-control" accept="image/jpeg,image/png,image/webp,video/mp4,video/webm,video/quicktime" <?= $editing ? '' : 'required' ?>>
                            <?php if ($editing): ?>
                            <div class="form-text">Leave empty to keep current file: <code><?= e($editing['media_path']) ?></code></div>
                            <?php else: ?>
                            <div class="form-text">Images max 5 MB. Videos max 40 MB (MP4 recommended).</div>
                            <?php endif; ?>
                        </div>

                        <div class="col-12" id="posterUploadWrap" style="<?= ($editing['media_type'] ?? 'image') === 'video' ? '' : 'display:none;' ?>">
                            <label class="form-label small fw-semibold">Video Poster Image (optional)</label>
                            <input type="file" name="poster_file" class="form-control" accept="image/jpeg,image/png,image/webp">
                            <?php if (!empty($editing['poster_path'])): ?>
                            <div class="form-text">Current poster: <code><?= e($editing['poster_path']) ?></code></div>
                            <?php endif; ?>
                        </div>

                        <div class="col-12">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" name="is_active" id="bannerActive" <?= !isset($editing) || !empty($editing['is_active']) ? 'checked' : '' ?>>
                                <label class="form-check-label" for="bannerActive">Active on homepage</label>
                            </div>
                        </div>

                        <div class="col-12 d-flex gap-2">
                            <button class="btn btn-tl-primary"><?= $editing ? 'Update Banner' : 'Add Banner' ?></button>
                            <?php if ($editing): ?>
                            <a href="<?= e(url('admin/banners/')) ?>" class="btn btn-outline-secondary">Cancel Edit</a>
                            <?php endif; ?>
                        </div>
                    </form>
                </div>
            </div>

            <div class="col-lg-7">
                <div class="tl-card p-4">
                    <h5 class="fw-bold mb-3">Current Banners (<?= count($banners) ?>)</h5>
                    <?php if (!$banners): ?>
                    <div class="alert alert-warning mb-0">No banners yet. Add a wide landscape image or video to populate the homepage hero.</div>
                    <?php else: ?>
                    <div class="d-grid gap-3">
                        <?php foreach ($banners as $b): ?>
                        <div class="border rounded-4 p-3">
                            <div class="row g-3 align-items-center">
                                <div class="col-md-4">
                                    <div class="admin-banner-preview rounded-3 overflow-hidden bg-dark">
                                        <?php if ($b['media_type'] === 'video'): ?>
                                        <video class="w-100" style="aspect-ratio:16/9;object-fit:cover;" muted playsinline
                                               <?= !empty($b['poster_path']) ? 'poster="' . e(url($b['poster_path'])) . '"' : '' ?>
                                               src="<?= e(url($b['media_path'])) ?>"></video>
                                        <?php else: ?>
                                        <img src="<?= e(url($b['media_path'])) ?>" alt="<?= e($b['title']) ?>" class="w-100" style="aspect-ratio:16/9;object-fit:cover;">
                                        <?php endif; ?>
                                    </div>
                                </div>
                                <div class="col-md-8">
                                    <div class="d-flex flex-wrap gap-2 mb-2">
                                        <span class="badge <?= $b['is_active'] ? 'bg-success' : 'bg-secondary' ?>"><?= $b['is_active'] ? 'Active' : 'Hidden' ?></span>
                                        <span class="badge bg-info text-dark text-uppercase"><?= e($b['media_type']) ?></span>
                                        <span class="badge bg-light text-dark border">Order <?= (int)$b['sort_order'] ?></span>
                                    </div>
                                    <h6 class="fw-bold mb-1"><?= e($b['title']) ?></h6>
                                    <div class="small text-muted mb-2"><?= e($b['subtitle'] ?? '') ?></div>
                                    <div class="small text-muted mb-3"><code><?= e($b['media_path']) ?></code></div>
                                    <div class="d-flex flex-wrap gap-2">
                                        <a href="?edit=<?= (int)$b['id'] ?>" class="btn btn-sm btn-outline-primary">Edit</a>
                                        <form method="POST" class="d-inline">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="action" value="toggle_banner">
                                            <input type="hidden" name="banner_id" value="<?= (int)$b['id'] ?>">
                                            <button class="btn btn-sm btn-outline-secondary"><?= $b['is_active'] ? 'Hide' : 'Show' ?></button>
                                        </form>
                                        <form method="POST" class="d-inline" onsubmit="return confirm('Delete this banner permanently?');">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="action" value="delete_banner">
                                            <input type="hidden" name="banner_id" value="<?= (int)$b['id'] ?>">
                                            <button class="btn btn-sm btn-outline-danger">Delete</button>
                                        </form>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        <?php $pagerLabel = 'banners'; require dirname(__DIR__, 2) . '/includes/pagination_controls.php'; ?>
    </main>
</div>
<script>
document.getElementById('bannerMediaType')?.addEventListener('change', function () {
    const isVideo = this.value === 'video';
    document.getElementById('posterUploadWrap').style.display = isVideo ? '' : 'none';
    const fileInput = document.getElementById('bannerMediaFile');
    if (fileInput) {
        fileInput.accept = isVideo
            ? 'video/mp4,video/webm,video/quicktime'
            : 'image/jpeg,image/png,image/webp';
    }
});
</script>
<?php require dirname(__DIR__, 2) . '/includes/footer.php'; ?>
