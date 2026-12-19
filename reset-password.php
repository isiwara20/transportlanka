<?php
declare(strict_types=1);
require_once __DIR__ . '/app/bootstrap.php';

if (is_logged_in()) {
    redirect(dashboard_url_for_user(current_user()));
}

$pending = $_SESSION['_pending_reset'] ?? null;
if (!$pending || empty($pending['email']) || empty($pending['user_id'])) {
    flash_set('warning', 'Start password reset by entering your email first.');
    redirect('forgot-password.php');
}

if (isset($_GET['resend'])) {
    if (!rate_limit_check('password_reset_resend', 6, 600)) {
        flash_set('warning', 'Too many resend attempts. Please wait a few minutes.');
        redirect('reset-password.php');
    }
    $otp = (string)random_int(100000, 999999);
    $_SESSION['_pending_reset']['otp_hash'] = password_hash($otp, PASSWORD_DEFAULT);
    $_SESSION['_pending_reset']['otp_expires_at'] = time() + 900;
    $_SESSION['_dev_otp_hint'] = $otp;
    $mailed = send_password_reset_otp_email(
        (string)$pending['email'],
        $otp,
        (string)($pending['full_name'] ?? 'Traveller')
    );
    flash_set($mailed ? 'success' : 'info', $mailed ? 'A new reset code was emailed to you.' : 'New reset code generated (email sandbox).');
    redirect('reset-password.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $pending = $_SESSION['_pending_reset'] ?? null;
    $code = trim((string)($_POST['otp_code'] ?? ''));
    $password = (string)($_POST['password'] ?? '');
    $passwordConfirm = (string)($_POST['password_confirm'] ?? '');

    if (!$pending) {
        flash_set('error', 'Reset session expired. Please request a new code.');
        redirect('forgot-password.php');
    } elseif ((int)($pending['otp_expires_at'] ?? 0) < time()) {
        flash_set('error', 'OTP expired. Request a new code.');
        redirect('reset-password.php');
    } elseif (!password_verify($code, (string)$pending['otp_hash'])) {
        flash_set('error', 'Invalid OTP code.');
        redirect('reset-password.php');
    } elseif ($password !== $passwordConfirm) {
        flash_set('error', 'Password and confirm password do not match.');
        redirect('reset-password.php');
    } elseif (!password_is_strong_enough($password)) {
        flash_set('error', 'Password must be at least 8 characters and include uppercase, lowercase, and a number.');
        redirect('reset-password.php');
    } else {
        $userId = (int)$pending['user_id'];
        $stmt = db()->prepare('SELECT id, email, status FROM users WHERE id = ? LIMIT 1');
        $stmt->execute([$userId]);
        $user = $stmt->fetch();

        if (!$user || strtolower((string)$user['email']) !== strtolower((string)$pending['email']) || $user['status'] !== 'active') {
            unset($_SESSION['_pending_reset'], $_SESSION['_dev_otp_hint']);
            flash_set('error', 'Account is unavailable for password reset.');
            redirect('forgot-password.php');
        }

        db()->prepare('UPDATE users SET password_hash = ?, otp_code_hash = NULL, otp_expires_at = NULL, updated_at = NOW() WHERE id = ?')
            ->execute([password_hash($password, PASSWORD_BCRYPT), $userId]);
        audit_log('auth.password_reset_completed', 'user', $userId);
        unset($_SESSION['_pending_reset'], $_SESSION['_dev_otp_hint']);
        flash_set('success', 'Password updated. You can sign in with your new password.');
        redirect('login.php');
    }
}

$maskedEmail = mask_string((string)$pending['email'], 6);
$pageTitle = 'Reset password — ' . APP_NAME;
$bodyClass = 'page-auth page-reset';
require __DIR__ . '/includes/header.php';
?>
<section class="tl-auth-page">
    <div class="tl-auth-shell">
        <aside class="tl-auth-aside">
            <div class="tl-auth-aside-media" aria-hidden="true">
                <img src="<?= e(url('assets/images/destinations/kandy.jpg')) ?>" alt="">
            </div>
            <div class="tl-auth-aside-shade" aria-hidden="true"></div>
            <div class="tl-auth-aside-inner">
                <span class="tl-auth-eyebrow"><i class="fa-solid fa-shield-halved"></i> Verify &amp; renew</span>
                <h1 class="tl-auth-aside-title">Enter OTP and choose a new password</h1>
                <p class="tl-auth-aside-lead">Use the code sent to your email, then set a strong password for your portal.</p>
                <ul class="tl-auth-aside-points">
                    <li><i class="fa-solid fa-hashtag"></i>6-digit email OTP</li>
                    <li><i class="fa-solid fa-lock"></i>Upper, lower &amp; a number required</li>
                    <li><i class="fa-solid fa-right-to-bracket"></i>Sign in immediately after reset</li>
                </ul>
            </div>
        </aside>

        <div class="tl-auth-panel tl-auth-panel-center">
            <div class="tl-auth-panel-stack">
                <div class="tl-auth-panel-head">
                    <h2 class="tl-auth-panel-title">Reset password</h2>
                    <p class="tl-auth-panel-sub mb-0">Code sent to <strong class="notranslate"><?= e($maskedEmail) ?></strong></p>
                </div>

                <?php if (!empty($_SESSION['_dev_otp_hint'])): ?>
                <div class="tl-auth-otp-sandbox mb-3">
                    <strong>Sandbox OTP</strong>
                    <span class="notranslate"><?= e((string)$_SESSION['_dev_otp_hint']) ?></span>
                    <small>Shown when local email delivery is unavailable.</small>
                </div>
                <?php endif; ?>

                <form method="POST" action="" class="tl-auth-form" id="tlResetForm" novalidate>
                    <?= csrf_field() ?>
                    <div class="mb-3">
                        <label class="form-label fw-semibold small" for="resetOtp">Email OTP</label>
                        <input type="text" name="otp_code" id="resetOtp" inputmode="numeric" pattern="[0-9]*" maxlength="6"
                               class="form-control text-center fw-bold tl-otp-input" placeholder="000000"
                               required autofocus autocomplete="one-time-code">
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold small" for="resetPassword">New password</label>
                        <div class="tl-password-field">
                            <input type="password" name="password" id="resetPassword" class="form-control"
                                   required minlength="8" autocomplete="new-password">
                            <button type="button" class="tl-password-toggle" data-target="resetPassword" aria-label="Show password">
                                <i class="fa-regular fa-eye"></i>
                            </button>
                        </div>
                        <div class="tl-pw-meter" aria-hidden="true">
                            <span data-level="1"></span><span data-level="2"></span><span data-level="3"></span><span data-level="4"></span>
                        </div>
                        <div class="tl-pw-hint small" id="resetPasswordHint">Use 8+ chars with upper, lower &amp; a number.</div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold small" for="resetPasswordConfirm">Confirm new password</label>
                        <div class="tl-password-field">
                            <input type="password" name="password_confirm" id="resetPasswordConfirm" class="form-control"
                                   required minlength="8" autocomplete="new-password">
                            <button type="button" class="tl-password-toggle" data-target="resetPasswordConfirm" aria-label="Show password">
                                <i class="fa-regular fa-eye"></i>
                            </button>
                        </div>
                        <div class="tl-pw-match small" id="resetPasswordMatch"></div>
                    </div>
                    <button type="submit" class="btn btn-tl-teal w-100">
                        <i class="fa-solid fa-key me-2"></i>Update password
                    </button>
                </form>

                <div class="tl-auth-otp-links mt-3">
                    <a href="?resend=1">Resend OTP</a>
                    <a href="<?= e(url('forgot-password.php')) ?>">Change email</a>
                    <a href="<?= e(url('login.php')) ?>">Back to sign in</a>
                </div>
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

  var pwd = document.getElementById('resetPassword');
  var confirm = document.getElementById('resetPasswordConfirm');
  var hint = document.getElementById('resetPasswordHint');
  var match = document.getElementById('resetPasswordMatch');
  var bars = document.querySelectorAll('.tl-pw-meter span');
  var labels = ['Too weak', 'Weak', 'Fair', 'Good', 'Strong'];

  function scorePassword(v) {
    var s = 0;
    if (v.length >= 8) s++;
    if (v.length >= 12) s++;
    if (/[a-z]/.test(v) && /[A-Z]/.test(v)) s++;
    if (/\d/.test(v)) s++;
    if (/[^A-Za-z0-9]/.test(v)) s++;
    return Math.min(4, s);
  }

  function syncStrength() {
    var v = pwd.value;
    var s = scorePassword(v);
    bars.forEach(function (bar, i) {
      bar.classList.toggle('is-on', v.length > 0 && i < s);
    });
    document.querySelector('.tl-pw-meter').dataset.score = String(s);
    hint.textContent = v.length ? labels[s] + ' — use upper, lower & a number (8+ chars).' : 'Use 8+ chars with upper, lower & a number.';
    syncMatch();
  }

  function syncMatch() {
    if (!confirm.value) {
      match.textContent = '';
      match.className = 'tl-pw-match small';
      return;
    }
    if (confirm.value === pwd.value) {
      match.textContent = 'Passwords match';
      match.className = 'tl-pw-match small is-ok';
    } else {
      match.textContent = 'Passwords do not match';
      match.className = 'tl-pw-match small is-bad';
    }
  }

  pwd.addEventListener('input', syncStrength);
  confirm.addEventListener('input', syncMatch);

  document.getElementById('tlResetForm').addEventListener('submit', function (e) {
    if (pwd.value !== confirm.value) {
      e.preventDefault();
      if (window.tlPopup) window.tlPopup('error', 'Password and confirm password do not match.');
      else alert('Password and confirm password do not match.');
      return;
    }
    if (pwd.value.length < 8 || !/[a-z]/.test(pwd.value) || !/[A-Z]/.test(pwd.value) || !/\d/.test(pwd.value)) {
      e.preventDefault();
      if (window.tlPopup) window.tlPopup('warning', 'Please choose a stronger password (8+ chars, upper, lower, number).');
      else alert('Please choose a stronger password.');
    }
  });
})();
</script>
<?php require __DIR__ . '/includes/footer.php'; ?>
