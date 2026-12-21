<?php
declare(strict_types=1);

function url(string $path = ''): string
{
    $clean = ltrim($path, '/');
    return $clean === '' ? BASE_URL . '/' : BASE_URL . '/' . $clean;
}

function asset(string $path): string
{
    $rel = 'assets/' . ltrim($path, '/');
    $file = dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $rel);
    $ver = is_file($file) ? (string)filemtime($file) : (string)time();
    return url($rel) . '?v=' . rawurlencode($ver);
}

function redirect(string $path): never
{
    $target = str_starts_with($path, 'http') ? $path : url($path);
    header('Location: ' . $target);
    exit;
}

function tl_supported_currencies(): array
{
    // Reference conversion rates relative to 1 LKR (display-only; DB & checkout stay in LKR)
    return [
        'LKR' => ['label' => 'LKR — Sri Lankan Rupee', 'symbol' => 'LKR ', 'rate' => 1.0],
        'USD' => ['label' => 'USD — US Dollar',        'symbol' => '$',    'rate' => 0.00333],
        'EUR' => ['label' => 'EUR — Euro',             'symbol' => '€',    'rate' => 0.00308],
        'GBP' => ['label' => 'GBP — British Pound',    'symbol' => '£',    'rate' => 0.00263],
        'INR' => ['label' => 'INR — Indian Rupee',     'symbol' => '₹',    'rate' => 0.281],
        'AUD' => ['label' => 'AUD — Australian Dollar','symbol' => 'A$',   'rate' => 0.00512],
        'CNY' => ['label' => 'CNY — Chinese Yuan',     'symbol' => '¥',    'rate' => 0.0241],
        'RUB' => ['label' => 'RUB — Russian Ruble',    'symbol' => '₽',    'rate' => 0.305],
        'CAD' => ['label' => 'CAD — Canadian Dollar',  'symbol' => 'C$',   'rate' => 0.00462],
        'AED' => ['label' => 'AED — UAE Dirham',       'symbol' => 'AED ', 'rate' => 0.01223],
    ];
}

function current_currency(): string
{
    $list = tl_supported_currencies();
    $code = strtoupper((string)($_SESSION['currency'] ?? $_COOKIE['tl_currency'] ?? 'LKR'));
    return isset($list[$code]) ? $code : 'LKR';
}

function handle_currency_switch(): void
{
    $list = tl_supported_currencies();
    if (!empty($_GET['currency'])) {
        $code = strtoupper((string)$_GET['currency']);
        if (isset($list[$code])) {
            $_SESSION['currency'] = $code;
            setcookie('tl_currency', $code, [
                'expires' => time() + 86400 * 365,
                'path' => '/',
                'secure' => (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off'),
                'httponly' => false,
                'samesite' => 'Lax',
            ]);
        }
    }
}

function format_lkr(float|int|string $amount): string
{
    $currencies = tl_supported_currencies();
    $code = current_currency();
    $cfg = $currencies[$code] ?? $currencies['LKR'];
    $converted = (float)$amount * (float)$cfg['rate'];
    return $cfg['symbol'] . number_format($converted, 2, '.', ',');
}

function format_dt(?string $datetime, string $format = 'd M Y, h:i A'): string
{
    if (!$datetime) {
        return '-';
    }
    try {
        $dt = new DateTime($datetime, new DateTimeZone(APP_TIMEZONE));
        return $dt->format($format);
    } catch (Throwable $e) {
        return $datetime;
    }
}

function generate_ref(string $prefix): string
{
    return strtoupper($prefix) . '-' . date('ymd') . '-' . strtoupper(bin2hex(random_bytes(3)));
}

function generate_uuid(): string
{
    $data = random_bytes(16);
    $data[6] = chr(ord($data[6]) & 0x0f | 0x40);
    $data[8] = chr(ord($data[8]) & 0x3f | 0x80);
    return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($data), 4));
}

function status_badge(string $status): string
{
    $map = [
        'active' => 'success', 'verified' => 'success', 'approved' => 'success',
        'confirmed' => 'success', 'paid' => 'success', 'completed' => 'success',
        'passed' => 'success', 'available' => 'success', 'valid' => 'success',
        'resolved' => 'success', 'boarded' => 'info', 'assigned' => 'info',
        'in_progress' => 'info', 'acknowledged' => 'info', 'published' => 'primary',
        'active_rental' => 'primary', 'handover_confirmed' => 'info',
        'pending' => 'warning', 'pending_payment' => 'warning', 'pending_approval' => 'warning',
        'pending_checker' => 'warning', 'pending_commission' => 'warning',
        'claimed_pending_payment' => 'warning', 'under_review' => 'warning',
        'quoted' => 'info', 'sent' => 'info', 'submitted' => 'warning',
        'open' => 'warning', 'waiting_customer' => 'warning', 'maintenance' => 'secondary',
        'rejected' => 'danger', 'cancelled' => 'danger', 'failed' => 'danger',
        'expired' => 'danger', 'disputed' => 'danger', 'banned' => 'danger',
        'suspended' => 'danger', 'no_show' => 'danger', 'closed' => 'secondary',
    ];
    $cls = $map[strtolower($status)] ?? 'secondary';
    $label = ucwords(str_replace('_', ' ', $status));
    return '<span class="badge bg-' . $cls . '">' . e($label) . '</span>';
}

function flash_set(string $type, string $message): void
{
    $_SESSION['_flash'] = ['type' => $type, 'message' => $message];
}

function flash_get(): ?array
{
    if (!empty($_SESSION['_flash'])) {
        $f = $_SESSION['_flash'];
        unset($_SESSION['_flash']);
        return $f;
    }
    return null;
}

function json_response(array $payload, int $statusCode = 200): never
{
    http_response_code($statusCode);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($payload, JSON_UNESCAPED_UNICODE);
    exit;
}

/**
 * Trim text to a max word count (ellipsis when truncated).
 */
function limit_words(?string $text, int $maxWords): string
{
    $text = trim((string)$text);
    if ($text === '' || $maxWords < 1) {
        return '';
    }
    $words = preg_split('/\s+/u', $text, -1, PREG_SPLIT_NO_EMPTY) ?: [];
    if (count($words) <= $maxWords) {
        return implode(' ', $words);
    }
    return implode(' ', array_slice($words, 0, $maxWords)) . '…';
}
