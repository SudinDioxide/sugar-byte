<?php
/**
 * Admin Dashboard (Role-Protected) — Sugar Byte
 * Aggregate KPIs, Full Product CRUD, Order Status Management, and SDG 9.c Feedback Moderation.
 */

declare(strict_types=1);

require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/includes/csrf.php';
require_once __DIR__ . '/includes/auth.php';

require_admin();

$pdo = get_pdo();
$categories = $pdo->query('SELECT * FROM categories ORDER BY category_id ASC')->fetchAll();

// Handle POST Actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_valid_csrf('admin-dashboard.php');
    $action = (string) ($_POST['action'] ?? '');

    if ($action === 'create_product') {
        $catId = filter_input(INPUT_POST, 'category_id', FILTER_VALIDATE_INT);
        $name = trim((string) ($_POST['name'] ?? ''));
        $desc = trim((string) ($_POST['description'] ?? ''));
        $price = (float) ($_POST['price'] ?? 0);
        $calories = max(0, (int) ($_POST['calories'] ?? 0));
        $allergens = trim((string) ($_POST['allergens'] ?? 'None'));
        $options = trim((string) ($_POST['spice_or_flavor_options'] ?? 'Standard'));
        $imagePath = trim((string) ($_POST['image_path'] ?? 'assets/images/donut-cinnamon.svg'));
        $stockQty = max(0, (int) ($_POST['stock_qty'] ?? 0));
        $isFeatured = isset($_POST['is_featured']) ? 1 : 0;

        if (!$catId || strlen($name) < 2 || $price <= 0 || strlen($desc) < 5) {
            set_flash('error', 'Please fill in all required product fields with valid values.');
        } else {
            $ins = $pdo->prepare(
                'INSERT INTO products (category_id, name, description, price, calories, allergens, spice_or_flavor_options, image_path, stock_qty, is_featured)
                 VALUES (:cid, :name, :desc, :price, :cal, :allergens, :opts, :img, :stock, :feat)'
            );
            $ins->execute([
                ':cid'       => $catId,
                ':name'      => $name,
                ':desc'      => $desc,
                ':price'     => $price,
                ':cal'       => $calories,
                ':allergens' => $allergens ?: 'None',
                ':opts'      => $options ?: 'Standard',
                ':img'       => $imagePath ?: 'assets/images/donut-cinnamon.svg',
                ':stock'     => $stockQty,
                ':feat'      => $isFeatured,
            ]);
            set_flash('success', 'Created new product: ' . $name);
        }
        redirect('admin-dashboard.php');
    }

    if ($action === 'update_product') {
        $pid = filter_input(INPUT_POST, 'product_id', FILTER_VALIDATE_INT);
        $price = (float) ($_POST['price'] ?? 0);
        $stockQty = max(0, (int) ($_POST['stock_qty'] ?? 0));
        $isFeatured = isset($_POST['is_featured']) ? 1 : 0;

        if ($pid && $price > 0) {
            $upd = $pdo->prepare(
                'UPDATE products SET price = :price, stock_qty = :stock, is_featured = :feat WHERE product_id = :id'
            );
            $upd->execute([
                ':price' => $price,
                ':stock' => $stockQty,
                ':feat'  => $isFeatured,
                ':id'    => $pid,
            ]);
            set_flash('success', 'Updated product #' . $pid . '.');
        } else {
            set_flash('error', 'Invalid product update data.');
        }
        redirect('admin-dashboard.php');
    }

    if ($action === 'delete_product') {
        $pid = filter_input(INPUT_POST, 'product_id', FILTER_VALIDATE_INT);
        if ($pid) {
            try {
                $del = $pdo->prepare('DELETE FROM products WHERE product_id = :id');
                $del->execute([':id' => $pid]);
                set_flash('info', 'Product #' . $pid . ' deleted.');
            } catch (PDOException $e) {
                set_flash('warning', 'Cannot delete product #' . $pid . ' because it is referenced in existing orders. Set stock to 0 instead.');
            }
        }
        redirect('admin-dashboard.php');
    }

    if ($action === 'update_order_status') {
        $oid = filter_input(INPUT_POST, 'order_id', FILTER_VALIDATE_INT);
        $status = (string) ($_POST['status'] ?? '');
        $allowed = ['Pending', 'Preparing', 'Ready', 'Completed', 'Cancelled'];
        if ($oid && in_array($status, $allowed, true)) {
            $upd = $pdo->prepare('UPDATE orders SET status = :st WHERE order_id = :id');
            $upd->execute([':st' => $status, ':id' => $oid]);
            set_flash('success', 'Order #' . $oid . ' status updated to ' . $status . '.');
        }
        redirect('admin-dashboard.php');
    }

    if ($action === 'moderate_feedback') {
        $fid = filter_input(INPUT_POST, 'feedback_id', FILTER_VALIDATE_INT);
        $status = (string) ($_POST['status'] ?? 'Open');
        $reply = trim((string) ($_POST['admin_reply'] ?? ''));
        if ($fid && in_array($status, ['Open', 'In Progress', 'Resolved'], true)) {
            $upd = $pdo->prepare('UPDATE community_feedback SET status = :st, admin_reply = :rep WHERE feedback_id = :id');
            $upd->execute([
                ':st'  => $status,
                ':rep' => $reply !== '' ? $reply : null,
                ':id'  => $fid,
            ]);
            set_flash('success', 'Community ticket #' . $fid . ' updated.');
        }
        redirect('admin-dashboard.php');
    }
}

// Aggregate KPI Queries (COUNT, SUM)
$revenueRow = $pdo->query("SELECT COALESCE(SUM(total_amount), 0) AS total_rev, COUNT(*) AS total_orders FROM orders WHERE status <> 'Cancelled'")->fetch();
$lowStockCount = (int) $pdo->query('SELECT COUNT(*) FROM products WHERE stock_qty <= 10')->fetchColumn();
$openTicketsCount = (int) $pdo->query("SELECT COUNT(*) FROM community_feedback WHERE status <> 'Resolved'")->fetchColumn();

// Catalog filter
$filterCat = filter_input(INPUT_GET, 'cat', FILTER_VALIDATE_INT);
$prodSql = 'SELECT p.*, c.name AS category_name FROM products p INNER JOIN categories c ON p.category_id = c.category_id';
$prodParams = [];
if ($filterCat) {
    $prodSql .= ' WHERE p.category_id = :cid';
    $prodParams[':cid'] = $filterCat;
}
$prodSql .= ' ORDER BY p.category_id ASC, p.product_id ASC';
$prodStmt = $pdo->prepare($prodSql);
$prodStmt->execute($prodParams);
$products = $prodStmt->fetchAll();

// Orders with customer name
$orders = $pdo->query(
    'SELECT o.*, u.full_name AS customer_name
     FROM orders o
     INNER JOIN users u ON o.user_id = u.user_id
     ORDER BY o.created_at DESC, o.order_id DESC'
)->fetchAll();

// Community Feedback
$feedbacks = $pdo->query('SELECT * FROM community_feedback ORDER BY created_at DESC, feedback_id DESC')->fetchAll();

$availableSvgs = [
    'assets/images/donut-cinnamon.svg',
    'assets/images/donut-chocolate.svg',
    'assets/images/donut-matcha.svg',
    'assets/images/donut-caramel.svg',
    'assets/images/corn-classic.svg',
    'assets/images/corn-jalapeno.svg',
    'assets/images/corn-korean.svg',
    'assets/images/corn-honey.svg',
    'assets/images/curry-katsu.svg',
    'assets/images/curry-karaage.svg',
    'assets/images/curry-croquette.svg',
    'assets/images/curry-tofu.svg',
];

$pageTitle = 'Admin Dashboard';
require_once __DIR__ . '/includes/header.php';
?>

<h1 style="margin-top:0;">Admin Dashboard</h1>

<!-- KPI Summary Cards -->
<section class="grid-4" style="margin-bottom:2rem;" aria-label="Business summary metrics">
  <article class="card">
    <p class="muted" style="margin:0;font-size:0.88rem;">Total Revenue (Active)</p>
    <p style="margin:0.35rem 0 0;font-size:1.55rem;font-weight:800;"><?= e(format_price($revenueRow['total_rev'])) ?></p>
  </article>
  <article class="card">
    <p class="muted" style="margin:0;font-size:0.88rem;">Active Orders</p>
    <p style="margin:0.35rem 0 0;font-size:1.55rem;font-weight:800;"><?= (int) $revenueRow['total_orders'] ?></p>
  </article>
  <article class="card">
    <p class="muted" style="margin:0;font-size:0.88rem;">Low-Stock Alerts (&le;10)</p>
    <p style="margin:0.35rem 0 0;font-size:1.55rem;font-weight:800;color:var(--color-warning);"><?= $lowStockCount ?></p>
  </article>
  <article class="card">
    <p class="muted" style="margin:0;font-size:0.88rem;">Open Community Tickets</p>
    <p style="margin:0.35rem 0 0;font-size:1.55rem;font-weight:800;color:var(--color-info);"><?= $openTicketsCount ?></p>
  </article>
</section>

<!-- 1. Product CRUD -->
<section class="card" style="margin-bottom:2rem;" aria-labelledby="admin-products-heading">
  <div class="section-head">
    <h2 id="admin-products-heading">Product Catalog Management (CRUD)</h2>
    <form method="get" action="admin-dashboard.php" style="display:flex;gap:0.5rem;align-items:center;">
      <label for="cat-filter" style="font-weight:600;font-size:0.9rem;">Filter:</label>
      <select id="cat-filter" name="cat" class="form-control" style="width:auto;" onchange="this.form.submit()">
        <option value="">All Categories</option>
        <?php foreach ($categories as $c): ?>
          <option value="<?= (int) $c['category_id'] ?>" <?= $filterCat === (int) $c['category_id'] ? 'selected' : '' ?>>
            <?= e($c['name']) ?>
          </option>
        <?php endforeach; ?>
      </select>
    </form>
  </div>

  <!-- Create Product Form -->
  <details style="margin-bottom:1.25rem;background:var(--color-surface-alt);padding:1rem;border-radius:var(--radius-sm);border:1px solid var(--color-border);">
    <summary style="font-weight:700;cursor:pointer;">+ Add New Menu Item</summary>
    <form method="post" action="admin-dashboard.php" style="margin-top:1rem;" data-validate>
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="create_product">
      <div class="grid-3">
        <div class="form-group">
          <label for="new_cat">Category</label>
          <select id="new_cat" name="category_id" class="form-control" required>
            <?php foreach ($categories as $c): ?>
              <option value="<?= (int) $c['category_id'] ?>"><?= e($c['name']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="form-group">
          <label for="new_name">Product Name</label>
          <input id="new_name" type="text" name="name" class="form-control" required minlength="2">
        </div>
        <div class="form-group">
          <label for="new_price">Price (RM)</label>
          <input id="new_price" type="number" name="price" class="form-control" step="0.10" min="0.50" required>
        </div>
        <div class="form-group">
          <label for="new_cal">Calories</label>
          <input id="new_cal" type="number" name="calories" class="form-control" min="0" value="300">
        </div>
        <div class="form-group">
          <label for="new_stock">Initial Stock</label>
          <input id="new_stock" type="number" name="stock_qty" class="form-control" min="0" value="25" required>
        </div>
        <div class="form-group">
          <label for="new_img">Local SVG Graphic</label>
          <select id="new_img" name="image_path" class="form-control">
            <?php foreach ($availableSvgs as $svg): ?>
              <option value="<?= e($svg) ?>"><?= e(basename($svg)) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
      </div>
      <div class="grid-2">
        <div class="form-group">
          <label for="new_allergens">Allergens</label>
          <input id="new_allergens" type="text" name="allergens" class="form-control" value="Wheat, Milk">
        </div>
        <div class="form-group">
          <label for="new_opts">Options (comma-separated)</label>
          <input id="new_opts" type="text" name="spice_or_flavor_options" class="form-control" value="Regular, Large">
        </div>
      </div>
      <div class="form-group">
        <label for="new_desc">Description</label>
        <textarea id="new_desc" name="description" class="form-control" rows="2" required minlength="5"></textarea>
      </div>
      <label style="display:inline-flex;align-items:center;gap:0.4rem;margin-bottom:0.8rem;font-weight:600;">
        <input type="checkbox" name="is_featured" value="1"> Feature on Home Page
      </label><br>
      <button type="submit" class="btn btn-primary btn-sm">Create Product</button>
    </form>
  </details>

  <!-- Product Table (Update / Delete) -->
  <div class="table-wrap">
    <table>
      <thead>
        <tr>
          <th>ID</th>
          <th>Product</th>
          <th>Category</th>
          <th>Price (RM)</th>
          <th>Stock</th>
          <th>Featured</th>
          <th>Actions</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($products as $p): ?>
          <tr>
            <td>#<?= (int) $p['product_id'] ?></td>
            <td><strong><?= e($p['name']) ?></strong></td>
            <td><?= e($p['category_name']) ?></td>
            <td>
              <form method="post" action="admin-dashboard.php" style="display:flex;gap:0.4rem;align-items:center;margin:0;">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="update_product">
                <input type="hidden" name="product_id" value="<?= (int) $p['product_id'] ?>">
                <input type="number" name="price" value="<?= e((string) $p['price']) ?>" step="0.10" min="0.50" class="form-control" style="width:90px;" aria-label="Price for <?= e($p['name']) ?>">
            </td>
            <td>
                <input type="number" name="stock_qty" value="<?= (int) $p['stock_qty'] ?>" min="0" class="form-control" style="width:76px;" aria-label="Stock for <?= e($p['name']) ?>">
            </td>
            <td>
                <input type="checkbox" name="is_featured" value="1" <?= (int) $p['is_featured'] === 1 ? 'checked' : '' ?> aria-label="Featured <?= e($p['name']) ?>">
            </td>
            <td>
                <div style="display:flex;gap:0.4rem;">
                  <button type="submit" class="btn btn-primary btn-sm">Save</button>
              </form>
              <form method="post" action="admin-dashboard.php" style="margin:0;">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="delete_product">
                <input type="hidden" name="product_id" value="<?= (int) $p['product_id'] ?>">
                <button type="submit" class="btn btn-danger btn-sm">Delete</button>
              </form>
                </div>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</section>

<!-- 2. Order Management -->
<section class="card" style="margin-bottom:2rem;" aria-labelledby="admin-orders-heading">
  <h2 id="admin-orders-heading" style="margin-top:0;">Order Management</h2>
  <div class="table-wrap">
    <table>
      <thead>
        <tr>
          <th>Order Code</th>
          <th>Customer</th>
          <th>Method</th>
          <th>Total</th>
          <th>Status</th>
          <th>Update</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($orders as $o): ?>
          <tr>
            <td><strong><?= e($o['order_code']) ?></strong></td>
            <td><?= e($o['customer_name']) ?></td>
            <td><?= e($o['delivery_method']) ?></td>
            <td><?= e(format_price($o['total_amount'])) ?></td>
            <td><span class="badge <?= e(status_badge_class($o['status'])) ?>"><?= e($o['status']) ?></span></td>
            <td>
              <form method="post" action="admin-dashboard.php" style="display:flex;gap:0.4rem;align-items:center;margin:0;">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="update_order_status">
                <input type="hidden" name="order_id" value="<?= (int) $o['order_id'] ?>">
                <select name="status" class="form-control" style="width:auto;" aria-label="Status for <?= e($o['order_code']) ?>">
                  <?php foreach (['Pending', 'Preparing', 'Ready', 'Completed', 'Cancelled'] as $st): ?>
                    <option value="<?= e($st) ?>" <?= $o['status'] === $st ? 'selected' : '' ?>><?= e($st) ?></option>
                  <?php endforeach; ?>
                </select>
                <button type="submit" class="btn btn-secondary btn-sm">Update</button>
              </form>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</section>

<!-- 3. Community Feedback Moderation -->
<section class="card" aria-labelledby="admin-fb-heading">
  <h2 id="admin-fb-heading" style="margin-top:0;">Community Feedback Moderation</h2>
  <div style="display:flex;flex-direction:column;gap:1rem;">
    <?php foreach ($feedbacks as $fb): ?>
      <article style="border:1px solid var(--color-border);border-radius:var(--radius-sm);padding:1rem;">
        <div style="display:flex;flex-wrap:wrap;justify-content:space-between;gap:0.5rem;">
          <div>
            <span class="badge badge-brand"><?= e($fb['feedback_type']) ?></span>
            <strong style="margin-left:0.4rem;"><?= e($fb['subject']) ?></strong>
          </div>
          <span class="badge <?= e(status_badge_class($fb['status'])) ?>"><?= e($fb['status']) ?></span>
        </div>
        <p class="muted" style="margin:0.4rem 0;">By <?= e($fb['sender_name']) ?> &bull; <?= e($fb['message']) ?></p>

        <form method="post" action="admin-dashboard.php" style="display:flex;flex-wrap:wrap;gap:0.6rem;align-items:end;margin-top:0.6rem;">
          <?= csrf_field() ?>
          <input type="hidden" name="action" value="moderate_feedback">
          <input type="hidden" name="feedback_id" value="<?= (int) $fb['feedback_id'] ?>">
          <div class="form-group" style="flex:1;min-width:220px;margin-bottom:0;">
            <label for="rep-<?= (int) $fb['feedback_id'] ?>">Admin Reply</label>
            <input id="rep-<?= (int) $fb['feedback_id'] ?>" type="text" name="admin_reply" class="form-control" value="<?= e($fb['admin_reply'] ?? '') ?>" placeholder="Write a public resolution or reply...">
          </div>
          <div class="form-group" style="margin-bottom:0;">
            <label for="st-<?= (int) $fb['feedback_id'] ?>">Status</label>
            <select id="st-<?= (int) $fb['feedback_id'] ?>" name="status" class="form-control">
              <?php foreach (['Open', 'In Progress', 'Resolved'] as $st): ?>
                <option value="<?= e($st) ?>" <?= $fb['status'] === $st ? 'selected' : '' ?>><?= e($st) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <button type="submit" class="btn btn-primary btn-sm">Save Reply</button>
        </form>
      </article>
    <?php endforeach; ?>
  </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
