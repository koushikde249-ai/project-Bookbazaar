<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_admin();
$role = (string)($_GET['role'] ?? 'user');
if (!in_array($role, ['user','seller'], true)) $role = 'user';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $id = filter_input(INPUT_POST, 'account_id', FILTER_VALIDATE_INT);
    $action = (string)($_POST['action'] ?? '');
    if ($id && in_array($action, ['activate','deactivate'], true) && $id !== (int)current_user()['id']) {
        $stmt = $pdo->prepare('UPDATE users SET is_active=? WHERE id=? AND role=?');
        $stmt->execute([$action === 'activate' ? 1 : 0,$id,$role]);
        flash('Account status updated.');
    } else {
        flash('That account action is not allowed.', 'error');
    }
    header('Location: users.php?role=' . $role);
    exit;
}
$stmt = $pdo->prepare('SELECT id,name,email,is_active,created_at FROM users WHERE role=? ORDER BY created_at DESC');
$stmt->execute([$role]);
$accounts = $stmt->fetchAll();
$pageTitle = $role === 'seller' ? 'Manage Sellers' : 'Manage Users';
require __DIR__ . '/../includes/header.php';
?>
<section class="container order-page"><div class="section-heading"><div><span class="eyebrow">Administration</span><h2><?= e($pageTitle) ?></h2></div><div class="admin-actions"><a class="button button-small <?= $role==='user'?'':'button-light' ?>" href="users.php?role=user">Users</a><a class="button button-small <?= $role==='seller'?'':'button-light' ?>" href="users.php?role=seller">Sellers</a></div></div>
<?php if (!$accounts): ?><div class="empty-state"><h3>No accounts found</h3></div><?php else: ?><div class="order-list"><?php foreach ($accounts as $account): ?><article class="order-card"><div class="order-top"><div><h3><?= e($account['name']) ?></h3><p><a href="mailto:<?= e($account['email']) ?>"><?= e($account['email']) ?></a></p><p>Joined <?= e($account['created_at']) ?> · <?= (int)$account['is_active'] ? 'Active' : 'Disabled' ?></p></div><form method="post"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="account_id" value="<?= (int)$account['id'] ?>"><input type="hidden" name="action" value="<?= (int)$account['is_active'] ? 'deactivate' : 'activate' ?>"><button class="button button-small <?= (int)$account['is_active'] ? 'button-light' : '' ?>" type="submit"><?= (int)$account['is_active'] ? 'Disable account' : 'Activate account' ?></button></form></div></article><?php endforeach; ?></div><?php endif; ?></section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
