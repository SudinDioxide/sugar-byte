<?php
/**
 * Menu & Catalog Page — Sugar Byte
 * Supports category tabs, keyword search, allergen badges, stock indicators, and Add-to-Cart.
 */

declare(strict_types=1);

require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/includes/csrf.php';
require_once __DIR__ . '/includes/auth.php';

$pdo = get_pdo();

// Handle Add-to-Cart POST
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'add_to_cart') {
    require_valid_csrf('menu.php');
    $productId = filter_input(INPUT_POST, 'product_id', FILTER_VALIDATE_INT);
    $quantity = filter_input(INPUT_POST, 'quantity', FILTER_VALIDATE_INT) ?: 1;
    $selectedOption = trim((string) ($_POST['selected_option'] ?? ''));

    if (!$productId || $quantity < 1) {
        set_flash('error', 'Invalid product or quantity.');
        redirect('menu.php');
    }

    $stmt = $pdo->prepare('SELECT * FROM products WHERE product_id = :id');
    $stmt->execute([':id' => $productId]);
    $product = $stmt->fetch();

    if (!$product || (int) $product['stock_qty'] <= 0) {
        set_flash('error', 'Sorry, this item is currently out of stock.');
        redirect('menu.php');
    }

    $validOptions = parse_options($product['spice_or_flavor_options']);
    if (!in_array($selectedOption, $validOptions, true)) {
        $selectedOption = $validOptions[0];
    }

    add_to_cart($product, $selectedOption, $quantity);
    set_flash('success', $product['name'] . ' (' . $selectedOption . ') added to your cart.');
    redirect('menu.php?' . http_build_query([
        'category' => $_GET['category'] ?? '',
        'q'        => $_GET['q'] ?? '',
    ]));
}

$categories = $pdo->query('SELECT * FROM categories ORDER BY category_id ASC')->fetchAll();
$activeSlug = trim((string) ($_GET['category'] ?? ''));
$searchQuery = trim((string) ($_GET['q'] ?? ''));

$sql = 'SELECT p.*, c.name AS category_name, c.slug AS category_slug
        FROM products p
        INNER JOIN categories c ON p.category_id = c.category_id
        WHERE 1=1';
$params = [];

if ($activeSlug !== '') {
    $sql .= ' AND c.slug = :slug';
    $params[':slug'] = $activeSlug;
}
if ($searchQuery !== '') {
    $sql .= ' AND (p.name LIKE :q1 OR p.description LIKE :q2 OR p.allergens LIKE :q3)';
    $like = '%' . $searchQuery . '%';
    $params[':q1'] = $like;
    $params[':q2'] = $like;
    $params[':q3'] = $like;
}
$sql .= ' ORDER BY p.category_id ASC, p.product_id ASC';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$products = $stmt->fetchAll();

$pageTitle = 'Menu & Catalog';
require_once __DIR__ . '/includes/header.php';
?>

<div class="section-head">
  <div>
    <h1 style="margin:0;">Sugar Byte Menu</h1>
    <p class="muted" style="margin:0.25rem 0 0;">Freshly made Donut Bytes, Sweet Corn Cups, and Japanese Curry Rice.</p>
  </div>
</div>

<!-- Category Tabs -->
<nav class="pill-tabs" aria-label="Menu categories">
  <a class="pill-tab <?= $activeSlug === '' ? 'is-active' : '' ?>" href="menu.php<?= $searchQuery !== '' ? '?q=' . urlencode($searchQuery) : '' ?>">
    All Categories
  </a>
  <?php foreach ($categories as $cat): ?>
    <a
      class="pill-tab <?= $activeSlug === $cat['slug'] ? 'is-active' : '' ?>"
      href="menu.php?category=<?= urlencode($cat['slug']) ?><?= $searchQuery !== '' ? '&q=' . urlencode($searchQuery) : '' ?>"
    >
      <?= e($cat['name']) ?>
    </a>
  <?php endforeach; ?>
</nav>

<!-- Search Bar -->
<form method="get" action="menu.php" class="card" style="margin-bottom:1.5rem;display:flex;flex-wrap:wrap;gap:0.75rem;align-items:end;">
  <?php if ($activeSlug !== ''): ?>
    <input type="hidden" name="category" value="<?= e($activeSlug) ?>">
  <?php endif; ?>
  <div class="form-group" style="flex:1;min-width:220px;margin-bottom:0;">
    <label for="menu-search-input">Search menu (press "/" to focus)</label>
    <input
      id="menu-search-input"
      type="search"
      name="q"
      class="form-control"
      value="<?= e($searchQuery) ?>"
      placeholder="e.g., Cinnamon, Katsu, Jalapeño, Tofu..."
    >
  </div>
  <button type="submit" class="btn btn-primary">Search</button>
  <?php if ($searchQuery !== '' || $activeSlug !== ''): ?>
    <a href="menu.php" class="btn btn-secondary">Reset</a>
  <?php endif; ?>
</form>

<?php if (!$products): ?>
  <div class="card">
    <p style="margin:0;">No menu items matched your search. <a href="menu.php">Show all items</a>.</p>
  </div>
<?php else: ?>
  <div class="grid-3">
    <?php foreach ($products as $p): ?>
      <?php
        $options = parse_options($p['spice_or_flavor_options']);
        $stock = (int) $p['stock_qty'];
      ?>
      <article class="card product-card">
        <div>
          <img
            class="product-img"
            src="<?= e($p['image_path']) ?>"
            alt="<?= e($p['name']) ?> — <?= e($p['category_name']) ?>"
            width="320"
            height="220"
            loading="lazy"
          >
          <div style="display:flex;justify-content:space-between;align-items:center;gap:0.5rem;margin-top:0.75rem;">
            <span class="badge badge-brand"><?= e($p['category_name']) ?></span>
            <strong style="font-size:1.1rem;"><?= e(format_price($p['price'])) ?></strong>
          </div>

          <h2 style="margin:0.5rem 0 0.35rem;font-size:1.15rem;">
            <a href="product-details.php?id=<?= (int) $p['product_id'] ?>"><?= e($p['name']) ?></a>
          </h2>
          <p class="muted" style="margin:0 0 0.65rem;font-size:0.9rem;"><?= e($p['description']) ?></p>

          <div style="display:flex;flex-wrap:wrap;gap:0.35rem;margin-bottom:0.75rem;">
            <span class="badge badge-neutral"><?= (int) $p['calories'] ?> kcal</span>
            <span class="badge badge-warning">Allergens: <?= e($p['allergens']) ?></span>
            <?php if ($stock <= 0): ?>
              <span class="badge badge-danger">Out of Stock</span>
            <?php elseif ($stock <= 10): ?>
              <span class="badge badge-warning">Low Stock (<?= $stock ?> left)</span>
            <?php else: ?>
              <span class="badge badge-success">In Stock (<?= $stock ?>)</span>
            <?php endif; ?>
          </div>
        </div>

        <?php if ($stock > 0): ?>
          <form method="post" action="menu.php?<?= e(http_build_query(['category' => $activeSlug, 'q' => $searchQuery])) ?>" style="border-top:1px solid var(--color-border);padding-top:0.75rem;">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="add_to_cart">
            <input type="hidden" name="product_id" value="<?= (int) $p['product_id'] ?>">
            <input type="hidden" name="quantity" value="1">
            <div class="form-group" style="margin-bottom:0.6rem;">
              <label for="opt-<?= (int) $p['product_id'] ?>">Option / Spice</label>
              <select id="opt-<?= (int) $p['product_id'] ?>" name="selected_option" class="form-control">
                <?php foreach ($options as $opt): ?>
                  <option value="<?= e($opt) ?>"><?= e($opt) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div style="display:flex;gap:0.5rem;">
              <button type="submit" class="btn btn-primary btn-sm" style="flex:1;">Add to Cart</button>
              <a href="product-details.php?id=<?= (int) $p['product_id'] ?>" class="btn btn-secondary btn-sm">Details</a>
            </div>
          </form>
        <?php else: ?>
          <div style="border-top:1px solid var(--color-border);padding-top:0.75rem;">
            <a href="product-details.php?id=<?= (int) $p['product_id'] ?>" class="btn btn-secondary btn-sm" style="width:100%;">View Details</a>
          </div>
        <?php endif; ?>
      </article>
    <?php endforeach; ?>
  </div>
<?php endif; ?>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
