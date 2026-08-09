<?php
/**
 * ============================================================
 * PRODUCTS LISTING PAGE — products.php
 * Displays real products from the database with filtering,
 * sorting, and pagination via URL query parameters (GET).
 * ============================================================
 */
session_start();
require_once __DIR__ . '/config/db.php';

// ---- 1. Read filter/sort values from the URL (e.g. ?category=1&sort=price_asc) ----
$selectedCategories = $_GET['category'] ?? [];   // array of category IDs
$selectedBrands = $_GET['brand'] ?? [];       // array of brand IDs
$minPrice = isset($_GET['min_price']) ? (float) $_GET['min_price'] : 0;
$maxPrice = isset($_GET['max_price']) ? (float) $_GET['max_price'] : 500000;
$inStockOnly = isset($_GET['in_stock']);
$sort = $_GET['sort'] ?? 'popular';
$page = max(1, (int) ($_GET['page'] ?? 1));
$perPage = 12;
$offset = ($page - 1) * $perPage;

// ---- 2. Build the WHERE clause safely using prepared statement placeholders ----
$where = ["p.is_published = 1"];
$params = [];

if (!empty($selectedCategories)) {
    // Check if we have category IDs or names
    $categoryIds = [];
    foreach ($selectedCategories as $cat) {
        // If it's numeric, it's an ID
        if (is_numeric($cat)) {
            $categoryIds[] = (int) $cat;
        } else {
            // If it's a name, look up the ID
            $stmt = $pdo->prepare("SELECT id FROM categories WHERE name = :name");
            $stmt->execute(['name' => $cat]);
            $result = $stmt->fetch();
            if ($result) {
                $categoryIds[] = (int) $result['id'];
            }
        }
    }

    if (!empty($categoryIds)) {
        $placeholders = implode(',', array_fill(0, count($categoryIds), '?'));
        $where[] = "p.category_id IN ($placeholders)";
        foreach ($categoryIds as $id) {
            $params[] = $id;
        }
    }
}
if (!empty($selectedBrands)) {
    $placeholders = implode(',', array_fill(0, count($selectedBrands), '?'));
    $where[] = "p.brand_id IN ($placeholders)";
    foreach ($selectedBrands as $brandId)
        $params[] = (int) $brandId;
}
$where[] = "p.price BETWEEN ? AND ?";
$params[] = $minPrice;
$params[] = $maxPrice;

if ($inStockOnly) {
    $where[] = "p.stock_quantity > 0";
}

$whereSql = implode(' AND ', $where);

// ---- 3. Decide sort order ----
$orderBy = match ($sort) {
    'newest' => 'p.created_at DESC',
    'price_asc' => 'p.price ASC',
    'price_desc' => 'p.price DESC',
    default => 'p.is_featured DESC, p.created_at DESC', // "Most Popular"
};

// ---- 4. Count total matching products (for pagination) ----
$countStmt = $pdo->prepare("SELECT COUNT(*) FROM products p WHERE $whereSql");
$countStmt->execute($params);
$totalProducts = (int) $countStmt->fetchColumn();
$totalPages = max(1, (int) ceil($totalProducts / $perPage));

// ---- 5. Fetch the actual page of products ----
$sql = "
    SELECT
        p.id, p.name, p.price, p.stock_quantity, p.low_stock_threshold, p.is_featured,
        b.name AS brand_name,
        c.name AS category_name,
        (SELECT image_url FROM product_images pi WHERE pi.product_id = p.id ORDER BY sort_order LIMIT 1) AS main_image
    FROM products p
    LEFT JOIN brands b ON p.brand_id = b.id
    LEFT JOIN categories c ON p.category_id = c.id
    WHERE $whereSql
    ORDER BY $orderBy
    LIMIT $perPage OFFSET $offset
";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$products = $stmt->fetchAll();

// ---- Which of these products are already in the logged-in user's wishlist ----
$wishlistedIds = [];
if (!empty($_SESSION['user_id'])) {
    $stmt = $pdo->prepare("SELECT product_id FROM wishlist WHERE user_id = :user_id");
    $stmt->execute(['user_id' => $_SESSION['user_id']]);
    $wishlistedIds = $stmt->fetchAll(PDO::FETCH_COLUMN);
}

// ---- 6. Fetch categories + brands for the filter sidebar (with live counts) ----
$categories = $pdo->query("
    SELECT c.id, c.name, COUNT(p.id) AS product_count
    FROM categories c
    LEFT JOIN products p ON p.category_id = c.id AND p.is_published = 1
    GROUP BY c.id, c.name
    ORDER BY c.name
")->fetchAll();

$brands = $pdo->query("SELECT id, name FROM brands ORDER BY name")->fetchAll();

// Small helper: format price as "Rs. 89,900"
function formatPrice($price)
{
    return 'Rs. ' . number_format($price, 0);
}

// Small helper: work out a stock badge for a product
function stockBadge($product)
{
    if ($product['stock_quantity'] == 0) {
        return ['label' => 'OUT OF STOCK', 'class' => 'bg-carbon text-glacial'];
    }
    if ($product['stock_quantity'] <= $product['low_stock_threshold']) {
        return ['label' => 'LOW STOCK', 'class' => 'bg-wethersfield text-glacial'];
    }
    if ($product['is_featured']) {
        return ['label' => 'FEATURED', 'class' => 'bg-siberian text-glacial'];
    }
    return null;
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Shop All Products — Western Mobile</title>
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

        input[type="checkbox"] {
            accent-color: #50605A;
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
                <span class="text-tropical">Shop</span>
            </p>
            <h1 class="font-display text-4xl font-bold mt-3">All Products</h1>
            <p class="text-wethersfield mt-2 text-sm">Showing <?= $totalProducts ?>
                product<?= $totalProducts === 1 ? '' : 's' ?> currently in stock</p>
        </div>
    </section>

    <!-- ============ MAIN CONTENT ============ -->
    <section class="max-w-7xl mx-auto px-6 lg:px-10 py-12">
        <div class="grid lg:grid-cols-[260px_1fr] gap-10">

            <!-- ============ SIDEBAR FILTERS ============ -->
            <aside class="hidden lg:block">
                <form method="GET" action="products.php"
                    class="bg-white border border-tropical/50 rounded-2xl p-6 sticky top-28">
                    <div class="flex items-center justify-between mb-6">
                        <p class="font-display font-semibold text-ink">Filters</p>
                        <a href="products.php" class="text-xs font-mono text-siberian hover:underline">Reset</a>
                    </div>

                    <div class="mb-7">
                        <p class="text-xs font-mono uppercase tracking-widest text-wethersfield mb-3">Category</p>
                        <div class="space-y-2.5 text-sm">
                            <?php foreach ($categories as $cat): ?>
                                <label class="flex items-center gap-2.5 cursor-pointer">
                                    <input type="checkbox" name="category[]" value="<?= $cat['id'] ?>"
                                        <?= in_array($cat['id'], $selectedCategories) ? 'checked' : '' ?>>
                                    <?= htmlspecialchars($cat['name']) ?>
                                    <span
                                        class="text-wethersfield ml-auto font-mono text-xs"><?= $cat['product_count'] ?></span>
                                </label>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <div class="mb-7">
                        <p class="text-xs font-mono uppercase tracking-widest text-wethersfield mb-3">Brand</p>
                        <div class="space-y-2.5 text-sm">
                            <?php foreach ($brands as $brand): ?>
                                <label class="flex items-center gap-2.5 cursor-pointer">
                                    <input type="checkbox" name="brand[]" value="<?= $brand['id'] ?>"
                                        <?= in_array($brand['id'], $selectedBrands) ? 'checked' : '' ?>>
                                    <?= htmlspecialchars($brand['name']) ?>
                                </label>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <div class="mb-7">
                        <p class="text-xs font-mono uppercase tracking-widest text-wethersfield mb-3">Price Range (Rs.)
                        </p>
                        <div class="flex gap-2">
                            <input type="number" name="min_price" value="<?= $minPrice ?>" placeholder="Min"
                                class="w-1/2 border border-tropical rounded-lg px-2 py-1.5 text-xs font-mono">
                            <input type="number" name="max_price" value="<?= $maxPrice ?>" placeholder="Max"
                                class="w-1/2 border border-tropical rounded-lg px-2 py-1.5 text-xs font-mono">
                        </div>
                    </div>

                    <div class="mb-7">
                        <label class="flex items-center gap-2.5 cursor-pointer text-sm">
                            <input type="checkbox" name="in_stock" <?= $inStockOnly ? 'checked' : '' ?>> In Stock Only
                        </label>
                    </div>

                    <input type="hidden" name="sort" value="<?= htmlspecialchars($sort) ?>">
                    <button type="submit"
                        class="btn-primary w-full bg-ink text-glacial py-3 rounded-full font-semibold text-sm">Apply
                        Filters</button>
                </form>
            </aside>

            <!-- ============ PRODUCT GRID ============ -->
            <div>
                <div class="flex items-center justify-between mb-6 flex-wrap gap-3">
                    <p class="text-sm text-wethersfield font-mono"><?= $totalProducts ?> results</p>
                    <form method="GET" action="products.php" class="flex items-center gap-2" id="sortForm">
                        <?php foreach ($selectedCategories as $c): ?><input type="hidden" name="category[]"
                                value="<?= (int) $c ?>"><?php endforeach; ?>
                        <?php foreach ($selectedBrands as $b): ?><input type="hidden" name="brand[]"
                                value="<?= (int) $b ?>"><?php endforeach; ?>
                        <label class="text-sm text-wethersfield font-mono hidden sm:inline">Sort:</label>
                        <select name="sort" onchange="document.getElementById('sortForm').submit()"
                            class="border border-tropical rounded-full px-4 py-2 text-sm font-medium bg-white">
                            <option value="popular" <?= $sort === 'popular' ? 'selected' : '' ?>>Most Popular</option>
                            <option value="newest" <?= $sort === 'newest' ? 'selected' : '' ?>>Newest First</option>
                            <option value="price_asc" <?= $sort === 'price_asc' ? 'selected' : '' ?>>Price: Low to High
                            </option>
                            <option value="price_desc" <?= $sort === 'price_desc' ? 'selected' : '' ?>>Price: High to Low
                            </option>
                        </select>
                    </form>
                </div>

                <?php if (empty($products)): ?>
                    <div class="bg-white border border-tropical/50 rounded-2xl p-12 text-center">
                        <p class="font-display font-semibold text-lg text-ink">No products match these filters</p>
                        <p class="text-sm text-wethersfield mt-2">Try widening your price range or clearing a filter.</p>
                        <a href="products.php"
                            class="inline-block mt-5 text-sm font-semibold text-siberian hover:underline">Reset all
                            filters</a>
                    </div>
                <?php else: ?>
                    <div class="grid sm:grid-cols-2 xl:grid-cols-3 gap-6">
                        <?php foreach ($products as $product):
                            $badge = stockBadge($product);
                            $isWishlisted = in_array($product['id'], $wishlistedIds); ?>
                            <div onclick="window.location='product.php?id=<?= $product['id'] ?>'"
                                class="card-hover bg-white border border-tropical/50 rounded-2xl overflow-hidden flex flex-col cursor-pointer">
                                <div class="relative bg-glacial h-52 flex items-center justify-center">
                                    <?php if ($badge): ?>
                                        <span
                                            class="absolute top-3 left-3 <?= $badge['class'] ?> text-[10px] font-mono px-2.5 py-1 rounded-full"><?= $badge['label'] ?></span>
                                    <?php endif; ?>
                                    <form action="api/wishlist/toggle.php" method="POST" class="absolute top-3 right-3"
                                        onclick="event.stopPropagation()">
                                        <input type="hidden" name="product_id" value="<?= $product['id'] ?>">
                                        <input type="hidden" name="return_to" value="../../products.php">
                                        <button type="submit"
                                            class="w-8 h-8 rounded-full bg-white/80 flex items-center justify-center hover:bg-white"
                                            title="<?= $isWishlisted ? 'Remove from wishlist' : 'Save to wishlist' ?>">
                                            <svg class="w-4 h-4 <?= $isWishlisted ? 'text-siberian' : 'text-carbon' ?>"
                                                fill="<?= $isWishlisted ? 'currentColor' : 'none' ?>" viewBox="0 0 24 24"
                                                stroke="currentColor" stroke-width="1.8">
                                                <path stroke-linecap="round" stroke-linejoin="round"
                                                    d="M21 8.25c0-2.485-2.099-4.5-4.688-4.5-1.935 0-3.597 1.126-4.312 2.733-.715-1.607-2.377-2.733-4.313-2.733C5.1 3.75 3 5.765 3 8.25c0 7.22 9 12 9 12s9-4.78 9-12z" />
                                            </svg>
                                        </button>
                                    </form>
                                    <img src="<?= htmlspecialchars($product['main_image'] ?: 'https://images.unsplash.com/photo-1511707171634-5f897ff02aa9?q=80&w=500&auto=format&fit=crop') ?>"
                                        class="h-40 object-contain" alt="<?= htmlspecialchars($product['name']) ?>">
                                </div>
                                <div class="p-5 flex flex-col gap-3 flex-1">
                                    <div>
                                        <p class="text-xs font-mono text-wethersfield">
                                            <?= htmlspecialchars($product['brand_name'] ?? '') ?>
                                        </p>
                                        <p class="font-display font-semibold text-ink mt-0.5">
                                            <?= htmlspecialchars($product['name']) ?>
                                        </p>
                                        <p class="text-xs text-wethersfield font-mono mt-1">
                                            <?= htmlspecialchars($product['category_name'] ?? '') ?>
                                        </p>
                                    </div>
                                    <div class="mt-auto flex items-center justify-between">
                                        <p class="font-display font-bold text-lg text-ink"><?= formatPrice($product['price']) ?>
                                        </p>
                                        <form action="api/cart/add.php" method="POST" onclick="event.stopPropagation()">
                                            <input type="hidden" name="product_id" value="<?= $product['id'] ?>">
                                            <button type="submit"
                                                class="bg-ink text-glacial w-9 h-9 rounded-full flex items-center justify-center hover:bg-siberian transition-colors">
                                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                                                    stroke-width="2">
                                                    <path stroke-linecap="round" stroke-linejoin="round"
                                                        d="M12 4.5v15m7.5-7.5h-15" />
                                                </svg>
                                            </button>
                                        </form>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>

                    <!-- Pagination -->
                    <?php if ($totalPages > 1): ?>
                        <div class="flex items-center justify-center gap-2 mt-12 font-mono text-sm">
                            <?php
                            $queryWithoutPage = $_GET;
                            for ($i = 1; $i <= $totalPages; $i++):
                                $queryWithoutPage['page'] = $i;
                                $url = 'products.php?' . http_build_query($queryWithoutPage);
                                ?>
                                <a href="<?= htmlspecialchars($url) ?>"
                                    class="w-9 h-9 rounded-full flex items-center justify-center <?= $i === $page ? 'bg-ink text-glacial' : 'border border-tropical hover:bg-white' ?>">
                                    <?= $i ?>
                                </a>
                            <?php endfor; ?>
                        </div>
                    <?php endif; ?>
                <?php endif; ?>
            </div>
        </div>
    </section>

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

</body>

</html>