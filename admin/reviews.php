<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_admin();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $id = filter_input(INPUT_POST, 'review_id', FILTER_VALIDATE_INT);
    if ($id) $pdo->prepare('DELETE FROM reviews WHERE id=?')->execute([$id]);
    flash('Review moderation completed.');
    header('Location: reviews.php');
    exit;
}
$reviews = $pdo->query('SELECT r.*,u.name AS reviewer,b.title AS book_title FROM reviews r JOIN users u ON u.id=r.user_id JOIN books b ON b.id=r.book_id ORDER BY r.created_at DESC')->fetchAll();
$pageTitle = 'Manage Reviews';
require __DIR__ . '/../includes/header.php';
?>
<section class="container order-page"><div class="section-heading"><div><span class="eyebrow">Administration</span><h2>Manage Ratings & Reviews</h2></div></div><?php if (!$reviews): ?><div class="empty-state"><h3>No reviews yet</h3></div><?php else: ?><div class="order-list"><?php foreach ($reviews as $review): ?><article class="order-card"><div class="order-top"><div><h3><?= e($review['book_title']) ?> · <?= (int)$review['rating'] ?>/5</h3><p>By <?= e($review['reviewer']) ?> on <?= e($review['created_at']) ?></p></div><form method="post" onsubmit="return confirm('Delete this review?')"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="review_id" value="<?= (int)$review['id'] ?>"><button class="button button-small button-light" type="submit">Delete review</button></form></div><p><?= nl2br(e($review['comment'] ?: 'No written comment.')) ?></p></article><?php endforeach; ?></div><?php endif; ?></section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
