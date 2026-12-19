<?php
declare(strict_types=1);

/**
 * Singleton PDO database connection helper.
 */
function db(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $dsn = sprintf(
        'mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4',
        DB_HOST,
        DB_PORT,
        DB_NAME
    );

    $options = [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ];

    $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
    $pdo->exec("SET time_zone = '+05:30'");
    return $pdo;
}

/**
 * Fetch a system setting with optional fallback.
 */
function get_setting(string $key, string $default = ''): string
{
    static $cache = null;
    static $bust = 0;
    $currentBust = (int)($GLOBALS['__tl_settings_cache_bust'] ?? 0);
    if ($cache === null || $bust !== $currentBust) {
        $cache = [];
        $bust = $currentBust;
        try {
            $stmt = db()->query('SELECT setting_key, setting_value FROM system_settings');
            foreach ($stmt->fetchAll() as $row) {
                $cache[$row['setting_key']] = $row['setting_value'];
            }
        } catch (Throwable $e) {
            return $default;
        }
    }
    return (string)($cache[$key] ?? $default);
}

/** Clear in-request settings cache (after admin updates). */
function clear_settings_cache(): void
{
    $GLOBALS['__tl_settings_cache_bust'] = ((int)($GLOBALS['__tl_settings_cache_bust'] ?? 0)) + 1;
}

/**
 * Insert or update a system setting.
 */
function set_setting(string $key, string $value, string $group = 'general'): void
{
    db()->prepare(
        'INSERT INTO system_settings (setting_key, setting_value, setting_group)
         VALUES (?, ?, ?)
         ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value), setting_group = VALUES(setting_group)'
    )->execute([$key, $value, $group]);
    clear_settings_cache();
}

/**
 * Ensure default settings exist (idempotent).
 *
 * @param array<string, array{0:string,1:string}> $defaults key => [value, group]
 */
function ensure_settings(array $defaults): void
{
    foreach ($defaults as $key => [$value, $group]) {
        db()->prepare(
            'INSERT IGNORE INTO system_settings (setting_key, setting_value, setting_group) VALUES (?, ?, ?)'
        )->execute([$key, $value, $group]);
    }
}

/** Display phone used across the public site. */
function site_phone_display(): string
{
    return get_setting('support_hotline', '+94 775 61 68 69');
}

/** Digits-only international phone for tel:/wa.me links. */
function site_phone_digits(): string
{
    $digits = preg_replace('/\D+/', '', site_phone_display()) ?: '94775616869';
    return $digits;
}

function site_phone_tel(): string
{
    return 'tel:+' . ltrim(site_phone_digits(), '+');
}

/**
 * @return list<array{key:string,label:string,icon:string,url:string}>
 */
function site_social_links(): array
{
    $items = [
        ['key' => 'social_facebook', 'label' => 'Facebook', 'icon' => 'fa-brands fa-facebook-f'],
        ['key' => 'social_instagram', 'label' => 'Instagram', 'icon' => 'fa-brands fa-instagram'],
        ['key' => 'social_whatsapp', 'label' => 'WhatsApp', 'icon' => 'fa-brands fa-whatsapp'],
        ['key' => 'social_tiktok', 'label' => 'TikTok', 'icon' => 'fa-brands fa-tiktok'],
    ];
    $out = [];
    foreach ($items as $item) {
        $url = trim(get_setting($item['key'], ''));
        if ($url === '') {
            continue;
        }
        $item['url'] = $url;
        $out[] = $item;
    }
    return $out;
}
