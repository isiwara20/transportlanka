<?php
declare(strict_types=1);
require_once __DIR__ . '/app/bootstrap.php';

if (is_logged_in()) {
    redirect(dashboard_url_for_user(current_user()));
}

$emailOld = (string)($_SESSION['_login_email'] ?? '');
unset($_SESSION['_login_email']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $emailOld = strtolower(trim((string)($_POST['email'] ?? '')));
    $_SESSION['_login_email'] = $emailOld;

    if (!rate_limit_check('login', 15, 300)) {
        flash_set('error', 'Too many login attempts. Please wait 5 minutes.');
        redirect('login.php');
    }

    $email = $emailOld;
    $password = (string)($_POST['password'] ?? '');

    $stmt = db()->prepare('SELECT * FROM users WHERE email = ? LIMIT 1');
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    if (!$user || !password_verify($password, $user['password_hash'])) {
        audit_log('auth.login_failed', 'user', $user ? (int)$user['id'] : null, ['email' => $email]);
        flash_set('error', __('auth.invalid_credentials'));
        redirect('login.php');
    }

    if ($user['status'] !== 'active') {
        flash_set('error', 'Account status is ' . $user['status'] . '. Please contact support.');
        redirect('login.php');
    }

    unset($_SESSION['_login_email']);
    login_user($user);
    if (!empty($user['mfa_enabled'])) {
        $otp = (string)random_int(100000, 999999);
        db()->prepare('UPDATE users SET otp_code_hash = ?, otp_expires_at = DATE_ADD(NOW(), INTERVAL 10 MINUTE) WHERE id = ?')
            ->execute([password_hash($otp, PASSWORD_DEFAULT), $user['id']]);
        $_SESSION['_dev_otp_hint'] = $otp;
        redirect('verify-otp.php');
    }
    $next = $_GET['next'] ?? '';
    if ($next && str_starts_with($next, '/') && !str_starts_with($next, '//')) {
        header('Location: ' . $next);
        exit;
    }
    redirect(dashboard_url_for_user(current_user()));
}

$pageTitle = __('nav.login') . ' — ' . APP_NAME;
$bodyClass = 'page-auth page-login';
require __DIR__ . '/includes/header.php';
?>
<section class="tl-auth-page">
    <div class="tl-auth-shell">
        <aside class="tl-auth-aside">
            <div class="tl-auth-aside-media" aria-hidden="true">
                <img src="<?= e(url('assets/images/destinations/galle.jpg')) ?>" alt="">
            </div>
            <div class="tl-auth-aside-shade" aria-hidden="true"></div>
            <div class="tl-auth-aside-inner">
                <span class="tl-auth-eyebrow"><i class="fa-solid fa-lock"></i> Secure portal access</span>
                <h1 class="tl-auth-aside-title">Welcome back to TransportLanka</h1>
                <p class="tl-auth-aside-lead">Sign in to manage bookings, fleet, shared routes, and partner tools across Sri Lanka.</p>
                <ul class="tl-auth-aside-points">
                    <li><i class="fa-solid fa-shield-halved"></i>Encrypted session &amp; role-based dashboards</li>
                    <li><i class="fa-solid fa-key"></i>Reset password anytime with email OTP</li>
                    <li><i class="fa-solid fa-headset"></i>Support ready for travel &amp; fleet partners</li>
                </ul>
            </div>
        </aside>

        <div class="tl-auth-panel tl-auth-panel-center">
            <div class="tl-auth-panel-stack">
                <div class="tl-auth-panel-head">
                    <h2 class="tl-auth-panel-title"><?= e(__('nav.login')) ?></h2>
                    <p class="tl-auth-panel-sub mb-0">New here? <a href="<?= e(url('register.php')) ?>">Create an account</a></p>
                </div>

                <form method="POST" action="" class="tl-auth-form" id="tlLoginForm" novalidate>
                    <?= csrf_field() ?>
                    <div class="mb-3">
                        <label class="form-label fw-semibold small" for="loginEmail">Email address</label>
                        <input type="email" name="email" id="loginEmail" class="form-control" required autofocus
                               autocomplete="email" placeholder="you@example.com" value="<?= e($emailOld) ?>">
                    </div>
                    <div class="mb-2">
                        <div class="d-flex justify-content-between align-items-center gap-2">
                            <label class="form-label fw-semibold small mb-0" for="loginPassword">Password</label>
                            <a href="<?= e(url('forgot-password.php')) ?>" class="small fw-semibold text-decoration-none">Forgot password?</a>
                        </div>
                        <div class="tl-password-field mt-1">
                            <input type="password" name="password" id="loginPassword" class="form-control" required
                                   autocomplete="current-password" placeholder="••••••••">
                            <button type="button" class="tl-password-toggle" data-target="loginPassword" aria-label="Show password">
                                <i class="fa-regular fa-eye"></i>
                            </button>
                        </div>
                    </div>
                    <button type="submit" class="btn btn-tl-teal w-100 mt-3">
                        <i class="fa-solid fa-right-to-bracket me-2"></i><?= e(__('nav.login')) ?>
                    </button>
                </form>
            </div>
        </div>
    </div>
</section>
<script>
(function () {
  document.querySelectorAll('.tl-password-toggle').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var input = document.getElementById(btn.getAttribute('data-target'));
      if (!input) return;
      var show = input.type === 'password';
      input.type = show ? 'text' : 'password';
      btn.innerHTML = show ? '<i class="fa-regular fa-eye-slash"></i>' : '<i class="fa-regular fa-eye"></i>';
    });
  });
})();
</script>
<?php require __DIR__ . '/includes/footer.php'; ?>
