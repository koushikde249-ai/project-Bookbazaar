<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';
require_seller();
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
$stmt = $pdo->prepare('SELECT * FROM books WHERE id=? AND user_id=? LIMIT 1');
$stmt->execute([$id ?: 0,(int)current_user()['id']]);
$book = $stmt->fetch();
if (!$book) { http_response_code(404); exit('Book not found.'); }
$categories = $pdo->query('SELECT name FROM categories ORDER BY name')->fetchAll(PDO::FETCH_COLUMN);
$errors = [];
$title = $book['title']; $author = $book['author']; $category = $book['category'];
$description = $book['description'] ?? ''; $price = (string)$book['price'];
$quantity = (string)$book['quantity']; $condition = $book['condition_type'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $title = trim((string)($_POST['title'] ?? ''));
    $author = trim((string)($_POST['author'] ?? ''));
    $category = trim((string)($_POST['category'] ?? ''));
    $description = trim((string)($_POST['description'] ?? ''));
    $price = trim((string)($_POST['price'] ?? ''));
    $quantity = trim((string)($_POST['quantity'] ?? ''));
    $condition = (string)($_POST['condition_type'] ?? '');
    if (mb_strlen($title) < 2 || mb_strlen($title) > 150) $errors[] = 'Title must be between 2 and 150 characters.';
    if (mb_strlen($author) < 2 || mb_strlen($author) > 120) $errors[] = 'Enter the author name.';
    if (!in_array($category, $categories, true)) $errors[] = 'Choose a valid category.';
    if (mb_strlen($description) > 2000) $errors[] = 'Description must be 2000 characters or fewer.';
    if (!is_numeric($price) || (float)$price <= 0 || (float)$price > 1000000) $errors[] = 'Enter a valid price.';
    if (filter_var($quantity, FILTER_VALIDATE_INT) === false || (int)$quantity < 0 || (int)$quantity > 100000) $errors[] = 'Quantity must be between 0 and 100000.';
    if (!in_array($condition, ['new','used'], true)) $errors[] = 'Choose a valid condition.';
    $imagePath = $book['image_path'];
    $hasUpload = isset($_FILES['book_image']) && $_FILES['book_image']['error'] !== UPLOAD_ERR_NO_FILE;
    if ($hasUpload && $_FILES['book_image']['error'] !== UPLOAD_ERR_OK) $errors[] = 'The image upload failed.';
    if ($hasUpload && $_FILES['book_image']['error'] === UPLOAD_ERR_OK) {
        $file = $_FILES['book_image'];
        if ($file['size'] > 3 * 1024 * 1024) $errors[] = 'Image must be 3 MB or smaller.';
        $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
        $allowed = ['image/jpeg'=>'jpg','image/png'=>'png','image/webp'=>'webp'];
        if (!isset($allowed[$mime])) $errors[] = 'Use a JPG, PNG, or WebP image.';
        if (!$errors) {
            $filename = bin2hex(random_bytes(16)) . '.' . $allowed[$mime];
            if (move_uploaded_file($file['tmp_name'], __DIR__ . '/uploads/books/' . $filename)) $imagePath = 'uploads/books/' . $filename;
            else $errors[] = 'Could not save the uploaded image.';
        }
    }
    $detailsChanged = $title !== $book['title'] || $author !== $book['author'] || $category !== $book['category'] || $description !== (string)$book['description'] || (float)$price !== (float)$book['price'] || $condition !== $book['condition_type'] || $hasUpload;
    if (!$errors) {
        $status = $detailsChanged ? 'pending' : $book['status'];
        $stmt = $pdo->prepare('UPDATE books SET title=?,author=?,category=?,description=?,price=?,quantity=?,condition_type=?,image_path=?,status=?,is_sold=? WHERE id=? AND user_id=?');
        $stmt->execute([$title,$author,$category,$description,(float)$price,(int)$quantity,$condition,$imagePath,$status,(int)((int)$quantity === 0),(int)$book['id'],(int)current_user()['id']]);
        flash($detailsChanged ? 'Book details updated and sent for admin review.' : 'Available quantity updated.');
        header('Location: my-books.php');
        exit;
    }
}

$pageTitle = 'Edit book';
require __DIR__ . '/includes/header.php';
?>
<section class="form-page"><div class="form-intro"><span class="eyebrow">Seller inventory</span><h1>Edit book</h1><p>Changes to book details go back to admin review. Stock updates apply immediately.</p></div><div class="form-card">
<?php foreach ($errors as $error): ?><div class="notice error"><?= e($error) ?></div><?php endforeach; ?>
<form method="post" enctype="multipart/form-data" class="stack-form"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><label>Book title<input name="title" required maxlength="150" value="<?= e($title) ?>"></label><label>Author<input name="author" required maxlength="120" value="<?= e($author) ?>"></label><label>Category<select name="category" required><?php foreach ($categories as $item): ?><option value="<?= e($item) ?>" <?= $category === $item ? 'selected' : '' ?>><?= e($item) ?></option><?php endforeach; ?></select></label><div class="form-row"><label>Price (₹)<input type="number" name="price" min="1" max="1000000" step="0.01" required value="<?= e($price) ?>"></label><label>Available quantity<input type="number" name="quantity" min="0" max="100000" required value="<?= e($quantity) ?>"></label></div><label>Condition<select name="condition_type"><option value="used" <?= $condition==='used'?'selected':'' ?>>Pre-loved / Used</option><option value="new" <?= $condition==='new'?'selected':'' ?>>New</option></select></label><label>Replace cover image (optional)<input type="file" name="book_image" accept="image/jpeg,image/png,image/webp"></label><label>Description<textarea name="description" rows="5" maxlength="2000"><?= e($description) ?></textarea></label><button class="button button-wide" type="submit">Save changes</button></form>
</div></section>
<?php require __DIR__ . '/includes/footer.php'; ?>
