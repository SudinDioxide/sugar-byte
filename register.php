<?php
/**
 * Customer Registration Page — Sugar Byte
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
    require_valid_csrf('register.php');

    $fullName = trim((string) ($_POST['full_name'] ?? ''));
    $email = trim((string) ($_POST['email'] ?? ''));
    $phone = trim((string) ($_POST['phone'] ?? ''));
    $address = trim((string) ($_POST['address'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');
    $confirm = (string) ($_POST['confirm_password'] ?? '');

    if (strlen($fullName) < 2 || strlen($fullName) > 120) {
        $errors[] = 'Full name must be between 2 and 120 characters.';
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Please enter a valid email address.';
    }
    if (strlen($password) < 8) {
        $errors[] = 'Password must be at least 8 characters long.';
    }
    if ($password !== $confirm) {
        $errors[] = 'Passwords do not match.';
    }

    if (!$errors) {
        $chk = $pdo->prepare('SELECT user_id FROM users WHERE email = :email LIMIT 1');
        $chk->execute([':email' => $email]);
        if ($chk->fetch()) {
            $errors[] = 'An account with this email already exists.';
        } else {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $ins = $pdo->prepare(
                "INSERT INTO users (full_name, email, password_hash, phone, address, role)
                 VALUES (:name, :email, :hash, :phone, :addr, 'customer')"
            );
            $ins->execute([
                ':name'  => $fullName,
                ':email' => $email,
                ':hash'  => $hash,
                ':phone' => $phone,
                ':addr'  => $address,
            ]);

            $newId = (int) $pdo->lastInsertId();
            login_user([
                'user_id'   => $newId,
                'full_name' => $fullName,
                'email'     => $email,
                'phone'     => $phone,
                'address'   => $address,
                'role'      => 'customer',
            ]);
            set_flash('success', 'Account created! Welcome to Sugar Byte, ' . $fullName . '.');
            redirect('menu.php');
        }
    }
}

$pageTitle = 'Register';
require_once __DIR__ . '/includes/header.php';
?>

<div style="max-width:520px;margin:0 auto;">
  <div class="card">
    <h1 style="margin-top:0;">Create Customer Account</h1>
    <p class="muted">Join Sugar Byte for fast pickup, delivery tracking, and order history.</p>

    <?php if ($errors): ?>
      <div class="alert alert-error" role="alert">
        <ul style="margin:0;padding-left:1.2rem;">
          <?php foreach ($errors as $err): ?>
            <li><?= e($err) ?></li>
          <?php endforeach; ?>
        </ul>
      </div>
    <?php endif; ?>

    <form method="post" action="register.php" data-validate>
      <?= csrf_field() ?>
      <div class="form-group">
        <label for="full_name">Full Name</label>
        <input id="full_name" type="text" name="full_name" class="form-control" value="<?= e($_POST['full_name'] ?? '') ?>" required minlength="2" maxlength="120">
      </div>
      <div class="form-group">
        <label for="email">Email Address</label>
        <input id="email" type="email" name="email" class="form-control" value="<?= e($_POST['email'] ?? '') ?>" required>
      </div>
      <div class="form-group">
        <label for="phone">Phone Number</label>
        <input id="phone" type="tel" name="phone" class="form-control" value="<?= e($_POST['phone'] ?? '') ?>" placeholder="012-3456789">
      </div>
      <div class="form-group">
        <label for="address">Default Campus / Delivery Address</label>
        <input id="address" type="text" name="address" class="form-control" value="<?= e($_POST['address'] ?? '') ?>" placeholder="Kolej Kediaman / Parit Raja">
      </div>
      <div class="form-group">
        <label for="password">Password (min 8 characters)</label>
        <input id="password" type="password" name="password" class="form-control" required minlength="8" autocomplete="new-password">
      </div>
      <div class="form-group">
        <label for="confirm_password">Confirm Password</label>
        <input id="confirm_password" type="password" name="confirm_password" class="form-control" required minlength="8" autocomplete="new-password">
      </div>
      <button type="submit" class="btn btn-primary" style="width:100%;">Create Account</button>
    </form>

    <p style="margin:1rem 0 0;font-size:0.92rem;">
      Already registered? <a href="login.php">Sign in here</a>.
    </p>
  </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
