<?php
declare(strict_types=1);
require_once __DIR__ . '/app/bootstrap.php';

if (is_logged_in()) {
    redirect(dashboard_url_for_user(current_user()));
}

$rolePreset = $_GET['role'] ?? ($_SESSION['_pending_reg']['account_role'] ?? 'customer');
if (!in_array($rolePreset, ['customer', 'supplier', 'agency', 'driver', 'corporate'], true)) {
    $rolePreset = 'customer';
}

$oldDefaults = [
    'account_role' => $rolePreset,
    'full_name' => '',
    'email' => '',
    'phone' => '',
    'org_name' => '',
    'city' => 'Colombo',
    'nic_no' => '',
];
$old = array_merge($oldDefaults, is_array($_SESSION['_register_old'] ?? null) ? $_SESSION['_register_old'] : []);
unset($_SESSION['_register_old']);
if (!in_array((string)$old['account_role'], ['customer', 'supplier', 'agency', 'driver', 'corporate'], true)) {
    $old['account_role'] = 'customer';
}
$rolePreset = (string)$old['account_role'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $roleSlug = (string)($_POST['account_role'] ?? 'customer');
    $fullName = trim((string)($_POST['full_name'] ?? ''));
    $email = strtolower(trim((string)($_POST['email'] ?? '')));
    $phone = trim((string)($_POST['phone'] ?? ''));
    $password = (string)($_POST['password'] ?? '');
    $passwordConfirm = (string)($_POST['password_confirm'] ?? '');
    $orgName = trim((string)($_POST['org_name'] ?? ''));
    $city = trim((string)($_POST['city'] ?? 'Colombo'));
    $nicOrLicence = trim((string)($_POST['nic_no'] ?? ''));

    $old = [
        'account_role' => $roleSlug,
        'full_name' => $fullName,
        'email' => $email,
        'phone' => $phone,
        'org_name' => $orgName,
        'city' => $city,
        'nic_no' => $nicOrLicence,
    ];
    $_SESSION['_register_old'] = $old;

    if (!in_array($roleSlug, ['customer', 'supplier', 'agency', 'driver', 'corporate'], true)) {
        flash_set('error', 'Invalid account type.');
        redirect('register.php');
    }
    if ($fullName === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || $phone === '') {
        flash_set('error', 'Please fill name, email, and mobile number.');
        redirect('register.php');
    }
    if ($password !== $passwordConfirm) {
        flash_set('error', 'Password and confirm password do not match.');
        redirect('register.php');
    }
    if (!password_is_strong_enough($password)) {
        flash_set('error', 'Password must be at least 8 characters and include uppercase, lowercase, and a number.');
        redirect('register.php');
    }
    if (empty($_POST['agree_terms'])) {
        flash_set('error', 'Please accept the Terms & Privacy Policy.');
        redirect('register.php');
    }

    $pdo = db();
    $chk = $pdo->prepare('SELECT id FROM users WHERE email = ? LIMIT 1');
    $chk->execute([$email]);
    if ($chk->fetch()) {
        flash_set('error', 'An account with this email already exists. Please sign in.');
        redirect('register.php');
    }

    $otp = (string)random_int(100000, 999999);
    $_SESSION['_pending_reg'] = [
        'account_role' => $roleSlug,
        'full_name' => $fullName,
        'email' => $email,
        'phone' => $phone,
        'password_hash' => password_hash($password, PASSWORD_BCRYPT),
        'org_name' => $orgName,
        'city' => $city !== '' ? $city : 'Colombo',
        'nic_no' => $nicOrLicence,
        'otp_hash' => password_hash($otp, PASSWORD_DEFAULT),
        'otp_expires_at' => time() + 900,
        'preferred_lang' => current_lang(),
        'created_at' => time(),
    ];
    $_SESSION['_dev_otp_hint'] = $otp;
    unset($_SESSION['_register_old']);

    $mailed = send_registration_otp_email($email, $otp, $fullName);
    if ($mailed) {
        flash_set('success', 'Verification code sent to ' . $email . '. Enter it to create your account.');
    } else {
        flash_set('info', 'OTP generated. Email could not be delivered from this server — use the on-screen sandbox code.');
    }
    redirect('verify-otp.php?mode=register');
}

$pageTitle = __('nav.register') . ' — ' . APP_NAME;
$bodyClass = 'page-auth page-register';
require __DIR__ . '/includes/header.php';
?>
<section class="tl-auth-page">
    <div class="tl-auth-shell">
        <aside class="tl-auth-aside">
            <div class="tl-auth-aside-media" aria-hidden="true">
                <img src="<?= e(url('assets/images/destinations/colombo.jpg')) ?>" alt="">
            </div>
            <div class="tl-auth-aside-shade" aria-hidden="true"></div>
            <div class="tl-auth-aside-inner">
                <span class="tl-auth-eyebrow"><i class="fa-solid fa-globe"></i> One Island. Every Journey.</span>
                <h1 class="tl-auth-aside-title">Create your TransportLanka account</h1>
                <p class="tl-auth-aside-lead">Book vehicles, publish fleet, or manage hotel hires — verified in minutes with email OTP.</p>
                <ul class="tl-auth-aside-points">
                    <li><i class="fa-solid fa-shield-halved"></i>Email OTP before account activation</li>
                    <li><i class="fa-solid fa-lock"></i>Strong password &amp; secure session</li>
                    <li><i class="fa-solid fa-gauge-high"></i>Role-based portal after verification</li>
                </ul>
            </div>
        </aside>

        <div class="tl-auth-panel">
            <div class="tl-auth-panel-head">
                <h2 class="tl-auth-panel-title"><?= e(__('nav.register')) ?></h2>
                <p class="tl-auth-panel-sub mb-0">Already registered? <a href="<?= e(url('login.php')) ?>">Sign in</a></p>
            </div>

            <form method="POST" action="" id="tlRegisterForm" class="tl-auth-form" novalidate>
                <?= csrf_field() ?>
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label fw-semibold small">Account role</label>
                        <select name="account_role" id="regRoleSelect" class="form-select">
                            <option value="customer" <?= $old['account_role']==='customer'?'selected':'' ?>>Customer (Traveller / Renter)</option>
                            <option value="supplier" <?= $old['account_role']==='supplier'?'selected':'' ?>>Vehicle Supplier (Fleet Owner)</option>
                            <option value="agency" <?= $old['account_role']==='agency'?'selected':'' ?>>Travel Agency / Hotel</option>
                            <option value="driver" <?= $old['account_role']==='driver'?'selected':'' ?>>Chauffeur / Driver</option>
                            <option value="corporate" <?= $old['account_role']==='corporate'?'selected':'' ?>>Corporate Organization</option>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-semibold small">Base city</label>
                        <div class="tl-suggest-wrap position-relative">
                            <input type="text" name="city" class="form-control" data-tl-suggest autocomplete="off"
                                   value="<?= e($old['city']) ?>" required placeholder="Start typing Colombo, Kandy, Galle...">
                        </div>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-semibold small">Full name</label>
                        <input type="text" name="full_name" class="form-control" required value="<?= e($old['full_name']) ?>" placeholder="e.g. Amal Wickramasinghe">
                    </div>
                    <div class="col-md-6" id="orgNameWrap" style="<?= in_array($old['account_role'], ['supplier','agency','corporate'], true) ? '' : 'display:none;' ?>">
                        <label class="form-label fw-semibold small">Business / organization</label>
                        <input type="text" name="org_name" class="form-control" value="<?= e($old['org_name']) ?>" placeholder="e.g. Serendib Tours (Pvt) Ltd">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-semibold small">Email address</label>
                        <input type="email" name="email" class="form-control" required value="<?= e($old['email']) ?>" placeholder="name@domain.lk" autocomplete="email">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-semibold small">Mobile (+94)</label>
                        <input type="text" name="phone" class="form-control" required value="<?= e($old['phone']) ?>" placeholder="+94771234567" autocomplete="tel">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-semibold small">NIC / Passport (optional)</label>
                        <input type="text" name="nic_no" class="form-control" value="<?= e($old['nic_no']) ?>" placeholder="199512345678">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-semibold small">Password</label>
                        <div class="tl-password-field">
                            <input type="password" name="password" id="regPassword" class="form-control" required minlength="8" autocomplete="new-password">
                            <button type="button" class="tl-password-toggle" data-target="regPassword" aria-label="Show password"><i class="fa-regular fa-eye"></i></button>
                        </div>
                        <div class="tl-pw-meter" aria-hidden="true">
                            <span data-level="1"></span><span data-level="2"></span><span data-level="3"></span><span data-level="4"></span>
                        </div>
                        <div class="tl-pw-hint small" id="regPasswordHint">Use 8+ chars with upper, lower &amp; a number.</div>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-semibold small">Confirm password</label>
                        <div class="tl-password-field">
                            <input type="password" name="password_confirm" id="regPasswordConfirm" class="form-control" required minlength="8" autocomplete="new-password">
                            <button type="button" class="tl-password-toggle" data-target="regPasswordConfirm" aria-label="Show password"><i class="fa-regular fa-eye"></i></button>
                        </div>
                        <div class="tl-pw-match small" id="regPasswordMatch"></div>
                    </div>
                    <div class="col-12">
                        <label class="tl-auth-check" for="agreeTerms">
                            <input class="form-check-input" type="checkbox" name="agree_terms" value="1" id="agreeTerms" required>
                            <span>I agree to TransportLanka.com <a href="<?= e(url('terms.php')) ?>" target="_blank" rel="noopener">Terms &amp; Conditions</a> and <a href="<?= e(url('privacy.php')) ?>" target="_blank" rel="noopener">Privacy Policy</a>.</span>
                        </label>
                    </div>
                    <div class="col-12">
                        <button type="submit" class="btn btn-tl-teal w-100" id="regSubmitBtn">
                            <i class="fa-solid fa-envelope me-2"></i>Send email OTP
                        </button>
                        <p class="small text-muted text-center mt-2 mb-0">Your account is created only after the email code is verified.</p>
                    </div>
                </div>
            </form>
        </div>
    </div>
</section>
<script>
(function () {
  const role = document.getElementById('regRoleSelect');
  const orgWrap = document.getElementById('orgNameWrap');
  role.addEventListener('change', function () {
    orgWrap.style.display = ['supplier', 'agency', 'corporate'].includes(this.value) ? '' : 'none';
  });

  document.querySelectorAll('.tl-password-toggle').forEach(function (btn) {
    btn.addEventListener('click', function () {
      const input = document.getElementById(btn.getAttribute('data-target'));
      if (!input) return;
      const show = input.type === 'password';
      input.type = show ? 'text' : 'password';
      btn.innerHTML = show ? '<i class="fa-regular fa-eye-slash"></i>' : '<i class="fa-regular fa-eye"></i>';
    });
  });

  const pwd = document.getElementById('regPassword');
  const confirm = document.getElementById('regPasswordConfirm');
  const hint = document.getElementById('regPasswordHint');
  const match = document.getElementById('regPasswordMatch');
  const bars = document.querySelectorAll('.tl-pw-meter span');
  const labels = ['Too weak', 'Weak', 'Fair', 'Good', 'Strong'];

  function scorePassword(v) {
    let s = 0;
    if (v.length >= 8) s++;
    if (v.length >= 12) s++;
    if (/[a-z]/.test(v) && /[A-Z]/.test(v)) s++;
    if (/\d/.test(v)) s++;
    if (/[^A-Za-z0-9]/.test(v)) s++;
    return Math.min(4, s);
  }

  function syncStrength() {
    const v = pwd.value;
    const s = scorePassword(v);
    bars.forEach(function (bar, i) {
      bar.classList.toggle('is-on', v.length > 0 && i < s);
      bar.dataset.score = String(s);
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

  document.getElementById('tlRegisterForm').addEventListener('submit', function (e) {
    if (pwd.value !== confirm.value) {
      e.preventDefault();
      if (window.tlPopup) window.tlPopup('error', 'Password and confirm password do not match.');
      else alert('Password and confirm password do not match.');
      return;
    }
    if (scorePassword(pwd.value) < 3 || !/[a-z]/.test(pwd.value) || !/[A-Z]/.test(pwd.value) || !/\d/.test(pwd.value) || pwd.value.length < 8) {
      e.preventDefault();
      if (window.tlPopup) window.tlPopup('warning', 'Please choose a stronger password (8+ chars, upper, lower, number).');
      else alert('Please choose a stronger password.');
    }
  });
})();
</script>
<?php require __DIR__ . '/includes/footer.php'; ?>
