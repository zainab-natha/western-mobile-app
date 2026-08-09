<?php
session_start();
require_once __DIR__ . '/config/db.php';

/**
 * ============================================================
 * COMPARE PRODUCTS — compare.php
 * Up to 3 products, chosen via ?p1=&p2=&p3= in the URL. Specs
 * are pulled from product_specifications — since different
 * product types (phones vs earbuds vs chargers) have different
 * spec fields, we build the row list dynamically as the UNION
 * of every spec_key across the selected products, instead of
 * assuming a fixed set of rows.
 * ============================================================
 */

function formatPrice($price)
{
    return 'Rs. ' . number_format($price, 0);
}

// ---- All published products, for the dropdown selectors ----
$allProducts = $pdo->query("
    SELECT id, name, price,
           (SELECT image_url FROM product_images WHERE product_id = products.id ORDER BY sort_order LIMIT 1) AS image_url
    FROM products
    WHERE is_published = 1
    ORDER BY name
")->fetchAll();

// ---- Figure out which 3 products are selected ----
// Default to the first two/three products if nothing was chosen yet,
// so the page never looks empty on first visit.
$defaultIds = array_slice(array_column($allProducts, 'id'), 0, 3);
$selectedIds = [
    isset($_GET['p1']) && $_GET['p1'] !== '' ? (int) $_GET['p1'] : ($defaultIds[0] ?? null),
    isset($_GET['p2']) && $_GET['p2'] !== '' ? (int) $_GET['p2'] : ($defaultIds[1] ?? null),
    isset($_GET['p3']) && $_GET['p3'] !== '' ? (int) $_GET['p3'] : null, // 3rd slot starts empty
];

// ---- Load full details + specs for whichever slots are filled ----
$selectedProducts = [];
$allSpecKeys = []; // preserves the order specs first appear in

foreach ($selectedIds as $slot => $id) {
    if (!$id) {
        $selectedProducts[$slot] = null;
        continue;
    }

    $stmt = $pdo->prepare("
        SELECT p.*, b.name AS brand_name,
               (SELECT image_url FROM product_images WHERE product_id = p.id ORDER BY sort_order LIMIT 1) AS image_url
        FROM products p LEFT JOIN brands b ON p.brand_id = b.id
        WHERE p.id = :id
    ");
    $stmt->execute(['id' => $id]);
    $product = $stmt->fetch();

    if ($product) {
        $specStmt = $pdo->prepare("SELECT spec_key, spec_value FROM product_specifications WHERE product_id = :id ORDER BY sort_order");
        $specStmt->execute(['id' => $id]);
        $specs = [];
        foreach ($specStmt->fetchAll() as $row) {
            $specs[$row['spec_key']] = $row['spec_value'];
            if (!in_array($row['spec_key'], $allSpecKeys)) {
                $allSpecKeys[] = $row['spec_key'];
            }
        }
        $product['specs'] = $specs;
    }
    $selectedProducts[$slot] = $product;
}

$activeCount = count(array_filter($selectedProducts));
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Compare Models — Western Mobile</title>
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

        .spec-row:hover {
            background: #EBF1ED;
        }

        .diff-row {
            background: #50605A0D;
        }
    </style>
</head>

<body class="text-carbon">

    <!-- ============ HEADER ============ -->
    <?php require_once __DIR__ . '/includes/header.php'; ?>

    <!-- ============ PAGE BANNER ============ -->
    <section class="bg-ink text-glacial py-14">
        <div class="max-w-7xl mx-auto px-6 lg:px-10">
            <p class="font-mono text-xs text-wethersfield">
                <a href="index.php" class="hover:text-tropical">Home</a> / <span class="text-tropical">Compare</span>
            </p>
            <h1 class="font-display text-4xl font-bold mt-3">Compare Models</h1>
            <p class="text-wethersfield mt-2 text-sm max-w-md">Pick up to three devices and see exactly what's
                different, spec by spec.</p>
        </div>
    </section>

    <!-- ============ COMPARE SELECTOR ROW ============ -->
    <section class="max-w-6xl mx-auto px-6 lg:px-10 -mt-8">
        <form id="compareForm" method="GET" action="compare.php" class="grid grid-cols-1 sm:grid-cols-3 gap-5">
            <?php for ($slot = 0; $slot < 3; $slot++):
                $product = $selectedProducts[$slot];
                $fieldName = 'p' . ($slot + 1);
                ?>
                <?php if ($product): ?>
                    <div class="bg-white border border-tropical/50 rounded-2xl p-5 text-center shadow-sm">
                        <img src="<?= htmlspecialchars($product['image_url'] ?: 'https://images.unsplash.com/photo-1511707171634-5f897ff02aa9?q=80&w=300&auto=format&fit=crop') ?>"
                            class="h-24 mx-auto object-contain" alt="<?= htmlspecialchars($product['name']) ?>">
                        <p class="font-display font-semibold text-sm mt-3"><?= htmlspecialchars($product['name']) ?></p>
                        <p class="font-mono text-xs text-wethersfield mt-1"><?= formatPrice($product['price']) ?></p>
                        <select name="<?= $fieldName ?>" onchange="document.getElementById('compareForm').submit()"
                            class="w-full mt-4 border border-tropical rounded-full px-3 py-2 text-xs font-mono bg-glacial focus:outline-none focus:border-siberian">
                            <option value="">— Remove —</option>
                            <?php foreach ($allProducts as $p): ?>
                                <option value="<?= $p['id'] ?>" <?= $p['id'] == $product['id'] ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($p['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                <?php else: ?>
                    <label
                        class="border-2 border-dashed border-tropical rounded-2xl p-5 flex flex-col items-center justify-center text-center min-h-[190px] cursor-pointer hover:border-siberian transition-colors">
                        <svg class="w-8 h-8 text-wethersfield" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                            stroke-width="1.5">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                        </svg>
                        <p class="font-mono text-xs text-wethersfield mt-2 mb-3">Add a device</p>
                        <select name="<?= $fieldName ?>" onchange="document.getElementById('compareForm').submit()"
                            class="w-full max-w-[160px] border border-tropical rounded-full px-3 py-2 text-xs font-mono bg-white focus:outline-none focus:border-siberian">
                            <option value="">Choose...</option>
                            <?php foreach ($allProducts as $p): ?>
                                <option value="<?= $p['id'] ?>"><?= htmlspecialchars($p['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </label>
                <?php endif; ?>
            <?php endfor; ?>
        </form>
    </section>

    <!-- ============ COMPARISON TABLE ============ -->
    <section class="max-w-6xl mx-auto px-6 lg:px-10 py-16">
        <?php if ($activeCount < 2): ?>
            <div class="bg-white border border-tropical/50 rounded-2xl p-16 text-center">
                <p class="font-display font-semibold text-lg text-ink">Pick at least two devices to compare</p>
                <p class="text-sm text-wethersfield mt-2">Use the dropdowns above to choose the models you're deciding
                    between.</p>
            </div>
        <?php else: ?>
            <div class="bg-white border border-tropical/50 rounded-3xl overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full text-sm min-w-[640px]">
                        <thead>
                            <tr class="border-b border-tropical/50">
                                <th
                                    class="text-left font-mono text-xs uppercase tracking-widest text-wethersfield px-6 py-5 w-1/4">
                                    Specification</th>
                                <?php foreach ($selectedProducts as $product):
                                    if (!$product)
                                        continue; ?>
                                    <th class="text-left font-display font-semibold text-ink px-6 py-5">
                                        <?= htmlspecialchars($product['name']) ?></th>
                                <?php endforeach; ?>
                            </tr>
                        </thead>
                        <tbody class="font-mono">
                            <tr class="spec-row border-b border-tropical/30">
                                <td class="px-6 py-4 text-wethersfield">Price</td>
                                <?php foreach ($selectedProducts as $product):
                                    if (!$product)
                                        continue; ?>
                                    <td class="px-6 py-4 font-semibold"><?= formatPrice($product['price']) ?></td>
                                <?php endforeach; ?>
                            </tr>
                            <tr class="spec-row border-b border-tropical/30">
                                <td class="px-6 py-4 text-wethersfield">Brand</td>
                                <?php foreach ($selectedProducts as $product):
                                    if (!$product)
                                        continue; ?>
                                    <td class="px-6 py-4"><?= htmlspecialchars($product['brand_name'] ?? '—') ?></td>
                                <?php endforeach; ?>
                            </tr>
                            <?php foreach ($allSpecKeys as $i => $key):
                                // Highlight rows where the values actually differ across products —
                                // makes the real differences jump out instead of scanning every row
                                $values = [];
                                foreach ($selectedProducts as $product) {
                                    if ($product)
                                        $values[] = $product['specs'][$key] ?? null;
                                }
                                $isDifferent = count(array_unique(array_filter($values, fn($v) => $v !== null))) > 1;
                                ?>
                                <tr class="spec-row border-b border-tropical/30 <?= $isDifferent ? 'diff-row' : '' ?>">
                                    <td class="px-6 py-4 text-wethersfield"><?= htmlspecialchars($key) ?></td>
                                    <?php foreach ($selectedProducts as $product):
                                        if (!$product)
                                            continue; ?>
                                        <td class="px-6 py-4"><?= htmlspecialchars($product['specs'][$key] ?? '—') ?></td>
                                    <?php endforeach; ?>
                                </tr>
                            <?php endforeach; ?>
                            <tr class="spec-row">
                                <td class="px-6 py-4 text-wethersfield">Availability</td>
                                <?php foreach ($selectedProducts as $product):
                                    if (!$product)
                                        continue; ?>
                                    <td
                                        class="px-6 py-4 <?= $product['stock_quantity'] > 0 ? 'text-siberian' : 'text-wethersfield' ?>">
                                        <?= $product['stock_quantity'] > 0 ? 'In Stock' : 'Out of Stock' ?>
                                    </td>
                                <?php endforeach; ?>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <!-- Action row -->
                <div class="grid gap-0 border-t border-tropical/50"
                    style="grid-template-columns: 1fr repeat(<?= $activeCount ?>, 1fr);">
                    <div class="hidden sm:block px-6 py-5"></div>
                    <?php foreach ($selectedProducts as $product):
                        if (!$product)
                            continue; ?>
                        <div class="px-6 py-5">
                            <a href="product.php?id=<?= $product['id'] ?>"
                                class="btn-primary block text-center bg-siberian text-glacial px-5 py-2.5 rounded-full font-semibold text-xs">View
                                &amp; Add to Cart</a>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <p class="text-xs text-wethersfield font-mono mt-4 flex items-center gap-2">
                <span class="w-2.5 h-2.5 rounded-full bg-siberian/10 border border-siberian inline-block"></span>
                Highlighted rows show where the selected models differ
            </p>
        <?php endif; ?>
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
                <p class="font-mono text-xs uppercase tracking-widest text-wethersfield mb-4">Support</p>
                <ul class="space-y-2.5 text-sm">
                    <li><a href="order-tracking.php" class="hover:text-tropical">Track Order</a></li>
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