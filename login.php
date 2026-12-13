<?php
/**
 * Login Page — Sugar Byte
 */

declare(strict_types=1);

require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/includes/csrf.php';
require_once __DIR__ . '/includes/auth.php';

if (is_logged_in()) {
    redirect(is_admin() ? 'admin-dashboard.php' : 'menu.php');
}

$pdo = get_pdo();
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_valid_csrf('login.php');

    $email = trim((string) ($_POST['email'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Please enter a valid email address.';
    }
    if ($password === '') {
        $errors[] = 'Please enter your password.';
    }

    if (!$errors) {
        $stmt = $pdo->prepare('SELECT * FROM users WHERE email = :email LIMIT 1');
        $stmt->execute([':email' => $email]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password_hash'])) {
            login_user($user);
            set_flash('success', 'Welcome back, ' . $user['full_name'] . '!');
            redirect($user['role'] === 'admin' ? 'admin-dashboard.php' : 'menu.php');
        } else {
            $errors[] = 'Invalid email or password.';
        }
    }
}

$pageTitle = 'Sign In';
require_once __DIR__ . '/includes/header.php';
?>

<div style="max-width:480px;margin:0 auto;">
  <div class="card">
    <h1 style="margin-top:0;">Sign In to Sugar Byte</h1>
    <p class="muted">Access your orders, fast checkout, and community submissions.</p>

    <?php if ($errors): ?>
      <div class="alert alert-error" role="alert">
        <ul style="margin:0;padding-left:1.2rem;">
          <?php foreach ($errors as $err): ?>
            <li><?= e($err) ?></li>
          <?php endforeach; ?>
        </ul>
      </div>
    <?php endif; ?>

    <form method="post" action="login.php" data-validate>
      <?= csrf_field() ?>
      <div class="form-group">
        <label for="email">Email Address</label>
        <input id="email" type="email" name="email" class="form-control" value="<?= e($_POST['email'] ?? '') ?>" required autocomplete="email">
      </div>
      <div class="form-group">
        <label for="password">Password</label>
        <input id="password" type="password" name="password" class="form-control" required autocomplete="current-password">
      </div>
      <button type="submit" class="btn btn-primary" style="width:100%;">Sign In</button>
    </form>

    <p style="margin:1rem 0 0;font-size:0.92rem;">
      New to Sugar Byte? <a href="register.php">Create a customer account</a>.
    </p>
  </div>

  <div class="card" style="margin-top:1rem;background:var(--color-surface-alt);font-size:0.88rem;">
    <strong>Demo Accounts (from seed SQL):</strong><br>
    Admin: <code>admin@sugarbyte.my</code> / <code>Admin@1234</code><br>
    Customer: <code>alia@student.my</code> / <code>Customer@1234</code>
  </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
