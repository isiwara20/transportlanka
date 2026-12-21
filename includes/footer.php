<footer class="tl-footer no-print">
    <div class="container">
        <div class="tl-footer-top">
            <div class="tl-footer-brand">
                <a href="<?= e(url()) ?>" class="tl-footer-brand-link notranslate">
                    <span class="tl-footer-logo-plate">
                        <img src="<?= e(url('assets/images/logo.png')) ?>" alt="Transport Lanka" class="tl-footer-logo" loading="lazy" decoding="async" width="160" height="48">
                    </span>
                </a>
                <p class="tl-footer-tagline"><?= e(__('site.tagline')) ?> — Sri Lanka’s centralized transportation marketplace for travellers, fleets, hotels, agencies, and enterprises.</p>
            </div>
            <?php
            $footerPhone = site_phone_display();
            $footerTel = site_phone_tel();
            $footerEmail = get_setting('support_email', 'support@transportlanka.com');
            $footerSocial = site_social_links();
            ?>
            <div class="tl-footer-contact">
                <a href="<?= e($footerTel) ?>" class="tl-footer-contact-item">
                    <span class="tl-footer-contact-icon"><i class="fa-solid fa-phone"></i></span>
                    <span>
                        <strong>24/7 Dispatch</strong>
                        <small><?= e($footerPhone) ?></small>
                    </span>
                </a>
                <a href="mailto:<?= e($footerEmail) ?>" class="tl-footer-contact-item">
                    <span class="tl-footer-contact-icon"><i class="fa-solid fa-envelope"></i></span>
                    <span>
                        <strong>Support</strong>
                        <small><?= e($footerEmail) ?></small>
                    </span>
                </a>
                <div class="tl-footer-contact-item">
                    <span class="tl-footer-contact-icon"><i class="fa-solid fa-location-dot"></i></span>
                    <span>
                        <strong>Head Office</strong>
                        <small>WTC, Colombo 01, Sri Lanka</small>
                    </span>
                </div>
            </div>
        </div>

        <?php if ($footerSocial): ?>
        <div class="tl-footer-social" aria-label="Social media">
            <?php foreach ($footerSocial as $social): ?>
            <a class="tl-footer-social-btn" href="<?= e($social['url']) ?>" target="_blank" rel="noopener noreferrer" title="<?= e($social['label']) ?>" aria-label="<?= e($social['label']) ?>">
                <i class="<?= e($social['icon']) ?>" aria-hidden="true"></i>
            </a>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>

        <div class="tl-footer-divider" aria-hidden="true"></div>

        <div class="tl-footer-links">
            <div class="tl-footer-col">
                <h6 class="tl-footer-heading">Services</h6>
                <ul class="tl-footer-list">
                    <li><a href="<?= e(url('self-drive.php')) ?>"><?= e(__('nav.self_drive')) ?></a></li>
                    <li><a href="<?= e(url('with-driver.php')) ?>"><?= e(__('nav.with_driver')) ?></a></li>
                    <li><a href="<?= e(url('airport-transfers.php')) ?>"><?= e(__('nav.airport')) ?></a></li>
                    <li><a href="<?= e(url('shared-routes.php')) ?>"><?= e(__('nav.shared_routes')) ?></a></li>
                    <li><a href="<?= e(url('tours.php')) ?>"><?= e(__('nav.tours')) ?></a></li>
                </ul>
            </div>
            <div class="tl-footer-col">
                <h6 class="tl-footer-heading">Partners</h6>
                <ul class="tl-footer-list">
                    <li><a href="<?= e(url('become-supplier.php')) ?>"><?= e(__('nav.become_supplier')) ?></a></li>
                    <li><a href="<?= e(url('agency-registration.php')) ?>"><?= e(__('nav.agency_reg')) ?></a></li>
                    <li><a href="<?= e(url('corporate-rentals.php')) ?>"><?= e(__('nav.corporate')) ?></a></li>
                    <li><a href="<?= e(url('wedding-vip.php')) ?>"><?= e(__('nav.wedding')) ?></a></li>
                    <li><a href="<?= e(url('long-term.php')) ?>"><?= e(__('nav.long_term')) ?></a></li>
                </ul>
            </div>
            <div class="tl-footer-col">
                <h6 class="tl-footer-heading">Support</h6>
                <ul class="tl-footer-list">
                    <li><a href="<?= e(url('about.php')) ?>"><?= e(__('nav.about')) ?></a></li>
                    <li><a href="<?= e(url('contact.php')) ?>"><?= e(__('nav.contact')) ?></a></li>
                    <li><a href="<?= e(url('faq.php')) ?>"><?= e(__('nav.faq')) ?></a></li>
                    <li><a href="<?= e(url('support.php')) ?>"><?= e(__('nav.support')) ?></a></li>
                    <li><a href="<?= e(url('offers.php')) ?>"><?= e(__('nav.offers')) ?></a></li>
                </ul>
            </div>
            <div class="tl-footer-col">
                <h6 class="tl-footer-heading">Legal</h6>
                <ul class="tl-footer-list">
                    <li><a href="<?= e(url('terms.php')) ?>">Terms &amp; Conditions</a></li>
                    <li><a href="<?= e(url('privacy.php')) ?>">Privacy Policy</a></li>
                    <li><a href="<?= e(url('categories.php')) ?>"><?= e(__('nav.categories')) ?></a></li>
                </ul>
            </div>
        </div>

        <div class="tl-footer-bottom">
            <div class="tl-footer-copy">&copy; <?= date('Y') ?> TransportLanka.com. <?= e(__('footer.rights')) ?></div>
            <div class="tl-footer-meta">
                <span>Currency <strong>LKR</strong></span>
                <span class="tl-footer-dot" aria-hidden="true"></span>
                <span>Timezone <strong>Asia/Colombo</strong></span>
                <span class="tl-footer-dot" aria-hidden="true"></span>
                <a class="tl-footer-credit" href="https://www.facebook.com/chandilagroups/" target="_blank" rel="noopener noreferrer">
                    <i class="fa-brands fa-facebook" aria-hidden="true"></i>
                    Developed by Chandila
                </a>
            </div>
        </div>
    </div>
</footer>

<?php require __DIR__ . '/site_widgets.php'; ?>

<script>window.TL_BASE = <?= json_encode(rtrim(BASE_URL, '/'), JSON_UNESCAPED_SLASHES) ?>;</script>
<script defer src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script defer src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script defer src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<?php if (!empty($needsCharts)): ?>
<script defer src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
<?php endif; ?>
<script defer src="<?= e(asset('js/google-translate.js')) ?>"></script>
<script defer src="<?= e(asset('js/app.js')) ?>"></script>
<script defer src="<?= e(asset('js/location-suggest.js')) ?>"></script>
<script defer src="<?= e(asset('js/site-widgets.js')) ?>"></script>
<?php if (!empty($extraJs) && is_array($extraJs)): foreach ($extraJs as $jsFile): ?>
<script defer src="<?= e(asset($jsFile)) ?>"></script>
<?php endforeach; endif; ?>
<?php if (current_lang() !== 'en'): ?>
<script>
(function () {
  /* Only load GT for SI/TA. Loading it on EN re-applies a leftover googtrans cookie (SI/TA→EN break on mobile). */
  var loaded = false;
  function loadGoogleTranslate() {
    if (loaded) return;
    loaded = true;
    var s = document.createElement('script');
    s.src = 'https://translate.google.com/translate_a/element.js?cb=googleTranslateElementInit';
    s.async = true;
    document.head.appendChild(s);
  }
  var boot = function () {
    if ('requestIdleCallback' in window) {
      requestIdleCallback(function () { setTimeout(loadGoogleTranslate, 800); }, { timeout: 2500 });
    } else {
      setTimeout(loadGoogleTranslate, 1000);
    }
  };
  ['scroll', 'click', 'keydown', 'touchstart'].forEach(function (evt) {
    window.addEventListener(evt, loadGoogleTranslate, { once: true, passive: true });
  });
  if (document.readyState === 'complete') boot();
  else window.addEventListener('load', boot, { once: true });
})();
</script>
<?php endif; ?>
<div class="modal fade" id="tlRegisterModal" tabindex="-1" aria-labelledby="tlRegisterModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content border-0 shadow-lg rounded-4">
            <div class="modal-header border-0 pb-0 px-4 pt-4">
                <div>
                    <h4 class="modal-title fw-bold mb-1" id="tlRegisterModalLabel">Create Your Account</h4>
                    <p class="small text-muted mb-0">Select how you would like to join TransportLanka.com</p>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4">
                <div class="row g-3">
                    <div class="col-md-4">
                        <a href="<?= e(url('register.php?role=customer')) ?>" class="tl-card tl-card-hover p-4 h-100 d-flex flex-column align-items-center text-center text-decoration-none text-dark">
                            <div class="kpi-icon bg-info bg-opacity-10 text-info mb-3" style="width:56px;height:56px;font-size:1.4rem;">
                                <i class="fa-solid fa-user"></i>
                            </div>
                            <h6 class="fw-bold mb-1">Customer</h6>
                            <p class="small text-muted mb-0">Book vehicles, airport transfers &amp; shared-route seats.</p>
                        </a>
                    </div>
                    <div class="col-md-4">
                        <a href="<?= e(url('register.php?role=supplier')) ?>" class="tl-card tl-card-hover p-4 h-100 d-flex flex-column align-items-center text-center text-decoration-none text-dark">
                            <div class="kpi-icon bg-success bg-opacity-10 text-success mb-3" style="width:56px;height:56px;font-size:1.4rem;">
                                <i class="fa-solid fa-car-side"></i>
                            </div>
                            <h6 class="fw-bold mb-1">Vehicle Supplier</h6>
                            <p class="small text-muted mb-0">List your fleet, claim jobs &amp; publish shared routes.</p>
                        </a>
                    </div>
                    <div class="col-md-4">
                        <a href="<?= e(url('register.php?role=agency')) ?>" class="tl-card tl-card-hover p-4 h-100 d-flex flex-column align-items-center text-center text-decoration-none text-dark">
                            <div class="kpi-icon bg-warning bg-opacity-10 text-warning mb-3" style="width:56px;height:56px;font-size:1.4rem;">
                                <i class="fa-solid fa-hotel"></i>
                            </div>
                            <h6 class="fw-bold mb-1">Agency Partnership</h6>
                            <p class="small text-muted mb-0">Submit hotel &amp; travel agency hires and earn commissions.</p>
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
</body>
</html>
