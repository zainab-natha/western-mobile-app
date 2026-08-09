<?php
/**
 * ============================================================
 * UPDATE CART QUANTITY — api/cart/update.php
 * Called by the +/- quantity buttons on cart.php
 * ============================================================
 */

session_start();
require_once __DIR__ . '/../../config/db.php';

if (empty($_SESSION['user_id']) || $_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../../cart.php');
    exit;
}

$userId    = $_SESSION['user_id'];
$cartId    = (int) ($_POST['cart_id'] ?? 0);
$quantity  = (int) ($_POST['quantity'] ?? 1);

// ---- Make sure this cart row actually belongs to the logged-in user ----
// (prevents someone editing another user's cart by guessing IDs)
$stmt = $pdo->prepare("
    SELECT ci.id, p.stock_quantity
    FROM cart_items ci
    JOIN products p ON ci.product_id = p.id
    WHERE ci.id = :cart_id AND ci.user_id = :user_id
");
$stmt->execute(['cart_id' => $cartId, 'user_id' => $userId]);
$item = $stmt->fetch();

if ($item) {
    if ($quantity <= 0) {
        // Treat "0 or less" as removing the item
        $stmt = $pdo->prepare("DELETE FROM cart_items WHERE id = :id");
        $stmt->execute(['id' => $cartId]);
    } else {
        // Never let the quantity exceed what's actually in stock
        $safeQty = min($quantity, $item['stock_quantity']);
        $stmt = $pdo->prepare("UPDATE cart_items SET quantity = :qty WHERE id = :id");
        $stmt->execute(['qty' => $safeQty, 'id' => $cartId]);
    }
}

header('Location: ../../cart.php');
exit;