<?php
/**
 * UN SDG 9 (Target 9.c) & Digital Inclusivity Hub — Sugar Byte
 */

declare(strict_types=1);

require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/includes/csrf.php';
require_once __DIR__ . '/includes/auth.php';

$pageTitle = 'Accessibility & Low-Data Guide';
require_once __DIR__ . '/includes/header.php';
?>

<section class="card" style="background:var(--color-surface);margin-bottom:2rem;">
  <span class="badge badge-success">Accessibility &amp; Low-Data Design</span>
  <h1 style="margin:0.5rem 0;">Fast, Comfortable Ordering on Any Device</h1>
  <p style="margin:0;">
    Sugar Byte is built to stay lightweight on slower mobile connections while supporting screen readers,
    keyboard navigation, and high-contrast viewing—supporting universal digital access for all customers.
  </p>
</section>

<section class="grid-3" style="margin-bottom:2rem;" aria-label="SDG 9.c engineering pillars">
  <article class="card">
    <h2 style="margin-top:0;font-size:1.2rem;">1. Low-Bandwidth Lite Mode</h2>
    <p class="muted">
      All product illustrations are tiny local SVGs (&lt; 3 KB each) with zero external CDN fonts or JS libraries.
      Enabling <strong>Lite Mode</strong> hides decorative media and animations for instant text-first ordering.
    </p>
  </article>
  <article class="card">
    <h2 style="margin-top:0;font-size:1.2rem;">2. WCAG AA/AAA Accessibility</h2>
    <p class="muted">
      Semantic HTML5 landmarks, skip-to-content links, visible 3px <code>:focus-visible</code> outlines,
      High-Contrast black/yellow/white mode, and 100%–130% text scaling.
    </p>
  </article>
  <article class="card">
    <h2 style="margin-top:0;font-size:1.2rem;">3. Open Community Loop</h2>
    <p class="muted">
      Our <a href="community-feedback.php">Community Board</a> lets any visitor report accessibility
      barriers or request new local pickup points and track our team's updates.
    </p>
  </article>
</section>

<div class="grid-2">
  <section class="card" aria-labelledby="shortcuts-heading">
    <h2 id="shortcuts-heading" style="margin-top:0;">Keyboard Shortcut Guide</h2>
    <div class="table-wrap">
      <table>
        <thead>
          <tr><th>Shortcut</th><th>Action</th></tr>
        </thead>
        <tbody>
          <tr><td><kbd>Alt</kbd> + <kbd>1</kbd></td><td>Go to Home page</td></tr>
          <tr><td><kbd>Alt</kbd> + <kbd>2</kbd></td><td>Go to Menu &amp; Catalog</td></tr>
          <tr><td><kbd>Alt</kbd> + <kbd>3</kbd></td><td>Go to Shopping Cart</td></tr>
          <tr><td><kbd>Alt</kbd> + <kbd>L</kbd></td><td>Toggle Low-Bandwidth Lite Mode</td></tr>
          <tr><td><kbd>Alt</kbd> + <kbd>H</kbd></td><td>Toggle WCAG AAA High-Contrast Mode</td></tr>
          <tr><td><kbd>/</kbd></td><td>Focus Menu Search box (on Menu page)</td></tr>
          <tr><td><kbd>Tab</kbd> / <kbd>Shift+Tab</kbd></td><td>Navigate all interactive controls</td></tr>
        </tbody>
      </table>
    </div>
  </section>

  <section class="card" aria-labelledby="metrics-heading">
    <h2 id="metrics-heading" style="margin-top:0;">Live Page-Weight &amp; Optimization Metrics</h2>
    <p class="muted">Measured directly in your browser on this page load:</p>
    <ul id="sdg9-metrics" style="line-height:1.9;padding-left:1.2rem;">
      <li>Calculating live DOM and transfer metrics...</li>
    </ul>
    <p class="muted" style="font-size:0.88rem;margin-bottom:0;">
      Tip: Use the top utility bar to test <strong>Lite Mode</strong>, <strong>High Contrast</strong>, and <strong>130% Text Scale</strong> live.
    </p>
  </section>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
