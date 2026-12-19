<?php
declare(strict_types=1);
require_once dirname(__DIR__, 2) . '/app/bootstrap.php';

$u = require_permission('users.manage');
$pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $act = $_POST['action'] ?? '';
    $targetId = (int)($_POST['user_id'] ?? 0);
    if ($act === 'toggle_status' && $targetId !== (int)$u['id']) {
        $newStatus = $_POST['status'] === 'active' ? 'suspended' : 'active';
        $pdo->prepare('UPDATE users SET status = ? WHERE id = ?')->execute([$newStatus, $targetId]);
        audit_log('admin.user_status', 'user', $targetId, ['status' => $newStatus]);
        flash_set('success', 'User status updated.');
    } elseif ($act === 'assign_role') {
        $roleId = (int)$_POST['role_id'];
        $pdo->prepare('INSERT IGNORE INTO user_roles (user_id, role_id) VALUES (?, ?)')->execute([$targetId, $roleId]);
        audit_log('admin.role_assigned', 'user', $targetId, ['role_id' => $roleId]);
        flash_set('success', 'Role assigned.');
    } elseif ($act === 'toggle_mfa') {
        $pdo->prepare('UPDATE users SET mfa_enabled = 1 - mfa_enabled WHERE id = ?')->execute([$targetId]);
        flash_set('success', 'Staff MFA setting toggled.');
    }
    redirect('admin/users/');
}

$users = $pdo->query("SELECT u.*, GROUP_CONCAT(r.name SEPARATOR ', ') AS role_list FROM users u LEFT JOIN user_roles ur ON ur.user_id = u.id LEFT JOIN roles r ON r.id = ur.role_id GROUP BY u.id ORDER BY u.id DESC")->fetchAll();
$paged = paginate_collection($users, 9);
$users = $paged['rows'];
$pager = $paged['pager'];

$roles = $pdo->query("SELECT * FROM roles ORDER BY id ASC")->fetchAll();
$audits = $pdo->query("SELECT ae.*, u.email FROM audit_events ae LEFT JOIN users u ON u.id = ae.user_id ORDER BY ae.id DESC LIMIT 25")->fetchAll();

$isPortalPage = true;
$portalType = 'admin';
$activeMenu = 'users';
$pageTitle = 'Users, Roles & Audit Logs — ' . APP_NAME;
require dirname(__DIR__, 2) . '/includes/header.php';
?>
<div class="tl-portal-wrap">
    <?php require dirname(__DIR__, 2) . '/includes/sidebar.php'; ?>
    <main class="tl-main-content">
        <h3 class="fw-bold mb-4">User, Role &amp; Audit Management</h3>

        <div class="tl-card p-4 mb-4">
            <h5 class="fw-bold mb-3">All Platform Users &amp; RBAC</h5>
            <div class="table-responsive">
                <table class="table table-hover table-sm small align-middle mb-0">
                    <thead><tr><th>ID</th><th>Name &amp; Email</th><th>Roles</th><th>MFA</th><th>Status</th><th>Actions</th></tr></thead>
                    <tbody>
                    <?php foreach ($users as $row): ?>
                        <tr>
                            <td><?= (int)$row['id'] ?></td>
                            <td><strong><?= e($row['full_name']) ?></strong><div class="text-muted"><?= e($row['email']) ?> &bull; <?= e($row['phone']) ?></div></td>
                            <td><?= e($row['role_list']) ?></td>
                            <td>
                                <form method="POST" class="d-inline"><?= csrf_field() ?><input type="hidden" name="action" value="toggle_mfa"><input type="hidden" name="user_id" value="<?= (int)$row['id'] ?>"><button class="btn btn-xs btn-sm <?= $row['mfa_enabled']?'btn-info text-white':'btn-outline-secondary' ?>"><?= $row['mfa_enabled']?'MFA On':'MFA Off' ?></button></form>
                            </td>
                            <td><?= status_badge($row['status']) ?></td>
                            <td>
                                <form method="POST" class="d-inline-flex gap-1">
                                    <?= csrf_field() ?><input type="hidden" name="action" value="assign_role"><input type="hidden" name="user_id" value="<?= (int)$row['id'] ?>">
                                    <select name="role_id" class="form-select form-select-sm" style="width:130px;"><?php foreach ($roles as $rl): ?><option value="<?= (int)$rl['id'] ?>"><?= e($rl['name']) ?></option><?php endforeach; ?></select>
                                    <button class="btn btn-sm btn-outline-primary">+Role</button>
                                </form>
                                <?php if ((int)$row['id'] !== (int)$u['id']): ?>
                                <form method="POST" class="d-inline"><?= csrf_field() ?><input type="hidden" name="action" value="toggle_status"><input type="hidden" name="user_id" value="<?= (int)$row['id'] ?>"><input type="hidden" name="status" value="<?= e($row['status']) ?>"><button class="btn btn-sm btn-outline-warning"><?= $row['status']==='active'?'Suspend':'Activate' ?></button></form>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="tl-card p-4">
            <h5 class="fw-bold mb-3">Recent Security Audit Events</h5>
            <div class="table-responsive">
                <table class="table table-sm small mb-0">
                    <thead><tr><th>Time</th><th>Actor</th><th>Action</th><th>Entity</th><th>IP</th></tr></thead>
                    <tbody>
                    <?php foreach ($audits as $a): ?>
                        <tr><td><?= e(format_dt($a['created_at'])) ?></td><td><?= e($a['email'] ?? 'System') ?></td><td><code><?= e($a['action']) ?></code></td><td><?= e(($a['entity_type'] ?? '') . '#' . ($a['entity_id'] ?? '')) ?></td><td><?= e($a['ip_address']) ?></td></tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
        <?php $pagerLabel = 'users'; require dirname(__DIR__, 2) . '/includes/pagination_controls.php'; ?>
    </main>
</div>
<?php require dirname(__DIR__, 2) . '/includes/footer.php'; ?>
