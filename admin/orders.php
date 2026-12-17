<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_admin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $orderId = filter_input(INPUT_POST, 'order_id', FILTER_VALIDATE_INT);
    $action = (string) ($_POST['action'] ?? '');
    $allowedActions = ['confirm', 'mark_cod_paid', 'complete', 'cancel'];

    if ($orderId && in_array($action, $allowedActions, true)) {
        $pdo->beginTransaction();

        try {
            $stmt = $pdo->prepare('SELECT * FROM orders WHERE id = ? FOR UPDATE');
            $stmt->execute([$orderId]);
            $order = $stmt->fetch();
            $updated = false;

            if ($order) {
                $activeOrder = !in_array($order['order_status'], ['completed', 'cancelled'], true);

                if ($action === 'confirm' && $order['order_status'] === 'placed') {
                    $pdo->prepare("UPDATE orders SET order_status = 'confirmed' WHERE id = ?")
                        ->execute([$orderId]);
                    $updated = true;
                } elseif (
                    $action === 'mark_cod_paid' &&
                    $order['payment_method'] === 'cod' &&
                    $order['payment_status'] === 'pending' &&
                    $activeOrder
                ) {
                    $pdo->prepare("UPDATE orders SET payment_status = 'paid' WHERE id = ?")
                        ->execute([$orderId]);
                    $updated = true;
                } elseif (
                    $action === 'complete' &&
                    $order['payment_status'] === 'paid' &&
                    $activeOrder
                ) {
                    $pdo->prepare("UPDATE orders SET order_status = 'completed' WHERE id = ?")
                        ->execute([$orderId]);
                    $updated = true;
                } elseif (
                    $action === 'cancel' &&
                    $order['payment_status'] === 'pending' &&
                    $activeOrder
                ) {
                    $pdo->prepare("UPDATE orders SET order_status = 'cancelled' WHERE id = ?")
                        ->execute([$orderId]);
                    $pdo->prepare('UPDATE books SET quantity=quantity+?,is_sold=0 WHERE id=?')
                        ->execute([(int)$order['quantity'],(int)$order['book_id']]);
                    $updated = true;
                }
            }

            $pdo->commit();
            flash($updated ? 'Order updated.' : 'No order change was made.', $updated ? 'success' : 'error');
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            flash('Could not update order.', 'error');
        }
    }

    header('Location: orders.php');
    exit;
}

$orders = $pdo->query("
    SELECT o.*, buyer.name AS buyer_account_name, seller.name AS seller_name
    FROM orders o
    JOIN users buyer ON buyer.id = o.buyer_id
    JOIN users seller ON seller.id = o.seller_id
    ORDER BY o.created_at DESC
")->fetchAll();

$pageTitle = 'Manage Orders';
require __DIR__ . '/../includes/header.php';
?>
<section class="container order-page">
  <div class="section-heading">
    <div>
      <span class="eyebrow">Administration</span>
      <h2>Manage Orders</h2>
      <p>Update COD orders after checking with the buyer or seller.</p>
    </div>
  </div>

  <?php if (!$orders): ?>
    <div class="empty-state"><h3>No orders yet</h3></div>
  <?php else: ?>
    <div class="order-list">
      <?php foreach ($orders as $order): ?>
        <?php
          $orderStatusClass = $order['order_status'] === 'completed'
              ? 'status-approved'
              : ($order['order_status'] === 'cancelled' ? 'status-rejected' : 'status-pending');
          $paymentStatusClass = $order['payment_status'] === 'paid'
              ? 'status-approved'
              : 'status-pending';
          $activeOrder = !in_array($order['order_status'], ['completed', 'cancelled'], true);
        ?>
        <article class="order-card">
          <div class="order-top">
            <div>
              <span class="eyebrow">Order #<?= (int) $order['id'] ?></span>
              <h3><?= e($order['book_title']) ?></h3>
              <p>Quantity: <?= (int)$order['quantity'] ?></p>
              <p><?= e($order['created_at']) ?></p>
            </div>
            <strong class="price">₹<?= number_format((float) $order['amount'], 2) ?></strong>
          </div>

          <div class="order-badges">
            <span class="status <?= $orderStatusClass ?>">Order: <?= e(ucfirst($order['order_status'])) ?></span>
            <span class="status <?= $paymentStatusClass ?>">Payment: <?= e(ucfirst($order['payment_status'])) ?></span>
          </div>

          <p><strong>Buyer:</strong> <?= e($order['buyer_name']) ?> · <?= e($order['buyer_phone']) ?> · <?= e($order['buyer_email']) ?></p>
          <p><strong>Buyer account:</strong> <?= e($order['buyer_account_name']) ?></p>
          <p><strong>Seller:</strong> <?= e($order['seller_name']) ?> · <strong>Method:</strong> Cash on delivery</p>

          <div class="admin-actions">
            <a class="button button-small button-light" href="../order.php?id=<?= (int) $order['id'] ?>">Details</a>

            <?php if ($order['order_status'] === 'placed'): ?>
              <form method="post">
                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                <input type="hidden" name="order_id" value="<?= (int) $order['id'] ?>">
                <input type="hidden" name="action" value="confirm">
                <button class="button button-small" type="submit">Confirm</button>
              </form>
            <?php endif; ?>

            <?php if ($order['payment_method'] === 'cod' && $order['payment_status'] === 'pending' && $activeOrder): ?>
              <form method="post">
                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                <input type="hidden" name="order_id" value="<?= (int) $order['id'] ?>">
                <input type="hidden" name="action" value="mark_cod_paid">
                <button class="button button-small" type="submit">Record COD Paid</button>
              </form>
            <?php endif; ?>

            <?php if ($order['payment_status'] === 'paid' && $activeOrder): ?>
              <form method="post">
                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                <input type="hidden" name="order_id" value="<?= (int) $order['id'] ?>">
                <input type="hidden" name="action" value="complete">
                <button class="button button-small" type="submit">Complete</button>
              </form>
            <?php endif; ?>

            <?php if ($order['payment_status'] === 'pending' && $activeOrder): ?>
              <form method="post" onsubmit="return confirm('Cancel this order and make the book available again?')">
                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                <input type="hidden" name="order_id" value="<?= (int) $order['id'] ?>">
                <input type="hidden" name="action" value="cancel">
                <button class="button button-small button-light" type="submit">Cancel</button>
              </form>
            <?php endif; ?>
          </div>
        </article>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
