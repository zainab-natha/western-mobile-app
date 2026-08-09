<?php
session_start();
$redirectPrefix = '../';
require_once __DIR__ . '/../includes/admin-guard.php';
require_once __DIR__ . '/../config/db.php';

/**
 * ============================================================
 * ADMIN REPORTS PAGE — admin/reports.php
 * Fully dynamic reporting suite with print view optimizations
 * ============================================================
 */

$range = $_GET['range'] ?? 'month';

// Define dynamic date filters and chart interval groupings
switch ($range) {
    case 'week':
        $dateCondition = "o.created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)";
        $chartGroupSql = "DATE_FORMAT(o.created_at, '%Y-%m-%d') AS group_key, DATE_FORMAT(o.created_at, '%a %d') AS group_label";
        $rangeLabel = 'This Week (Last 7 Days)';
        break;
    case 'year':
        $dateCondition = "o.created_at >= DATE_SUB(NOW(), INTERVAL 1 YEAR)";
        $chartGroupSql = "DATE_FORMAT(o.created_at, '%Y-%m') AS group_key, DATE_FORMAT(o.created_at, '%b %Y') AS group_label";
        $rangeLabel = 'This Year (Last 12 Months)';
        break;
    case 'month':
    default:
        $range = 'month';
        $dateCondition = "o.created_at >= DATE_SUB(NOW(), INTERVAL 1 MONTH)";
        $chartGroupSql = "DATE_FORMAT(o.created_at, '%Y-%m-%d') AS group_key, DATE_FORMAT(o.created_at, '%d %b') AS group_label";
        $rangeLabel = 'This Month (Last 30 Days)';
        break;
}

function formatPrice($price)
{
    return 'Rs. ' . number_format($price, 2);
}

// Helper function to resolve product image paths
function getProductImage($imageUrl) {
    if (empty($imageUrl)) {
        return 'https://images.unsplash.com/photo-1511707171634-5f897ff02aa9?q=80&w=150&auto=format&fit=crop';
    }
    if (strpos($imageUrl, 'http://') === 0 || strpos($imageUrl, 'https://') === 0) {
        return $imageUrl;
    }
    if (strpos($imageUrl, 'assets/') === 0) {
        return '../' . $imageUrl;
    }
    if (strpos($imageUrl, 'uploads/') === 0) {
        return '../assets/' . $imageUrl;
    }
    return '../' . $imageUrl;
}

// 1. KPI Summary (Excludes Cancelled Orders)
$kpiStmt = $pdo->prepare("
    SELECT
        COALESCE(SUM(CASE WHEN current_status != 'Cancelled' THEN total ELSE 0 END), 0) AS total_revenue,
        COUNT(*) AS total_orders,
        COALESCE(AVG(CASE WHEN current_status != 'Cancelled' THEN total ELSE NULL END), 0) AS avg_order_value,
        SUM(CASE WHEN current_status = 'Cancelled' THEN 1 ELSE 0 END) AS cancelled_orders
    FROM orders o
    WHERE {$dateCondition}
");
$kpiStmt->execute();
$kpi = $kpiStmt->fetch();

$returnRate = $kpi['total_orders'] > 0 ? round(($kpi['cancelled_orders'] / $kpi['total_orders']) * 100, 1) : 0;

// 2. Revenue Trend Chart Query
$chartStmt = $pdo->prepare("
    SELECT {$chartGroupSql}, COALESCE(SUM(o.total), 0) AS revenue
    FROM orders o
    WHERE o.current_status != 'Cancelled' AND {$dateCondition}
    GROUP BY group_key, group_label
    ORDER BY group_key ASC
");
$chartStmt->execute();
$monthlyRevenue = $chartStmt->fetchAll();

$hasRevenueData = !empty($monthlyRevenue) && array_sum(array_column($monthlyRevenue, 'revenue')) > 0;

$maxRevenue = 0;
foreach ($monthlyRevenue as $m) {
    $maxRevenue = max($maxRevenue, $m['revenue']);
}
$maxRevenue = $maxRevenue ?: 1;

// 3. Category Breakdown Query
$categoryStmt = $pdo->prepare("
    SELECT c.name, COALESCE(SUM(oi.quantity * oi.price_at_purchase), 0) AS revenue
    FROM order_items oi
    JOIN products p ON oi.product_id = p.id
    JOIN categories c ON p.category_id = c.id
    JOIN orders o ON oi.order_id = o.id
    WHERE o.current_status != 'Cancelled' AND {$dateCondition}
    GROUP BY c.id, c.name
    ORDER BY revenue DESC
");
$categoryStmt->execute();
$categorySales = $categoryStmt->fetchAll();
$totalCategoryRevenue = array_sum(array_column($categorySales, 'revenue'));

$categoryColors = ['#50605A', '#81938A', '#B9CABE', '#2D2E2B', '#7091E6'];

// 4. Top Selling Products Query
$topStmt = $pdo->prepare("
    SELECT p.id, p.name,
           (SELECT image_url FROM product_images WHERE product_id = p.id ORDER BY sort_order LIMIT 1) AS image_url,
           SUM(oi.quantity) AS units_sold,
           SUM(oi.quantity * oi.price_at_purchase) AS revenue
    FROM order_items oi
    JOIN products p ON oi.product_id = p.id
    JOIN orders o ON oi.order_id = o.id
    WHERE o.current_status != 'Cancelled' AND {$dateCondition}
    GROUP BY p.id, p.name
    ORDER BY units_sold DESC
    LIMIT 5
");
$topStmt->execute();
$topProducts = $topStmt->fetchAll();

// 5. Low Stock Alerts Query
$lowStock = $pdo->query("
    SELECT id, name, stock_quantity,
           (SELECT image_url FROM product_images WHERE product_id = products.id ORDER BY sort_order LIMIT 1) AS image_url
    FROM products
    WHERE stock_quantity <= low_stock_threshold AND is_published = 1
    ORDER BY stock_quantity ASC
    LIMIT 5
")->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reports — Western Mobile Admin</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:opsz,wght@12..96,400;12..96,500;12..96,600;12..96,700;12..96,800&family=Inter:wght@400;500;600;700&family=IBM+Plex+Mono:wght@400;500;600&display=swap" rel="stylesheet">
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

        .font-display { font-family: 'Bricolage Grotesque', sans-serif; }

        .sidebar-link { transition: background .2s ease, color .2s ease; }
        .sidebar-link:hover { background: rgba(235, 241, 237, 0.06); }
        .sidebar-link.active { background: #50605A; color: #EBF1ED; }

        #mobileSidebar { transition: transform .3s ease; }

        .kpi-card { transition: transform .3s ease, box-shadow .3s ease; }
        .kpi-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 16px 32px -10px rgba(18, 18, 18, 0.15);
        }

        .bar { transition: height 0.6s ease; }

        .range-tab.active {
            background: #121212;
            color: #EBF1ED;
        }

        /* PRINT STYLES */
        @media print {
            .no-print, #mobileSidebar, header, aside {
                display: none !important;
            }
            body {
                background: white !important;
                color: black !important;
            }
            .print-header {
                display: block !important;
                text-align: center;
                margin-bottom: 20px;
                border-bottom: 2px solid #121212;
                padding-bottom: 10px;
            }
            .print-header h1 {
                font-size: 24px;
                font-weight: bold;
                font-family: 'Bricolage Grotesque', sans-serif;
            }
            .print-header p {
                font-size: 12px;
                color: #555;
                font-family: monospace;
            }
            .grid {
                display: block !important;
            }
            .grid > div {
                margin-bottom: 20px;
                page-break-inside: avoid;
            }
            .bg-white {
                background: white !important;
                border: 1px solid #ccc !important;
            }
        }

        .print-header { display: none; }
    </style>
</head>

<body class="text-carbon bg-glacial">

    <div class="flex min-h-screen">
        
        <?php require_once __DIR__ . '/includes/sidebar.php'; ?>

        <!-- MAIN CONTENT AREA -->
        <div class="flex-1 min-w-0">
            <header class="bg-white border-b border-tropical/40 h-20 flex items-center justify-between px-6 lg:px-10 sticky top-0 z-40 no-print">
                <div class="flex items-center gap-4">
                    <button onclick="document.getElementById('mobileSidebar').classList.remove('-translate-x-full')" class="lg:hidden">
                        <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5M3.75 17.25h16.5" />
                        </svg>
                    </button>
                    <div>
                        <h1 class="font-display font-bold text-xl text-ink">Reports & Analytics</h1>
                        <p class="text-xs text-wethersfield font-mono hidden sm:block">Sales performance and stock insights</p>
                    </div>
                </div>
                <div class="flex items-center gap-3">
                    <button onclick="window.print()" class="flex items-center gap-2 bg-siberian text-glacial px-4 py-2 rounded-full text-sm font-semibold hover:bg-[#3f4c47] transition-colors">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6.72 13.829c-.24.03-.48.062-.72.096m.72-.096a42.415 42.415 0 0110.56 0m-10.56 0L6.72 18.63m10.56-4.801c.24.03.48.062.72.096m-.72-.096L17.28 18.63m0 0L18.72 21m-1.44-2.37L15.28 21m0 0l-3.84 1.44m0 0L7.68 21m0 0L6.72 18.63m0 0L5.28 21m0 0L3.84 19.56M3 13.5l.75-2.25A2.25 2.25 0 016 9.75h12A2.25 2.25 0 0120.25 11.25l.75 2.25m-3.75 0l1.5 4.5M6 13.5l-1.5 4.5" />
                        </svg>
                        Print Report
                    </button>
                </div>
            </header>

            <!-- PRINT HEADER -->
            <div class="print-header">
                <h1>Western Mobile Shop — Reports & Analytics</h1>
                <p>Report Period: <?= htmlspecialchars($rangeLabel) ?> • Generated on <?= date('d F Y, g:i A') ?></p>
            </div>

            <div class="p-6 lg:p-10">

                <!-- Range Tabs -->
                <form method="GET" action="reports.php" class="flex items-center gap-2 mb-8 font-mono text-xs no-print">
                    <?php foreach (['week' => 'This Week', 'month' => 'This Month', 'year' => 'This Year'] as $key => $label): ?>
                        <button type="submit" name="range" value="<?= $key ?>" class="range-tab px-4 py-2 rounded-full <?= $range === $key ? 'active' : 'bg-white border border-tropical' ?>"><?= $label ?></button>
                    <?php endforeach; ?>
                </form>

                <!-- KPI Summary -->
                <div class="grid sm:grid-cols-2 xl:grid-cols-4 gap-5 mb-8">
                    <div class="kpi-card bg-white border border-tropical/50 rounded-2xl p-6">
                        <p class="text-xs font-mono uppercase tracking-widest text-wethersfield">Total Revenue</p>
                        <p class="font-display font-bold text-3xl text-ink mt-3">
                            <?= $kpi['total_revenue'] > 0 ? formatPrice($kpi['total_revenue']) : '<span class="text-wethersfield">Rs. 0</span>' ?>
                        </p>
                    </div>
                    <div class="kpi-card bg-white border border-tropical/50 rounded-2xl p-6">
                        <p class="text-xs font-mono uppercase tracking-widest text-wethersfield">Total Orders</p>
                        <p class="font-display font-bold text-3xl text-ink mt-3">
                            <?= $kpi['total_orders'] > 0 ? $kpi['total_orders'] : '<span class="text-wethersfield">0</span>' ?>
                        </p>
                    </div>
                    <div class="kpi-card bg-white border border-tropical/50 rounded-2xl p-6">
                        <p class="text-xs font-mono uppercase tracking-widest text-wethersfield">Avg. Order Value</p>
                        <p class="font-display font-bold text-3xl text-ink mt-3">
                            <?= $kpi['avg_order_value'] > 0 ? formatPrice($kpi['avg_order_value']) : '<span class="text-wethersfield">Rs. 0</span>' ?>
                        </p>
                    </div>
                    <div class="kpi-card bg-white border border-tropical/50 rounded-2xl p-6">
                        <p class="text-xs font-mono uppercase tracking-widest text-wethersfield">Cancellation Rate</p>
                        <p class="font-display font-bold text-3xl text-ink mt-3">
                            <?= $returnRate > 0 ? $returnRate . '%' : '<span class="text-siberian">0%</span>' ?>
                        </p>
                    </div>
                </div>

                <!-- CHART + CATEGORY -->
                <div class="grid lg:grid-cols-[1.4fr_1fr] gap-6 mb-8">

                    <!-- Sales Chart -->
                    <div class="bg-white border border-tropical/50 rounded-2xl p-7">
                        <p class="font-display font-semibold text-lg text-ink mb-6">Revenue Trend — <?= htmlspecialchars($rangeLabel) ?></p>
                        
                        <?php if (empty($monthlyRevenue) || !$hasRevenueData): ?>
                            <!-- Empty State -->
                            <div class="flex flex-col items-center justify-center h-56">
                                <svg class="w-12 h-12 text-tropical/50 mb-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 3v11.25A2.25 2.25 0 006 16.5h2.25M3.75 3h-1.5m1.5 0h16.5m0 0h1.5m-1.5 0v11.25A2.25 2.25 0 0118 16.5h-2.25m-7.5 0h7.5m-7.5 0l-1 3m7.5-3l1 3m0-15V21m0 0h-1.5m1.5 0h1.5" />
                                </svg>
                                <p class="text-sm text-wethersfield font-medium">No revenue data available for this range</p>
                                <p class="text-xs text-wethersfield/70 mt-1">Try switching the date range filter above</p>
                            </div>
                        <?php else: ?>
                            <!-- Dynamic Bar Chart -->
                            <div class="flex items-end justify-between gap-3 h-56">
                                <?php 
                                $monthCount = count($monthlyRevenue);
                                foreach ($monthlyRevenue as $i => $m):
                                    $heightPct = $m['revenue'] > 0 ? max(8, ($m['revenue'] / $maxRevenue) * 100) : 2;
                                    $isLast = $i === $monthCount - 1;
                                    $hasValue = $m['revenue'] > 0;
                                ?>
                                    <div class="flex-1 flex flex-col items-center gap-2 group relative">
                                        <?php if ($hasValue): ?>
                                            <span class="text-[9px] font-mono text-wethersfield opacity-0 group-hover:opacity-100 transition-opacity mb-0.5"><?= formatPrice($m['revenue']) ?></span>
                                        <?php endif; ?>
                                        <div class="w-full flex flex-col items-center">
                                            <div class="bar w-full max-w-[32px] <?= $isLast ? 'bg-siberian' : 'bg-tropical/60' ?> rounded-t-md" 
                                                style="height:<?= $heightPct ?>%; min-height:<?= $hasValue ? '6px' : '2px' ?>;"></div>
                                        </div>
                                        <p class="text-[10px] font-mono truncate max-w-[45px] text-center <?= $isLast ? 'text-ink font-semibold' : 'text-wethersfield' ?>">
                                            <?= htmlspecialchars($m['group_label']) ?>
                                        </p>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                            <p class="text-xs text-wethersfield font-mono mt-4 text-center">Hover over chart bars to view precise revenue</p>
                        <?php endif; ?>
                    </div>

                    <!-- Category Breakdown -->
                    <div class="bg-white border border-tropical/50 rounded-2xl p-7">
                        <p class="font-display font-semibold text-lg text-ink mb-6">Sales by Category</p>
                        <?php if (empty($categorySales) || $totalCategoryRevenue == 0): ?>
                            <div class="flex flex-col items-center justify-center py-8">
                                <svg class="w-10 h-10 text-tropical/40 mb-3" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 17.25v1.007a3 3 0 01-.879 2.122L7.5 21h9l-.621-.621A3 3 0 0115 18.257V17.25m6-12V15a2.25 2.25 0 01-2.25 2.25H5.25A2.25 2.25 0 013 15V5.25m18 0A2.25 2.25 0 0018.75 3H5.25A2.25 2.25 0 003 5.25m18 0V12a2.25 2.25 0 01-2.25 2.25H5.25A2.25 2.25 0 013 12V5.25" />
                                </svg>
                                <p class="text-sm text-wethersfield">No category sales recorded</p>
                            </div>
                        <?php else: ?>
                            <div class="space-y-4">
                                <?php foreach ($categorySales as $i => $cat):
                                    $pct = $totalCategoryRevenue > 0 ? round(($cat['revenue'] / $totalCategoryRevenue) * 100, 1) : 0;
                                    $color = $categoryColors[$i % count($categoryColors)];
                                ?>
                                    <div>
                                        <div class="flex justify-between text-xs font-mono mb-1.5">
                                            <span class="flex items-center gap-2">
                                                <span class="w-2.5 h-2.5 rounded-full inline-block" style="background:<?= $color ?>"></span>
                                                <?= htmlspecialchars($cat['name']) ?>
                                            </span>
                                            <span><?= $pct ?>%</span>
                                        </div>
                                        <div class="w-full h-2 bg-glacial rounded-full overflow-hidden">
                                            <div class="h-full rounded-full" style="width:<?= $pct ?>%; background:<?= $color ?>"></div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- TOP PRODUCTS + LOW STOCK -->
                <div class="grid lg:grid-cols-2 gap-6">

                    <!-- Top Selling Products -->
                    <div class="bg-white border border-tropical/50 rounded-2xl p-7">
                        <p class="font-display font-semibold text-lg text-ink mb-5">Top Selling Products</p>
                        <?php if (empty($topProducts)): ?>
                            <div class="flex flex-col items-center justify-center py-8">
                                <svg class="w-10 h-10 text-tropical/40 mb-3" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M20.25 7.5l-.625 10.632a2.25 2.25 0 01-2.247 2.118H6.622a2.25 2.25 0 01-2.247-2.118L3.75 7.5m8.25 3.75h4.5m-4.5 3.75h4.5m-6-3.75h.008v.008H11.25v-.008zm-3 0h.008v.008H8.25v-.008z" />
                                </svg>
                                <p class="text-sm text-wethersfield">No products sold in this period</p>
                            </div>
                        <?php else: ?>
                            <div class="space-y-4">
                                <?php foreach ($topProducts as $i => $p): 
                                    $imagePath = getProductImage($p['image_url']);
                                ?>
                                    <div class="flex items-center gap-3">
                                        <span class="font-mono text-xs text-wethersfield w-4"><?= $i + 1 ?></span>
                                        <img src="<?= htmlspecialchars($imagePath) ?>" 
                                            class="w-11 h-11 rounded-xl object-contain bg-glacial p-1 border border-tropical/30"
                                            onerror="this.src='https://images.unsplash.com/photo-1511707171634-5f897ff02aa9?q=80&w=150&auto=format&fit=crop'"
                                            alt="<?= htmlspecialchars($p['name']) ?>">
                                        <div class="flex-1 min-w-0">
                                            <p class="text-sm font-medium text-ink truncate" title="<?= htmlspecialchars($p['name']) ?>">
                                                <?= htmlspecialchars($p['name']) ?>
                                            </p>
                                            <p class="text-xs text-wethersfield font-mono"><?= $p['units_sold'] ?> units sold</p>
                                        </div>
                                        <p class="font-mono text-sm font-semibold"><?= formatPrice($p['revenue']) ?></p>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>

                    <!-- Low Stock Alerts -->
                    <div class="bg-white border border-tropical/50 rounded-2xl p-7">
                        <div class="flex items-center justify-between mb-5">
                            <p class="font-display font-semibold text-lg text-ink">Low Stock Alerts</p>
                            <span class="font-mono text-xs bg-carbon/10 text-carbon px-3 py-1 rounded-full"><?= count($lowStock) ?> items</span>
                        </div>
                        <?php if (empty($lowStock)): ?>
                            <div class="flex flex-col items-center justify-center py-8">
                                <svg class="w-10 h-10 text-siberian/30 mb-3" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75m-3-7.036A11.959 11.959 0 013.598 6 11.99 11.99 0 003 9.749c0 5.592 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.31-.21-2.571-.598-3.751h-.152c-3.196 0-6.1-1.248-8.25-3.285z" />
                                </svg>
                                <p class="text-sm text-wethersfield">All inventory levels are stable</p>
                            </div>
                        <?php else: ?>
                            <div class="space-y-4">
                                <?php foreach ($lowStock as $p): 
                                    $imagePath = getProductImage($p['image_url']);
                                ?>
                                    <div class="flex items-center gap-3">
                                        <img src="<?= htmlspecialchars($imagePath) ?>" 
                                            class="w-11 h-11 rounded-xl object-contain bg-glacial p-1 border border-tropical/30"
                                            onerror="this.src='https://images.unsplash.com/photo-1511707171634-5f897ff02aa9?q=80&w=150&auto=format&fit=crop'"
                                            alt="<?= htmlspecialchars($p['name']) ?>">
                                        <div class="flex-1 min-w-0">
                                            <p class="text-sm font-medium text-ink truncate" title="<?= htmlspecialchars($p['name']) ?>">
                                                <?= htmlspecialchars($p['name']) ?>
                                            </p>
                                            <p class="text-xs text-wethersfield font-mono">
                                                <?= $p['stock_quantity'] == 0 ? 'Out of stock' : 'Only ' . $p['stock_quantity'] . ' units left' ?>
                                            </p>
                                        </div>
                                        <a href="products-manage.php" class="text-xs font-semibold text-siberian hover:underline shrink-0 no-print">Restock</a>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>

                </div>

            </div>
        </div>
    </div>

</body>
</html>