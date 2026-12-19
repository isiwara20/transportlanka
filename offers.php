<?php
declare(strict_types=1);
require_once __DIR__ . '/app/bootstrap.php';

$promos = db()->query(
    'SELECT * FROM promotions WHERE is_active = 1 ORDER BY valid_until ASC'
)->fetchAll();

$pageTitle = __('nav.offers') . ' — ' . APP_NAME;
require __DIR__ . '/includes/header.php';
?>
<section class="tl-page-banner" style="--tl-page-banner-accent: #F5A45D; --tl-page-banner-position: center 45%; --tl-page-banner-image: url('<?= e(url('assets/images/page-banners/offers.jpg')) ?>');">
    <div class="tl-page-banner-media" aria-hidden="true"></div>
    <div class="tl-page-banner-shade" aria-hidden="true"></div>
    <div class="container tl-page-banner-inner">
        <div class="tl-page-banner-copy">
            <span class="tl-page-banner-eyebrow"><i class="fa-solid fa-tags"></i>Promo codes</span>
            <h1 class="tl-page-banner-title"><?= e(__('nav.offers')) ?></h1>
            <p class="tl-page-banner-subtitle">Active LKR discounts for instant bookings and shared-route seats — copy a code and apply at checkout.</p>
        </div>
    </div>
</section>

<div class="tl-partner-page">
    <div class="container py-4 py-lg-5">
        <?php if (!$promos): ?>
        <div class="tl-shared-empty">
            <i class="fa-solid fa-tags"></i>
            <p class="mb-0">No active offers right now. Check back soon.</p>
        </div>
        <?php else: ?>
        <div class="tl-offers-grid">
            <?php foreach ($promos as $p):
                $discountLabel = ($p['discount_type'] ?? '') === 'percentage'
                    ? rtrim(rtrim(number_format((float)$p['discount_value'], 1), '0'), '.') . '% OFF'
                    : format_lkr($p['discount_value']) . ' OFF';
            ?>
            <article class="tl-offer-card">
                <div class="tl-offer-card-top">
                    <div class="tl-offer-code-row">
                        <span class="tl-offer-code"><?= e($p['promo_code']) ?></span>
                        <button type="button" class="tl-offer-copy copy-promo-btn" data-code="<?= e($p['promo_code']) ?>" aria-label="Copy <?= e($p['promo_code']) ?>">
                            <i class="fa-regular fa-copy"></i>
                            <span>Copy</span>
                        </button>
                    </div>
                    <span class="tl-offer-model"><?= e(ucfirst(str_replace('_', ' ', (string)$p['applicable_model']))) ?></span>
                </div>
                <div class="tl-offer-save"><?= e($discountLabel) ?></div>
                <h2 class="tl-offer-title"><?= e($p['title']) ?></h2>
                <p class="tl-offer-desc"><?= e($p['description']) ?></p>
                <ul class="tl-offer-meta">
                    <li><i class="fa-solid fa-wallet"></i>Min <?= e(format_lkr($p['min_booking_amount'])) ?></li>
                    <li><i class="fa-regular fa-calendar"></i>Until <?= e($p['valid_until']) ?></li>
                </ul>
                <div class="tl-offer-foot">
                    <a href="<?= e(url('self-drive.php')) ?>" class="btn btn-sm btn-tl-primary">Use on booking</a>
                    <a href="<?= e(url('shared-routes.php')) ?>" class="btn btn-sm btn-outline-secondary">Shared routes</a>
                </div>
            </article>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
    </div>
</div>
<script>
document.addEventListener('DOMContentLoaded', function () {
  function copyText(text) {
    if (navigator.clipboard && window.isSecureContext) {
      return navigator.clipboard.writeText(text);
    }
    return new Promise(function (resolve, reject) {
      var ta = document.createElement('textarea');
      ta.value = text;
      ta.setAttribute('readonly', '');
      ta.style.position = 'fixed';
      ta.style.left = '-9999px';
      document.body.appendChild(ta);
      ta.select();
      try {
        if (!document.execCommand('copy')) throw new Error('copy failed');
        resolve();
      } catch (err) {
        reject(err);
      } finally {
        document.body.removeChild(ta);
      }
    });
  }

  document.querySelectorAll('.copy-promo-btn').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var code = String(btn.getAttribute('data-code') || '').trim();
      if (!code) return;
      copyText(code).then(function () {
        if (window.tlToast) window.tlToast('success', 'Promo code ' + code + ' copied!');
        else if (window.tlPopup) window.tlPopup('success', 'Promo code ' + code + ' copied!');
        btn.classList.add('is-copied');
        var label = btn.querySelector('span');
        var prev = label ? label.textContent : '';
        if (label) label.textContent = 'Copied';
        setTimeout(function () {
          btn.classList.remove('is-copied');
          if (label) label.textContent = prev || 'Copy';
        }, 1600);
      }).catch(function () {
        if (window.tlPopup) window.tlPopup('error', 'Could not copy code. Please copy it manually.');
      });
    });
  });
});
</script>
<?php require __DIR__ . '/includes/footer.php'; ?>

