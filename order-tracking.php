<?php
session_start();
require_once __DIR__ . '/config/db.php';

/**
 * ============================================================
 * ORDER TRACKING + ORDER HISTORY — order-tracking.php
 *
 * Two ways to reach this page:
 *   1. order-tracking.php?order=WM-20260706-0192  → shows that
 *      specific order's live status stepper (this is where
 *      place-order.php redirects right after checkout)
 *   2. order-tracking.php (no ?order=)  → just shows the
 *      logged-in user's full order history table
 * ============================================================
 */

if (empty($_SESSION['user_id'])) {
    // Store a message to show on login page
    $_SESSION['login_required_message'] = 'Please sign in to view your orders.';
    header('Location: login.php');
    exit;
}

$userId = $_SESSION['user_id'];

function formatPrice($price)
{
    return 'Rs. ' . number_format($price, 0);
}

$statusSteps = ['Pending', 'Processing', 'Shipped', 'Delivered'];

$statusBadgeClass = [
    'Pending' => 'bg-wethersfield/10 text-wethersfield',
    'Processing' => 'bg-siberian/10 text-siberian',
    'Shipped' => 'bg-carbon/10 text-carbon',
    'Delivered' => 'bg-siberian text-glacial',
    'Cancelled' => 'bg-wethersfield/20 text-carbon',
];

// ---- 1. If a specific order number was requested, load its full detail ----
$activeOrder = null;
$orderItems = [];

$requestedOrderNumber = $_GET['order'] ?? null;
if ($requestedOrderNumber) {
    $stmt = $pdo->prepare("
        SELECT o.*, a.full_name, a.phone, a.street, a.city, a.district
        FROM orders o
        LEFT JOIN addresses a ON o.address_id = a.id
        WHERE o.order_number = :order_number AND o.user_id = :user_id
    ");
    $stmt->execute(['order_number' => $requestedOrderNumber, 'user_id' => $userId]);
    $activeOrder = $stmt->fetch();

    if ($activeOrder) {
        $stmt = $pdo->prepare("
            SELECT oi.quantity, oi.price_at_purchase, p.name,
                   (SELECT image_url FROM product_images WHERE product_id = p.id ORDER BY sort_order LIMIT 1) AS image_url
            FROM order_items oi
            JOIN products p ON oi.product_id = p.id
            WHERE oi.order_id = :order_id
        ");
        $stmt->execute(['order_id' => $activeOrder['id']]);
        $orderItems = $stmt->fetchAll();
    }
}

// ---- 2. Always load the user's full order history ----
$stmt = $pdo->prepare("
    SELECT o.order_number, o.created_at, o.total, o.current_status,
           (SELECT COUNT(*) FROM order_items WHERE order_id = o.id) AS item_count
    FROM orders o
    WHERE o.user_id = :user_id
    ORDER BY o.created_at DESC
");
$stmt->execute(['user_id' => $userId]);
$orderHistory = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Track Order — Western Mobile</title>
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
        html {
            scroll-behavior: smooth;
        }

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

        .track-step {
            position: relative;
        }

        .track-dot {
            width: 40px;
            height: 40px;
            z-index: 10;
        }

        .track-fill {
            position: absolute;
            top: 20px;
            left: 20px;
            right: 20px;
            height: 3px;
            background: #B9CABE;
            z-index: 0;
        }

        .track-fill-done {
            position: absolute;
            top: 20px;
            left: 20px;
            height: 3px;
            background: #50605A;
            z-index: 1;
        }

        .status-badge {
            font-family: 'IBM Plex Mono', monospace;
        }

        tr:hover .row-hover {
            background: #EBF1ED;
        }
    </style>
</head>

<body class="text-carbon">

    <!-- ============ HEADER ============ -->
    <?php require_once __DIR__ . '/includes/header.php'; ?>

    <!-- ============ PAGE BANNER ============ -->
    <section class="bg-carbon text-glacial py-12">
        <div class="max-w-7xl mx-auto px-6 lg:px-10">
            <p class="font-mono text-xs text-wethersfield"><a href="index.php" class="hover:text-tropical">Home</a> /
                <span class="text-tropical">Track Order</span></p>
            <?php if ($activeOrder): ?>
                <h1 class="font-display text-4xl font-bold mt-3">Order Confirmed 🎉</h1>
                <p class="text-wethersfield mt-2 text-sm">Thank you — your order has been placed and Western Mobile Shop has
                    been notified.</p>
            <?php else: ?>
                <h1 class="font-display text-4xl font-bold mt-3">Your Orders</h1>
                <p class="text-wethersfield mt-2 text-sm">Track a recent order or browse your full order history below.</p>
            <?php endif; ?>
        </div>
    </section>

    <?php if ($activeOrder):
        $currentIndex = array_search($activeOrder['current_status'], $statusSteps);
        // Cancelled orders don't map onto the 4-step stepper — handled separately below
        $isCancelled = $activeOrder['current_status'] === 'Cancelled';
        $progressPercent = $isCancelled ? 0 : ($currentIndex / (count($statusSteps) - 1)) * 100;
        ?>
        <!-- ============ ACTIVE ORDER TRACKING ============ -->
        <section class="max-w-4xl mx-auto px-6 lg:px-10 py-14">
            <div class="bg-white border border-tropical/50 rounded-3xl p-8">

                <div class="flex flex-wrap items-center justify-between gap-3 mb-10">
                    <div>
                        <p class="text-xs font-mono text-wethersfield uppercase tracking-widest">Order Number</p>
                        <p class="font-display font-bold text-xl text-ink mt-1">
                            #<?= htmlspecialchars($activeOrder['order_number']) ?></p>
                    </div>
                    <div class="text-right">
                        <p class="text-xs font-mono text-wethersfield uppercase tracking-widest">Placed On</p>
                        <p class="font-mono text-sm text-ink mt-1">
                            <?= date('d F Y, g:i A', strtotime($activeOrder['created_at'])) ?></p>
                    </div>
                </div>

                <?php if ($isCancelled): ?>
                    <div class="bg-wethersfield/10 border border-wethersfield/30 rounded-2xl p-6 text-center mb-8">
                        <p class="font-display font-semibold text-ink">This order was cancelled</p>
                        <p class="text-sm text-wethersfield mt-1">Contact the shop if you believe this is a mistake.</p>
                    </div>
                <?php else: ?>
                    <!-- Stepper -->
                    <div class="flex justify-between relative px-4 mb-12">
                        <div class="track-fill"></div>
                        <div class="track-fill-done"
                            style="width: calc(<?= $progressPercent ?>% - <?= $progressPercent > 0 ? 0 : 0 ?>px);"></div>

                        <?php foreach ($statusSteps as $i => $step):
                            $done = $i <= $currentIndex; ?>
                            <div class="track-step flex flex-col items-center gap-3">
                                <div
                                    class="track-dot rounded-full flex items-center justify-center <?= $done ? 'bg-siberian text-glacial' : 'bg-tropical/40 text-wethersfield border-2 border-tropical' ?>">
                                    <?php if ($done): ?>
                                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5" />
                                        </svg>
                                    <?php else: ?>
                                        <span class="font-mono text-sm"><?= $i + 1 ?></span>
                                    <?php endif; ?>
                                </div>
                                <div class="text-center">
                                    <p class="font-display font-semibold text-sm <?= $done ? 'text-ink' : 'text-wethersfield' ?>">
                                        <?= $step ?></p>
                                    <p class="text-xs text-wethersfield font-mono mt-0.5">
                                        <?= $i === $currentIndex ? 'In progress' : ($done ? 'Done' : 'Pending') ?></p>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>

                <!-- Order details grid -->
                <div class="grid sm:grid-cols-3 gap-6 pt-8 border-t border-tropical/40">
                    <div>
                        <p class="text-xs font-mono uppercase tracking-widest text-wethersfield mb-2">Delivery Address</p>
                        <p class="text-sm text-ink leading-relaxed">
                            <?= htmlspecialchars($activeOrder['full_name']) ?><br>
                            <?= htmlspecialchars($activeOrder['street']) ?><br>
                            <?= htmlspecialchars($activeOrder['city']) ?>, <?= htmlspecialchars($activeOrder['district']) ?>
                        </p>
                    </div>
                    <div>
                        <p class="text-xs font-mono uppercase tracking-widest text-wethersfield mb-2">Payment Method</p>
                        <p class="text-sm text-ink"><?= htmlspecialchars($activeOrder['payment_method']) ?></p>
                        <p class="text-xs font-mono text-wethersfield mt-1">Total: <?= formatPrice($activeOrder['total']) ?>
                        </p>
                    </div>
                    <div>
                        <p class="text-xs font-mono uppercase tracking-widest text-wethersfield mb-2">Delivery Method</p>
                        <p class="text-sm text-ink"><?= htmlspecialchars($activeOrder['delivery_method']) ?></p>
                    </div>
                </div>

                <!-- Items -->
                <div class="mt-8 pt-8 border-t border-tropical/40 space-y-4">
                    <?php foreach ($orderItems as $item): ?>
                        <div class="flex gap-3 items-center">
                            <img src="<?= htmlspecialchars($item['image_url'] ?: 'https://images.unsplash.com/photo-1511707171634-5f897ff02aa9?q=80&w=150&auto=format&fit=crop') ?>"
                                class="w-14 h-14 rounded-lg object-contain bg-glacial p-1">
                            <div class="flex-1">
                                <p class="text-sm font-medium text-ink"><?= htmlspecialchars($item['name']) ?></p>
                                <p class="text-xs text-wethersfield font-mono">Qty <?= $item['quantity'] ?></p>
                            </div>
                            <p class="font-mono text-sm"><?= formatPrice($item['price_at_purchase'] * $item['quantity']) ?></p>
                        </div>
                    <?php endforeach; ?>
                </div>

                <div class="flex flex-wrap gap-4 mt-8 pt-8 border-t border-tropical/40">
                    <a href="products.php"
                        class="btn-primary bg-siberian text-glacial px-6 py-3 rounded-full font-semibold text-sm">Continue
                        Shopping</a>
                    <button
                        class="border border-wethersfield/50 px-6 py-3 rounded-full font-semibold text-sm hover:border-siberian transition-colors">Need
                        Help? Contact Shop</button>
                </div>
            </div>
        </section>
    <?php endif; ?>

    <!-- ============ ORDER HISTORY ============ -->
    <section class="bg-white py-16">
        <div class="max-w-6xl mx-auto px-6 lg:px-10">
            <p class="font-mono text-xs tracking-[0.25em] text-siberian uppercase mb-3">Your Account</p>
            <h2 class="font-display text-3xl font-bold text-ink mb-8">Order History</h2>

            <?php if (empty($orderHistory)): ?>
                <div class="border border-tropical/50 rounded-2xl p-12 text-center">
                    <p class="font-display font-semibold text-ink">You haven't placed any orders yet</p>
                    <a href="products.php"
                        class="inline-block mt-4 text-sm font-semibold text-siberian hover:underline">Start shopping →</a>
                </div>
            <?php else: ?>
                <div class="overflow-x-auto border border-tropical/50 rounded-2xl">
                    <table class="w-full text-sm min-w-[600px]">
                        <thead>
                            <tr class="bg-glacial text-left font-mono text-xs uppercase tracking-widest text-wethersfield">
                                <th class="px-6 py-4">Order #</th>
                                <th class="px-6 py-4">Date</th>
                                <th class="px-6 py-4">Items</th>
                                <th class="px-6 py-4">Total</th>
                                <th class="px-6 py-4">Status</th>
                                <th class="px-6 py-4"></th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-tropical/40">
                            <?php foreach ($orderHistory as $order): ?>
                                <tr>
                                    <td class="row-hover px-6 py-4 font-mono text-ink font-medium">
                                        #<?= htmlspecialchars($order['order_number']) ?></td>
                                    <td class="row-hover px-6 py-4 font-mono text-wethersfield">
                                        <?= date('d M Y', strtotime($order['created_at'])) ?></td>
                                    <td class="row-hover px-6 py-4"><?= $order['item_count'] ?>
                                        item<?= $order['item_count'] == 1 ? '' : 's' ?></td>
                                    <td class="row-hover px-6 py-4 font-mono"><?= formatPrice($order['total']) ?></td>
                                    <td class="row-hover px-6 py-4">
                                        <span
                                            class="status-badge <?= $statusBadgeClass[$order['current_status']] ?? 'bg-wethersfield/10 text-wethersfield' ?> text-xs px-3 py-1.5 rounded-full"><?= htmlspecialchars($order['current_status']) ?></span>
                                    </td>
                                    <td class="row-hover px-6 py-4"><a
                                            href="order-tracking.php?order=<?= urlencode($order['order_number']) ?>"
                                            class="text-siberian font-semibold hover:underline">View</a></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </section>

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