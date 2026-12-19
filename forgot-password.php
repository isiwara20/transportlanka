<?php
declare(strict_types=1);
require_once __DIR__ . '/app/bootstrap.php';

if (is_logged_in()) {
    redirect(dashboard_url_for_user(current_user()));
}

$emailOld = (string)($_SESSION['_forgot_email'] ?? '');
unset($_SESSION['_forgot_email']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $emailOld = strtolower(trim((string)($_POST['email'] ?? '')));
    $_SESSION['_forgot_email'] = $emailOld;

    if (!rate_limit_check('password_reset_request', 8, 600)) {
        flash_set('error', 'Too many reset requests. Please wait a few minutes and try again.');
        redirect('forgot-password.php');
    }

    if ($emailOld === '' || !filter_var($emailOld, FILTER_VALIDATE_EMAIL)) {
        flash_set('error', 'Enter a valid email address.');
        redirect('forgot-password.php');
    }

    $stmt = db()->prepare('SELECT id, full_name, email, status FROM users WHERE email = ? LIMIT 1');
    $stmt->execute([$emailOld]);
    $user = $stmt->fetch();

    // Neutral message for unknown emails (avoid account enumeration).
    $generic = 'If that email is registered, we sent a 6-digit reset code. Check your inbox.';

    if ($user && $user['status'] === 'active') {
        $otp = (string)random_int(100000, 999999);
        $_SESSION['_pending_reset'] = [
            'user_id' => (int)$user['id'],
            'email' => (string)$user['email'],
            'full_name' => (string)$user['full_name'],
            'otp_hash' => password_hash($otp, PASSWORD_DEFAULT),
            'otp_expires_at' => time() + 900,
            'created_at' => time(),
        ];
        $_SESSION['_dev_otp_hint'] = $otp;
        unset($_SESSION['_forgot_email']);
        $mailed = send_password_reset_otp_email((string)$user['email'], $otp, (string)$user['full_name']);
        audit_log('auth.password_reset_requested', 'user', (int)$user['id'], ['email' => $emailOld]);
        flash_set($mailed ? 'success' : 'info', $mailed
            ? 'Reset code sent to your email.'
            : 'Reset code generated (email sandbox — use the code shown on the next screen).');
        redirect('reset-password.php');
    }

    unset($_SESSION['_pending_reset'], $_SESSION['_dev_otp_hint']);
    audit_log('auth.password_reset_unknown_email', null, null, ['email' => $emailOld]);
    flash_set('info', $generic);
    redirect('forgot-password.php');
}

$pageTitle = 'Forgot password — ' . APP_NAME;
$bodyClass = 'page-auth page-forgot';
require __DIR__ . '/includes/header.php';
?>
<section class="tl-auth-page">
    <div class="tl-auth-shell">
        <aside class="tl-auth-aside">
            <div class="tl-auth-aside-media" aria-hidden="true">
                <img src="<?= e(url('assets/images/destinations/ella.jpg')) ?>" alt="">
            </div>
            <div class="tl-auth-aside-shade" aria-hidden="true"></div>
            <div class="tl-auth-aside-inner">
                <span class="tl-auth-eyebrow"><i class="fa-solid fa-key"></i> Password recovery</span>
                <h1 class="tl-auth-aside-title">Reset with a one-time email code</h1>
                <p class="tl-auth-aside-lead">We’ll email a 6-digit OTP. Enter it with your new password to regain access.</p>
                <ul class="tl-auth-aside-points">
                    <li><i class="fa-solid fa-envelope"></i>OTP delivered to your registered email</li>
                    <li><i class="fa-solid fa-clock"></i>Codes expire in 15 minutes</li>
                    <li><i class="fa-solid fa-lock"></i>Choose a strong new password after verify</li>
                </ul>
            </div>
        </aside>

        <div class="tl-auth-panel tl-auth-panel-center">
            <div class="tl-auth-panel-stack">
                <div class="tl-auth-panel-head">
                    <h2 class="tl-auth-panel-title">Forgot password</h2>
                    <p class="tl-auth-panel-sub mb-0">Remembered it? <a href="<?= e(url('login.php')) ?>">Back to sign in</a></p>
                </div>

                <form method="POST" action="" class="tl-auth-form" novalidate>
                    <?= csrf_field() ?>
                    <div class="mb-3">
                        <label class="form-label fw-semibold small" for="forgotEmail">Account email</label>
                        <input type="email" name="email" id="forgotEmail" class="form-control" required autofocus
                               autocomplete="email" placeholder="you@example.com" value="<?= e($emailOld) ?>">
                    </div>
                    <button type="submit" class="btn btn-tl-teal w-100">
                        <i class="fa-solid fa-paper-plane me-2"></i>Send reset OTP
                    </button>
                    <p class="small text-muted text-center mt-3 mb-0">We’ll only send a code if the email belongs to an active account.</p>
                </form>
            </div>
        </div>
    </div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
