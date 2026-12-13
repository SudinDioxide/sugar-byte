<?php
/**
 * Home Page — Sugar Byte
 */

declare(strict_types=1);

require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/includes/csrf.php';
require_once __DIR__ . '/includes/auth.php';

$pdo = get_pdo();

// Fetch featured products across all 3 signature categories
$stmt = $pdo->query(
    'SELECT p.*, c.name AS category_name, c.slug AS category_slug
     FROM products p
     INNER JOIN categories c ON p.category_id = c.category_id
     WHERE p.is_featured = 1 AND p.stock_qty > 0
     ORDER BY p.category_id ASC, p.product_id ASC
     LIMIT 6'
);
$featuredProducts = $stmt->fetchAll();

// Fetch categories for quick browse cards
$categories = $pdo->query('SELECT * FROM categories ORDER BY category_id ASC')->fetchAll();

$pageTitle = 'Home — Donut Bytes, Corn Cups & Japanese Curry Rice';
require_once __DIR__ . '/includes/header.php';
?>

<section class="hero" aria-labelledby="hero-heading">
  <div>
    <span class="badge badge-brand">Freshly Made Daily</span>
    <h1 id="hero-heading">Warm Donut Bytes, Steaming Corn Cups &amp; Japanese Curry Rice</h1>
    <p class="muted" style="font-size:1.05rem;">
      Prepared fresh every day in Parit Raja. Lightweight and keyboard-friendly so you can
      order quickly from any phone, laptop, or campus connection.
    </p>
    <div class="hero-actions">
      <a href="menu.php" class="btn btn-primary">Explore Full Menu</a>
      <a href="sdg9-accessibility.php" class="btn btn-secondary">Accessibility &amp; Lite Mode</a>
    </div>
  </div>
  <div class="hero-visual">
    <img
      src="assets/images/hero-platter.svg"
      alt="Sugar Byte signature platter featuring glazed Donut Bytes, a warm Sweet Corn Cup, and Chicken Katsu Japanese Curry Rice"
      width="420"
      height="280"
      style="border-radius:14px;border:1px solid var(--color-border);"
    >
  </div>
</section>

<!-- Compact Shop Jingle Bar -->
<section class="card" aria-label="Sugar Byte shop jingle" style="display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:1rem;margin-bottom:2rem;background:var(--color-surface-alt);">
  <div>
    <strong>Sugar Byte Shop Jingle</strong>
    <p class="muted" style="margin:0.15rem 0 0;font-size:0.88rem;">Press play to hear our official store theme.</p>
  </div>
  <audio controls preload="metadata" style="flex:1;min-width:260px;max-width:480px;">
    <source src="assets/media/Sugar%20Byte.mp3" type="audio/mpeg">
    <track kind="captions" src="assets/media/sugar-byte-promo.vtt" srclang="en" label="English captions">
    Your browser does not support the HTML5 audio player.
  </audio>
</section>

<!-- Signature Categories -->
<section aria-labelledby="cat-heading" style="margin-bottom:2.5rem;">
  <div class="section-head">
    <h2 id="cat-heading">Three Signature Categories</h2>
    <a href="menu.php">View all 12 items &rarr;</a>
  </div>
  <div class="grid-3">
    <?php foreach ($categories as $cat): ?>
      <article class="card">
        <span class="badge badge-brand"><?= e($cat['name']) ?></span>
        <h3 style="margin:0.65rem 0 0.4rem;"><?= e($cat['name']) ?></h3>
        <p class="muted" style="margin:0 0 1rem;"><?= e($cat['description']) ?></p>
        <a class="btn btn-secondary btn-sm" href="menu.php?category=<?= urlencode($cat['slug']) ?>">
          Browse <?= e($cat['name']) ?>
        </a>
      </article>
    <?php endforeach; ?>
  </div>
</section>

<!-- Featured Products -->
<section aria-labelledby="featured-heading" style="margin-bottom:2.5rem;">
  <div class="section-head">
    <h2 id="featured-heading">Featured Favorites</h2>
    <a href="menu.php">Full Menu &rarr;</a>
  </div>
  <div class="grid-3">
    <?php foreach ($featuredProducts as $p): ?>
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
            <strong><?= e(format_price($p['price'])) ?></strong>
          </div>
          <h3 style="margin:0.5rem 0 0.35rem;font-size:1.12rem;">
            <a href="product-details.php?id=<?= (int) $p['product_id'] ?>"><?= e($p['name']) ?></a>
          </h3>
          <p class="muted" style="margin:0;font-size:0.9rem;"><?= e($p['description']) ?></p>
        </div>
        <div style="display:flex;justify-content:space-between;align-items:center;gap:0.5rem;padding-top:0.5rem;border-top:1px solid var(--color-border);">
          <span class="badge badge-neutral"><?= (int) $p['calories'] ?> kcal</span>
          <a href="product-details.php?id=<?= (int) $p['product_id'] ?>" class="btn btn-primary btn-sm">
            Choose Option
          </a>
        </div>
      </article>
    <?php endforeach; ?>
  </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
