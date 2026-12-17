<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_admin();
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = (string)($_POST['action'] ?? '');
    if ($action === 'add') {
        $name = trim((string)($_POST['name'] ?? ''));
        if (mb_strlen($name) < 2 || mb_strlen($name) > 60) $error = 'Category name must be 2 to 60 characters.';
        else {
            try { $pdo->prepare('INSERT INTO categories (name) VALUES (?)')->execute([$name]); flash('Category added.'); header('Location: categories.php'); exit; }
            catch (PDOException $e) { $error = 'That category already exists or could not be added.'; }
        }
    } elseif ($action === 'rename') {
        $id = filter_input(INPUT_POST, 'category_id', FILTER_VALIDATE_INT);
        $name = trim((string)($_POST['name'] ?? ''));
        $stmt = $pdo->prepare('SELECT name FROM categories WHERE id=?'); $stmt->execute([$id ?: 0]); $oldName = $stmt->fetchColumn();
        if ($oldName === false || mb_strlen($name) < 2 || mb_strlen($name) > 60) $error = 'Enter a valid category name.';
        else {
            try {
                $pdo->beginTransaction();
                $pdo->prepare('UPDATE categories SET name=? WHERE id=?')->execute([$name,(int)$id]);
                $pdo->prepare('UPDATE books SET category=? WHERE category=?')->execute([$name,$oldName]);
                $pdo->commit();
                flash('Category renamed.');
                header('Location: categories.php');
                exit;
            } catch (PDOException $e) {
                if ($pdo->inTransaction()) $pdo->rollBack();
                $error = 'That category name already exists or could not be saved.';
            }
        }
    } elseif ($action === 'delete') {
        $id = filter_input(INPUT_POST, 'category_id', FILTER_VALIDATE_INT);
        $stmt = $pdo->prepare('SELECT name FROM categories WHERE id=?'); $stmt->execute([$id ?: 0]); $name = $stmt->fetchColumn();
        if ($name === false) $error = 'Category not found.';
        else {
            $used = $pdo->prepare('SELECT COUNT(*) FROM books WHERE category=?'); $used->execute([$name]);
            if ((int)$used->fetchColumn() > 0) $error = 'This category is used by books and cannot be deleted.';
            else { $pdo->prepare('DELETE FROM categories WHERE id=?')->execute([(int)$id]); flash('Category deleted.'); header('Location: categories.php'); exit; }
        }
    }
}
$categories = $pdo->query('SELECT c.id,c.name,(SELECT COUNT(*) FROM books b WHERE b.category=c.name) AS book_count FROM categories c ORDER BY c.name')->fetchAll();
$pageTitle = 'Manage Categories';
require __DIR__ . '/../includes/header.php';
?>
<section class="container order-page"><div class="section-heading"><div><span class="eyebrow">Administration</span><h2>Manage Book Categories</h2></div></div><?php if ($error): ?><div class="notice error"><?= e($error) ?></div><?php endif; ?><div class="form-card"><form method="post" class="stack-form"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="add"><label>New category<input name="name" required maxlength="60"></label><button class="button" type="submit">Add category</button></form></div><div class="order-list" style="margin-top:24px"><?php foreach ($categories as $category): ?><article class="order-card"><div class="order-top"><div><h3><?= e($category['name']) ?></h3><p><?= (int)$category['book_count'] ?> book(s)</p></div><form method="post" class="admin-actions"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="category_id" value="<?= (int)$category['id'] ?>"><input type="hidden" name="action" value="rename"><input name="name" maxlength="60" required value="<?= e($category['name']) ?>"><button class="button button-small" type="submit">Rename</button></form><form method="post"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="delete"><input type="hidden" name="category_id" value="<?= (int)$category['id'] ?>"><button class="button button-small button-light" type="submit">Delete</button></form></div></article><?php endforeach; ?></div></section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
