<?php
declare(strict_types=1);
require_once __DIR__ . '/app/bootstrap.php';

$mode = ($_GET['mode'] ?? '') === 'register' || !empty($_SESSION['_pending_reg']) ? 'register' : 'mfa';
$pending = $_SESSION['_pending_reg'] ?? null;
$u = current_user();

if ($mode === 'register') {
    if (!$pending || empty($pending['email'])) {
        flash_set('warning', 'Registration session expired. Please register again.');
        redirect('register.php');
    }
} elseif (!$u) {
    redirect('login.php');
}

$accountCreated = false;
$dashboardUrl = '';

function tl_create_account_from_pending(array $pending): array
{
    $pdo = db();
    $email = (string)$pending['email'];

    $chk = $pdo->prepare('SELECT id FROM users WHERE email = ? LIMIT 1');
    $chk->execute([$email]);
    if ($chk->fetch()) {
        throw new RuntimeException('An account with this email already exists. Please sign in.');
    }

    $roleSlug = (string)$pending['account_role'];
    $fullName = (string)$pending['full_name'];
    $phone = (string)$pending['phone'];
    $orgName = trim((string)($pending['org_name'] ?? ''));
    $city = (string)($pending['city'] ?? 'Colombo');
    $nicOrLicence = trim((string)($pending['nic_no'] ?? ''));

    $pdo->beginTransaction();
    try {
        $stmt = $pdo->prepare(
            'INSERT INTO users (uuid, full_name, email, phone, password_hash, preferred_lang, email_verified_at, phone_verified_at, status)
             VALUES (?, ?, ?, ?, ?, ?, NOW(), NOW(), "active")'
        );
        $stmt->execute([
            generate_uuid(),
            $fullName,
            $email,
            $phone,
            $pending['password_hash'],
            $pending['preferred_lang'] ?? 'en',
        ]);
        $userId = (int)$pdo->lastInsertId();

        $roleId = (int)$pdo->query('SELECT id FROM roles WHERE slug = ' . $pdo->quote($roleSlug))->fetchColumn();
        if ($roleId <= 0) {
            throw new RuntimeException('Selected role is unavailable.');
        }
        $pdo->prepare('INSERT INTO user_roles (user_id, role_id) VALUES (?, ?)')->execute([$userId, $roleId]);

        if ($roleSlug === 'customer') {
            $pdo->prepare('INSERT INTO customer_profiles (user_id, nic_or_passport, city) VALUES (?, ?, ?)')
                ->execute([$userId, $nicOrLicence !== '' ? $nicOrLicence : null, $city]);
        } elseif ($roleSlug === 'supplier') {
            $pdo->prepare('INSERT INTO supplier_profiles (user_id, business_name, nic_no, base_city) VALUES (?, ?, ?, ?)')
                ->execute([$userId, $orgName !== '' ? $orgName : ($fullName . ' Fleet'), $nicOrLicence !== '' ? $nicOrLicence : null, $city]);
        } elseif ($roleSlug === 'agency') {
            $pdo->prepare('INSERT INTO agency_profiles (user_id, organization_name, city) VALUES (?, ?, ?)')
                ->execute([$userId, $orgName !== '' ? $orgName : ($fullName . ' Travels'), $city]);
        } elseif ($roleSlug === 'driver') {
            $pdo->prepare('INSERT INTO driver_profiles (user_id, nic_no, licence_no, licence_expiry, base_city) VALUES (?, ?, ?, DATE_ADD(CURDATE(), INTERVAL 2 YEAR), ?)')
                ->execute([$userId, $nicOrLicence !== '' ? $nicOrLicence : 'PENDING', 'PEND-' . $userId, $city]);
        } elseif ($roleSlug === 'corporate') {
            $pdo->prepare('INSERT INTO corporate_profiles (user_id, company_name, city) VALUES (?, ?, ?)')
                ->execute([$userId, $orgName !== '' ? $orgName : ($fullName . ' Corp'), $city]);
        }

        NotificationService::send(
            $userId,
            'registration_complete',
            'Welcome to TransportLanka.com',
            'Your email is verified and your account is ready.',
            null,
            ['in_app', 'email']
        );

        $pdo->commit();
        $uRow = $pdo->prepare('SELECT * FROM users WHERE id = ? LIMIT 1');
        $uRow->execute([$userId]);
        $user = $uRow->fetch();
        if (!$user) {
            throw new RuntimeException('Account created but login failed.');
        }
        return $user;
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $code = trim((string)($_POST['otp_code'] ?? ''));
    $otpRedirect = $mode === 'register' ? 'verify-otp.php?mode=register' : 'verify-otp.php';

    if ($mode === 'register') {
        $pending = $_SESSION['_pending_reg'] ?? null;
        if (!$pending) {
            flash_set('error', 'Registration session expired. Please register again.');
            redirect('register.php');
        }
        if ((int)($pending['otp_expires_at'] ?? 0) < time()) {
            flash_set('error', 'OTP expired. Request a new code.');
            redirect($otpRedirect);
        }
        if (!password_verify($code, (string)$pending['otp_hash'])) {
            flash_set('error', 'Invalid OTP code.');
            redirect($otpRedirect);
        }
        try {
            $user = tl_create_account_from_pending($pending);
            login_user($user);
            $_SESSION['mfa_verified'] = true;
            unset($_SESSION['_pending_reg'], $_SESSION['_dev_otp_hint']);
            audit_log('auth.registration_verified', 'user', (int)$user['id']);
            $accountCreated = true;
            $dashboardUrl = url(dashboard_url_for_user($user));
            $u = $user;
        } catch (Throwable $e) {
            flash_set('error', $e->getMessage());
            redirect($otpRedirect);
        }
    } else {
        $stmt = db()->prepare('SELECT otp_code_hash, otp_expires_at FROM users WHERE id = ?');
        $stmt->execute([(int)$u['id']]);
        $row = $stmt->fetch();

        if (!$row || empty($row['otp_code_hash']) || strtotime((string)$row['otp_expires_at']) < time()) {
            flash_set('error', 'OTP expired. Request a new code below.');
            redirect($otpRedirect);
        }
        if (!password_verify($code, $row['otp_code_hash'])) {
            flash_set('error', 'Invalid OTP code.');
            redirect($otpRedirect);
        }
        db()->prepare('UPDATE users SET phone_verified_at = NOW(), email_verified_at = COALESCE(email_verified_at, NOW()), otp_code_hash = NULL, otp_expires_at = NULL WHERE id = ?')
            ->execute([(int)$u['id']]);
        $_SESSION['mfa_verified'] = true;
        unset($_SESSION['_dev_otp_hint']);
        audit_log('auth.otp_verified', 'user', (int)$u['id']);
        flash_set('success', 'Verification complete! Welcome to your dashboard.');
        redirect(dashboard_url_for_user($u));
    }
}

if (isset($_GET['resend'])) {
    if ($mode === 'register') {
        $pending = $_SESSION['_pending_reg'] ?? null;
        if (!$pending) {
            redirect('register.php');
        }
        $otp = (string)random_int(100000, 999999);
        $_SESSION['_pending_reg']['otp_hash'] = password_hash($otp, PASSWORD_DEFAULT);
        $_SESSION['_pending_reg']['otp_expires_at'] = time() + 900;
        $_SESSION['_dev_otp_hint'] = $otp;
        $mailed = send_registration_otp_email((string)$pending['email'], $otp, (string)$pending['full_name']);
        flash_set($mailed ? 'success' : 'info', $mailed ? 'A new OTP was emailed to you.' : 'New OTP generated (email sandbox).');
        redirect('verify-otp.php?mode=register');
    }

    $otp = (string)random_int(100000, 999999);
    db()->prepare('UPDATE users SET otp_code_hash = ?, otp_expires_at = DATE_ADD(NOW(), INTERVAL 15 MINUTE) WHERE id = ?')
        ->execute([password_hash($otp, PASSWORD_DEFAULT), (int)$u['id']]);
    $_SESSION['_dev_otp_hint'] = $otp;
    flash_set('info', 'New OTP generated.');
    redirect('verify-otp.php');
}

$maskedTarget = $mode === 'register'
    ? mask_string((string)$pending['email'], 6)
    : mask_string((string)$u['phone'], 4);

$pageTitle = ($mode === 'register' ? 'Verify Email OTP' : 'OTP Verification') . ' — ' . APP_NAME;
$bodyClass = 'page-auth page-otp';
require __DIR__ . '/includes/header.php';
?>
<section class="tl-auth-page tl-auth-page-narrow">
    <div class="tl-auth-otp-card">
        <div class="tl-auth-otp-icon"><i class="fa-solid fa-envelope-circle-check"></i></div>
        <h1 class="tl-auth-otp-title"><?= $mode === 'register' ? 'Verify your email' : 'Security verification' ?></h1>
        <p class="tl-auth-otp-lead">
            Enter the 6-digit code sent to <strong class="notranslate"><?= e($maskedTarget) ?></strong>.
            <?php if ($mode === 'register'): ?>
            <br><span class="small text-muted">Your account is created only after this code is verified.</span>
            <?php endif; ?>
        </p>

        <?php if (!empty($_SESSION['_dev_otp_hint'])): ?>
        <div class="tl-auth-otp-sandbox">
            <strong>Sandbox OTP</strong>
            <span class="notranslate"><?= e((string)$_SESSION['_dev_otp_hint']) ?></span>
            <small>Shown when local email delivery is unavailable.</small>
        </div>
        <?php endif; ?>

        <?php if (!$accountCreated): ?>
        <form method="POST" class="tl-auth-otp-form">
            <?= csrf_field() ?>
            <input type="text" name="otp_code" inputmode="numeric" pattern="[0-9]*" maxlength="6" class="form-control form-control-lg text-center fw-bold tl-otp-input" placeholder="000000" required autofocus autocomplete="one-time-code">
            <button class="btn btn-tl-primary w-100 mt-3" type="submit">
                <?= $mode === 'register' ? 'Verify & create account' : 'Verify & continue' ?>
            </button>
        </form>
        <div class="tl-auth-otp-links">
            <a href="?resend=1<?= $mode === 'register' ? '&mode=register' : '' ?>">Resend OTP</a>
            <?php if ($mode === 'register'): ?>
            <a href="<?= e(url('register.php')) ?>">Edit registration</a>
            <?php else: ?>
            <a href="<?= e(url(dashboard_url_for_user($u))) ?>">Skip (limited access)</a>
            <?php endif; ?>
        </div>
        <?php endif; ?>
    </div>
</section>

<?php if ($accountCreated): ?>
<div class="tl-account-overlay is-visible" id="tlAccountOverlay" aria-live="polite">
    <div class="tl-account-overlay-card">
        <div class="tl-account-burst" aria-hidden="true"></div>
        <div class="tl-account-check">
            <svg viewBox="0 0 52 52" class="tl-account-check-svg">
                <circle cx="26" cy="26" r="24" fill="none"/>
                <path fill="none" d="M14.1 27.2l7.1 7.2 16.7-16.8"/>
            </svg>
        </div>
        <h2 class="tl-account-overlay-title">Account created</h2>
        <p class="tl-account-overlay-copy">Email verified successfully. Taking you to your portal…</p>
        <div class="tl-account-progress"><span></span></div>
    </div>
</div>
<script>
document.addEventListener('DOMContentLoaded', function () {
  var dest = <?= json_encode($dashboardUrl, JSON_UNESCAPED_SLASHES) ?>;
  setTimeout(function () {
    window.location.href = dest || <?= json_encode(url(), JSON_UNESCAPED_SLASHES) ?>;
  }, 2600);
});
</script>
<?php endif; ?>
<?php require __DIR__ . '/includes/footer.php'; ?>
