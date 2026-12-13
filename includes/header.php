<?php
/**
 * Reusable Site Header, SDG 9.c Accessibility Utility Bar, and Navigation — Sugar Byte
 */

declare(strict_types=1);

$pageTitle = $pageTitle ?? 'Sugar Byte';
$currentPage = basename($_SERVER['PHP_SELF'] ?? 'index.php');
$user = current_user();
$cartCount = get_cart_count();
$flash = get_flash();
?>
<!DOCTYPE html>
<html lang="en" data-lite="false" data-contrast="normal" data-font-scale="100">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="description" content="Sugar Byte — Fresh Donut Bytes, Sweet Corn Cups, and Japanese Curry Rice built with WCAG accessibility and UN SDG 9.c low-bandwidth inclusivity.">
  <title><?= e($pageTitle) ?> | Sugar Byte</title>
  <link rel="icon" href="assets/images/sugar-byte-logo.jpg" type="image/jpeg">
  <script>
    (function () {
      try {
        var r = document.documentElement;
        if (localStorage.getItem("sb_lite_mode") === "true") r.setAttribute("data-lite", "true");
        if (localStorage.getItem("sb_high_contrast") === "true") r.setAttribute("data-contrast", "high");
        var s = localStorage.getItem("sb_font_scale");
        if (s === "115" || s === "130") r.setAttribute("data-font-scale", s);
      } catch (e) {}
    })();
  </script>
  <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
  <a class="skip-link" href="#main-content">Skip to main content</a>

  <!-- Persistent SDG 9.c Low-Bandwidth & WCAG Accessibility Utility Bar -->
  <div class="a11y-bar" role="region" aria-label="Accessibility and low-bandwidth controls">
    <div class="container a11y-bar-inner">
      <div class="a11y-controls">
        <span><strong>Access &amp; Data:</strong></span>
        <button type="button" id="toggle-lite-mode" class="a11y-btn" aria-pressed="false" title="Hide heavy media for slow rural connections (Alt+L)">
          Lite Mode: OFF
        </button>
        <button type="button" id="toggle-high-contrast" class="a11y-btn" aria-pressed="false" title="Switch to WCAG AAA High Contrast (Alt+H)">
          High Contrast
        </button>
        <span aria-hidden="true">|</span>
        <span>Text:</span>
        <button type="button" class="a11y-btn" data-set-scale="100" aria-pressed="true">100%</button>
        <button type="button" class="a11y-btn" data-set-scale="115" aria-pressed="false">115%</button>
        <button type="button" class="a11y-btn" data-set-scale="130" aria-pressed="false">130%</button>
      </div>
      <div id="a11y-live-status" class="a11y-status" aria-live="polite">
        Shortcuts: Alt+1 Home, Alt+2 Menu, Alt+3 Cart, Alt+L Lite
      </div>
    </div>
  </div>

  <!-- Primary Site Header & Navigation -->
  <header class="site-header">
    <div class="container nav-wrap">
      <a class="brand" href="index.php">
        <img src="assets/images/sugar-byte-logo.jpg" alt="Sugar Byte logo" width="42" height="42" style="border-radius:8px;object-fit:cover;">
        <span>Sugar Byte</span>
      </a>

      <button type="button" id="nav-toggle" class="nav-toggle" aria-expanded="false" aria-controls="main-nav">
        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" aria-hidden="true">
          <line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="18" x2="21" y2="18"/>
        </svg>
        Menu
      </button>

      <nav id="main-nav" class="main-nav" aria-label="Primary navigation">
        <a href="index.php" <?= $currentPage === 'index.php' ? 'aria-current="page"' : '' ?>>Home</a>
        <a href="menu.php" <?= $currentPage === 'menu.php' ? 'aria-current="page"' : '' ?>>Menu</a>
        <a href="orders.php" <?= $currentPage === 'orders.php' ? 'aria-current="page"' : '' ?>>Orders</a>
        <a href="sdg9-accessibility.php" <?= $currentPage === 'sdg9-accessibility.php' ? 'aria-current="page"' : '' ?>>Accessibility</a>
        <a href="community-feedback.php" <?= $currentPage === 'community-feedback.php' ? 'aria-current="page"' : '' ?>>Community Feedback</a>
        <a href="about.php" <?= $currentPage === 'about.php' ? 'aria-current="page"' : '' ?>>About</a>
        <a href="cart.php" class="nav-cart" <?= $currentPage === 'cart.php' ? 'aria-current="page"' : '' ?>>
          Cart (<?= (int) $cartCount ?>)
        </a>

        <?php if ($user): ?>
          <?php if (is_admin()): ?>
            <a href="admin-dashboard.php" <?= $currentPage === 'admin-dashboard.php' ? 'aria-current="page"' : '' ?>>Admin</a>
          <?php endif; ?>
          <a href="logout.php">Logout (<?= e($user['full_name']) ?>)</a>
        <?php else: ?>
          <a href="login.php" <?= $currentPage === 'login.php' ? 'aria-current="page"' : '' ?>>Login</a>
          <a href="register.php" <?= $currentPage === 'register.php' ? 'aria-current="page"' : '' ?>>Register</a>
        <?php endif; ?>
      </nav>
    </div>
  </header>

  <main id="main-content" tabindex="-1">
    <div class="container">
      <div class="lite-only-note" role="status">
        <strong>Lite Mode Active:</strong> Decorative images and animations are hidden to save mobile data on slow connections.
      </div>
      <?php if ($flash): ?>
        <?php
          $alertClass = match ($flash['type']) {
              'success' => 'alert-success',
              'warning' => 'alert-warning',
              'error'   => 'alert-error',
              default   => 'alert-info',
          };
        ?>
        <div class="alert <?= $alertClass ?>" role="alert">
          <?= e($flash['message']) ?>
        </div>
      <?php endif; ?>
