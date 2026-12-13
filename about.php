<?php
/**
 * About Us & Contact Page — Sugar Byte
 */

declare(strict_types=1);

require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/includes/csrf.php';
require_once __DIR__ . '/includes/auth.php';

$pageTitle = 'About Us & Contact';
require_once __DIR__ . '/includes/header.php';
?>

<section class="card" style="background:var(--color-surface);margin-bottom:2rem;">
  <span class="badge badge-brand">Our Story</span>
  <h1 style="margin:0.5rem 0;">Crafted Fresh, Priced Fairly, Built for Everyone</h1>
  <p style="margin:0;">
    Sugar Byte started as a student-led kitchen in Parit Raja with a simple goal: pair comforting
    warm <strong>Donut Bytes</strong> and steaming <strong>Sweet Corn Cups</strong> with hearty,
    slow-simmered <strong>Japanese Curry Rice</strong>—while ensuring our digital storefront works
    smoothly for every student, rural resident, and OKU user.
  </p>
</section>

<div class="grid-3" style="margin-bottom:2rem;">
  <article class="card">
    <h2 style="margin-top:0;font-size:1.2rem;">Halal &amp; Clean Preparation</h2>
    <p class="muted" style="margin-bottom:0;">
      100% Halal-certified ingredients, alcohol-free Japanese curry roux, and dedicated frying oil
      for our Vegetable &amp; Tofu katsu/curry line.
    </p>
  </article>
  <article class="card">
    <h2 style="margin-top:0;font-size:1.2rem;">Allergen Transparency</h2>
    <p class="muted" style="margin-bottom:0;">
      Every menu item lists exact calorie counts and allergens (Wheat, Milk, Eggs, Soy, Sesame)
      on both the catalog and product details pages.
    </p>
  </article>
  <article class="card">
    <h2 style="margin-top:0;font-size:1.2rem;">Store Hours &amp; Pickup</h2>
    <p class="muted" style="margin-bottom:0;">
      <strong>Daily:</strong> 10:00 AM – 9:30 PM<br>
      <strong>Pickup Hub:</strong> Block B Campus Hub, Parit Raja<br>
      <strong>Delivery:</strong> Kolej Kediaman &amp; nearby neighborhoods
    </p>
  </article>
</div>

<section class="card" aria-labelledby="contact-heading">
  <h2 id="contact-heading" style="margin-top:0;">Contact Sugar Byte</h2>
  <p>
    Have a dietary question, bulk campus event inquiry, or accessibility suggestion?
  </p>
  <ul style="line-height:1.9;padding-left:1.2rem;margin-bottom:1.25rem;">
    <li><strong>Email:</strong> <a href="mailto:hello@sugarbyte.my">hello@sugarbyte.my</a></li>
    <li><strong>Phone / WhatsApp:</strong> +60 12-345 6789</li>
    <li><strong>Kitchen Address:</strong> Sugar Byte Kitchen, Block B Campus Hub, 86400 Parit Raja, Johor</li>
  </ul>
  <a href="community-feedback.php" class="btn btn-primary">Send Feedback or Request Pickup Point</a>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
