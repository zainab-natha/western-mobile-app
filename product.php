<?php
/**
 * ============================================================
 * PRODUCT DETAIL PAGE — product.php?id=5
 * Fetches one product plus its images, specs, and reviews.
 * ============================================================
 */
session_start();
require_once __DIR__ . '/config/db.php';

$productId = (int) ($_GET['id'] ?? 0);

if ($productId <= 0) {
    header('Location: products.php');
    exit;
}

// ---- 1. Fetch the main product record ----
$stmt = $pdo->prepare("
    SELECT p.*, b.name AS brand_name, c.name AS category_name
    FROM products p
    LEFT JOIN brands b ON p.brand_id = b.id
    LEFT JOIN categories c ON p.category_id = c.id
    WHERE p.id = :id AND p.is_published = 1
");
$stmt->execute(['id' => $productId]);
$product = $stmt->fetch();

if (!$product) {
    header('Location: products.php');
    exit;
}

// ---- 2. Fetch all images for the gallery ----
$stmt = $pdo->prepare("SELECT image_url FROM product_images WHERE product_id = :id ORDER BY sort_order");
$stmt->execute(['id' => $productId]);
$images = $stmt->fetchAll(PDO::FETCH_COLUMN);
if (empty($images)) {
    $images = ['https://images.unsplash.com/photo-1511707171634-5f897ff02aa9?q=80&w=800&auto=format&fit=crop'];
}

// ---- 3. Fetch full specifications ----
$stmt = $pdo->prepare("SELECT spec_key, spec_value FROM product_specifications WHERE product_id = :id ORDER BY sort_order");
$stmt->execute(['id' => $productId]);
$specs = $stmt->fetchAll();

// ---- 4. Fetch reviews + average rating ----
$stmt = $pdo->prepare("
    SELECT r.rating, r.comment, r.created_at, u.name AS reviewer_name
    FROM reviews r
    JOIN users u ON r.user_id = u.id
    WHERE r.product_id = :id
    ORDER BY r.created_at DESC
");
$stmt->execute(['id' => $productId]);
$reviews = $stmt->fetchAll();

$avgRating = 0;
if (!empty($reviews)) {
    $avgRating = round(array_sum(array_column($reviews, 'rating')) / count($reviews), 1);
}

// ---- 5. Check whether this product is already in the logged-in user's wishlist ----
$isWishlisted = false;
if (!empty($_SESSION['user_id'])) {
    $stmt = $pdo->prepare("SELECT id FROM wishlist WHERE user_id = :user_id AND product_id = :product_id");
    $stmt->execute(['user_id' => $_SESSION['user_id'], 'product_id' => $productId]);
    $isWishlisted = (bool) $stmt->fetch();
}

// ---- 5. Fetch related products (same category, excluding this one) ----
$stmt = $pdo->prepare("
    SELECT p.id, p.name, p.price,
        (SELECT image_url FROM product_images pi WHERE pi.product_id = p.id ORDER BY sort_order LIMIT 1) AS main_image
    FROM products p
    WHERE p.category_id = :cat AND p.id != :id AND p.is_published = 1
    LIMIT 4
");
$stmt->execute(['cat' => $product['category_id'], 'id' => $productId]);
$related = $stmt->fetchAll();

function formatPrice($price)
{
    return 'Rs. ' . number_format($price, 0);
}

$stockLabel = 'In Stock';
$stockClass = 'text-siberian';
if ($product['stock_quantity'] == 0) {
    $stockLabel = 'Out of Stock';
    $stockClass = 'text-carbon';
} elseif ($product['stock_quantity'] <= $product['low_stock_threshold']) {
    $stockLabel = 'Only ' . $product['stock_quantity'] . ' left';
    $stockClass = 'text-wethersfield';
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($product['name']) ?> — Western Mobile</title>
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

        .card-hover {
            transition: transform .35s ease, box-shadow .35s ease, border-color .35s ease;
        }

        .card-hover:hover {
            transform: translateY(-6px);
            box-shadow: 0 20px 40px -12px rgba(18, 18, 18, 0.18);
            border-color: #50605A;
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

        .thumb {
            transition: border-color .2s ease, opacity .2s ease;
        }

        .thumb.active {
            border-color: #50605A;
            opacity: 1;
        }

        .thumb:not(.active) {
            opacity: .55;
        }

        .tab-btn.active {
            color: #121212;
            border-bottom-color: #50605A;
        }

        .tab-btn {
            border-bottom: 2px solid transparent;
        }

        .tab-panel {
            display: none;
        }

        .tab-panel.active {
            display: block;
        }

        .qty-btn:hover {
            background: #EBF1ED;
        }
    </style>
</head>

<body class="text-carbon">

    <!-- ============ HEADER ============ -->
    <?php require_once __DIR__ . '/includes/header.php'; ?>

    <?php if (!empty($_SESSION['review_error'])): ?>
        <div class="max-w-7xl mx-auto px-6 lg:px-10 mt-4">
            <div class="bg-carbon/5 border border-carbon/20 text-carbon text-sm rounded-xl px-5 py-3">
                <?= htmlspecialchars($_SESSION['review_error']) ?>
                <?php unset($_SESSION['review_error']); ?>
            </div>
        </div>
    <?php endif; ?>

    <!-- ============ BREADCRUMB ============ -->
    <div class="max-w-7xl mx-auto px-6 lg:px-10 pt-8">
        <p class="font-mono text-xs text-wethersfield">
            <a href="index.php" class="hover:text-siberian">Home</a> / <a href="products.php"
                class="hover:text-siberian">Shop</a> /
            <a href="products.php?category[]=<?= $product['category_id'] ?>"
                class="hover:text-siberian"><?= htmlspecialchars($product['category_name'] ?? '') ?></a> /
            <span class="text-siberian"><?= htmlspecialchars($product['name']) ?></span>
        </p>
    </div>

    <?php if (!empty($_SESSION['review_success'])): ?>
        <div class="max-w-7xl mx-auto px-6 lg:px-10 mt-4">
            <div class="bg-siberian/10 border border-siberian/30 text-siberian text-sm rounded-xl px-5 py-3">
                <?= htmlspecialchars($_SESSION['review_success']) ?>
                <?php unset($_SESSION['review_success']); ?>
            </div>
        </div>
    <?php endif; ?>

    <!-- ============ PRODUCT MAIN ============ -->
    <section class="max-w-7xl mx-auto px-6 lg:px-10 py-10">
        <div class="grid lg:grid-cols-2 gap-14">

            <!-- Gallery -->
            <div>
                <div
                    class="bg-white border border-tropical/50 rounded-3xl h-[420px] flex items-center justify-center relative overflow-hidden">
                    <img id="mainImage" src="<?= htmlspecialchars($images[0]) ?>"
                        class="h-[320px] object-contain transition-opacity duration-300"
                        alt="<?= htmlspecialchars($product['name']) ?>">
                </div>
                <?php if (count($images) > 1): ?>
                    <div class="flex gap-4 mt-4">
                        <?php foreach ($images as $i => $img): ?>
                            <button onclick="swapImage(this,'<?= htmlspecialchars($img) ?>')"
                                class="thumb <?= $i === 0 ? 'active' : '' ?> bg-white border-2 border-tropical rounded-xl w-20 h-20 flex items-center justify-center">
                                <img src="<?= htmlspecialchars($img) ?>" class="h-14 object-contain">
                            </button>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Info -->
            <div>
                <p class="text-xs font-mono uppercase tracking-widest text-wethersfield">
                    <?= htmlspecialchars($product['brand_name'] ?? '') ?>
                </p>
                <h1 class="font-display text-4xl font-bold text-ink mt-2"><?= htmlspecialchars($product['name']) ?></h1>

                <div class="flex items-center gap-3 mt-3">
                    <?php if (!empty($reviews)): ?>
                        <div class="flex text-siberian">★★★★★</div>
                        <p class="text-xs text-wethersfield font-mono"><?= $avgRating ?> (<?= count($reviews) ?> reviews)
                        </p>
                    <?php else: ?>
                        <p class="text-xs text-wethersfield font-mono">No reviews yet</p>
                    <?php endif; ?>
                    <span class="text-tropical">•</span>
                    <p class="text-xs <?= $stockClass ?> font-mono"><?= $stockLabel ?></p>
                </div>

                <p class="font-display font-bold text-3xl text-ink mt-6"><?= formatPrice($product['price']) ?></p>
                <p class="text-sm text-wethersfield mt-2 leading-relaxed max-w-md">
                    <?= nl2br(htmlspecialchars($product['description'])) ?>
                </p>

                <div class="flex flex-wrap items-center gap-4 mt-9">
                    <form action="api/cart/add.php" method="POST" class="flex items-center gap-4">
                        <input type="hidden" name="product_id" value="<?= $product['id'] ?>">
                        <div class="flex items-center border border-tropical rounded-full overflow-hidden">
                            <button type="button" class="qty-btn w-10 h-11 flex items-center justify-center text-lg"
                                onclick="stepQty(-1)">−</button>
                            <input type="number" name="quantity" id="qtyInput" value="1" min="1"
                                max="<?= $product['stock_quantity'] ?>"
                                class="w-12 text-center font-mono text-sm border-0 focus:outline-none">
                            <button type="button" class="qty-btn w-10 h-11 flex items-center justify-center text-lg"
                                onclick="stepQty(1)">+</button>
                        </div>
                        <?php if ($product['stock_quantity'] > 0): ?>
                            <button type="submit"
                                class="btn-primary bg-siberian text-glacial px-8 py-3.5 rounded-full font-semibold text-sm">Add
                                to Cart</button>
                        <?php else: ?>
                            <button type="button" disabled
                                class="bg-wethersfield/40 text-glacial px-8 py-3.5 rounded-full font-semibold text-sm cursor-not-allowed">Out
                                of Stock</button>
                        <?php endif; ?>
                    </form>

                    <form action="api/wishlist/toggle.php" method="POST">
                        <input type="hidden" name="product_id" value="<?= $product['id'] ?>">
                        <input type="hidden" name="return_to" value="../../product.php?id=<?= $product['id'] ?>">
                        <button type="submit"
                            class="border <?= $isWishlisted ? 'border-siberian bg-siberian/10' : 'border-wethersfield/50' ?> w-12 h-12 rounded-full flex items-center justify-center hover:border-siberian transition-colors"
                            title="<?= $isWishlisted ? 'Remove from wishlist' : 'Save to wishlist' ?>">
                            <svg class="w-5 h-5 <?= $isWishlisted ? 'text-siberian' : 'text-carbon' ?>"
                                fill="<?= $isWishlisted ? 'currentColor' : 'none' ?>" viewBox="0 0 24 24"
                                stroke="currentColor" stroke-width="1.6">
                                <path stroke-linecap="round" stroke-linejoin="round"
                                    d="M21 8.25c0-2.485-2.099-4.5-4.688-4.5-1.935 0-3.597 1.126-4.312 2.733-.715-1.607-2.377-2.733-4.313-2.733C5.1 3.75 3 5.765 3 8.25c0 7.22 9 12 9 12s9-4.78 9-12z" />
                            </svg>
                        </button>
                    </form>
                </div>

                <div class="mt-8 flex items-center gap-3 text-xs text-wethersfield font-mono">
                    <svg class="w-4 h-4 text-siberian" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                        stroke-width="1.6">
                        <path stroke-linecap="round" stroke-linejoin="round"
                            d="M9 12.75L11.25 15 15 9.75m-3-7.036A11.959 11.959 0 013.598 6 11.99 11.99 0 003 9.749c0 5.592 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.31-.21-2.571-.598-3.751h-.152c-3.196 0-6.1-1.248-8.25-3.285z" />
                    </svg>
                    Ships from Western Mobile Shop, Eravur — pickup available same day
                </div>
            </div>
        </div>

        <!-- ============ TABS ============ -->
        <div class="mt-16">
            <div class="flex gap-8 border-b border-tropical/50 font-display font-semibold text-wethersfield">
                <button onclick="showTab('specs', this)" class="tab-btn active pb-4 px-1">Full Specifications</button>
                <button onclick="showTab('reviews', this)" class="tab-btn pb-4 px-1">Reviews
                    (<?= count($reviews) ?>)</button>
            </div>

            <div id="specs" class="tab-panel active pt-8 max-w-2xl">
                <?php if (empty($specs)): ?>
                    <p class="text-sm text-wethersfield">No specifications listed for this product yet.</p>
                <?php else: ?>
                    <div class="font-mono text-sm divide-y divide-tropical/40">
                        <?php foreach ($specs as $spec): ?>
                            <div class="flex justify-between py-3">
                                <span class="text-wethersfield"><?= htmlspecialchars($spec['spec_key']) ?></span>
                                <span class="font-medium"><?= htmlspecialchars($spec['spec_value']) ?></span>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>

            <div id="reviews" class="tab-panel pt-8 max-w-2xl space-y-6">
                <?php if (empty($reviews)): ?>
                    <p class="text-sm text-wethersfield">Be the first to review this product.</p>
                <?php else: ?>
                    <?php foreach ($reviews as $review): ?>
                        <div class="border-b border-tropical/40 pb-6">
                            <div class="flex items-center justify-between">
                                <p class="font-display font-semibold text-sm"><?= htmlspecialchars($review['reviewer_name']) ?>
                                </p>
                                <p class="font-mono text-xs text-wethersfield">
                                    <?= date('d M Y', strtotime($review['created_at'])) ?>
                                </p>
                            </div>
                            <div class="flex text-siberian mt-1">
                                <?= str_repeat('★', $review['rating']) . str_repeat('☆', 5 - $review['rating']) ?>
                            </div>
                            <p class="text-sm text-carbon mt-2"><?= htmlspecialchars($review['comment']) ?></p>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>

                <!-- ============ WRITE A REVIEW ============ -->
                <div class="bg-glacial border border-tropical/50 rounded-2xl p-6 mt-8">
                    <?php if (!empty($_SESSION['user_id'])): ?>
                        <p class="font-display font-semibold text-ink mb-4">Write a Review</p>
                        <form action="api/reviews/submit.php" method="POST" class="space-y-4">
                            <input type="hidden" name="product_id" value="<?= $product['id'] ?>">
                            <div>
                                <label class="text-xs font-mono uppercase tracking-widest text-wethersfield mb-2 block">Your
                                    Rating</label>
                                <input type="hidden" name="rating" id="reviewRatingInput" value="5">
                                <div class="flex gap-1" id="reviewStarRow">
                                    <?php for ($i = 1; $i <= 5; $i++): ?>
                                        <svg data-value="<?= $i ?>" onclick="setReviewRating(<?= $i ?>)"
                                            class="review-star w-7 h-7 text-siberian cursor-pointer" fill="currentColor"
                                            viewBox="0 0 20 20">
                                            <path
                                                d="M10 15l-5.878 3.09 1.123-6.545L.489 6.91l6.572-.955L10 0l2.939 5.955 6.572.955-4.756 4.635 1.123 6.545z" />
                                        </svg>
                                    <?php endfor; ?>
                                </div>
                            </div>
                            <div>
                                <label class="text-xs font-mono uppercase tracking-widest text-wethersfield mb-2 block">Your
                                    Review</label>
                                <textarea name="comment" required rows="3" placeholder="What did you think of this product?"
                                    class="w-full border border-tropical rounded-xl px-4 py-3 text-sm bg-white resize-none"></textarea>
                            </div>
                            <button type="submit"
                                class="btn-primary bg-siberian text-glacial px-6 py-2.5 rounded-full font-semibold text-sm">Submit
                                Review</button>
                        </form>
                        <script>
                            function setReviewRating(value) {
                                document.getElementById('reviewRatingInput').value = value;
                                document.querySelectorAll('#reviewStarRow .review-star').forEach(star => {
                                    const starValue = parseInt(star.dataset.value);
                                    star.classList.toggle('text-siberian', starValue <= value);
                                    star.classList.toggle('text-tropical', starValue > value);
                                });
                            }
                        </script>
                    <?php else: ?>
                        <p class="text-sm text-wethersfield">
                            <a href="login.php" class="text-siberian font-semibold hover:underline">Sign in</a> to write a
                            review for this product.
                        </p>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </section>

    <!-- ============ RELATED PRODUCTS ============ -->
    <?php if (!empty($related)): ?>
        <section class="bg-white py-20">
            <div class="max-w-7xl mx-auto px-6 lg:px-10">
                <p class="font-mono text-xs tracking-[0.25em] text-siberian uppercase mb-3">You Might Also Like</p>
                <h2 class="font-display text-3xl font-bold text-ink mb-10">Related Products</h2>
                <div class="grid sm:grid-cols-2 lg:grid-cols-4 gap-6">
                    <?php foreach ($related as $rel): ?>
                        <a href="product.php?id=<?= $rel['id'] ?>"
                            class="card-hover bg-glacial border border-tropical/50 rounded-2xl overflow-hidden flex flex-col">
                            <div class="bg-white h-44 flex items-center justify-center">
                                <img src="<?= htmlspecialchars($rel['main_image'] ?: 'https://images.unsplash.com/photo-1511707171634-5f897ff02aa9?q=80&w=500&auto=format&fit=crop') ?>"
                                    class="h-32 object-contain" alt="<?= htmlspecialchars($rel['name']) ?>">
                            </div>
                            <div class="p-4">
                                <p class="font-display font-semibold text-sm text-ink"><?= htmlspecialchars($rel['name']) ?></p>
                                <p class="font-display font-bold text-ink mt-1"><?= formatPrice($rel['price']) ?></p>
                            </div>
                        </a>
                    <?php endforeach; ?>
                </div>
            </div>
        </section>
    <?php endif; ?>

    <!-- ============ FOOTER ============ -->
    <footer class="bg-ink text-glacial pt-16 pb-8">
        <div class="max-w-7xl mx-auto px-6 lg:px-10 grid md:grid-cols-4 gap-10">
            <div>
                <p class="font-display font-bold text-xl">Western<span class="text-tropical">Mobile</span></p>
                <p class="text-sm text-wethersfield mt-4 leading-relaxed">Eravur's mobile phone & accessories shop — now
                    online.</p>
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

    <script>
        function swapImage(btn, url) {
            document.getElementById('mainImage').style.opacity = 0;
            setTimeout(() => { document.getElementById('mainImage').src = url; document.getElementById('mainImage').style.opacity = 1; }, 150);
            document.querySelectorAll('.thumb').forEach(t => t.classList.remove('active'));
            btn.classList.add('active');
        }
        function showTab(id, btn) {
            document.querySelectorAll('.tab-panel').forEach(p => p.classList.remove('active'));
            document.querySelectorAll('.tab-btn').forEach(b => b.classList.remove('active'));
            document.getElementById(id).classList.add('active');
            btn.classList.add('active');
        }
        function stepQty(delta) {
            const input = document.getElementById('qtyInput');
            let val = parseInt(input.value) + delta;
            val = Math.max(1, Math.min(val, parseInt(input.max)));
            input.value = val;
        }
    </script>

</body>

</html>