<?php
/**
 * Product Details Page — Sugar Byte
 * Dynamic ?id=... view with nutrition, allergens, option selector, quantity, and customer reviews.
 */

declare(strict_types=1);

require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/includes/csrf.php';
require_once __DIR__ . '/includes/auth.php';

$pdo = get_pdo();
$productId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$productId) {
    set_flash('warning', 'Please select a valid menu item.');
    redirect('menu.php');
}

$stmt = $pdo->prepare(
    'SELECT p.*, c.name AS category_name, c.slug AS category_slug
     FROM products p
     INNER JOIN categories c ON p.category_id = c.category_id
     WHERE p.product_id = :id'
);
$stmt->execute([':id' => $productId]);
$product = $stmt->fetch();

if (!$product) {
    http_response_code(404);
    set_flash('error', 'Product not found.');
    redirect('menu.php');
}

// Handle Add-to-Cart from details page
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'add_to_cart') {
    require_valid_csrf('product-details.php?id=' . $productId);
    $qty = filter_input(INPUT_POST, 'quantity', FILTER_VALIDATE_INT) ?: 1;
    $selectedOption = trim((string) ($_POST['selected_option'] ?? ''));

    if ((int) $product['stock_qty'] <= 0) {
        set_flash('error', 'This item is currently out of stock.');
        redirect('product-details.php?id=' . $productId);
    }

    $validOptions = parse_options($product['spice_or_flavor_options']);
    if (!in_array($selectedOption, $validOptions, true)) {
        $selectedOption = $validOptions[0];
    }

    add_to_cart($product, $selectedOption, $qty);
    set_flash('success', 'Added ' . $qty . ' x ' . $product['name'] . ' (' . $selectedOption . ') to cart.');
    redirect('cart.php');
}

// Fetch verified product reviews from community_feedback matching product name or general Product Reviews
$revStmt = $pdo->prepare(
    "SELECT sender_name, subject, message, rating, admin_reply, created_at
     FROM community_feedback
     WHERE feedback_type = 'Product Review'
       AND (subject LIKE :kw1 OR message LIKE :kw2)
     ORDER BY created_at DESC
     LIMIT 6"
);
$firstWord = explode(' ', $product['name'])[0] ?? $product['name'];
$revStmt->execute([
    ':kw1' => '%' . $firstWord . '%',
    ':kw2' => '%' . $firstWord . '%',
]);
$reviews = $revStmt->fetchAll();

$options = parse_options($product['spice_or_flavor_options']);
$stock = (int) $product['stock_qty'];

$pageTitle = $product['name'];
require_once __DIR__ . '/includes/header.php';
?>

<nav aria-label="Breadcrumb" style="margin-bottom:1.25rem;font-size:0.92rem;">
  <a href="index.php">Home</a> &rsaquo;
  <a href="menu.php?category=<?= urlencode($product['category_slug']) ?>"><?= e($product['category_name']) ?></a> &rsaquo;
  <span aria-current="page"><?= e($product['name']) ?></span>
</nav>

<section class="card grid-2" style="align-items:start;margin-bottom:2rem;">
  <div>
    <img
      class="product-img"
      src="<?= e($product['image_path']) ?>"
      alt="<?= e($product['name']) ?> — <?= e($product['category_name']) ?>"
      width="480"
      height="330"
    >
  </div>

  <div>
    <span class="badge badge-brand"><?= e($product['category_name']) ?></span>
    <h1 style="margin:0.5rem 0 0.4rem;"><?= e($product['name']) ?></h1>
    <p style="font-size:1.45rem;font-weight:800;color:var(--color-primary);margin:0 0 0.85rem;">
      <?= e(format_price($product['price'])) ?>
    </p>
    <p style="margin:0 0 1rem;"><?= e($product['description']) ?></p>

    <div style="display:flex;flex-wrap:wrap;gap:0.5rem;margin-bottom:1.25rem;">
      <span class="badge badge-neutral">Energy: <?= (int) $product['calories'] ?> kcal</span>
      <span class="badge badge-warning">Allergens: <?= e($product['allergens']) ?></span>
      <?php if ($stock > 0): ?>
        <span class="badge badge-success">Available: <?= $stock ?> in stock</span>
      <?php else: ?>
        <span class="badge badge-danger">Out of Stock</span>
      <?php endif; ?>
    </div>

    <?php if ($stock > 0): ?>
      <form method="post" action="product-details.php?id=<?= (int) $product['product_id'] ?>" data-validate>
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="add_to_cart">

        <div class="form-group">
          <label for="selected_option">Select Box Size / Spice Level / Flavor</label>
          <select id="selected_option" name="selected_option" class="form-control" required>
            <?php foreach ($options as $opt): ?>
              <option value="<?= e($opt) ?>"><?= e($opt) ?></option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="form-group" style="max-width:160px;">
          <label for="quantity">Quantity</label>
          <input
            id="quantity"
            type="number"
            name="quantity"
            class="form-control"
            value="1"
            min="1"
            max="<?= $stock ?>"
            required
          >
        </div>

        <div style="display:flex;flex-wrap:wrap;gap:0.75rem;">
          <button type="submit" class="btn btn-primary">Add to Cart</button>
          <a href="menu.php" class="btn btn-secondary">Back to Menu</a>
        </div>
      </form>
    <?php else: ?>
      <a href="menu.php" class="btn btn-secondary">Back to Menu</a>
    <?php endif; ?>
  </div>
</section>

<section aria-labelledby="reviews-heading">
  <div class="section-head">
    <h2 id="reviews-heading">Customer Reviews</h2>
    <a href="community-feedback.php">Write a Review &rarr;</a>
  </div>
  <?php if (!$reviews): ?>
    <div class="card">
      <p style="margin:0;">No reviews yet for this item. <a href="community-feedback.php">Share your feedback!</a></p>
    </div>
  <?php else: ?>
    <div class="grid-2">
      <?php foreach ($reviews as $rev): ?>
        <article class="card">
          <div style="display:flex;justify-content:space-between;align-items:center;gap:0.5rem;">
            <strong><?= e($rev['sender_name']) ?></strong>
            <?php if ($rev['rating'] !== null): ?>
              <span class="badge badge-brand"><?= (int) $rev['rating'] ?> / 5 Stars</span>
            <?php endif; ?>
          </div>
          <h3 style="margin:0.45rem 0 0.25rem;font-size:1.05rem;"><?= e($rev['subject']) ?></h3>
          <p class="muted" style="margin:0;"><?= e($rev['message']) ?></p>
          <?php if (!empty($rev['admin_reply'])): ?>
            <p style="margin:0.75rem 0 0;padding:0.6rem;background:var(--color-surface);border-radius:var(--radius-sm);font-size:0.88rem;">
              <strong>Sugar Byte Reply:</strong> <?= e($rev['admin_reply']) ?>
            </p>
          <?php endif; ?>
        </article>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
