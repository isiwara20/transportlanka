<?php
declare(strict_types=1);

/**
 * Send a plain-text email. Returns true when mail() accepts the message.
 * Always logs OTP-style messages for local XAMPP sandbox debugging.
 */
function send_app_mail(string $to, string $subject, string $body, ?string $toName = null): bool
{
    $toHeader = $toName ? sprintf('"%s" <%s>', addslashes($toName), $to) : $to;
    $from = 'noreply@' . (parse_url(BASE_URL, PHP_URL_HOST) ?: 'localhost');
    $headers = [
        'MIME-Version: 1.0',
        'Content-Type: text/plain; charset=UTF-8',
        'From: ' . APP_NAME . ' <' . $from . '>',
        'Reply-To: support@transportlanka.com',
        'X-Mailer: TransportLanka-PHP/' . PHP_VERSION,
    ];

    $ok = @mail($toHeader, '=?UTF-8?B?' . base64_encode($subject) . '?=', $body, implode("\r\n", $headers));

    if (!is_dir(LOGS_PATH)) {
        @mkdir(LOGS_PATH, 0775, true);
    }
    @file_put_contents(
        LOGS_PATH . DIRECTORY_SEPARATOR . 'mail.log',
        sprintf("[%s] to=%s subject=%s ok=%s\n%s\n---\n", date('c'), $to, $subject, $ok ? '1' : '0', $body),
        FILE_APPEND
    );

    return (bool)$ok;
}

function send_registration_otp_email(string $to, string $otp, string $fullName): bool
{
    $subject = APP_NAME . ' — Email verification code';
    $body = "Hi {$fullName},\n\n"
        . "Your TransportLanka verification code is: {$otp}\n\n"
        . "This code expires in 15 minutes.\n"
        . "If you did not start registration, ignore this email.\n\n"
        . "— " . APP_NAME . "\n"
        . APP_TAGLINE . "\n";

    return send_app_mail($to, $subject, $body, $fullName);
}

function send_password_reset_otp_email(string $to, string $otp, string $fullName): bool
{
    $subject = APP_NAME . ' — Password reset code';
    $body = "Hi {$fullName},\n\n"
        . "Your TransportLanka password reset code is: {$otp}\n\n"
        . "This code expires in 15 minutes.\n"
        . "If you did not request a password reset, you can ignore this email.\n\n"
        . "— " . APP_NAME . "\n"
        . APP_TAGLINE . "\n";

    return send_app_mail($to, $subject, $body, $fullName);
}

/**
 * Password strength: 0–4 (weak → strong).
 */
function password_strength_score(string $password): int
{
    $score = 0;
    if (strlen($password) >= 8) {
        $score++;
    }
    if (strlen($password) >= 12) {
        $score++;
    }
    if (preg_match('/[a-z]/', $password) && preg_match('/[A-Z]/', $password)) {
        $score++;
    }
    if (preg_match('/\d/', $password)) {
        $score++;
    }
    if (preg_match('/[^A-Za-z0-9]/', $password)) {
        $score++;
    }
    return min(4, $score);
}

function password_is_strong_enough(string $password): bool
{
    return strlen($password) >= 8
        && preg_match('/[a-z]/', $password)
        && preg_match('/[A-Z]/', $password)
        && preg_match('/\d/', $password);
}
