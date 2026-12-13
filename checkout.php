<?php
/**
 * Checkout Page — Sugar Byte
 * Protected flow with PDO transaction, stock verification/deduction, and order receipt.
 */

declare(strict_types=1);

require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/includes/csrf.php';
require_once __DIR__ . '/includes/auth.php';

require_login('login.php');

$pdo = get_pdo();
$user = current_user();
$cart = get_cart();
$errors = [];
$receipt = null;

// Show receipt if redirected after successful checkout
if (isset($_GET['receipt'])) {
    $code = trim((string) $_GET['receipt']);
    $stmt = $pdo->prepare('SELECT * FROM orders WHERE order_code = :code AND user_id = :uid');
    $stmt->execute([':code' => $code, ':uid' => (int) $user['user_id']]);
    $order = $stmt->fetch();
    if ($order) {
        $itemStmt = $pdo->prepare(
            'SELECT oi.*, p.name
             FROM order_items oi
             INNER JOIN products p ON oi.product_id = p.product_id
             WHERE oi.order_id = :oid'
        );
        $itemStmt->execute([':oid' => (int) $order['order_id']]);
        $receipt = [
            'order' => $order,
            'items' => $itemStmt->fetchAll(),
        ];
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$receipt) {
    require_valid_csrf('checkout.php');

    if (!$cart) {
        set_flash('warning', 'Your cart is empty.');
        redirect('menu.php');
    }

    $deliveryMethod = (string) ($_POST['delivery_method'] ?? 'Campus/Local Pickup');
    $deliveryAddress = trim((string) ($_POST['delivery_address'] ?? ''));
    $orderNotes = trim((string) ($_POST['order_notes'] ?? ''));

    $allowedMethods = ['Campus/Local Pickup', 'Standard Delivery'];
    if (!in_array($deliveryMethod, $allowedMethods, true)) {
        $errors[] = 'Please choose a valid delivery method.';
    }
    if ($deliveryMethod === 'Standard Delivery' && strlen($deliveryAddress) < 8) {
        $errors[] = 'Please provide a complete delivery address (at least 8 characters).';
    }
    if ($deliveryMethod === 'Campus/Local Pickup') {
        $deliveryAddress = 'Sugar Byte Kitchen, Block B Campus Hub';
    }
    if (strlen($orderNotes) > 250) {
        $errors[] = 'Order notes must be 250 characters or fewer.';
    }

    if (!$errors) {
        try {
            $pdo->beginTransaction();

            $computedTotal = 0.0;
            $verifiedItems = [];

            $lockStmt = $pdo->prepare('SELECT product_id, name, price, stock_qty FROM products WHERE product_id = :id FOR UPDATE');
            $deductStmt = $pdo->prepare('UPDATE products SET stock_qty = stock_qty - :qty WHERE product_id = :id');

            foreach ($cart as $item) {
                $pid = (int) $item['product_id'];
                $qty = (int) $item['quantity'];
                $opt = (string) $item['selected_option'];

                $lockStmt->execute([':id' => $pid]);
                $dbProduct = $lockStmt->fetch();

                if (!$dbProduct) {
                    throw new RuntimeException('Product "' . $item['name'] . '" is no longer available.');
                }
                if ((int) $dbProduct['stock_qty'] < $qty) {
                    throw new RuntimeException('Insufficient stock for "' . $dbProduct['name'] . '" (only ' . (int) $dbProduct['stock_qty'] . ' left).');
                }

                $unitPrice = round((float) $dbProduct['price'] + option_price_delta($opt), 2);
                $computedTotal += $unitPrice * $qty;

                $verifiedItems[] = [
                    'product_id'      => $pid,
                    'selected_option' => $opt,
                    'quantity'        => $qty,
                    'unit_price'      => $unitPrice,
                ];

                $deductStmt->execute([':qty' => $qty, ':id' => $pid]);
            }

            $orderCode = generate_order_code();
            $insertOrder = $pdo->prepare(
                'INSERT INTO orders (user_id, order_code, total_amount, delivery_method, delivery_address, status, order_notes)
                 VALUES (:uid, :code, :total, :method, :addr, :status, :notes)'
            );
            $insertOrder->execute([
                ':uid'    => (int) $user['user_id'],
                ':code'   => $orderCode,
                ':total'  => round($computedTotal, 2),
                ':method' => $deliveryMethod,
                ':addr'   => $deliveryAddress,
                ':status' => 'Pending',
                ':notes'  => $orderNotes,
            ]);
            $orderId = (int) $pdo->lastInsertId();

            $insertItem = $pdo->prepare(
                'INSERT INTO order_items (order_id, product_id, selected_option, quantity, unit_price)
                 VALUES (:oid, :pid, :opt, :qty, :price)'
            );
            foreach ($verifiedItems as $vi) {
                $insertItem->execute([
                    ':oid'   => $orderId,
                    ':pid'   => $vi['product_id'],
                    ':opt'   => $vi['selected_option'],
                    ':qty'   => $vi['quantity'],
                    ':price' => $vi['unit_price'],
                ]);
            }

            $pdo->commit();
            clear_cart();
            set_flash('success', 'Order ' . $orderCode . ' placed successfully!');
            redirect('checkout.php?receipt=' . urlencode($orderCode));
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $errors[] = $e->getMessage();
        }
    }
}

$pageTitle = 'Checkout';
require_once __DIR__ . '/includes/header.php';
?>

<?php if ($receipt): ?>
  <?php $ord = $receipt['order']; ?>
  <section class="card" aria-labelledby="receipt-heading">
    <span class="badge badge-success">Order Confirmed</span>
    <h1 id="receipt-heading" style="margin:0.5rem 0;">Receipt: <?= e($ord['order_code']) ?></h1>
    <p class="muted">
      Status: <span class="badge <?= e(status_badge_class($ord['status'])) ?>"><?= e($ord['status']) ?></span> &bull;
      Method: <strong><?= e($ord['delivery_method']) ?></strong> &bull;
      Location: <?= e($ord['delivery_address']) ?>
    </p>

    <div class="table-wrap" style="margin:1.25rem 0;">
      <table>
        <thead>
          <tr>
            <th>Item</th>
            <th>Option</th>
            <th>Qty</th>
            <th>Unit Price</th>
            <th>Subtotal</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($receipt['items'] as $ri): ?>
            <tr>
              <td><?= e($ri['name']) ?></td>
              <td><?= e($ri['selected_option']) ?></td>
              <td><?= (int) $ri['quantity'] ?></td>
              <td><?= e(format_price($ri['unit_price'])) ?></td>
              <td><?= e(format_price((float) $ri['unit_price'] * (int) $ri['quantity'])) ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>

    <p style="font-size:1.3rem;font-weight:800;">Total Paid: <?= e(format_price($ord['total_amount'])) ?></p>
    <div style="display:flex;flex-wrap:wrap;gap:0.75rem;">
      <a href="orders.php" class="btn btn-primary">Track My Orders</a>
      <a href="menu.php" class="btn btn-secondary">Order More</a>
    </div>
  </section>

<?php elseif (!$cart): ?>
  <div class="card">
    <h1 style="margin-top:0;">Checkout</h1>
    <p class="muted">Your cart is empty. Add items before checking out.</p>
    <a href="menu.php" class="btn btn-primary">Go to Menu</a>
  </div>

<?php else: ?>
  <h1 style="margin-top:0;">Checkout</h1>

  <?php if ($errors): ?>
    <div class="alert alert-error" role="alert">
      <ul style="margin:0;padding-left:1.2rem;">
        <?php foreach ($errors as $err): ?>
          <li><?= e($err) ?></li>
        <?php endforeach; ?>
      </ul>
    </div>
  <?php endif; ?>

  <div class="grid-2" style="align-items:start;">
    <form method="post" action="checkout.php" class="card" data-validate>
      <?= csrf_field() ?>
      <h2 style="margin-top:0;">Delivery &amp; Pickup Details</h2>

      <div class="form-group">
        <label for="delivery_method">Fulfillment Method</label>
        <select id="delivery_method" name="delivery_method" class="form-control" required>
          <option value="Campus/Local Pickup">Campus/Local Pickup (Block B Campus Hub — Free)</option>
          <option value="Standard Delivery">Standard Delivery (Parit Raja / Kolej Kediaman)</option>
        </select>
      </div>

      <div class="form-group">
        <label for="delivery_address">Delivery Address (required for Standard Delivery)</label>
        <input
          id="delivery_address"
          type="text"
          name="delivery_address"
          class="form-control"
          value="<?= e($_POST['delivery_address'] ?? $user['address'] ?? '') ?>"
          placeholder="e.g., Kolej Kediaman Tun Fatimah, Parit Raja"
        >
      </div>

      <div class="form-group">
        <label for="order_notes">Order Notes (optional, max 250 chars)</label>
        <textarea
          id="order_notes"
          name="order_notes"
          class="form-control"
          rows="3"
          maxlength="250"
          placeholder="Allergy reminders, cutlery request, or arrival note..."
        ><?= e($_POST['order_notes'] ?? '') ?></textarea>
      </div>

      <button type="submit" class="btn btn-primary" style="width:100%;">
        Place Order (<?= e(format_price(get_cart_subtotal())) ?>)
      </button>
    </form>

    <aside class="card">
      <h2 style="margin-top:0;">Order Summary</h2>
      <ul style="list-style:none;padding:0;margin:0 0 1rem;">
        <?php foreach ($cart as $item): ?>
          <li style="display:flex;justify-content:space-between;gap:0.75rem;padding:0.55rem 0;border-bottom:1px solid var(--color-border);">
            <span>
              <strong><?= (int) $item['quantity'] ?>x</strong> <?= e($item['name']) ?><br>
              <small class="muted"><?= e($item['selected_option']) ?></small>
            </span>
            <strong><?= e(format_price((float) $item['unit_price'] * (int) $item['quantity'])) ?></strong>
          </li>
        <?php endforeach; ?>
      </ul>
      <div style="display:flex;justify-content:space-between;font-size:1.2rem;font-weight:800;">
        <span>Total</span>
        <span><?= e(format_price(get_cart_subtotal())) ?></span>
      </div>
    </aside>
  </div>
<?php endif; ?>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
