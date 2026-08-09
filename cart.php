<?php
session_start();
require_once __DIR__ . '/config/db.php';

/**
 * ============================================================
 * CART PAGE — cart.php
 * Shows the logged-in user's real cart_items, joined with
 * products for name/price/image. Quantity +/- and remove
 * buttons submit to api/cart/update.php and api/cart/remove.php.
 * ============================================================
 */

// Cart is tied to a logged-in account, so send guests to sign in first
if (empty($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}
$userId = $_SESSION['user_id'];

// ---- Fetch cart items with product details + first image ----
$stmt = $pdo->prepare("
    SELECT ci.id AS cart_id, ci.quantity,
           p.id AS product_id, p.name, p.price, p.stock_quantity,
           b.name AS brand_name,
           (SELECT image_url FROM product_images WHERE product_id = p.id ORDER BY sort_order LIMIT 1) AS image_url
    FROM cart_items ci
    JOIN products p ON ci.product_id = p.id
    LEFT JOIN brands b ON p.brand_id = b.id
    WHERE ci.user_id = :user_id
    ORDER BY ci.created_at DESC
");
$stmt->execute(['user_id' => $userId]);
$cartItems = $stmt->fetchAll();

// ---- Get the current delivery fee from shop settings ----
$settings = $pdo->query("SELECT delivery_fee FROM shop_settings LIMIT 1")->fetch();
$deliveryFee = $cartItems ? (float) ($settings['delivery_fee'] ?? 0) : 0;

// ---- Calculate totals ----
$subtotal = 0;
foreach ($cartItems as $item) {
    $subtotal += $item['price'] * $item['quantity'];
}

// ---- Apply any coupon currently held in the session ----
$discount = 0;
$appliedCoupon = $_SESSION['applied_coupon'] ?? null;
if ($appliedCoupon) {
    if ($appliedCoupon['discount_type'] === 'percent') {
        $discount = $subtotal * ($appliedCoupon['discount_value'] / 100);
    } else {
        $discount = min($appliedCoupon['discount_value'], $subtotal); // never discount below 0
    }
}

$total = $subtotal + $deliveryFee - $discount;


function formatPrice($price)
{
    return 'Rs. ' . number_format($price, 0);
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Your Cart — Western Mobile</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link
        href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:opsz,wght@12..96,400;12..96,500;12..96,600;12..96,700;12..96,800&family=Inter:wght@400;500;600;700&family=IBM+Plex+Mono:wght@400;500;600&display=swap"
        rel="stylesheet">
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: { glacial: '#EBF1ED', tropical: '#B9CABE', wethersfield: '#81938A', siberian: '#50605A', carbon: '#2D2E2B', ink: '#121212' },
                    fontFamily: { display: ['"Bricolage Grotesque"', 'sans-serif'], body: ['Inter', 'sans-serif'], mono: ['"IBM Plex Mono"', 'monospace'] }
                }
            }
        }
    </script>
    <style>
        body {
            font-family: 'Inter', sans-serif;
            background: #EBF1ED;
        }

        .font-display {
            font-family: 'Bricolage Grotesque', sans-serif;
        }

        .nav-link {
            position: relative;
        }

        .nav-link::after {
            content: '';
            position: absolute;
            left: 0;
            bottom: -4px;
            width: 0;
            height: 1.5px;
            background: #50605A;
            transition: width .3s ease;
        }

        .nav-link:hover::after {
            width: 100%;
        }

        .btn-primary {
            transition: background .3s ease, transform .2s ease;
        }

        .btn-primary:hover {
            background: #3f4c47;
            transform: translateY(-1px);
        }

        ::selection {
            background: #B9CABE;
            color: #121212;
        }

        .qty-btn {
            transition: background .2s ease;
        }

        .qty-btn:hover {
            background: #EBF1ED;
        }
    </style>
</head>

<body class="text-carbon">

    <!-- ============ HEADER ============ -->
    <?php require_once __DIR__ . '/includes/header.php'; ?>

    <!-- ============ PAGE BANNER ============ -->
    <section class="max-w-7xl mx-auto px-6 lg:px-10 pt-10 pb-4">
        <p class="font-mono text-xs text-wethersfield"><a href="index.php" class="hover:text-siberian">Home</a> / <span
                class="text-siberian">Cart</span></p>
        <h1 class="font-display text-4xl font-bold text-ink mt-3">Your Cart</h1>
    </section>

    <?php if (empty($cartItems)): ?>

        <!-- ============ EMPTY CART ============ -->
        <section class="max-w-2xl mx-auto px-6 py-24 text-center">
            <svg class="w-16 h-16 text-tropical mx-auto" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                stroke-width="1.2">
                <path stroke-linecap="round" stroke-linejoin="round"
                    d="M2.25 3h1.386c.51 0 .955.343 1.087.835l.383 1.437M7.5 14.25a3 3 0 00-3 3h15.75m-12.75-3h11.218c1.121-2.3 1.87-4.706 2.281-7.183a1.51 1.51 0 00-1.484-1.767H5.106M7.5 14.25L5.106 5.272M6 20.25a.75.75 0 11-1.5 0 .75.75 0 011.5 0zm12.75 0a.75.75 0 11-1.5 0 .75.75 0 011.5 0z" />
            </svg>
            <h2 class="font-display text-2xl font-bold text-ink mt-6">Your cart is empty</h2>
            <p class="text-wethersfield text-sm mt-2">Add a phone or accessory to get started.</p>
            <a href="products.php"
                class="btn-primary inline-block mt-6 bg-siberian text-glacial px-7 py-3 rounded-full font-semibold text-sm">Browse
                Products</a>
        </section>

    <?php else: ?>

        <!-- ============ CART CONTENT ============ -->
        <section class="max-w-7xl mx-auto px-6 lg:px-10 pb-24">
            <div class="grid lg:grid-cols-[1fr_360px] gap-10">

                <!-- Cart items -->
                <div>
                    <div class="bg-white border border-tropical/50 rounded-2xl divide-y divide-tropical/40">
                        <?php foreach ($cartItems as $item): ?>
                            <?php $lineTotal = $item['price'] * $item['quantity']; ?>
                            <div class="flex flex-col sm:flex-row gap-5 p-6">
                                <div
                                    class="bg-glacial rounded-xl w-full sm:w-28 h-28 flex items-center justify-center shrink-0">
                                    <img src="<?= htmlspecialchars($item['image_url'] ?: 'https://images.unsplash.com/photo-1511707171634-5f897ff02aa9?q=80&w=300&auto=format&fit=crop') ?>"
                                        class="h-20 object-contain" alt="<?= htmlspecialchars($item['name']) ?>">
                                </div>
                                <div class="flex-1 flex flex-col sm:flex-row sm:items-center gap-4">
                                    <div class="flex-1">
                                        <p class="text-xs font-mono text-wethersfield">
                                            <?= htmlspecialchars($item['brand_name'] ?? '') ?></p>
                                        <p class="font-display font-semibold text-ink mt-0.5">
                                            <?= htmlspecialchars($item['name']) ?></p>
                                        <p class="text-xs text-wethersfield font-mono mt-1"><?= formatPrice($item['price']) ?>
                                            each</p>
                                    </div>

                                    <!-- Quantity form -->
                                    <form action="api/cart/update.php" method="POST"
                                        class="flex items-center border border-tropical rounded-full overflow-hidden w-fit">
                                        <input type="hidden" name="cart_id" value="<?= $item['cart_id'] ?>">
                                        <button type="submit" name="quantity" value="<?= $item['quantity'] - 1 ?>"
                                            class="qty-btn w-9 h-9 flex items-center justify-center text-lg">−</button>
                                        <span class="w-9 text-center font-mono text-sm"><?= $item['quantity'] ?></span>
                                        <button type="submit" name="quantity" value="<?= $item['quantity'] + 1 ?>"
                                            <?= $item['quantity'] >= $item['stock_quantity'] ? 'disabled' : '' ?>
                                            class="qty-btn w-9 h-9 flex items-center justify-center text-lg disabled:opacity-30">+</button>
                                    </form>

                                    <p class="font-display font-bold text-ink w-28 text-right"><?= formatPrice($lineTotal) ?>
                                    </p>

                                    <!-- Remove form -->
                                    <form action="api/cart/remove.php" method="POST">
                                        <input type="hidden" name="cart_id" value="<?= $item['cart_id'] ?>">
                                        <button type="submit" class="text-wethersfield hover:text-carbon">
                                            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                                                stroke-width="1.6">
                                                <path stroke-linecap="round" stroke-linejoin="round"
                                                    d="M14.74 9l-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 01-2.244 2.077H8.084a2.25 2.25 0 01-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 00-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 013.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 00-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 00-7.5 0" />
                                            </svg>
                                        </button>
                                    </form>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>

                    <a href="products.php" class="inline-flex items-center gap-2 text-sm font-semibold text-siberian mt-6">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5L3 12m0 0l7.5-7.5M3 12h18" />
                        </svg>
                        Continue Shopping
                    </a>
                </div>

                <!-- Order Summary -->
                <div>
                    <div class="bg-white border border-tropical/50 rounded-2xl p-7 sticky top-28">
                        <p class="font-display font-semibold text-lg text-ink mb-6">Order Summary</p>

                        <div class="mb-6">
                            <label class="text-xs font-mono uppercase tracking-widest text-wethersfield mb-2 block">Promo
                                Code</label>

                            <?php if (!empty($_SESSION['coupon_error'])): ?>
                                <p class="text-xs text-carbon bg-carbon/5 border border-carbon/20 rounded-lg px-3 py-2 mb-2">
                                    <?= htmlspecialchars($_SESSION['coupon_error']) ?></p>
                                <?php unset($_SESSION['coupon_error']); ?>
                            <?php endif; ?>
                            <?php if (!empty($_SESSION['coupon_success'])): ?>
                                <p
                                    class="text-xs text-siberian bg-siberian/10 border border-siberian/20 rounded-lg px-3 py-2 mb-2">
                                    <?= htmlspecialchars($_SESSION['coupon_success']) ?></p>
                                <?php unset($_SESSION['coupon_success']); ?>
                            <?php endif; ?>

                            <?php if ($appliedCoupon): ?>
                                <form action="api/coupons/remove.php" method="POST"
                                    class="flex items-center justify-between border border-siberian bg-siberian/5 rounded-full pl-4 pr-1.5 py-1.5">
                                    <input type="hidden" name="return_to" value="../../cart.php">
                                    <span
                                        class="text-sm font-mono font-semibold text-siberian"><?= htmlspecialchars($appliedCoupon['code']) ?></span>
                                    <button type="submit"
                                        class="text-xs font-mono text-wethersfield hover:text-carbon bg-white rounded-full px-3 py-1.5">Remove</button>
                                </form>
                            <?php else: ?>
                                <form action="api/coupons/apply.php" method="POST" class="flex gap-2">
                                    <input type="hidden" name="return_to" value="../../cart.php">
                                    <input type="text" name="code" placeholder="Enter code"
                                        class="flex-1 border border-tropical rounded-full px-4 py-2.5 text-sm focus:outline-none focus:border-siberian">
                                    <button type="submit"
                                        class="bg-carbon text-glacial px-5 rounded-full text-sm font-semibold hover:bg-ink transition-colors">Apply</button>
                                </form>
                            <?php endif; ?>
                        </div>

                        <div class="font-mono text-sm space-y-3 pb-5 border-b border-tropical/40">
                            <div class="flex justify-between"><span class="text-wethersfield">Subtotal
                                    (<?= count($cartItems) ?>
                                    item<?= count($cartItems) === 1 ? '' : 's' ?>)</span><span><?= formatPrice($subtotal) ?></span>
                            </div>
                            <div class="flex justify-between"><span
                                    class="text-wethersfield">Delivery</span><span><?= formatPrice($deliveryFee) ?></span>
                            </div>
                            <?php if ($discount > 0): ?>
                                <div class="flex justify-between"><span class="text-wethersfield">Discount</span><span
                                        class="text-siberian">− <?= formatPrice($discount) ?></span></div>
                            <?php endif; ?>
                        </div>

                        <div class="flex justify-between items-center py-5">
                            <p class="font-display font-semibold text-ink">Total</p>
                            <p class="font-display font-bold text-2xl text-ink"><?= formatPrice($total) ?></p>
                        </div>

                        <a href="checkout.php"
                            class="btn-primary block text-center bg-siberian text-glacial py-3.5 rounded-full font-semibold text-sm">Proceed
                            to Checkout</a>

                        <div class="mt-6 flex items-center gap-2 text-xs text-wethersfield font-mono">
                            <svg class="w-4 h-4 text-siberian" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                                stroke-width="1.6">
                                <path stroke-linecap="round" stroke-linejoin="round"
                                    d="M16.5 10.5V6.75a4.5 4.5 0 10-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 002.25-2.25v-6.75a2.25 2.25 0 00-2.25-2.25H6.75a2.25 2.25 0 00-2.25 2.25v6.75a2.25 2.25 0 002.25 2.25z" />
                            </svg>
                            Secure checkout, encrypted end to end
                        </div>
                    </div>
                </div>
            </div>
        </section>

    <?php endif; ?>

    <!-- ============ FOOTER ============ -->
    <footer class="bg-ink text-glacial pt-16 pb-8">
        <div class="max-w-7xl mx-auto px-6 lg:px-10 grid md:grid-cols-4 gap-10">
            <div>
                <p class="font-display font-bold text-xl">Western<span class="text-tropical">Mobile</span></p>
                <p class="text-sm text-wethersfield mt-4 leading-relaxed">Eravur's mobile phone &amp; accessories shop —
                    now online.</p>
            </div>
            <div>
                <p class="font-mono text-xs uppercase tracking-widest text-wethersfield mb-4">Shop</p>
                <ul class="space-y-2.5 text-sm">
                    <li><a href="products.php" class="hover:text-tropical">Smartphones</a></li>
                    <li><a href="products.php" class="hover:text-tropical">Accessories</a></li>
                    <li><a href="compare.php" class="hover:text-tropical">Compare Models</a></li>
                </ul>
            </div>
            <div>
                <p class="font-mono text-xs uppercase tracking-widest text-wethersfield mb-4">Account</p>
                <ul class="space-y-2.5 text-sm">
                    <li><a href="order-tracking.php" class="hover:text-tropical">Track Order</a></li>
                    <li><a href="cart.php" class="hover:text-tropical">My Cart</a></li>
                    <li><a href="contact.php" class="hover:text-tropical">Contact Us</a></li>
                    <li><a href="login.php" class="hover:text-tropical">Sign In</a></li>
                </ul>
            </div>
            <div>
                <p class="font-mono text-xs uppercase tracking-widest text-wethersfield mb-4">Visit Us</p>
                <p class="text-sm text-wethersfield leading-relaxed">Western Mobile Shop<br>Eravur, Sri Lanka</p>
            </div>
        </div>
        <div
            class="max-w-7xl mx-auto px-6 lg:px-10 mt-12 pt-6 border-t border-white/10 text-xs text-wethersfield font-mono flex flex-wrap justify-between gap-2">
            <span>© 2026 Western Mobile Shop, Eravur</span>
            <span>Smart Mobile Management System — SEU/IS/21/MIT/084</span>
        </div>
    </footer>

</body>

</html>