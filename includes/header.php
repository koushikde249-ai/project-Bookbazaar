<?php
require_once __DIR__ . '/functions.php';
$pageTitle = $pageTitle ?? 'BookBazaar';
$scriptPath = (string) ($_SERVER['SCRIPT_NAME'] ?? '');
$basePath = strpos($scriptPath, '/admin/') !== false ? '../' : '';
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($pageTitle) ?> | BookBazaar</title>
  <link rel="stylesheet" href="<?= e($basePath) ?>assets/css/style.css">
  <script src="<?= e($basePath) ?>assets/js/script.js" defer></script>
</head>
<body>
<header class="site-header">
  <div class="container nav-wrap">
    <a class="brand" href="<?= e($basePath) ?>index.php"><span class="brand-mark">B</span> BookBazaar</a>
    <button class="menu-toggle" type="button" aria-label="Toggle navigation" aria-expanded="false">☰</button>
    <nav class="main-nav">
      <a href="<?= e($basePath) ?>index.php">Home</a>
      <a href="<?= e($basePath) ?>index.php#books">Browse Books</a>
      <?php if (current_user()): ?>
        <a href="<?= e($basePath) ?>my-orders.php">My Orders</a>
        <a href="<?= e($basePath) ?>wishlist.php">Wishlist</a>
        <a href="<?= e($basePath) ?>profile.php">Profile</a>
        <?php if (current_user()['role'] === 'seller'): ?>
          <a href="<?= e($basePath) ?>my-books.php">My Books</a>
          <a href="<?= e($basePath) ?>sell-book.php">Add Book</a>
          <a href="<?= e($basePath) ?>my-sales.php">My Sales</a>
        <?php elseif (current_user()['role'] === 'user'): ?>
          <a href="<?= e($basePath) ?>seller-register.php">Become a Seller</a>
        <?php endif; ?>
        <?php if (current_user()['role'] === 'admin'): ?><a href="<?= e($basePath) ?>admin/dashboard.php">Admin</a><?php endif; ?>
        <span class="nav-user">Hi, <?= e(current_user()['name']) ?></span>
        <form class="inline-form" action="<?= e($basePath) ?>logout.php" method="post">
          <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
          <button class="nav-button" type="submit">Logout</button>
        </form>
      <?php else: ?>
        <a href="<?= e($basePath) ?>login.php">Login</a>
        <a href="<?= e($basePath) ?>seller-register.php">Seller Registration</a>
        <a class="button button-small" href="<?= e($basePath) ?>register.php">Join free</a>
      <?php endif; ?>
    </nav>
  </div>
</header>
<main>
<div class="container page-flash"><?php show_flash(); ?></div>
