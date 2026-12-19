<?php
declare(strict_types=1);
$pageTitle = $pageTitle ?? APP_NAME . ' — ' . __('site.tagline');
$flash = flash_get();
$user = current_user();
$lang = current_lang();
$bodyClass = (string)($bodyClass ?? '');
$isHomePage = str_contains($bodyClass, 'page-home');
$isPortalPage = !empty($isPortalPage);
$needsCharts = !empty($needsCharts);
$preloadHero = $preloadHero ?? null;
?>
<!DOCTYPE html>
<html lang="en" data-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="<?= e(csrf_token()) ?>">
    <meta name="theme-color" content="#102C43">
    <title><?= e($pageTitle) ?></title>
    <link rel="icon" type="image/png" sizes="32x32" href="<?= e(asset('images/favicon-32x32.png')) ?>">
    <link rel="icon" type="image/png" sizes="64x64" href="<?= e(asset('images/favicon.png')) ?>">
    <link rel="apple-touch-icon" sizes="180x180" href="<?= e(asset('images/apple-touch-icon.png')) ?>">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="preconnect" href="https://cdn.jsdelivr.net" crossorigin>
    <link rel="dns-prefetch" href="https://cdnjs.cloudflare.com">
    <link rel="dns-prefetch" href="https://code.jquery.com">

    <?php
    // Lean font set: public = Plus Jakarta; portals add DM Sans + Outfit; SI/TA add Noto.
    $fontFamilies = ['family=Plus+Jakarta+Sans:wght@400;600;700;800'];
    if ($isPortalPage) {
        $fontFamilies[] = 'family=DM+Sans:opsz,wght@9..40,400;9..40,600;9..40,700';
        $fontFamilies[] = 'family=Outfit:wght@600;700;800';
    }
    if (in_array($lang, ['si', 'ta'], true)) {
        $fontFamilies[] = $lang === 'si'
            ? 'family=Noto+Sans+Sinhala:wght@400;600;700'
            : 'family=Noto+Sans+Tamil:wght@400;600;700';
    }
    $fontHref = 'https://fonts.googleapis.com/css2?' . implode('&', $fontFamilies) . '&display=swap';
    ?>
    <link rel="stylesheet" href="<?= e($fontHref) ?>">

    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <link rel="stylesheet" href="<?= e(asset('css/app.css')) ?>">
    <?php if (!empty($extraCss) && is_array($extraCss)): foreach ($extraCss as $cssFile): ?>
    <link rel="stylesheet" href="<?= e(asset($cssFile)) ?>">
    <?php endforeach; endif; ?>

    <?php if ($isHomePage && is_string($preloadHero) && $preloadHero !== ''): ?>
    <link rel="preload" as="image" href="<?= e(url($preloadHero)) ?>" fetchpriority="high">
    <?php endif; ?>

    <script>
      (function () {
        var t = localStorage.getItem('tl_theme') || 'light';
        document.documentElement.setAttribute('data-theme', t);
      })();
    </script>

    <?php if ($isHomePage): ?>
    <link rel="preload" as="image" href="<?= e(url('assets/images/logo.png')) ?>" fetchpriority="high">
    <style>
      body[data-tl-home-loading="1"]{overflow:hidden}
      .tl-home-loader{position:fixed;inset:0;z-index:9999;display:grid;place-items:center;padding:1.5rem;background:radial-gradient(circle at 20% 20%,rgba(53,183,169,.22),transparent 45%),radial-gradient(circle at 82% 78%,rgba(245,164,93,.18),transparent 42%),linear-gradient(145deg,#06131F 0%,#0E273D 55%,#091E2F 100%);overflow:hidden;transition:opacity .55s cubic-bezier(.22,1,.36,1),visibility .55s cubic-bezier(.22,1,.36,1),transform .55s cubic-bezier(.22,1,.36,1)}
      .tl-home-loader.is-done{opacity:0;visibility:hidden;pointer-events:none;transform:scale(1.03)}
      .tl-loader-orb{position:absolute;border-radius:50%;filter:blur(64px);pointer-events:none;opacity:.45;animation:tlOrbFloat 6s ease-in-out infinite alternate}
      .tl-loader-orb-1{width:320px;height:320px;background:#35B7A9;top:-90px;left:-70px}
      .tl-loader-orb-2{width:280px;height:280px;background:#F5A45D;bottom:-80px;right:-60px;animation-delay:1.5s}
      .tl-home-loader-inner{position:relative;z-index:2;width:min(100%,26rem);text-align:center;color:#fff;animation:tlSplashUp .65s cubic-bezier(.22,1,.36,1) both}
      .tl-home-loader-logo{display:block;width:min(260px,72vw);height:auto;max-height:84px;object-fit:contain;margin:0 auto .85rem;filter:brightness(0) invert(1) drop-shadow(0 8px 24px rgba(0,0,0,.35))}
      .tl-home-loader-sub{margin:0 0 1.45rem;font-family:'Plus Jakarta Sans',system-ui,sans-serif;font-size:.82rem;font-weight:600;letter-spacing:.22em;text-transform:uppercase;color:rgba(255,255,255,.72)}
      .tl-home-loader-bar{width:min(220px,66vw);height:4px;margin:0 auto;border-radius:99px;background:rgba(255,255,255,.12);overflow:hidden;position:relative;box-shadow:inset 0 0 0 1px rgba(255,255,255,.06)}
      .tl-home-loader-bar>span{display:block;height:100%;width:45%;border-radius:inherit;background:linear-gradient(90deg,#35B7A9 0%,#7CE8DC 50%,#F5A45D 100%);animation:tlLoadSlide 1.15s cubic-bezier(.4,0,.2,1) infinite}
      .tl-loader-hint{margin:.85rem 0 0;font-family:'Inter',system-ui,sans-serif;font-size:.76rem;color:rgba(255,255,255,.5);letter-spacing:.02em}
      @keyframes tlSplashUp{from{opacity:0;transform:translateY(16px) scale(.97)}to{opacity:1;transform:none}}
      @keyframes tlOrbFloat{from{transform:translate(0,0) scale(1)}to{transform:translate(22px,18px) scale(1.08)}}
      @keyframes tlLoadSlide{0%{transform:translateX(-120%)}100%{transform:translateX(260%)}}
      @media (prefers-reduced-motion:reduce){.tl-loader-orb,.tl-home-loader-inner,.tl-home-loader-bar>span{animation:none}.tl-home-loader-bar>span{width:100%}}
    </style>
    <?php endif; ?>
</head>
<body<?= $bodyClass !== '' ? ' class="' . e($bodyClass) . '"' : '' ?> data-tl-lang="<?= e($lang) ?>"<?= $isHomePage ? ' data-tl-home-loading="1"' : '' ?>>
<?php if ($isHomePage): ?>
<div id="tlHomeLoader" class="tl-home-loader" role="status" aria-live="polite" aria-busy="true">
    <span class="tl-loader-orb tl-loader-orb-1" aria-hidden="true"></span>
    <span class="tl-loader-orb tl-loader-orb-2" aria-hidden="true"></span>
    <div class="tl-home-loader-inner">
        <img class="tl-home-loader-logo" src="<?= e(url('assets/images/logo.png')) ?>" alt="Transport Lanka" width="260" height="84" decoding="async" fetchpriority="high">
        <p class="tl-home-loader-sub">One Island &bull; Every Journey</p>
        <div class="tl-home-loader-bar" aria-hidden="true"><span></span></div>
        <p class="tl-loader-hint">Preparing your island fleet&hellip;</p>
    </div>
</div>
<?php endif; ?>
<div id="google_translate_element" class="tl-gt-hidden" aria-hidden="true"></div>
<?php require __DIR__ . '/navbar.php'; ?>
<?php if ($flash): ?>
<script>
  window.TL_FLASH = <?= json_encode([
      'type' => (string)$flash['type'],
      'message' => (string)$flash['message'],
  ], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
</script>
<?php endif; ?>
