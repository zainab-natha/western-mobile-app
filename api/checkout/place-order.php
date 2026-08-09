<?php
/**
 * ============================================================
 * PLACE ORDER — api/checkout/place-order.php
 * The most important write-operation in the whole system.
 *
 * On success this creates rows in FOUR tables:
 *   1. addresses           (the delivery address for this order)
 *   2. orders              (the order itself)
 *   3. order_items         (one row per product in the cart)
 *   4. order_status_history (the first "Pending" status entry)
 * ...then empties the user's cart_items.
 *
 * All four writes happen inside a single database TRANSACTION.
 * If anything fails partway through (e.g. the server crashes after
 * creating the order but before creating order_items), the whole
 * transaction rolls back — so we never end up with a half-created,
 * broken order sitting in the database.
 * ============================================================
 */

session_start();
require_once __DIR__ . '/../../config/db.php';

if (empty($_SESSION['user_id'])) {
    header('Location: ../../login.php');
    exit;
}
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../../checkout.php');
    exit;
}

$userId = $_SESSION['user_id'];

// ---- 1. Collect and validate the submitted form data ----
$fullName       = trim($_POST['full_name'] ?? '');
$phone          = trim($_POST['phone'] ?? '');
$street         = trim($_POST['street'] ?? '');
$city           = trim($_POST['city'] ?? '');
$district       = trim($_POST['district'] ?? '');
$deliveryMethod = $_POST['delivery_method'] ?? 'Home Delivery';
$paymentMethod  = $_POST['payment_method'] ?? 'Cash on Delivery';

if ($fullName === '' || $phone === '' || $street === '' || $city === '') {
    $_SESSION['checkout_error'] = 'Please fill in all required delivery details.';
    header('Location: ../../checkout.php');
    exit;
}

// ---- 2. Re-fetch the cart from the database ----
// We never trust prices sent from the browser — always recalculate
// from the real product prices stored server-side, otherwise someone
// could tamper with the checkout form and pay less than the real price.
$stmt = $pdo->prepare("
    SELECT ci.id AS cart_id, ci.quantity, p.id AS product_id, p.price, p.stock_quantity
    FROM cart_items ci
    JOIN products p ON ci.product_id = p.id
    WHERE ci.user_id = :user_id
");
$stmt->execute(['user_id' => $userId]);
$cartItems = $stmt->fetchAll();

if (empty($cartItems)) {
    header('Location: ../../cart.php');
    exit;
}

// ---- 3. Make sure nothing went out of stock since it was added to cart ----
foreach ($cartItems as $item) {
    if ($item['quantity'] > $item['stock_quantity']) {
        $_SESSION['checkout_error'] = 'One of your items no longer has enough stock. Please review your cart.';
        header('Location: ../../cart.php');
        exit;
    }
}

// ---- 4. Get the current delivery fee from shop settings ----
$settings    = $pdo->query("SELECT delivery_fee FROM shop_settings LIMIT 1")->fetch();
$deliveryFee = ($deliveryMethod === 'Store Pickup') ? 0 : (float)($settings['delivery_fee'] ?? 500);

$subtotal = 0;
foreach ($cartItems as $item) {
    $subtotal += $item['price'] * $item['quantity'];
}

// ---- Re-validate the coupon server-side too — never trust that the
// session's applied_coupon is still valid without checking again ----
$discount = 0;
$couponId = null;
$appliedCoupon = $_SESSION['applied_coupon'] ?? null;
if ($appliedCoupon) {
    $stmt = $pdo->prepare("
        SELECT * FROM coupons WHERE id = :id AND is_active = 1
        AND (expires_at IS NULL OR expires_at >= CURDATE())
        AND :subtotal >= min_order_amount
    ");
    $stmt->execute(['id' => $appliedCoupon['id'], 'subtotal' => $subtotal]);
    $coupon = $stmt->fetch();

    if ($coupon) {
        $discount = $coupon['discount_type'] === 'percent'
            ? $subtotal * ($coupon['discount_value'] / 100)
            : min($coupon['discount_value'], $subtotal);
        $couponId = $coupon['id'];
    }
    // If the coupon is no longer valid (e.g. expired between adding to
    // cart and checking out), it's silently dropped rather than blocking
    // the whole order — the customer just pays full price instead.
}

$total = $subtotal + $deliveryFee - $discount;

// ---- 5. Everything below runs as ONE transaction ----
try {
    $pdo->beginTransaction();

    // 5a. Save the delivery address
    $stmt = $pdo->prepare("
        INSERT INTO addresses (user_id, full_name, phone, street, city, district)
        VALUES (:user_id, :full_name, :phone, :street, :city, :district)
    ");
    $stmt->execute([
        'user_id'   => $userId,
        'full_name' => $fullName,
        'phone'     => $phone,
        'street'    => $street,
        'city'      => $city,
        'district'  => $district,
    ]);
    $addressId = $pdo->lastInsertId();

    // 5b. Generate a human-readable order number, e.g. WM-20260706-0001
    $orderNumber = 'WM-' . date('Ymd') . '-' . str_pad(random_int(1, 9999), 4, '0', STR_PAD_LEFT);

    // 5c. Create the order
    $stmt = $pdo->prepare("
        INSERT INTO orders (order_number, user_id, address_id, coupon_id, subtotal, delivery_fee, discount, total, payment_method, delivery_method, current_status)
        VALUES (:order_number, :user_id, :address_id, :coupon_id, :subtotal, :delivery_fee, :discount, :total, :payment_method, :delivery_method, 'Pending')
    ");
    $stmt->execute([
        'order_number'    => $orderNumber,
        'user_id'         => $userId,
        'address_id'      => $addressId,
        'coupon_id'       => $couponId,
        'subtotal'        => $subtotal,
        'delivery_fee'    => $deliveryFee,
        'discount'        => $discount,
        'total'           => $total,
        'payment_method'  => $paymentMethod,
        'delivery_method' => $deliveryMethod,
    ]);
    $orderId = $pdo->lastInsertId();

    // 5d. Create one order_items row per product, and reduce stock
    $itemStmt  = $pdo->prepare("
        INSERT INTO order_items (order_id, product_id, quantity, price_at_purchase)
        VALUES (:order_id, :product_id, :quantity, :price)
    ");
    $stockStmt = $pdo->prepare("
        UPDATE products SET stock_quantity = stock_quantity - :qty WHERE id = :product_id
    ");
    foreach ($cartItems as $item) {
        $itemStmt->execute([
            'order_id'   => $orderId,
            'product_id' => $item['product_id'],
            'quantity'   => $item['quantity'],
            'price'      => $item['price'],
        ]);
        $stockStmt->execute([
            'qty'        => $item['quantity'],
            'product_id' => $item['product_id'],
        ]);
    }

    // 5e. Record the first status history entry
    $stmt = $pdo->prepare("
        INSERT INTO order_status_history (order_id, status, changed_by)
        VALUES (:order_id, 'Pending', :user_id)
    ");
    $stmt->execute(['order_id' => $orderId, 'user_id' => $userId]);

    // 5f. Empty the cart now that the order has been placed
    $stmt = $pdo->prepare("DELETE FROM cart_items WHERE user_id = :user_id");
    $stmt->execute(['user_id' => $userId]);

    // Everything worked — save all the changes permanently
    $pdo->commit();

    // The coupon has now been permanently recorded on the order itself
    // (via coupon_id), so it no longer needs to live in the session
    unset($_SESSION['applied_coupon']);

} catch (Exception $e) {
    // Something went wrong — undo every change made in this transaction
    $pdo->rollBack();
    $_SESSION['checkout_error'] = 'Something went wrong placing your order. Please try again.';
    header('Location: ../../checkout.php');
    exit;
}

// ---- 6. Send the customer to the order tracking page for their new order ----
header('Location: ../../order-tracking.php?order=' . urlencode($orderNumber));
exit;