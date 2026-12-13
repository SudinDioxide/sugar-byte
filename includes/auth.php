<?php
/**
 * Session, Authentication, Flash Messages, and Cart Helpers — Sugar Byte
 */

declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

function current_user(): ?array
{
    return $_SESSION['user'] ?? null;
}

function is_logged_in(): bool
{
    return isset($_SESSION['user']['user_id']);
}

function is_admin(): bool
{
    return is_logged_in() && ($_SESSION['user']['role'] ?? '') === 'admin';
}

function login_user(array $user): void
{
    session_regenerate_id(true);
    $_SESSION['user'] = [
        'user_id'   => (int) $user['user_id'],
        'full_name' => $user['full_name'],
        'email'     => $user['email'],
        'phone'     => $user['phone'] ?? '',
        'address'   => $user['address'] ?? '',
        'role'      => $user['role'],
    ];
}

function logout_user(): void
{
    unset($_SESSION['user']);
    session_regenerate_id(true);
}

function require_login(string $redirectTo = 'login.php'): void
{
    if (!is_logged_in()) {
        set_flash('warning', 'Please sign in to continue.');
        redirect($redirectTo);
    }
}

function require_admin(): void
{
    if (!is_logged_in()) {
        set_flash('warning', 'Admin sign-in is required.');
        redirect('login.php');
    }
    if (!is_admin()) {
        set_flash('error', 'Access denied: Administrator privileges required.');
        redirect('index.php');
    }
}

function set_flash(string $type, string $message): void
{
    $_SESSION['flash'] = [
        'type'    => $type,
        'message' => $message,
    ];
}

function get_flash(): ?array
{
    if (!isset($_SESSION['flash'])) {
        return null;
    }
    $flash = $_SESSION['flash'];
    unset($_SESSION['flash']);
    return $flash;
}

/* ==========================================================================
   Session-Backed Cart Helpers
   ========================================================================== */

function get_cart(): array
{
    return $_SESSION['cart'] ?? [];
}

function get_cart_count(): int
{
    $count = 0;
    foreach (get_cart() as $item) {
        $count += (int) ($item['quantity'] ?? 0);
    }
    return $count;
}

function get_cart_subtotal(): float
{
    $total = 0.0;
    foreach (get_cart() as $item) {
        $total += (float) $item['unit_price'] * (int) $item['quantity'];
    }
    return round($total, 2);
}

function add_to_cart(array $product, string $selectedOption, int $quantity): void
{
    $productId = (int) $product['product_id'];
    $quantity = max(1, min($quantity, (int) $product['stock_qty']));
    $unitPrice = (float) $product['price'] + option_price_delta($selectedOption);
    $key = $productId . '|' . $selectedOption;

    if (!isset($_SESSION['cart'])) {
        $_SESSION['cart'] = [];
    }

    if (isset($_SESSION['cart'][$key])) {
        $newQty = $_SESSION['cart'][$key]['quantity'] + $quantity;
        $_SESSION['cart'][$key]['quantity'] = min($newQty, (int) $product['stock_qty']);
    } else {
        $_SESSION['cart'][$key] = [
            'cart_key'        => $key,
            'product_id'      => $productId,
            'name'            => $product['name'],
            'image_path'      => $product['image_path'],
            'selected_option' => $selectedOption,
            'unit_price'      => round($unitPrice, 2),
            'quantity'        => $quantity,
            'max_stock'       => (int) $product['stock_qty'],
        ];
    }
}

function update_cart_item(string $cartKey, int $quantity): void
{
    if (!isset($_SESSION['cart'][$cartKey])) {
        return;
    }
    if ($quantity <= 0) {
        unset($_SESSION['cart'][$cartKey]);
        return;
    }
    $max = (int) ($_SESSION['cart'][$cartKey]['max_stock'] ?? 99);
    $_SESSION['cart'][$cartKey]['quantity'] = min($quantity, max(1, $max));
}

function remove_cart_item(string $cartKey): void
{
    unset($_SESSION['cart'][$cartKey]);
}

function clear_cart(): void
{
    unset($_SESSION['cart']);
}
