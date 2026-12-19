<?php
declare(strict_types=1);
require_once __DIR__ . '/app/bootstrap.php';
$cms = db()->query("SELECT * FROM cms_pages WHERE slug = 'about' LIMIT 1")->fetch();
$langColTitle = 'title_' . current_lang();
$langColBody = 'content_' . current_lang();
$title = ($cms[$langColTitle] ?? '') ?: ($cms['title_en'] ?? 'About Us');
$body = ($cms[$langColBody] ?? '') ?: ($cms['content_en'] ?? '');
$pageTitle = $title . ' — ' . APP_NAME;
require __DIR__ . '/includes/header.php';
?>
<div class="container py-5">
    <div class="tl-card p-4 p-lg-5">
        <span class="badge bg-info text-dark mb-2"><?= e(__('site.tagline')) ?></span>
        <h1 class="fw-bold mb-3"><?= e($title) ?></h1>
        <p class="lead text-muted"><?= nl2br(e($body)) ?></p>
        <hr class="my-4">
        <div class="row g-4 text-center">
            <div class="col-md-3"><h3 class="fw-bold text-info">25</h3><div class="small text-muted">Districts Covered</div></div>
            <div class="col-md-3"><h3 class="fw-bold text-info">4</h3><div class="small text-muted">Booking Business Models</div></div>
            <div class="col-md-3"><h3 class="fw-bold text-info">13</h3><div class="small text-muted">Vehicle Categories</div></div>
            <div class="col-md-3"><h3 class="fw-bold text-info">3</h3><div class="small text-muted">Languages (EN / SI / TA)</div></div>
        </div>
    </div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
