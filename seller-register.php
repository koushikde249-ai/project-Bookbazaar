<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';

$errors = [];
$name = '';
$email = '';

if (current_user()) {
    require_login();
    if (current_user()['role'] === 'seller') {
        header('Location: my-books.php');
        exit;
    }
    if (current_user()['role'] === 'admin') {
        header('Location: admin/dashboard.php');
        exit;
    }
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        verify_csrf();
        $stmt = $pdo->prepare("UPDATE users SET role='seller' WHERE id=? AND role='user'");
        $stmt->execute([(int)current_user()['id']]);
        $_SESSION['user']['role'] = 'seller';
        flash('Your seller account is ready.');
        header('Location: my-books.php');
        exit;
    }
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $name = trim((string)($_POST['name'] ?? ''));
    $email = strtolower(trim((string)($_POST['email'] ?? '')));
    $password = (string)($_POST['password'] ?? '');
    if (mb_strlen($name) < 2 || mb_strlen($name) > 80) $errors[] = 'Name must be between 2 and 80 characters.';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Enter a valid email address.';
    if (strlen($password) < 8) $errors[] = 'Password must be at least 8 characters.';
    if (!$errors) {
        try {
            $stmt = $pdo->prepare("INSERT INTO users (name,email,password_hash,role) VALUES (?,?,?,'seller')");
            $stmt->execute([$name, $email, password_hash($password, PASSWORD_DEFAULT)]);
            session_regenerate_id(true);
            $_SESSION['user'] = ['id'=>(int)$pdo->lastInsertId(),'name'=>$name,'email'=>$email,'role'=>'seller'];
            flash('Seller account created successfully.');
            header('Location: my-books.php');
            exit;
        } catch (PDOException $e) {
            $errors[] = $e->getCode() === '23000' ? 'This email is already registered. Log in and use Become a Seller.' : 'Could not create seller account.';
        }
    }
}

$pageTitle = 'Seller registration';
require __DIR__ . '/includes/header.php';
?>
<section class="form-page">
  <div class="form-intro"><span class="eyebrow">Share your bookshelf</span><h1>Become a seller</h1><p>Create a seller account or upgrade your existing account to list and manage books.</p></div>
  <div class="form-card">
    <?php foreach ($errors as $error): ?><div class="notice error"><?= e($error) ?></div><?php endforeach; ?>
    <?php if (current_user()): ?>
      <form method="post" class="stack-form"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><p>Upgrade <?= e(current_user()['email']) ?> to a seller account?</p><button class="button button-wide" type="submit">Register as Seller</button></form>
    <?php else: ?>
      <form method="post" class="stack-form"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><label>Full name<input name="name" required maxlength="80" value="<?= e($name) ?>" autocomplete="name"></label><label>Email address<input type="email" name="email" required value="<?= e($email) ?>" autocomplete="email"></label><label>Password<input type="password" name="password" required minlength="8" autocomplete="new-password"></label><button class="button button-wide" type="submit">Create seller account</button></form>
      <p class="auth-switch">Already have an account? <a href="login.php">Log in</a>, then choose Become a Seller.</p>
    <?php endif; ?>
  </div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
