<?php
/**
 * Public Community Feedback & SDG 9.c Accessibility Tracker — Sugar Byte
 */

declare(strict_types=1);

require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/includes/csrf.php';
require_once __DIR__ . '/includes/auth.php';

$pdo = get_pdo();
$user = current_user();
$errors = [];

$allowedTypes = [
    'Product Review',
    'OKU / Accessibility Issue',
    'Low-Bandwidth / Tech Feedback',
    'Delivery Coverage Request',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_valid_csrf('community-feedback.php');

    $senderName = trim((string) ($_POST['sender_name'] ?? ''));
    $feedbackType = (string) ($_POST['feedback_type'] ?? '');
    $subject = trim((string) ($_POST['subject'] ?? ''));
    $message = trim((string) ($_POST['message'] ?? ''));
    $ratingRaw = trim((string) ($_POST['rating'] ?? ''));
    $rating = $ratingRaw === '' ? null : (int) $ratingRaw;

    if (strlen($senderName) < 2 || strlen($senderName) > 120) {
        $errors[] = 'Please enter your name (2–120 characters).';
    }
    if (!in_array($feedbackType, $allowedTypes, true)) {
        $errors[] = 'Please select a valid feedback category.';
    }
    if (strlen($subject) < 4 || strlen($subject) > 160) {
        $errors[] = 'Subject must be between 4 and 160 characters.';
    }
    if (strlen($message) < 10) {
        $errors[] = 'Message must be at least 10 characters.';
    }
    if ($rating !== null && ($rating < 1 || $rating > 5)) {
        $errors[] = 'Rating must be between 1 and 5.';
    }

    if (!$errors) {
        $stmt = $pdo->prepare(
            'INSERT INTO community_feedback (user_id, sender_name, feedback_type, subject, message, rating, status)
             VALUES (:uid, :name, :type, :subj, :msg, :rating, :status)'
        );
        $stmt->execute([
            ':uid'    => $user ? (int) $user['user_id'] : null,
            ':name'   => $senderName,
            ':type'   => $feedbackType,
            ':subj'   => $subject,
            ':msg'    => $message,
            ':rating' => $rating,
            ':status' => 'Open',
        ]);
        set_flash('success', 'Thank you! Your submission is now live on the Community Tracker.');
        redirect('community-feedback.php');
    }
}

$filterType = trim((string) ($_GET['type'] ?? ''));
$filterStatus = trim((string) ($_GET['status'] ?? ''));

$sql = 'SELECT * FROM community_feedback WHERE 1=1';
$params = [];
if ($filterType !== '' && in_array($filterType, $allowedTypes, true)) {
    $sql .= ' AND feedback_type = :type';
    $params[':type'] = $filterType;
}
if ($filterStatus !== '' && in_array($filterStatus, ['Open', 'In Progress', 'Resolved'], true)) {
    $sql .= ' AND status = :status';
    $params[':status'] = $filterStatus;
}
$sql .= ' ORDER BY created_at DESC, feedback_id DESC';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$items = $stmt->fetchAll();

$pageTitle = 'Community Board & Reviews';
require_once __DIR__ . '/includes/header.php';
?>

<div class="section-head">
  <div>
    <h1 style="margin:0;">Community Board &amp; Reviews</h1>
    <p class="muted" style="margin:0.25rem 0 0;">Share a product review, report an accessibility issue, or suggest a new pickup point.</p>
  </div>
</div>

<div class="grid-2" style="align-items:start;">
  <!-- Submission Form -->
  <section class="card" aria-labelledby="submit-fb-heading">
    <h2 id="submit-fb-heading" style="margin-top:0;">Submit Feedback</h2>
    <?php if ($errors): ?>
      <div class="alert alert-error" role="alert">
        <ul style="margin:0;padding-left:1.2rem;">
          <?php foreach ($errors as $err): ?>
            <li><?= e($err) ?></li>
          <?php endforeach; ?>
        </ul>
      </div>
    <?php endif; ?>

    <form method="post" action="community-feedback.php" data-validate>
      <?= csrf_field() ?>
      <div class="form-group">
        <label for="sender_name">Your Name</label>
        <input
          id="sender_name"
          type="text"
          name="sender_name"
          class="form-control"
          value="<?= e($_POST['sender_name'] ?? ($user['full_name'] ?? '')) ?>"
          required
          minlength="2"
          maxlength="120"
        >
      </div>

      <div class="form-group">
        <label for="feedback_type">Feedback Category</label>
        <select id="feedback_type" name="feedback_type" class="form-control" required>
          <?php foreach ($allowedTypes as $t): ?>
            <option value="<?= e($t) ?>" <?= (($_POST['feedback_type'] ?? '') === $t) ? 'selected' : '' ?>><?= e($t) ?></option>
          <?php endforeach; ?>
        </select>
      </div>

      <div class="form-group">
        <label for="subject">Subject</label>
        <input
          id="subject"
          type="text"
          name="subject"
          class="form-control"
          value="<?= e($_POST['subject'] ?? '') ?>"
          required
          minlength="4"
          maxlength="160"
          placeholder="Brief summary of your review or issue"
        >
      </div>

      <div class="form-group">
        <label for="rating">Star Rating (optional, for Product Reviews)</label>
        <select id="rating" name="rating" class="form-control">
          <option value="">Not applicable</option>
          <option value="5">5 Stars — Excellent</option>
          <option value="4">4 Stars — Good</option>
          <option value="3">3 Stars — Fair</option>
          <option value="2">2 Stars — Needs Work</option>
          <option value="1">1 Star — Poor</option>
        </select>
      </div>

      <div class="form-group">
        <label for="message">Message</label>
        <textarea
          id="message"
          name="message"
          class="form-control"
          rows="4"
          required
          minlength="10"
          placeholder="Share details so our team can respond..."
        ><?= e($_POST['message'] ?? '') ?></textarea>
      </div>

      <button type="submit" class="btn btn-primary" style="width:100%;">Post to Community Board</button>
    </form>
  </section>

  <!-- Live Filterable Board -->
  <section aria-labelledby="board-heading">
    <h2 id="board-heading" style="margin-top:0;">Live Submissions (<?= count($items) ?>)</h2>

    <form method="get" action="community-feedback.php" class="card" style="margin-bottom:1rem;display:flex;flex-wrap:wrap;gap:0.6rem;align-items:end;">
      <div class="form-group" style="flex:1;min-width:160px;margin-bottom:0;">
        <label for="filter-type">Type</label>
        <select id="filter-type" name="type" class="form-control">
          <option value="">All Types</option>
          <?php foreach ($allowedTypes as $t): ?>
            <option value="<?= e($t) ?>" <?= $filterType === $t ? 'selected' : '' ?>><?= e($t) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="form-group" style="flex:1;min-width:140px;margin-bottom:0;">
        <label for="filter-status">Status</label>
        <select id="filter-status" name="status" class="form-control">
          <option value="">All Statuses</option>
          <?php foreach (['Open', 'In Progress', 'Resolved'] as $st): ?>
            <option value="<?= e($st) ?>" <?= $filterStatus === $st ? 'selected' : '' ?>><?= e($st) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <button type="submit" class="btn btn-secondary btn-sm">Filter</button>
    </form>

    <div style="display:flex;flex-direction:column;gap:0.9rem;">
      <?php foreach ($items as $it): ?>
        <article class="card">
          <div style="display:flex;flex-wrap:wrap;justify-content:space-between;gap:0.4rem;margin-bottom:0.4rem;">
            <span class="badge badge-brand"><?= e($it['feedback_type']) ?></span>
            <span class="badge <?= e(status_badge_class($it['status'])) ?>"><?= e($it['status']) ?></span>
          </div>
          <h3 style="margin:0.35rem 0;font-size:1.08rem;"><?= e($it['subject']) ?></h3>
          <p class="muted" style="margin:0 0 0.5rem;font-size:0.85rem;">
            By <strong><?= e($it['sender_name']) ?></strong> &bull; <?= e($it['created_at']) ?>
            <?php if ($it['rating'] !== null): ?>
              &bull; <strong><?= (int) $it['rating'] ?>/5 Stars</strong>
            <?php endif; ?>
          </p>
          <p style="margin:0;"><?= e($it['message']) ?></p>
          <?php if (!empty($it['admin_reply'])): ?>
            <div style="margin-top:0.75rem;padding:0.65rem;background:var(--color-surface);border-radius:var(--radius-sm);font-size:0.9rem;">
              <strong>Admin Resolution:</strong> <?= e($it['admin_reply']) ?>
            </div>
          <?php endif; ?>
        </article>
      <?php endforeach; ?>
    </div>
  </section>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
