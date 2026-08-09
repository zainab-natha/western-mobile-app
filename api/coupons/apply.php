<?php
/**
 * ============================================================
 * APPLY COUPON — api/coupons/apply.php
 * Validates a promo code and, if valid, stores it in the
 * SESSION (not the database) as "the coupon currently applied
 * to this shopping session". It only gets written to the
 * database once an order is actually placed (see place-order.php),
 * at which point it's attached permanently to that order.
 * ============================================================
 */

session_start();
require_once __DIR__ . '/../../config/db.php';

if (empty($_SESSION['user_id'])) {
    header('Location: ../../login.php');
    exit;
}
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../../cart.php');
    exit;
}

$code = trim($_POST['code'] ?? '');
$returnTo = $_POST['return_to'] ?? '../../cart.php';

if ($code === '') {
    header('Location: ' . $returnTo);
    exit;
}

// ---- Look up the coupon ----
$stmt = $pdo->prepare("
    SELECT * FROM coupons
    WHERE code = :code AND is_active = 1
    AND (expires_at IS NULL OR expires_at >= CURDATE())
");
$stmt->execute(['code' => $code]);
$coupon = $stmt->fetch();

if (!$coupon) {
    $_SESSION['coupon_error'] = 'That promo code is invalid or has expired.';
    header('Location: ' . $returnTo);
    exit;
}

// ---- Check the cart meets the coupon's minimum order amount ----
$stmt = $pdo->prepare("
    SELECT COALESCE(SUM(p.price * ci.quantity), 0) AS subtotal
    FROM cart_items ci JOIN products p ON ci.product_id = p.id
    WHERE ci.user_id = :user_id
");
$stmt->execute(['user_id' => $_SESSION['user_id']]);
$subtotal = (float) $stmt->fetchColumn();

if ($subtotal < $coupon['min_order_amount']) {
    $_SESSION['coupon_error'] = 'Your cart total needs to be at least Rs. '
        . number_format($coupon['min_order_amount'], 0) . ' to use this code.';
    header('Location: ' . $returnTo);
    exit;
}

// ---- Store the applied coupon in the session ----
$_SESSION['applied_coupon'] = [
    'id' => $coupon['id'],
    'code' => $coupon['code'],
    'discount_type' => $coupon['discount_type'],
    'discount_value' => $coupon['discount_value'],
];
$_SESSION['coupon_success'] = "Promo code \"{$coupon['code']}\" applied.";

header('Location: ' . $returnTo);
exit;