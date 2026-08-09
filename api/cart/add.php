<?php
/**
 * ============================================================
 * ADD TO CART — api/cart/add.php
 * Called by the "+" button on product cards and the product
 * detail page's "Add to Cart" button.
 * ============================================================
 */

session_start();
require_once __DIR__ . '/../../config/db.php';

// Must be logged in to have a cart tied to their account
if (empty($_SESSION['user_id'])) {
    header('Location: ../../login.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../../products.php');
    exit;
}

$userId = $_SESSION['user_id'];
$productId = (int) ($_POST['product_id'] ?? 0);
$quantity = max(1, (int) ($_POST['quantity'] ?? 1));

if ($productId <= 0) {
    header('Location: ../../products.php');
    exit;
}

// ---- Make sure the product actually exists and has stock ----
$stmt = $pdo->prepare("SELECT id, stock_quantity FROM products WHERE id = :id AND is_published = 1");
$stmt->execute(['id' => $productId]);
$product = $stmt->fetch();

if (!$product || $product['stock_quantity'] <= 0) {
    $_SESSION['cart_error'] = 'Sorry, this product is currently out of stock.';
    header('Location: ../../products.php');
    exit;
}

// ---- Check if this product is already in the user's cart ----
$stmt = $pdo->prepare("SELECT id, quantity FROM cart_items WHERE user_id = :user_id AND product_id = :product_id");
$stmt->execute(['user_id' => $userId, 'product_id' => $productId]);
$existing = $stmt->fetch();

if ($existing) {
    // Already in cart — just increase the quantity
    $newQty = min($product['stock_quantity'], $existing['quantity'] + $quantity);
    $stmt = $pdo->prepare("UPDATE cart_items SET quantity = :qty WHERE id = :id");
    $stmt->execute(['qty' => $newQty, 'id' => $existing['id']]);
} else {
    // New cart item
    $stmt = $pdo->prepare("
        INSERT INTO cart_items (user_id, product_id, quantity)
        VALUES (:user_id, :product_id, :quantity)
    ");
    $stmt->execute([
        'user_id' => $userId,
        'product_id' => $productId,
        'quantity' => min($product['stock_quantity'], $quantity),
    ]);
}

// ---- Send the shopper to the cart so they see it was added ----
header('Location: ../../cart.php');
exit;