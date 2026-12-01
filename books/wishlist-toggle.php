<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';
require_login();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { header('Location: wishlist.php'); exit; }
verify_csrf();
$bookId = filter_input(INPUT_POST, 'book_id', FILTER_VALIDATE_INT);
$returnTo = (string)($_POST['return_to'] ?? 'wishlist.php');
if ($returnTo === 'index.php') {
    $redirect = 'index.php#books';
} elseif (preg_match('/^book\.php\?id=([1-9][0-9]*)$/', $returnTo, $match)) {
    $redirect = 'book.php?id=' . (int)$match[1];
} else {
    $redirect = 'wishlist.php';
}
if (!$bookId) { flash('Invalid book.', 'error'); header('Location: ' . $redirect); exit; }
$stmt = $pdo->prepare('SELECT id FROM books WHERE id=? AND status=\'approved\'');
$stmt->execute([$bookId]);
if (!$stmt->fetchColumn()) { flash('This book is unavailable.', 'error'); header('Location: ' . $redirect); exit; }
$stmt = $pdo->prepare('SELECT 1 FROM wishlist WHERE user_id=? AND book_id=?');
$stmt->execute([(int)current_user()['id'],$bookId]);
if ($stmt->fetchColumn()) {
    $pdo->prepare('DELETE FROM wishlist WHERE user_id=? AND book_id=?')->execute([(int)current_user()['id'],$bookId]);
    flash('Book removed from your wishlist.');
} else {
    $pdo->prepare('INSERT IGNORE INTO wishlist (user_id,book_id) VALUES (?,?)')->execute([(int)current_user()['id'],$bookId]);
    flash('Book added to your wishlist.');
}
header('Location: ' . $redirect);
exit;
