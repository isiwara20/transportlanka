<?php
declare(strict_types=1);

require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/helpers/security.php';
require_once __DIR__ . '/helpers/format.php';
require_once __DIR__ . '/helpers/pagination.php';
require_once __DIR__ . '/helpers/mail.php';
require_once __DIR__ . '/helpers/i18n.php';
require_once __DIR__ . '/helpers/auth.php';
require_once __DIR__ . '/helpers/site_contact.php';

start_secure_session();
handle_lang_switch();
handle_currency_switch();
ensure_site_contact_settings();

// Auto-load services on demand
spl_autoload_register(function (string $class): void {
    $file = APP_PATH . '/services/' . $class . '.php';
    if (file_exists($file)) {
        require_once $file;
    }
});
