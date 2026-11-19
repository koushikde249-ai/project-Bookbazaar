<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
$stmt = $pdo->prepare("SELECT b.*, u.name AS seller_name, u.email AS seller_email FROM books b JOIN users u ON u.id=b.user_id WHERE b.id=? AND u.is_active=1 AND (b.status='approved' OR b.user_id=?) LIMIT 1");
$stmt->execute([$id ?: 0, current_user()['id'] ?? 0]);
$book = $stmt->fetch();
if (!$book || ($book['status'] !== 'approved' && (!current_user() || ((int)$book['user_id'] !== (int)current_user()['id'] && current_user()['role'] !== 'admin')))) {
    http_response_code(404); $pageTitle='Book not found'; require __DIR__.'/includes/header.php'; echo '<section class="empty-state container"><h2>Book not found</h2><p>This listing may be pending approval or no longer available.</p><a class="button" href="index.php">Back to books</a></section>'; require __DIR__.'/includes/footer.php'; exit;
}
$pageTitle = $book['title'];
$reviewStmt = $pdo->prepare('SELECT r.rating,r.comment,r.created_at,u.name FROM reviews r JOIN users u ON u.id=r.user_id WHERE r.book_id=? ORDER BY r.created_at DESC');
$reviewStmt->execute([(int)$book['id']]);
$reviews = $reviewStmt->fetchAll();
$averageRating = $reviews ? array_sum(array_column($reviews, 'rating')) / count($reviews) : null;
$isWishlisted = false;
if (current_user()) {
    $wishStmt = $pdo->prepare('SELECT 1 FROM wishlist WHERE user_id=? AND book_id=?');
    $wishStmt->execute([(int)current_user()['id'],(int)$book['id']]);
    $isWishlisted = (bool)$wishStmt->fetchColumn();
}
require __DIR__ . '/includes/header.php';
?>
<section class="detail-layout"><div class="detail-cover"><?php if ($book['image_path']): ?><img src="<?= e($book['image_path']) ?>" alt="Cover of <?= e($book['title']) ?>"><?php else: ?><div class="cover-placeholder"><span>BOOKBAZAAR</span><strong><?= e($book['title']) ?></strong><small><?= e($book['author']) ?></small></div><?php endif; ?></div><div class="detail-info"><span class="eyebrow"><?= e($book['category']) ?> · <?= e(ucfirst($book['condition_type'])) ?></span><h1><?= e($book['title']) ?></h1><p class="detail-author">by <?= e($book['author']) ?></p><div class="detail-price">₹<?= number_format((float)$book['price'], 2) ?></div><?php if ($averageRating !== null): ?><p><strong><?= number_format($averageRating,1) ?>/5</strong> from <?= count($reviews) ?> review(s)</p><?php endif; ?><p><?= nl2br(e($book['description'] ?: 'No description has been added for this book.')) ?></p><p class="muted">Available quantity: <?= (int)$book['quantity'] ?></p><div class="seller-box"><strong>Listed by <?= e($book['seller_name']) ?></strong><span><a href="mailto:<?= e($book['seller_email']) ?>?subject=<?= rawurlencode('Question about ' . $book['title']) ?>">Contact Seller by Email</a></span></div>
<?php if (current_user()): ?><form method="post" action="wishlist-toggle.php"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="book_id" value="<?= (int)$book['id'] ?>"><input type="hidden" name="return_to" value="book.php?id=<?= (int)$book['id'] ?>"><button class="button button-light" type="submit"><?= $isWishlisted ? 'Remove from Wishlist' : 'Add to Wishlist' ?></button></form><?php endif; ?>
<?php if ((int)$book['quantity'] < 1 || (int)$book['is_sold'] === 1): ?><div class="notice error">This book is currently unavailable.</div>
<?php elseif ($book['status'] === 'approved' && (!current_user() || (int)current_user()['id'] !== (int)$book['user_id'])): ?><a class="button" href="checkout.php?id=<?= (int)$book['id'] ?>">Buy this book</a>
<?php elseif (current_user() && (int)current_user()['id'] === (int)$book['user_id']): ?><div class="notice">This is your own listing.</div>
<?php endif; ?><p><a class="clear-link" href="index.php#books">← Back to browsing</a></p></div></section>
<section class="container order-page"><div class="section-heading"><div><span class="eyebrow">Reader feedback</span><h2>Ratings & Reviews</h2></div></div><?php if (!$reviews): ?><p class="muted">No reviews yet.</p><?php else: ?><div class="order-list"><?php foreach ($reviews as $review): ?><article class="order-card"><strong><?= (int)$review['rating'] ?>/5 · <?= e($review['name']) ?></strong><p><?= nl2br(e($review['comment'] ?: 'No written comment.')) ?></p><small><?= e($review['created_at']) ?></small></article><?php endforeach; ?></div><?php endif; ?></section>
<?php require __DIR__ . '/includes/footer.php'; ?>
