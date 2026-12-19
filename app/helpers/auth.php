<?php
declare(strict_types=1);

function start_secure_session(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }
    $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'domain' => '',
        'secure' => $isHttps,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_name('TL_SESSION');
    session_start();
}

function current_user(): ?array
{
    static $cachedUser = false;
    if ($cachedUser !== false) {
        return $cachedUser;
    }
    $userId = $_SESSION['user_id'] ?? null;
    if (!$userId) {
        $cachedUser = null;
        return null;
    }

    $stmt = db()->prepare('SELECT id, uuid, full_name, email, phone, preferred_lang, status, mfa_enabled, email_verified_at, phone_verified_at FROM users WHERE id = ? LIMIT 1');
    $stmt->execute([$userId]);
    $user = $stmt->fetch();
    if (!$user || $user['status'] !== 'active') {
        $_SESSION = [];
        $cachedUser = null;
        return null;
    }

    // Load roles
    $rStmt = db()->prepare('SELECT r.slug, r.name, r.category FROM roles r INNER JOIN user_roles ur ON ur.role_id = r.id WHERE ur.user_id = ?');
    $rStmt->execute([$user['id']]);
    $roles = $rStmt->fetchAll();
    $user['roles'] = array_column($roles, 'slug');
    $user['role_names'] = array_column($roles, 'name');
    $user['is_internal_staff'] = count(array_filter($roles, fn($r) => $r['category'] === 'internal')) > 0;

    // Load permissions
    $pStmt = db()->prepare(
        'SELECT DISTINCT p.slug FROM permissions p
         INNER JOIN role_permissions rp ON rp.permission_id = p.id
         INNER JOIN user_roles ur ON ur.role_id = rp.role_id
         WHERE ur.user_id = ?'
    );
    $pStmt->execute([$user['id']]);
    $user['permissions'] = array_column($pStmt->fetchAll(), 'slug');

    $cachedUser = $user;
    return $cachedUser;
}

function is_logged_in(): bool
{
    return current_user() !== null;
}

function has_role(string|array $roles): bool
{
    $user = current_user();
    if (!$user) {
        return false;
    }
    $roles = (array)$roles;
    return count(array_intersect($roles, $user['roles'])) > 0;
}

function has_permission(string $perm): bool
{
    $user = current_user();
    if (!$user) {
        return false;
    }
    if (in_array('super_admin', $user['roles'], true)) {
        return true;
    }
    return in_array($perm, $user['permissions'], true);
}

function login_user(array $user): void
{
    session_regenerate_id(true);
    $_SESSION['user_id'] = (int)$user['id'];
    $_SESSION['lang'] = $user['preferred_lang'] ?? ($_SESSION['lang'] ?? 'en');
    $_SESSION['mfa_verified'] = empty($user['mfa_enabled']);
    $upd = db()->prepare('UPDATE users SET last_login_at = NOW(), last_login_ip = ? WHERE id = ?');
    $upd->execute([client_ip(), $user['id']]);
    audit_log('auth.login', 'user', (int)$user['id'], ['email' => $user['email']]);
}

function logout_user(): void
{
    $u = current_user();
    if ($u) {
        audit_log('auth.logout', 'user', (int)$u['id']);
    }
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
    }
    session_destroy();
}

function require_login(): array
{
    $user = current_user();
    if (!$user) {
        flash_set('warning', __('auth.login_required'));
        redirect('login.php?next=' . urlencode($_SERVER['REQUEST_URI'] ?? ''));
    }
    if (!empty($user['mfa_enabled']) && empty($_SESSION['mfa_verified'])) {
        redirect('verify-otp.php');
    }
    return $user;
}

function require_role(string|array $roles): array
{
    $user = require_login();
    if (!has_role($roles)) {
        http_response_code(403);
        flash_set('danger', __('auth.access_denied'));
        redirect(dashboard_url_for_user($user));
    }
    return $user;
}

function require_permission(string $permission): array
{
    $user = require_login();
    if (!has_permission($permission)) {
        flash_set('danger', __('auth.permission_denied', ['perm' => $permission]));
        redirect(dashboard_url_for_user($user));
    }
    return $user;
}

/**
 * HTML attrs for portal links the current user cannot open.
 * Click handler shows an overlay instead of navigating.
 */
function permission_denied_attr(?string $permission): string
{
    if ($permission === null || $permission === '' || has_permission($permission)) {
        return '';
    }
    return ' data-tl-denied="' . e(__('auth.permission_denied', ['perm' => $permission])) . '"';
}

function dashboard_url_for_user(?array $user): string
{
    if (!$user) {
        return 'login.php';
    }
    if (!empty($user['is_internal_staff'])) {
        return 'admin/dashboard.php';
    }
    if (in_array('supplier', $user['roles'], true)) {
        return 'supplier/dashboard.php';
    }
    if (in_array('agency', $user['roles'], true)) {
        return 'agency/dashboard.php';
    }
    if (in_array('driver', $user['roles'], true)) {
        return 'driver/dashboard.php';
    }
    if (in_array('corporate', $user['roles'], true)) {
        return 'corporate/dashboard.php';
    }
    return 'customer/dashboard.php';
}

function audit_log(string $action, ?string $entityType = null, ?int $entityId = null, array $details = []): void
{
    try {
        $userId = $_SESSION['user_id'] ?? null;
        $stmt = db()->prepare('INSERT INTO audit_events (user_id, action, entity_type, entity_id, details_json, ip_address) VALUES (?, ?, ?, ?, ?, ?)');
        $stmt->execute([
            $userId,
            $action,
            $entityType,
            $entityId,
            empty($details) ? null : json_encode($details, JSON_UNESCAPED_UNICODE),
            client_ip(),
        ]);
    } catch (Throwable $e) {
        // Avoid crashing request if audit log write fails
    }
}

function user_profile_ids(int $userId): array
{
    $pdo = db();
    $ids = ['supplier_id' => null, 'agency_id' => null, 'driver_id' => null, 'corporate_id' => null, 'customer_id' => null];
    $tables = [
        'supplier_id' => 'supplier_profiles',
        'agency_id' => 'agency_profiles',
        'driver_id' => 'driver_profiles',
        'corporate_id' => 'corporate_profiles',
        'customer_id' => 'customer_profiles',
    ];
    foreach ($tables as $key => $table) {
        $s = $pdo->prepare("SELECT id FROM {$table} WHERE user_id = ? LIMIT 1");
        $s->execute([$userId]);
        $val = $s->fetchColumn();
        if ($val !== false) {
            $ids[$key] = (int)$val;
        }
    }
    return $ids;
}
