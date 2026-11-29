<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';
require_login();
$stmt = $pdo->prepare('SELECT b.*,u.name AS seller_name FROM wishlist w JOIN books b ON b.id=w.book_id JOIN users u ON u.id=b.user_id WHERE w.user_id=? AND u.is_active=1 ORDER BY w.created_at DESC');
$stmt->execute([(int)current_user()['id']]);
$books = $stmt->fetchAll();
$pageTitle = 'Wishlist';
require __DIR__ . '/includes/header.php';
?>
<section class="container books-section"><div class="section-heading"><div><span class="eyebrow">Saved for later</span><h2>Your Wishlist</h2></div></div>
<?php if (!$books): ?><div class="empty-state"><h3>Your wishlist is empty</h3><p>Save books you want to find again.</p><a class="button" href="index.php#books">Browse books</a></div><?php else: ?><div class="book-grid"><?php foreach ($books as $book): ?><article class="book-card"><a class="cover-link" href="book.php?id=<?= (int)$book['id'] ?>"><div class="book-cover"><?php if ($book['image_path']): ?><img src="<?= e($book['image_path']) ?>" alt="Cover of <?= e($book['title']) ?>"><?php else: ?><div class="cover-placeholder"><span>BOOKBAZAAR</span><strong><?= e($book['title']) ?></strong><small><?= e($book['author']) ?></small></div><?php endif; ?></div></a><div class="book-info"><span class="book-category"><?= e($book['category']) ?> · <?= e(ucfirst($book['condition_type'])) ?></span><h3><a href="book.php?id=<?= (int)$book['id'] ?>"><?= e($book['title']) ?></a></h3><p class="book-author">by <?= e($book['author']) ?></p><p class="price">₹<?= number_format((float)$book['price'],2) ?></p><?php if ($book['status'] === 'approved' && (int)$book['quantity'] > 0 && !(int)$book['is_sold']): ?><p class="muted">Available: <?= (int)$book['quantity'] ?></p><?php else: ?><p class="muted">Currently unavailable</p><?php endif; ?><form method="post" action="wishlist-toggle.php"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="book_id" value="<?= (int)$book['id'] ?>"><button class="button button-small button-light" type="submit">Remove</button></form></div></article><?php endforeach; ?></div><?php endif; ?></section>
<?php require __DIR__ . '/includes/footer.php'; ?>
