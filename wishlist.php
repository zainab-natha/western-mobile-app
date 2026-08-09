<?php
session_start();
require_once __DIR__ . '/config/db.php';

if (empty($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}
$userId = $_SESSION['user_id'];

$stmt = $pdo->prepare("
    SELECT w.id AS wishlist_id, p.id AS product_id, p.name, p.price, p.stock_quantity,
           b.name AS brand_name,
           (SELECT image_url FROM product_images WHERE product_id = p.id ORDER BY sort_order LIMIT 1) AS image_url
    FROM wishlist w
    JOIN products p ON w.product_id = p.id
    LEFT JOIN brands b ON p.brand_id = b.id
    WHERE w.user_id = :user_id
    ORDER BY w.created_at DESC
");
$stmt->execute(['user_id' => $userId]);
$items = $stmt->fetchAll();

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
    <title>Your Wishlist — Western Mobile</title>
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

        .card-hover {
            transition: transform .3s ease, box-shadow .3s ease;
        }

        .card-hover:hover {
            transform: translateY(-4px);
            box-shadow: 0 16px 32px -10px rgba(18, 18, 18, 0.15);
        }
    </style>
</head>

<body class="text-carbon">

    <!-- ============ HEADER ============ -->
    <?php require_once __DIR__ . '/includes/header.php'; ?>

    <!-- ============ PAGE BANNER ============ -->
    <section class="max-w-7xl mx-auto px-6 lg:px-10 pt-10 pb-4">
        <p class="font-mono text-xs text-wethersfield"><a href="index.php" class="hover:text-siberian">Home</a> / <span
                class="text-siberian">Wishlist</span></p>
        <h1 class="font-display text-4xl font-bold text-ink mt-3">Your Wishlist</h1>
        <p class="text-wethersfield mt-2 text-sm"><?= count($items) ?> item<?= count($items) === 1 ? '' : 's' ?> saved
        </p>
    </section>

    <?php if (empty($items)): ?>
        <section class="max-w-2xl mx-auto px-6 py-24 text-center">
            <svg class="w-16 h-16 text-tropical mx-auto" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                stroke-width="1.2">
                <path stroke-linecap="round" stroke-linejoin="round"
                    d="M21 8.25c0-2.485-2.099-4.5-4.688-4.5-1.935 0-3.597 1.126-4.312 2.733-.715-1.607-2.377-2.733-4.313-2.733C5.1 3.75 3 5.765 3 8.25c0 7.22 9 12 9 12s9-4.78 9-12z" />
            </svg>
            <h2 class="font-display text-2xl font-bold text-ink mt-6">Your wishlist is empty</h2>
            <p class="text-wethersfield text-sm mt-2">Tap the heart icon on any product to save it here.</p>
            <a href="products.php"
                class="btn-primary inline-block mt-6 bg-siberian text-glacial px-7 py-3 rounded-full font-semibold text-sm">Browse
                Products</a>
        </section>
    <?php else: ?>
        <section class="max-w-7xl mx-auto px-6 lg:px-10 pb-24">
            <div class="grid sm:grid-cols-2 lg:grid-cols-4 gap-6">
                <?php foreach ($items as $item): ?>
                    <div class="card-hover bg-white border border-tropical/50 rounded-2xl overflow-hidden flex flex-col">
                        <div class="relative bg-glacial h-52 flex items-center justify-center cursor-pointer"
                            onclick="window.location='product.php?id=<?= $item['product_id'] ?>'">
                            <img src="<?= htmlspecialchars($item['image_url'] ?: 'https://images.unsplash.com/photo-1511707171634-5f897ff02aa9?q=80&w=500&auto=format&fit=crop') ?>"
                                class="h-40 object-contain" alt="<?= htmlspecialchars($item['name']) ?>">
                            <form action="api/wishlist/toggle.php" method="POST" class="absolute top-3 right-3">
                                <input type="hidden" name="product_id" value="<?= $item['product_id'] ?>">
                                <input type="hidden" name="return_to" value="../../wishlist.php">
                                <button type="submit"
                                    class="w-8 h-8 rounded-full bg-white flex items-center justify-center hover:bg-glacial"
                                    title="Remove from wishlist">
                                    <svg class="w-4 h-4 text-siberian" fill="currentColor" viewBox="0 0 24 24">
                                        <path
                                            d="M21 8.25c0-2.485-2.099-4.5-4.688-4.5-1.935 0-3.597 1.126-4.312 2.733-.715-1.607-2.377-2.733-4.313-2.733C5.1 3.75 3 5.765 3 8.25c0 7.22 9 12 9 12s9-4.78 9-12z" />
                                    </svg>
                                </button>
                            </form>
                        </div>
                        <div class="p-5 flex flex-col gap-3 flex-1">
                            <div>
                                <p class="text-xs font-mono text-wethersfield">
                                    <?= htmlspecialchars($item['brand_name'] ?? '') ?></p>
                                <p class="font-display font-semibold text-ink mt-0.5"><?= htmlspecialchars($item['name']) ?></p>
                            </div>
                            <div class="mt-auto flex items-center justify-between">
                                <p class="font-display font-bold text-lg text-ink"><?= formatPrice($item['price']) ?></p>
                                <?php if ($item['stock_quantity'] > 0): ?>
                                    <form action="api/cart/add.php" method="POST">
                                        <input type="hidden" name="product_id" value="<?= $item['product_id'] ?>">
                                        <button type="submit"
                                            class="bg-ink text-glacial w-9 h-9 rounded-full flex items-center justify-center hover:bg-siberian transition-colors">
                                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                                                stroke-width="2">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                                            </svg>
                                        </button>
                                    </form>
                                <?php else: ?>
                                    <span class="text-xs font-mono text-wethersfield">Out of Stock</span>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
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
                <p class="font-mono text-xs uppercase tracking-widest text-wethersfield mb-4">Support</p>
                <ul class="space-y-2.5 text-sm">
                    <li><a href="order-tracking.php" class="hover:text-tropical">Track Order</a></li>
                    <li><a href="contact.php" class="hover:text-tropical">Contact Us</a></li>
                    <li><a href="feedback.php" class="hover:text-tropical">Share Feedback</a></li>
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