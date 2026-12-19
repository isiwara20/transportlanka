<?php
declare(strict_types=1);

date_default_timezone_set('Asia/Colombo');

define('APP_NAME', 'TransportLanka.com');
define('APP_TAGLINE', 'One Island. Every Journey.');
define('APP_CURRENCY', 'LKR');
define('APP_TIMEZONE', 'Asia/Colombo');

// Paths
define('ROOT_PATH', dirname(__DIR__, 2));
define('APP_PATH', ROOT_PATH . DIRECTORY_SEPARATOR . 'app');
define('STORAGE_PATH', ROOT_PATH . DIRECTORY_SEPARATOR . 'storage');
define('PRIVATE_STORAGE_PATH', STORAGE_PATH . DIRECTORY_SEPARATOR . 'private');
define('LOGS_PATH', STORAGE_PATH . DIRECTORY_SEPARATOR . 'logs');
define('UPLOADS_PATH', ROOT_PATH . DIRECTORY_SEPARATOR . 'uploads');

// Base URL auto-detection for http://localhost/transportlanka/
if (PHP_SAPI === 'cli') {
    define('BASE_URL', 'http://localhost/transportlanka');
} else {
    $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
    $scriptName = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');
    $docRoot = str_replace('\\', '/', realpath($_SERVER['DOCUMENT_ROOT'] ?? '') ?: '');
    $rootNorm = str_replace('\\', '/', realpath(ROOT_PATH) ?: '');
    if ($docRoot !== '' && str_starts_with(strtolower($rootNorm), strtolower($docRoot))) {
        $subPath = substr($rootNorm, strlen($docRoot));
    } else {
        $subPath = '/transportlanka';
    }
    $subPath = '/' . trim($subPath, '/');
    if ($subPath === '/') {
        $subPath = '';
    }
    define('BASE_URL', $scheme . '://' . $host . $subPath);
}

// Database Config (XAMPP default - override via environment variables in production)
define('DB_HOST', getenv('TL_DB_HOST') ?: '127.0.0.1');
define('DB_PORT', getenv('TL_DB_PORT') ?: '3306');
define('DB_NAME', getenv('TL_DB_NAME') ?: 'transportlanka');
define('DB_USER', getenv('TL_DB_USER') ?: 'root');
define('DB_PASS', getenv('TL_DB_PASS') ?: '');

// Security & Integration Secrets (replace in production environment)
define('APP_SECRET_KEY', getenv('TL_APP_SECRET') ?: 'tl_dev_secret_9f8c2a1b7d4e6035a2b8c9d0e1f2a3b4');
define('PAYHERE_SANDBOX', true);
define('PAYHERE_MERCHANT_ID', getenv('TL_PAYHERE_ID') ?: '1210000_SANDBOX');
define('PAYHERE_MERCHANT_SECRET', getenv('TL_PAYHERE_SECRET') ?: 'tl_payhere_sandbox_secret_2026');
define('GOOGLE_MAPS_API_KEY', getenv('TL_MAPS_KEY') ?: '');
define('SMS_API_KEY', getenv('TL_SMS_KEY') ?: '');
define('WHATSAPP_API_TOKEN', getenv('TL_WA_TOKEN') ?: '');
