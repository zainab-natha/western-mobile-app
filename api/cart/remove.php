<?php
/**
 * ============================================================
 * REMOVE FROM CART — api/cart/remove.php
 * Called by the trash icon button on cart.php
 * ============================================================
 */

session_start();
require_once __DIR__ . '/../../config/db.php';

if (empty($_SESSION['user_id']) || $_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../../cart.php');
    exit;
}

$userId = $_SESSION['user_id'];
$cartId = (int) ($_POST['cart_id'] ?? 0);

// Ownership check: only delete this row if it actually belongs to the
// logged-in user — otherwise someone could delete another user's cart
// item just by guessing an ID number in the request.
$stmt = $pdo->prepare("DELETE FROM cart_items WHERE id = :cart_id AND user_id = :user_id");
$stmt->execute(['cart_id' => $cartId, 'user_id' => $userId]);

header('Location: ../../cart.php');
exit;