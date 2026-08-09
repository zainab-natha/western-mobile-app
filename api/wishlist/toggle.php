<?php
/**
 * ============================================================
 * TOGGLE WISHLIST — api/wishlist/toggle.php
 * One endpoint handles both adding AND removing: if the product
 * is already in the user's wishlist, this removes it; otherwise
 * it adds it. Redirects back to wherever the request came from.
 * ============================================================
 */

session_start();
require_once __DIR__ . '/../../config/db.php';

if (empty($_SESSION['user_id'])) {
    header('Location: ../../login.php');
    exit;
}
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../../products.php');
    exit;
}

$userId    = $_SESSION['user_id'];
$productId = (int) ($_POST['product_id'] ?? 0);
$returnTo  = $_POST['return_to'] ?? '../../products.php';

if ($productId > 0) {
    $stmt = $pdo->prepare("SELECT id FROM wishlist WHERE user_id = :user_id AND product_id = :product_id");
    $stmt->execute(['user_id' => $userId, 'product_id' => $productId]);
    $existing = $stmt->fetch();

    if ($existing) {
        $pdo->prepare("DELETE FROM wishlist WHERE id = :id")->execute(['id' => $existing['id']]);
    } else {
        $pdo->prepare("INSERT INTO wishlist (user_id, product_id) VALUES (:user_id, :product_id)")
            ->execute(['user_id' => $userId, 'product_id' => $productId]);
    }
}

header('Location: ' . $returnTo);
exit;