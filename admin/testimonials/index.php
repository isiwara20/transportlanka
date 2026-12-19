<?php
declare(strict_types=1);
require_once dirname(__DIR__, 2) . '/app/bootstrap.php';

$u = require_permission('cms.manage');
$pdo = db();

$pdo->exec(
    "CREATE TABLE IF NOT EXISTS `testimonials` (
      `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
      `author_name` VARCHAR(120) NOT NULL,
      `author_location` VARCHAR(120) NULL,
      `rating` TINYINT UNSIGNED NOT NULL DEFAULT 5,
      `comment` VARCHAR(600) NOT NULL,
      `is_published` TINYINT(1) NOT NULL DEFAULT 1,
      `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
      PRIMARY KEY (`id`),
      KEY `idx_tm_pub` (`is_published`, `created_at`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
);

$pdo->exec(
    "CREATE TABLE IF NOT EXISTS `vehicle_reviews` (
      `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
      `vehicle_id` BIGINT UNSIGNED NOT NULL,
      `author_name` VARCHAR(120) NOT NULL,
      `author_location` VARCHAR(120) NULL,
      `rating` TINYINT UNSIGNED NOT NULL DEFAULT 5,
      `comment` VARCHAR(600) NOT NULL,
      `is_published` TINYINT(1) NOT NULL DEFAULT 1,
      `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
      PRIMARY KEY (`id`),
      KEY `idx_vr_vehicle` (`vehicle_id`, `is_published`, `created_at`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
);

$tab = ($_GET['tab'] ?? 'homepage') === 'vehicles' ? 'vehicles' : 'homepage';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $act = (string)($_POST['action'] ?? '');
    try {
        if ($act === 'delete_testimonial') {
            $id = (int)($_POST['testimonial_id'] ?? 0);
            $pdo->prepare('DELETE FROM testimonials WHERE id = ?')->execute([$id]);
            audit_log('cms.testimonial_deleted', 'testimonial', $id);
            flash_set('success', 'Homepage review deleted.');
            redirect('admin/testimonials/?tab=homepage');
        }
        if ($act === 'delete_vehicle_review') {
            $id = (int)($_POST['review_id'] ?? 0);
            $row = $pdo->prepare('SELECT vehicle_id FROM vehicle_reviews WHERE id = ?');
            $row->execute([$id]);
            $vehicleId = (int)($row->fetchColumn() ?: 0);
            $pdo->prepare('DELETE FROM vehicle_reviews WHERE id = ?')->execute([$id]);
            if ($vehicleId > 0) {
                $avg = $pdo->prepare(
                    'SELECT AVG(rating) FROM vehicle_reviews WHERE vehicle_id = ? AND is_published = 1'
                );
                $avg->execute([$vehicleId]);
                $value = $avg->fetchColumn();
                $pdo->prepare('UPDATE vehicles SET rating_avg = ? WHERE id = ?')
                    ->execute([$value !== null ? round((float)$value, 2) : 5.00, $vehicleId]);
            }
            audit_log('cms.vehicle_review_deleted', 'vehicle_review', $id);
            flash_set('success', 'Vehicle review deleted.');
            redirect('admin/testimonials/?tab=vehicles');
        }
        throw new RuntimeException('Unknown action.');
    } catch (Throwable $e) {
        flash_set('danger', $e->getMessage());
    }
    redirect('admin/testimonials/?tab=' . $tab);
}

$homeRows = $pdo->query('SELECT * FROM testimonials ORDER BY created_at DESC, id DESC')->fetchAll();
$paged = paginate_collection($homeRows, 9);
$homeRows = $paged['rows'];
$pager = $paged['pager'];

$vehicleRows = $pdo->query(
    'SELECT vr.*, v.title AS vehicle_title, v.registration_no
     FROM vehicle_reviews vr
     LEFT JOIN vehicles v ON v.id = vr.vehicle_id
     ORDER BY vr.created_at DESC, vr.id DESC'
)->fetchAll();

$isPortalPage = true;
$portalType = 'admin';
$activeMenu = 'testimonials';
$pageTitle = 'Reviews — ' . APP_NAME;
require dirname(__DIR__, 2) . '/includes/header.php';
?>
<div class="tl-portal-wrap">
    <?php require dirname(__DIR__, 2) . '/includes/sidebar.php'; ?>
    <main class="tl-main-content">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
            <div>
                <h3 class="fw-bold mb-1">Reviews</h3>
                <p class="text-muted mb-0 small">Homepage and vehicle reviews go live automatically. Admins can delete only.</p>
            </div>
            <?php if ($tab === 'homepage'): ?>
            <a href="<?= e(url('index.php#testimonials')) ?>" target="_blank" class="btn btn-sm btn-outline-secondary">
                <i class="fa-solid fa-arrow-up-right-from-square me-1"></i>Preview homepage
            </a>
            <?php endif; ?>
        </div>

        <ul class="nav nav-pills gap-2 mb-3">
            <li class="nav-item">
                <a class="nav-link <?= $tab === 'homepage' ? 'active' : '' ?>" href="<?= e(url('admin/testimonials/?tab=homepage')) ?>">
                    Homepage <span class="badge text-bg-light ms-1"><?= count($homeRows) ?></span>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?= $tab === 'vehicles' ? 'active' : '' ?>" href="<?= e(url('admin/testimonials/?tab=vehicles')) ?>">
                    Vehicles <span class="badge text-bg-light ms-1"><?= count($vehicleRows) ?></span>
                </a>
            </li>
        </ul>

        <?php if ($tab === 'homepage'): ?>
        <div class="tl-card p-0 overflow-hidden">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>ID</th>
                            <th>Author</th>
                            <th>Rating</th>
                            <th>Review</th>
                            <th>Date</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!$homeRows): ?>
                        <tr><td colspan="6" class="text-center text-muted py-4">No homepage reviews yet.</td></tr>
                        <?php endif; ?>
                        <?php foreach ($homeRows as $r): ?>
                        <tr>
                            <td class="small text-muted">#<?= (int)$r['id'] ?></td>
                            <td>
                                <div class="fw-semibold"><?= e($r['author_name']) ?></div>
                                <div class="small text-muted"><?= e($r['author_location'] ?: '—') ?></div>
                            </td>
                            <td class="text-warning small"><?= str_repeat('★', max(1, min(5, (int)$r['rating']))) ?></td>
                            <td class="small" style="max-width:28rem"><?= e($r['comment']) ?></td>
                            <td class="small text-muted"><?= e(format_dt($r['created_at'])) ?></td>
                            <td class="text-end">
                                <form method="POST" data-confirm="Delete this review permanently?">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="delete_testimonial">
                                    <input type="hidden" name="testimonial_id" value="<?= (int)$r['id'] ?>">
                                    <button class="btn btn-sm btn-outline-danger"><i class="fa-solid fa-trash"></i></button>
                                </form>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
        <?php else: ?>
        <div class="tl-card p-0 overflow-hidden">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>ID</th>
                            <th>Vehicle</th>
                            <th>Author</th>
                            <th>Rating</th>
                            <th>Review</th>
                            <th>Date</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!$vehicleRows): ?>
                        <tr><td colspan="7" class="text-center text-muted py-4">No vehicle reviews yet.</td></tr>
                        <?php endif; ?>
                        <?php foreach ($vehicleRows as $r): ?>
                        <tr>
                            <td class="small text-muted">#<?= (int)$r['id'] ?></td>
                            <td>
                                <a href="<?= e(url('vehicle.php?id=' . (int)$r['vehicle_id'])) ?>" target="_blank" class="fw-semibold text-decoration-none">
                                    <?= e($r['vehicle_title'] ?: ('Vehicle #' . (int)$r['vehicle_id'])) ?>
                                </a>
                                <div class="small text-muted notranslate"><?= e($r['registration_no'] ?: '—') ?></div>
                            </td>
                            <td>
                                <div class="fw-semibold"><?= e($r['author_name']) ?></div>
                                <div class="small text-muted"><?= e($r['author_location'] ?: '—') ?></div>
                            </td>
                            <td class="text-warning small"><?= str_repeat('★', max(1, min(5, (int)$r['rating']))) ?></td>
                            <td class="small" style="max-width:28rem"><?= e($r['comment']) ?></td>
                            <td class="small text-muted"><?= e(format_dt($r['created_at'])) ?></td>
                            <td class="text-end">
                                <form method="POST" data-confirm="Delete this vehicle review permanently?">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="delete_vehicle_review">
                                    <input type="hidden" name="review_id" value="<?= (int)$r['id'] ?>">
                                    <button class="btn btn-sm btn-outline-danger"><i class="fa-solid fa-trash"></i></button>
                                </form>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
        <?php endif; ?>
        <?php $pagerLabel = 'testimonials'; require dirname(__DIR__, 2) . '/includes/pagination_controls.php'; ?>
    </main>
</div>
<?php require dirname(__DIR__, 2) . '/includes/footer.php'; ?>
