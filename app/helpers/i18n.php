<?php
declare(strict_types=1);

function tl_supported_languages(): array
{
    return [
        'en'    => 'English (EN)',
        'si'    => 'සිංහල (SI)',
        'ta'    => 'தமிழ் (TA)',
        'hi'    => 'हिन्दी (HI)',
        'zh-CN' => '中文 (ZH)',
        'de'    => 'Deutsch (DE)',
        'ru'    => 'Русский (RU)',
        'fr'    => 'Français (FR)',
        'ar'    => 'العربية (AR)',
        'ja'    => '日本語 (JA)',
    ];
}

function current_lang(): string
{
    $allowed = array_keys(tl_supported_languages());
    $lang = (string)($_SESSION['lang'] ?? $_COOKIE['tl_lang'] ?? 'en');
    return in_array($lang, $allowed, true) ? $lang : 'en';
}

function tl_expire_cookie(string $name, string $domain = ''): void
{
    $opts = [
        'expires' => time() - 3600,
        'path' => '/',
        'secure' => (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off'),
        'httponly' => false,
        'samesite' => 'Lax',
    ];
    if ($domain !== '') {
        $opts['domain'] = $domain;
    }
    setcookie($name, '', $opts);
}

function handle_lang_switch(): void
{
    $allowed = array_keys(tl_supported_languages());
    if (!empty($_GET['lang']) && in_array((string)$_GET['lang'], $allowed, true)) {
        $lang = (string)$_GET['lang'];
        $_SESSION['lang'] = $lang;
        setcookie('tl_lang', $lang, [
            'expires' => time() + 86400 * 365,
            'path' => '/',
            'secure' => (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off'),
            'httponly' => false,
            'samesite' => 'Lax',
        ]);

        $host = preg_replace('/:\d+$/', '', (string)($_SERVER['HTTP_HOST'] ?? ''));
        $canDomain = $host !== ''
            && str_contains($host, '.')
            && filter_var($host, FILTER_VALIDATE_IP) === false
            && strcasecmp($host, 'localhost') !== 0;

        // Drive Google Translate full-page mode (source English → target lang)
        if ($lang === 'en') {
            // Clear every common googtrans shape — domain leftovers block SI/TA → EN on mobile
            tl_expire_cookie('googtrans');
            if ($canDomain) {
                tl_expire_cookie('googtrans', $host);
                tl_expire_cookie('googtrans', '.' . $host);
            }
        } else {
            setcookie('googtrans', '/en/' . $lang, [
                'expires' => time() + 86400 * 365,
                'path' => '/',
                'secure' => (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off'),
                'httponly' => false,
                'samesite' => 'Lax',
            ]);
        }
        if (!empty($_SESSION['user_id']) && in_array($lang, ['en', 'si', 'ta'], true)) {
            try {
                db()->prepare('UPDATE users SET preferred_lang = ? WHERE id = ?')->execute([$lang, $_SESSION['user_id']]);
            } catch (Throwable $e) {
            }
        }
    }
}

function __(string $key, array $replace = []): string
{
    static $dicts = [];
    static $dbOverrides = null;

    // Always serve English source text so Google Translate can translate
    // the full page into SI/TA without double-translation issues.
    if (!isset($dicts['en'])) {
        $file = APP_PATH . '/lang/en.php';
        $dicts['en'] = file_exists($file) ? require $file : [];
    }

    if ($dbOverrides === null) {
        $dbOverrides = [];
        try {
            $rows = db()->query('SELECT lang_key, en_text FROM translations')->fetchAll();
            foreach ($rows as $r) {
                $dbOverrides[$r['lang_key']] = $r;
            }
        } catch (Throwable $e) {
        }
    }

    $text = null;
    if (isset($dbOverrides[$key]) && !empty($dbOverrides[$key]['en_text'])) {
        $text = $dbOverrides[$key]['en_text'];
    }
    if ($text === null) {
        $text = $dicts['en'][$key] ?? $key;
    }

    foreach ($replace as $k => $v) {
        $text = str_replace(':' . $k, (string)$v, $text);
    }
    return $text;
}
