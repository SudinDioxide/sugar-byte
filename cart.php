<?php
/**
 * Shopping Cart Page — Sugar Byte
 * Full Cart CRUD: View, Increment/Decrement/Update, Remove, Clear, Subtotal.
 */

declare(strict_types=1);

require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/includes/csrf.php';
require_once __DIR__ . '/includes/auth.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_valid_csrf('cart.php');
    $action = $_POST['action'] ?? '';
    $cartKey = (string) ($_POST['cart_key'] ?? '');

    if ($action === 'increment') {
        $cart = get_cart();
        if (isset($cart[$cartKey])) {
            update_cart_item($cartKey, (int) $cart[$cartKey]['quantity'] + 1);
            set_flash('success', 'Updated quantity.');
        }
    } elseif ($action === 'decrement') {
        $cart = get_cart();
        if (isset($cart[$cartKey])) {
            update_cart_item($cartKey, (int) $cart[$cartKey]['quantity'] - 1);
            set_flash('success', 'Updated cart.');
        }
    } elseif ($action === 'remove') {
        remove_cart_item($cartKey);
        set_flash('info', 'Item removed from cart.');
    } elseif ($action === 'clear') {
        clear_cart();
        set_flash('info', 'Your cart has been cleared.');
    }
    redirect('cart.php');
}

$cart = get_cart();
$subtotal = get_cart_subtotal();

$pageTitle = 'Shopping Cart';
require_once __DIR__ . '/includes/header.php';
?>

<div class="section-head">
  <h1 style="margin:0;">Your Shopping Cart</h1>
  <a href="menu.php" class="btn btn-secondary btn-sm">Continue Browsing</a>
</div>

<?php if (!$cart): ?>
  <div class="card">
    <h2 style="margin-top:0;">Your cart is empty</h2>
    <p class="muted">Explore our fresh Donut Bytes, Sweet Corn Cups, and Japanese Curry Rice.</p>
    <a href="menu.php" class="btn btn-primary">Browse Menu</a>
  </div>
<?php else: ?>
  <div class="table-wrap" style="margin-bottom:1.5rem;">
    <table>
      <thead>
        <tr>
          <th>Item</th>
          <th>Option</th>
          <th>Unit Price</th>
          <th>Quantity</th>
          <th>Line Total</th>
          <th>Action</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($cart as $key => $item): ?>
          <?php $lineTotal = (float) $item['unit_price'] * (int) $item['quantity']; ?>
          <tr>
            <td>
              <strong>
                <a href="product-details.php?id=<?= (int) $item['product_id'] ?>"><?= e($item['name']) ?></a>
              </strong>
            </td>
            <td><?= e($item['selected_option']) ?></td>
            <td><?= e(format_price($item['unit_price'])) ?></td>
            <td>
              <div style="display:inline-flex;align-items:center;gap:0.4rem;">
                <form method="post" action="cart.php" style="margin:0;">
                  <?= csrf_field() ?>
                  <input type="hidden" name="action" value="decrement">
                  <input type="hidden" name="cart_key" value="<?= e($key) ?>">
                  <button type="submit" class="btn btn-secondary btn-sm" aria-label="Decrease quantity of <?= e($item['name']) ?>">-</button>
                </form>
                <span style="min-width:1.6rem;text-align:center;font-weight:700;"><?= (int) $item['quantity'] ?></span>
                <form method="post" action="cart.php" style="margin:0;">
                  <?= csrf_field() ?>
                  <input type="hidden" name="action" value="increment">
                  <input type="hidden" name="cart_key" value="<?= e($key) ?>">
                  <button type="submit" class="btn btn-secondary btn-sm" aria-label="Increase quantity of <?= e($item['name']) ?>">+</button>
                </form>
              </div>
            </td>
            <td><strong><?= e(format_price($lineTotal)) ?></strong></td>
            <td>
              <form method="post" action="cart.php" style="margin:0;">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="remove">
                <input type="hidden" name="cart_key" value="<?= e($key) ?>">
                <button type="submit" class="btn btn-danger btn-sm">Remove</button>
              </form>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>

  <div class="card" style="display:flex;flex-wrap:wrap;justify-content:space-between;align-items:center;gap:1rem;">
    <div>
      <p class="muted" style="margin:0;">Subtotal (<?= (int) get_cart_count() ?> items)</p>
      <p style="margin:0.2rem 0 0;font-size:1.5rem;font-weight:800;"><?= e(format_price($subtotal)) ?></p>
    </div>
    <div style="display:flex;flex-wrap:wrap;gap:0.75rem;">
      <form method="post" action="cart.php" style="margin:0;">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="clear">
        <button type="submit" class="btn btn-secondary">Clear Cart</button>
      </form>
      <a href="checkout.php" class="btn btn-primary">Proceed to Checkout &rarr;</a>
    </div>
  </div>
<?php endif; ?>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
