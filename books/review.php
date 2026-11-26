<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';
require_login();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { header('Location: my-orders.php'); exit; }
verify_csrf();
$orderId = filter_input(INPUT_POST, 'order_id', FILTER_VALIDATE_INT);
$rating = filter_input(INPUT_POST, 'rating', FILTER_VALIDATE_INT);
$comment = trim((string)($_POST['comment'] ?? ''));
$stmt = $pdo->prepare("SELECT id,book_id,buyer_id,order_status,payment_status FROM orders WHERE id=? AND buyer_id=? LIMIT 1");
$stmt->execute([$orderId ?: 0,(int)current_user()['id']]);
$order = $stmt->fetch();
if (!$order || $order['order_status'] !== 'completed' || $order['payment_status'] !== 'paid') {
    flash('Only completed and paid orders can be reviewed.', 'error');
    header('Location: my-orders.php');
    exit;
}
if ($rating === false || $rating === null || $rating < 1 || $rating > 5 || mb_strlen($comment) > 2000) {
    flash('Choose a rating from 1 to 5 and keep the comment under 2000 characters.', 'error');
    header('Location: order.php?id=' . (int)$order['id']);
    exit;
}
try {
    $stmt = $pdo->prepare('INSERT INTO reviews (user_id,book_id,order_id,rating,comment) VALUES (?,?,?,?,?)');
    $stmt->execute([(int)current_user()['id'],(int)$order['book_id'],(int)$order['id'],$rating,$comment !== '' ? $comment : null]);
    flash('Thank you for reviewing this book.');
} catch (PDOException $e) {
    flash('You have already reviewed this book, or the review could not be saved.', 'error');
}
header('Location: order.php?id=' . (int)$order['id']);
exit;
