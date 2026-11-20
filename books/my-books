<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';
require_seller();
$stmt = $pdo->prepare('SELECT * FROM books WHERE user_id=? ORDER BY created_at DESC');
$stmt->execute([(int)current_user()['id']]);
$books = $stmt->fetchAll();
$pageTitle = 'My Books';
require __DIR__ . '/includes/header.php';
?>
<section class="container order-page"><div class="section-heading"><div><span class="eyebrow">Seller inventory</span><h2>My Books</h2><p>Update book details and available stock.</p></div><a class="button" href="sell-book.php">Add a book</a></div>
<?php if (!$books): ?><div class="empty-state"><h3>No books listed yet</h3><p>Add a book to start selling.</p><a class="button" href="sell-book.php">List a book</a></div><?php else: ?><div class="admin-book-list"><?php foreach ($books as $book): ?><article class="admin-book-row"><div class="admin-thumb"><?php if ($book['image_path']): ?><img src="<?= e($book['image_path']) ?>" alt=""><?php else: ?><span>BOOK</span><?php endif; ?></div><div class="admin-book-main"><h3><?= e($book['title']) ?></h3><p><?= e($book['author']) ?> · <?= e($book['category']) ?> · ₹<?= number_format((float)$book['price'],2) ?></p><p>Available: <?= (int)$book['quantity'] ?> · Status: <?= e(ucfirst($book['status'])) ?></p></div><div class="admin-actions"><a class="button button-small" href="edit-book.php?id=<?= (int)$book['id'] ?>">Edit details / stock</a><?php if ($book['status'] === 'approved' && (int)$book['quantity'] > 0): ?><a class="button button-small button-light" href="book.php?id=<?= (int)$book['id'] ?>">View listing</a><?php endif; ?></div></article><?php endforeach; ?></div><?php endif; ?></section>
<?php require __DIR__ . '/includes/footer.php'; ?>
