<?php
declare(strict_types=1);

function e(?string $value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function csrf_token(): string
{
    if (empty($_SESSION['_csrf_token'])) {
        $_SESSION['_csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['_csrf_token'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="_csrf_token" value="' . e(csrf_token()) . '">';
}

function verify_csrf(?string $token = null): bool
{
    $submitted = $token ?? ($_POST['_csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
    $expected = $_SESSION['_csrf_token'] ?? '';
    return $expected !== '' && is_string($submitted) && hash_equals($expected, $submitted);
}

function require_csrf(): void
{
    if (!verify_csrf()) {
        if (str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json') || str_starts_with($_SERVER['REQUEST_URI'] ?? '', '/transportlanka/api/')) {
            json_response(['success' => false, 'message' => 'Invalid CSRF security token.'], 403);
        }
        http_response_code(403);
        die('Invalid CSRF security token. Please refresh and try again.');
    }
}

function mask_string(?string $value, int $visibleEnd = 4): string
{
    if (!$value) {
        return '';
    }
    $len = strlen($value);
    if ($len <= $visibleEnd) {
        return str_repeat('*', $len);
    }
    return str_repeat('*', $len - $visibleEnd) . substr($value, -$visibleEnd);
}

function encrypt_secret(string $plaintext): string
{
    $key = hash('sha256', APP_SECRET_KEY, true);
    $iv = random_bytes(16);
    $cipher = openssl_encrypt($plaintext, 'AES-256-CBC', $key, OPENSSL_RAW_DATA, $iv);
    return base64_encode($iv . $cipher);
}

function decrypt_secret(string $encoded): string
{
    $raw = base64_decode($encoded, true);
    if ($raw === false || strlen($raw) < 17) {
        return '';
    }
    $key = hash('sha256', APP_SECRET_KEY, true);
    $iv = substr($raw, 0, 16);
    $cipher = substr($raw, 16);
    return openssl_decrypt($cipher, 'AES-256-CBC', $key, OPENSSL_RAW_DATA, $iv) ?: '';
}

function client_ip(): string
{
    return $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
}

function rate_limit_check(string $actionKey, int $maxHits = 15, int $windowSeconds = 300): bool
{
    $key = substr($actionKey . '|' . client_ip(), 0, 120);
    $pdo = db();
    $stmt = $pdo->prepare('SELECT hits, window_start FROM rate_limits WHERE rate_key = ?');
    $stmt->execute([$key]);
    $row = $stmt->fetch();

    $now = new DateTime('now', new DateTimeZone(APP_TIMEZONE));
    if (!$row) {
        $ins = $pdo->prepare('INSERT INTO rate_limits (rate_key, hits, window_start) VALUES (?, 1, ?)');
        $ins->execute([$key, $now->format('Y-m-d H:i:s')]);
        return true;
    }

    $start = new DateTime($row['window_start'], new DateTimeZone(APP_TIMEZONE));
    if (($now->getTimestamp() - $start->getTimestamp()) > $windowSeconds) {
        $upd = $pdo->prepare('UPDATE rate_limits SET hits = 1, window_start = ? WHERE rate_key = ?');
        $upd->execute([$now->format('Y-m-d H:i:s'), $key]);
        return true;
    }

    if ((int)$row['hits'] >= $maxHits) {
        return false;
    }

    $upd = $pdo->prepare('UPDATE rate_limits SET hits = hits + 1 WHERE rate_key = ?');
    $upd->execute([$key]);
    return true;
}

/**
 * Store sensitive documents in non-public private storage with MIME verification.
 */
function secure_upload_private(array $file, string $subFolder = 'kyc'): array
{
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        throw new RuntimeException('File upload failed or no file selected.');
    }
    if (($file['size'] ?? 0) > 8 * 1024 * 1024) {
        throw new RuntimeException('File exceeds maximum allowed size of 8 MB.');
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($file['tmp_name']);
    $allowed = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/webp' => 'webp',
        'application/pdf' => 'pdf',
    ];
    if (!isset($allowed[$mime])) {
        throw new RuntimeException('Unsupported file format. Only JPG, PNG, WebP, and PDF are allowed.');
    }

    $dir = PRIVATE_STORAGE_PATH . DIRECTORY_SEPARATOR . preg_replace('/[^a-z0-9_-]/i', '', $subFolder);
    if (!is_dir($dir)) {
        mkdir($dir, 0750, true);
    }

    $filename = bin2hex(random_bytes(16)) . '.' . $allowed[$mime];
    $dest = $dir . DIRECTORY_SEPARATOR . $filename;
    if (!move_uploaded_file($file['tmp_name'], $dest)) {
        throw new RuntimeException('Unable to save uploaded file securely.');
    }

    return [
        'original_name' => basename((string)$file['name']),
        'stored_path' => $subFolder . '/' . $filename,
        'mime_type' => $mime,
        'file_size' => (int)$file['size'],
    ];
}

/**
 * Store public vehicle photographs safely under uploads/vehicles/.
 */
function secure_upload_public_image(array $file, string $subFolder = 'vehicles'): string
{
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        throw new RuntimeException('Image upload failed.');
    }
    if (($file['size'] ?? 0) > 5 * 1024 * 1024) {
        throw new RuntimeException('Image exceeds 5 MB.');
    }
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($file['tmp_name']);
    $allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
    if (!isset($allowed[$mime])) {
        throw new RuntimeException('Only JPG, PNG, or WebP images are permitted.');
    }
    $dir = UPLOADS_PATH . DIRECTORY_SEPARATOR . $subFolder;
    if (!is_dir($dir)) {
        mkdir($dir, 0755, true);
    }
    $filename = bin2hex(random_bytes(12)) . '.' . $allowed[$mime];
    $dest = $dir . DIRECTORY_SEPARATOR . $filename;
    if (!move_uploaded_file($file['tmp_name'], $dest)) {
        throw new RuntimeException('Failed to store vehicle image.');
    }
    return 'uploads/' . $subFolder . '/' . $filename;
}

/**
 * Store public banner / media videos under uploads/{subFolder}/.
 * Allows MP4 and WebM up to 40 MB.
 */
function secure_upload_public_video(array $file, string $subFolder = 'banners'): string
{
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        throw new RuntimeException('Video upload failed.');
    }
    if (($file['size'] ?? 0) > 40 * 1024 * 1024) {
        throw new RuntimeException('Video exceeds 40 MB.');
    }
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($file['tmp_name']);
    $allowed = [
        'video/mp4' => 'mp4',
        'video/webm' => 'webm',
        'video/quicktime' => 'mov',
    ];
    if (!isset($allowed[$mime])) {
        throw new RuntimeException('Only MP4, WebM, or MOV videos are permitted.');
    }
    $dir = UPLOADS_PATH . DIRECTORY_SEPARATOR . preg_replace('/[^a-z0-9_-]/i', '', $subFolder);
    if (!is_dir($dir)) {
        mkdir($dir, 0755, true);
    }
    $filename = bin2hex(random_bytes(12)) . '.' . $allowed[$mime];
    $dest = $dir . DIRECTORY_SEPARATOR . $filename;
    if (!move_uploaded_file($file['tmp_name'], $dest)) {
        throw new RuntimeException('Failed to store banner video.');
    }
    return 'uploads/' . $subFolder . '/' . $filename;
}
