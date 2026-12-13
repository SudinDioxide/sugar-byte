<?php
/**
 * Order History & Public Order Code Tracking — Sugar Byte
 * Uses SQL INNER JOIN across orders, order_items, and products.
 */

declare(strict_types=1);

require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/includes/csrf.php';
require_once __DIR__ . '/includes/auth.php';

$pdo = get_pdo();
$user = current_user();

// Handle customer cancelling a Pending order
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'cancel_order') {
    require_valid_csrf('orders.php');
    require_login('login.php');

    $orderId = filter_input(INPUT_POST, 'order_id', FILTER_VALIDATE_INT);
    if ($orderId) {
        try {
            $pdo->beginTransaction();
            $chk = $pdo->prepare('SELECT order_id, order_code, status FROM orders WHERE order_id = :oid AND user_id = :uid FOR UPDATE');
            $chk->execute([':oid' => $orderId, ':uid' => (int) $user['user_id']]);
            $order = $chk->fetch();

            if ($order && $order['status'] === 'Pending') {
                $upd = $pdo->prepare("UPDATE orders SET status = 'Cancelled' WHERE order_id = :oid");
                $upd->execute([':oid' => $orderId]);

                // Restore stock
                $itemsStmt = $pdo->prepare('SELECT product_id, quantity FROM order_items WHERE order_id = :oid');
                $itemsStmt->execute([':oid' => $orderId]);
                $restore = $pdo->prepare('UPDATE products SET stock_qty = stock_qty + :qty WHERE product_id = :pid');
                foreach ($itemsStmt->fetchAll() as $it) {
                    $restore->execute([':qty' => (int) $it['quantity'], ':pid' => (int) $it['product_id']]);
                }

                $pdo->commit();
                set_flash('info', 'Order ' . $order['order_code'] . ' has been cancelled and stock restored.');
            } else {
                $pdo->rollBack();
                set_flash('warning', 'Only Pending orders can be cancelled.');
            }
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            set_flash('error', 'Could not cancel order.');
        }
    }
    redirect('orders.php');
}

// Public Order Code Lookup
$lookupCode = trim((string) ($_GET['code'] ?? ''));
$lookupOrder = null;
$lookupItems = [];

if ($lookupCode !== '') {
    $stmt = $pdo->prepare(
        'SELECT o.order_id, o.order_code, o.total_amount, o.delivery_method, o.status, o.created_at
         FROM orders o
         WHERE o.order_code = :code'
    );
    $stmt->execute([':code' => $lookupCode]);
    $lookupOrder = $stmt->fetch();

    if ($lookupOrder) {
        $itemStmt = $pdo->prepare(
            'SELECT oi.selected_option, oi.quantity, oi.unit_price, p.name AS product_name
             FROM order_items oi
             INNER JOIN products p ON oi.product_id = p.product_id
             WHERE oi.order_id = :oid'
        );
        $itemStmt->execute([':oid' => (int) $lookupOrder['order_id']]);
        $lookupItems = $itemStmt->fetchAll();
    }
}

// Logged-in customer's full order history via INNER JOIN
$customerOrders = [];
if ($user) {
    $histStmt = $pdo->prepare(
        'SELECT o.order_id, o.order_code, o.total_amount, o.delivery_method, o.delivery_address,
                o.status, o.order_notes, o.created_at,
                oi.selected_option, oi.quantity, oi.unit_price,
                p.name AS product_name, p.product_id
         FROM orders o
         INNER JOIN order_items oi ON o.order_id = oi.order_id
         INNER JOIN products p ON oi.product_id = p.product_id
         WHERE o.user_id = :uid
         ORDER BY o.created_at DESC, o.order_id DESC'
    );
    $histStmt->execute([':uid' => (int) $user['user_id']]);
    foreach ($histStmt->fetchAll() as $row) {
        $oid = (int) $row['order_id'];
        if (!isset($customerOrders[$oid])) {
            $customerOrders[$oid] = [
                'order_id'         => $oid,
                'order_code'       => $row['order_code'],
                'total_amount'     => $row['total_amount'],
                'delivery_method'  => $row['delivery_method'],
                'delivery_address' => $row['delivery_address'],
                'status'           => $row['status'],
                'order_notes'      => $row['order_notes'],
                'created_at'       => $row['created_at'],
                'items'            => [],
            ];
        }
        $customerOrders[$oid]['items'][] = $row;
    }
}

$pageTitle = 'Orders & Tracking';
require_once __DIR__ . '/includes/header.php';
?>

<h1 style="margin-top:0;">Order Tracking &amp; History</h1>

<!-- Public Order Code Lookup -->
<section class="card" style="margin-bottom:2rem;" aria-labelledby="lookup-heading">
  <h2 id="lookup-heading" style="margin-top:0;">Quick Order Code Lookup</h2>
  <p class="muted" style="margin-top:0;">Enter your Sugar Byte order code (e.g., <code>SB-2026-1002</code>) to check live kitchen status.</p>
  <form method="get" action="orders.php" style="display:flex;flex-wrap:wrap;gap:0.75rem;align-items:end;">
    <div class="form-group" style="flex:1;min-width:220px;margin-bottom:0;">
      <label for="order-code-input">Order Code</label>
      <input id="order-code-input" type="text" name="code" class="form-control" value="<?= e($lookupCode) ?>" placeholder="SB-2026-1002" required>
    </div>
    <button type="submit" class="btn btn-primary">Track Order</button>
  </form>

  <?php if ($lookupCode !== ''): ?>
    <?php if (!$lookupOrder): ?>
      <p class="form-error" style="margin-top:0.85rem;">No order found with code "<?= e($lookupCode) ?>".</p>
    <?php else: ?>
      <div style="margin-top:1rem;padding:1rem;background:var(--color-surface-alt);border:1px solid var(--color-border);border-radius:var(--radius-sm);">
        <p style="margin:0 0 0.5rem;">
          <strong><?= e($lookupOrder['order_code']) ?></strong> &bull;
          Status: <span class="badge <?= e(status_badge_class($lookupOrder['status'])) ?>"><?= e($lookupOrder['status']) ?></span> &bull;
          <?= e($lookupOrder['delivery_method']) ?> &bull;
          Total: <strong><?= e(format_price($lookupOrder['total_amount'])) ?></strong>
        </p>
        <ul style="margin:0;padding-left:1.2rem;">
          <?php foreach ($lookupItems as $li): ?>
            <li><?= (int) $li['quantity'] ?>x <?= e($li['product_name']) ?> (<?= e($li['selected_option']) ?>) — <?= e(format_price($li['unit_price'])) ?></li>
          <?php endforeach; ?>
        </ul>
      </div>
    <?php endif; ?>
  <?php endif; ?>
</section>

<!-- Logged-in Customer Order History -->
<section aria-labelledby="history-heading">
  <h2 id="history-heading">My Order History</h2>
  <?php if (!$user): ?>
    <div class="card">
      <p style="margin:0;">Please <a href="login.php">sign in</a> to view your personal order history or cancel pending orders.</p>
    </div>
  <?php elseif (!$customerOrders): ?>
    <div class="card">
      <p style="margin:0;">You have not placed any orders yet. <a href="menu.php">Browse our menu</a>!</p>
    </div>
  <?php else: ?>
    <div style="display:flex;flex-direction:column;gap:1rem;">
      <?php foreach ($customerOrders as $ord): ?>
        <article class="card">
          <div style="display:flex;flex-wrap:wrap;justify-content:space-between;align-items:center;gap:0.75rem;margin-bottom:0.75rem;">
            <div>
              <strong style="font-size:1.1rem;"><?= e($ord['order_code']) ?></strong>
              <span class="muted" style="margin-left:0.5rem;font-size:0.88rem;"><?= e($ord['created_at']) ?></span>
            </div>
            <div style="display:flex;align-items:center;gap:0.5rem;">
              <span class="badge <?= e(status_badge_class($ord['status'])) ?>"><?= e($ord['status']) ?></span>
              <strong><?= e(format_price($ord['total_amount'])) ?></strong>
            </div>
          </div>

          <p class="muted" style="margin:0 0 0.6rem;font-size:0.9rem;">
            <strong><?= e($ord['delivery_method']) ?>:</strong> <?= e($ord['delivery_address']) ?>
            <?php if ($ord['order_notes'] !== ''): ?>
              &bull; <em>Note: <?= e($ord['order_notes']) ?></em>
            <?php endif; ?>
          </p>

          <ul style="margin:0 0 0.75rem;padding-left:1.2rem;">
            <?php foreach ($ord['items'] as $it): ?>
              <li>
                <?= (int) $it['quantity'] ?>x
                <a href="product-details.php?id=<?= (int) $it['product_id'] ?>"><?= e($it['product_name']) ?></a>
                (<?= e($it['selected_option']) ?>) — <?= e(format_price($it['unit_price'])) ?>
              </li>
            <?php endforeach; ?>
          </ul>

          <?php if ($ord['status'] === 'Pending'): ?>
            <form method="post" action="orders.php" style="margin:0;">
              <?= csrf_field() ?>
              <input type="hidden" name="action" value="cancel_order">
              <input type="hidden" name="order_id" value="<?= (int) $ord['order_id'] ?>">
              <button type="submit" class="btn btn-danger btn-sm">Cancel Pending Order</button>
            </form>
          <?php endif; ?>
        </article>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
