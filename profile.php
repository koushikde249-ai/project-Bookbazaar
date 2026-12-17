<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';
require_login();

$errors = [];
$name = current_user()['name'];
$email = current_user()['email'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $name = trim((string)($_POST['name'] ?? ''));
    $email = strtolower(trim((string)($_POST['email'] ?? '')));
    $currentPassword = (string)($_POST['current_password'] ?? '');
    $newPassword = (string)($_POST['new_password'] ?? '');
    if (mb_strlen($name) < 2 || mb_strlen($name) > 80) $errors[] = 'Name must be between 2 and 80 characters.';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Enter a valid email address.';
    if ($newPassword !== '' && (strlen($newPassword) < 8 || $currentPassword === '')) $errors[] = 'Enter your current password and a new password of at least 8 characters.';
    if (!$errors) {
        $stmt = $pdo->prepare('SELECT password_hash FROM users WHERE id=?');
        $stmt->execute([(int)current_user()['id']]);
        $passwordHash = $stmt->fetchColumn();
        if ($newPassword !== '' && !password_verify($currentPassword, (string)$passwordHash)) {
            $errors[] = 'Current password is incorrect.';
        } else {
            try {
                if ($newPassword === '') {
                    $stmt = $pdo->prepare('UPDATE users SET name=?,email=? WHERE id=?');
                    $stmt->execute([$name,$email,(int)current_user()['id']]);
                } else {
                    $stmt = $pdo->prepare('UPDATE users SET name=?,email=?,password_hash=? WHERE id=?');
                    $stmt->execute([$name,$email,password_hash($newPassword,PASSWORD_DEFAULT),(int)current_user()['id']]);
                }
                $_SESSION['user']['name'] = $name;
                $_SESSION['user']['email'] = $email;
                flash('Profile updated.');
                header('Location: profile.php');
                exit;
            } catch (PDOException $e) {
                $errors[] = $e->getCode() === '23000' ? 'That email is already in use.' : 'Could not update your profile.';
            }
        }
    }
}

$pageTitle = 'Your profile';
require __DIR__ . '/includes/header.php';
?>
<section class="form-page"><div class="form-intro"><span class="eyebrow">Account settings</span><h1>Your profile</h1><p>Update your name, email, or password.</p></div><div class="form-card">
<?php foreach ($errors as $error): ?><div class="notice error"><?= e($error) ?></div><?php endforeach; ?>
<form method="post" class="stack-form"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><label>Full name<input name="name" required maxlength="80" value="<?= e($name) ?>"></label><label>Email<input type="email" name="email" required maxlength="190" value="<?= e($email) ?>"></label><hr><p class="muted">Leave password fields blank to keep your current password.</p><label>Current password<input type="password" name="current_password" autocomplete="current-password"></label><label>New password<input type="password" name="new_password" minlength="8" autocomplete="new-password"></label><button class="button button-wide" type="submit">Save profile</button></form>
</div></section>
<?php require __DIR__ . '/includes/footer.php'; ?>
