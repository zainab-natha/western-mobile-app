<?php
session_start();
$redirectPrefix = '../';
require_once __DIR__ . '/../includes/admin-guard.php';
require_once __DIR__ . '/../config/db.php';

/**
 * ============================================================
 * ADMIN DASHBOARD — admin/dashboard.php
 * Every number here is a real query — this file was the one
 * page in the admin section that got missed during the backend
 * build and was still the old static dummy version until now.
 * ============================================================
 */

function formatPrice($price) { return 'Rs. ' . number_format($price, 0); }

// ---- Helper function to get correct image path ----
function getProductImage($imageUrl) {
    if (empty($imageUrl)) {
        return 'https://images.unsplash.com/photo-1511707171634-5f897ff02aa9?q=80&w=150&auto=format&fit=crop';
    }
    // If it's already a full URL
    if (strpos($imageUrl, 'http://') === 0 || strpos($imageUrl, 'https://') === 0) {
        return $imageUrl;
    }
    // If it starts with 'assets/', it's a relative path from the root
    if (strpos($imageUrl, 'assets/') === 0) {
        return '../' . $imageUrl;
    }
    // If it starts with 'uploads/'
    if (strpos($imageUrl, 'uploads/') === 0) {
        return '../assets/' . $imageUrl;
    }
    // Fallback
    return '../' . $imageUrl;
}

// ---- Today vs yesterday revenue ----
$todayRevenue = $pdo->query("
    SELECT COALESCE(SUM(total),0) FROM orders
    WHERE DATE(created_at) = CURDATE() AND current_status != 'Cancelled'
")->fetchColumn();

$yesterdayRevenue = $pdo->query("
    SELECT COALESCE(SUM(total),0) FROM orders
    WHERE DATE(created_at) = DATE_SUB(CURDATE(), INTERVAL 1 DAY) AND current_status != 'Cancelled'
")->fetchColumn();

$revenueChange = $yesterdayRevenue > 0
    ? round((($todayRevenue - $yesterdayRevenue) / $yesterdayRevenue) * 100, 1)
    : ($todayRevenue > 0 ? 100 : 0);

// ---- Orders today + how many are still pending/processing ----
$ordersToday = $pdo->query("SELECT COUNT(*) FROM orders WHERE DATE(created_at) = CURDATE()")->fetchColumn();
$ordersAwaiting = $pdo->query("SELECT COUNT(*) FROM orders WHERE current_status IN ('Pending','Processing')")->fetchColumn();

// ---- Products + categories ----
$totalProducts = $pdo->query("SELECT COUNT(*) FROM products WHERE is_published = 1")->fetchColumn();
$totalCategories = $pdo->query("SELECT COUNT(*) FROM categories")->fetchColumn();

// ---- Low stock count ----
$lowStockCount = $pdo->query("
    SELECT COUNT(*) FROM products WHERE stock_quantity <= low_stock_threshold AND is_published = 1
")->fetchColumn();

// ---- Sales for the last 7 days (for the bar chart) ----
$weekSales = $pdo->query("
    SELECT DATE(created_at) AS day, DATE_FORMAT(created_at, '%a') AS day_label, 
           COALESCE(SUM(total), 0) AS revenue
    FROM orders
    WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL 6 DAY) AND current_status != 'Cancelled'
    GROUP BY day, day_label
    ORDER BY day ASC
")->fetchAll();

// Fill in any missing days as zero so the chart always shows 7 bars
$salesByDay = [];
foreach ($weekSales as $row) { 
    $salesByDay[$row['day']] = $row; 
}

$chartDays = [];
$hasSales = false;
for ($i = 6; $i >= 0; $i--) {
    $date = date('Y-m-d', strtotime("-{$i} days"));
    $dayData = $salesByDay[$date] ?? [
        'day' => $date, 
        'day_label' => date('D', strtotime($date)), 
        'revenue' => 0
    ];
    $chartDays[] = $dayData;
    if ($dayData['revenue'] > 0) {
        $hasSales = true;
    }
}

// Calculate max revenue for chart scaling (only if there are sales)
$maxDayRevenue = 1;
if ($hasSales) {
    $revenues = array_column($chartDays, 'revenue');
    $maxDayRevenue = max($revenues) ?: 1;
}

// ---- Top selling products (all-time, top 4) ----
$topProducts = $pdo->query("
    SELECT p.id, p.name,
           (SELECT image_url FROM product_images WHERE product_id = p.id ORDER BY sort_order LIMIT 1) AS image_url,
           SUM(oi.quantity) AS units_sold,
           SUM(oi.quantity * oi.price_at_purchase) AS revenue
    FROM order_items oi
    JOIN products p ON oi.product_id = p.id
    JOIN orders o ON oi.order_id = o.id
    WHERE o.current_status != 'Cancelled'
    GROUP BY p.id, p.name
    ORDER BY units_sold DESC
    LIMIT 4
")->fetchAll();

// ---- Recent orders (last 5) ----
$recentOrders = $pdo->query("
    SELECT o.order_number, o.total, o.current_status,
           u.name AS customer_name,
           (SELECT COUNT(*) FROM order_items WHERE order_id = o.id) AS item_count
    FROM orders o
    JOIN users u ON o.user_id = u.id
    ORDER BY o.created_at DESC
    LIMIT 5
")->fetchAll();

$statusBadgeClass = [
    'Pending'    => 'bg-wethersfield/10 text-wethersfield',
    'Processing' => 'bg-siberian/10 text-siberian',
    'Shipped'    => 'bg-carbon/10 text-carbon',
    'Delivered'  => 'bg-siberian text-glacial',
    'Cancelled'  => 'bg-wethersfield/20 text-carbon',
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Dashboard — Western Mobile Admin</title>
<script src="https://cdn.tailwindcss.com"></script>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:opsz,wght@12..96,400;12..96,500;12..96,600;12..96,700;12..96,800&family=Inter:wght@400;500;600;700&family=IBM+Plex+Mono:wght@400;500;600&display=swap" rel="stylesheet">
<script>
  tailwind.config = { theme: { extend: {
    colors: { glacial:'#EBF1ED', tropical:'#B9CABE', wethersfield:'#81938A', siberian:'#50605A', carbon:'#2D2E2B', ink:'#121212' },
    fontFamily: { display:['"Bricolage Grotesque"','sans-serif'], body:['Inter','sans-serif'], mono:['"IBM Plex Mono"','monospace'] }
  }}}
</script>
<style>
  body { font-family: 'Inter', sans-serif; background:#EBF1ED; }
  .font-display { font-family: 'Bricolage Grotesque', sans-serif; }
  .sidebar-link { transition: background .2s ease, color .2s ease; }
  .sidebar-link:hover { background: rgba(235,241,237,0.06); }
  .sidebar-link.active { background: #50605A; color: #EBF1ED; }
  #mobileSidebar { transition: transform .3s ease; }
  .kpi-card { transition: transform .3s ease, box-shadow .3s ease; }
  .kpi-card:hover { transform: translateY(-4px); box-shadow: 0 16px 32px -10px rgba(18,18,18,0.15); }
  .bar { transition: height 1s ease; }
  
  @keyframes pulse-dot {
    0%, 100% { opacity: 0.3; transform: scale(1); }
    50% { opacity: 0.8; transform: scale(1.1); }
  }
  .pulse-dot {
    animation: pulse-dot 2s ease-in-out infinite;
  }
</style>
</head>
<body class="text-carbon bg-glacial">

<div class="flex min-h-screen">
  
  <?php require_once __DIR__ . '/includes/sidebar.php'; ?>

  <!-- ============ MAIN ============ -->
  <div class="flex-1 min-w-0">
    <header class="bg-white border-b border-tropical/40 h-20 flex items-center justify-between px-6 lg:px-10 sticky top-0 z-40">
      <div class="flex items-center gap-4">
        <button onclick="document.getElementById('mobileSidebar').classList.remove('-translate-x-full')" class="lg:hidden">
          <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5M3.75 17.25h16.5"/></svg>
        </button>
        <div>
          <h1 class="font-display font-bold text-xl text-ink">Dashboard</h1>
          <p class="text-xs text-wethersfield font-mono hidden sm:block"><?= date('l, d F Y') ?></p>
        </div>
      </div>
    </header>

    <div class="p-6 lg:p-10">

      <?php if (!empty($_SESSION['admin_message'])): ?>
        <div class="bg-siberian/10 border border-siberian/30 text-siberian text-sm rounded-xl px-5 py-4 mb-6">
          <?= htmlspecialchars($_SESSION['admin_message']) ?>
          <?php unset($_SESSION['admin_message']); ?>
        </div>
      <?php endif; ?>

      <!-- ============ WELCOME BANNER ============ -->
      <div class="relative rounded-3xl overflow-hidden h-44 mb-8">
        <img src="https://images.unsplash.com/photo-1580910051074-3eb694886505?q=80&w=1600&auto=format&fit=crop" class="absolute inset-0 w-full h-full object-cover" alt="Shop banner">
        <div class="absolute inset-0 bg-gradient-to-r from-ink/95 via-ink/70 to-transparent"></div>
        <div class="relative z-10 h-full flex flex-col justify-center px-8 text-glacial max-w-md">
          <p class="font-mono text-xs text-tropical uppercase tracking-widest">Welcome back, <?= htmlspecialchars(explode(' ', $_SESSION['user_name'])[0]) ?></p>
          <h2 class="font-display text-2xl font-bold mt-2">Here's how the shop is doing today</h2>
          <?php if ($ordersAwaiting > 0): ?>
            <p class="text-wethersfield text-sm mt-2"><?= $ordersAwaiting ?> order<?= $ordersAwaiting == 1 ? '' : 's' ?> need<?= $ordersAwaiting == 1 ? 's' : '' ?> processing — check the queue below.</p>
          <?php else: ?>
            <p class="text-wethersfield text-sm mt-2">All caught up — no orders waiting on you right now.</p>
          <?php endif; ?>
        </div>
      </div>

      <!-- ============ KPI CARDS ============ -->
      <div class="grid sm:grid-cols-2 xl:grid-cols-4 gap-5 mb-8">
        <div class="kpi-card bg-white border border-tropical/50 rounded-2xl p-6">
          <div class="flex items-center justify-between">
            <p class="text-xs font-mono uppercase tracking-widest text-wethersfield">Today's Revenue</p>
            <?php if ($todayRevenue > 0 && $revenueChange != 0): ?>
              <span class="text-xs font-mono <?= $revenueChange > 0 ? 'text-siberian bg-siberian/10' : 'text-wethersfield bg-wethersfield/10' ?> px-2 py-0.5 rounded-full"><?= $revenueChange > 0 ? '+' : '' ?><?= $revenueChange ?>%</span>
            <?php elseif ($todayRevenue == 0 && $yesterdayRevenue > 0): ?>
              <span class="text-xs font-mono text-wethersfield bg-wethersfield/10 px-2 py-0.5 rounded-full">-100%</span>
            <?php endif; ?>
          </div>
          <p class="font-display font-bold text-3xl text-ink mt-3">
            <?= $todayRevenue > 0 ? formatPrice($todayRevenue) : '<span class="text-wethersfield">Rs. 0</span>' ?>
          </p>
          <p class="text-xs text-wethersfield font-mono mt-1">
            <?php if ($yesterdayRevenue > 0): ?>
              vs <?= formatPrice($yesterdayRevenue) ?> yesterday
            <?php else: ?>
              No sales recorded yet
            <?php endif; ?>
          </p>
        </div>

        <div class="kpi-card bg-white border border-tropical/50 rounded-2xl p-6">
          <p class="text-xs font-mono uppercase tracking-widest text-wethersfield">Orders Today</p>
          <p class="font-display font-bold text-3xl text-ink mt-3">
            <?= $ordersToday > 0 ? $ordersToday : '<span class="text-wethersfield">0</span>' ?>
          </p>
          <p class="text-xs text-wethersfield font-mono mt-1">
            <?= $ordersAwaiting > 0 ? $ordersAwaiting . ' awaiting processing' : 'All orders processed' ?>
          </p>
        </div>

        <div class="kpi-card bg-white border border-tropical/50 rounded-2xl p-6">
          <p class="text-xs font-mono uppercase tracking-widest text-wethersfield">Total Products</p>
          <p class="font-display font-bold text-3xl text-ink mt-3"><?= $totalProducts ?></p>
          <p class="text-xs text-wethersfield font-mono mt-1">across <?= $totalCategories ?> categories</p>
        </div>

        <div class="kpi-card bg-white border border-tropical/50 rounded-2xl p-6">
          <p class="text-xs font-mono uppercase tracking-widest text-wethersfield">Low Stock Alerts</p>
          <p class="font-display font-bold text-3xl text-ink mt-3">
            <?= $lowStockCount > 0 ? $lowStockCount : '<span class="text-siberian">0</span>' ?>
          </p>
          <p class="text-xs text-wethersfield font-mono mt-1">
            <?= $lowStockCount > 0 ? 'products below threshold' : 'All products well stocked' ?>
          </p>
        </div>
      </div>

      <!-- ============ CHART + TOP PRODUCTS ============ -->
      <div class="grid lg:grid-cols-[1.4fr_1fr] gap-6 mb-8">

        <!-- ============ SALES CHART ============ -->
        <div class="bg-white border border-tropical/50 rounded-2xl p-7">
          <p class="font-display font-semibold text-lg text-ink mb-6">Sales This Week</p>
          
          <?php if (!$hasSales): ?>
            <!-- Empty state for chart -->
            <div class="flex flex-col items-center justify-center h-52">
              <svg class="w-12 h-12 text-tropical/50 mb-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 3v11.25A2.25 2.25 0 006 16.5h2.25M3.75 3h-1.5m1.5 0h16.5m0 0h1.5m-1.5 0v11.25A2.25 2.25 0 0118 16.5h-2.25m-7.5 0h7.5m-7.5 0l-1 3m7.5-3l1 3m0-15V21m0 0h-1.5m1.5 0h1.5" />
              </svg>
              <p class="text-sm text-wethersfield font-medium">No sales recorded this week</p>
              <p class="text-xs text-wethersfield/70 mt-1">Sales data will appear here once orders are placed</p>
            </div>
          <?php else: ?>
            <!-- Chart with data -->
            <div class="flex items-end justify-between gap-3 h-52">
              <?php foreach ($chartDays as $i => $day):
                $heightPct = $day['revenue'] > 0 ? max(6, ($day['revenue'] / $maxDayRevenue) * 100) : 2;
                $isToday = $i === count($chartDays) - 1;
                $hasValue = $day['revenue'] > 0;
              ?>
                <div class="flex-1 flex flex-col items-center gap-2 group relative">
                  <?php if ($hasValue): ?>
                    <span class="text-[9px] font-mono text-wethersfield opacity-0 group-hover:opacity-100 transition-opacity mb-0.5"><?= formatPrice($day['revenue']) ?></span>
                  <?php endif; ?>
                  <div class="w-full flex flex-col items-end">
                    <div class="bar w-full <?= $isToday ? 'bg-siberian' : 'bg-tropical/50' ?> rounded-t-lg" style="height:<?= $heightPct ?>%; min-height:<?= $hasValue ? '4px' : '2px' ?>;"></div>
                  </div>
                  <p class="text-[10px] font-mono <?= $isToday ? 'text-ink font-semibold' : 'text-wethersfield' ?>"><?= $day['day_label'] ?></p>
                </div>
              <?php endforeach; ?>
            </div>
            <p class="text-xs text-wethersfield font-mono mt-4 text-center">Hover over bars to see daily revenue</p>
          <?php endif; ?>
        </div>

        <!-- ============ TOP SELLING PRODUCTS ============ -->
        <div class="bg-white border border-tropical/50 rounded-2xl p-7">
          <p class="font-display font-semibold text-lg text-ink mb-5">Top Selling Products</p>
          <?php if (empty($topProducts)): ?>
            <div class="flex flex-col items-center justify-center py-8">
              <svg class="w-10 h-10 text-tropical/40 mb-3" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M20.25 7.5l-.625 10.632a2.25 2.25 0 01-2.247 2.118H6.622a2.25 2.25 0 01-2.247-2.118L3.75 7.5m8.25 3.75h4.5m-4.5 3.75h4.5m-6-3.75h.008v.008H11.25v-.008zm-3 0h.008v.008H8.25v-.008z" />
              </svg>
              <p class="text-sm text-wethersfield">No products sold yet</p>
              <p class="text-xs text-wethersfield/70 mt-1">Top sellers will appear here once orders are placed</p>
            </div>
          <?php else: ?>
            <div class="space-y-4">
              <?php foreach ($topProducts as $p): 
                $imagePath = getProductImage($p['image_url']);
              ?>
                <div class="flex items-center gap-3">
                  <img src="<?= htmlspecialchars($imagePath) ?>" 
                       class="w-12 h-12 rounded-xl object-contain bg-glacial p-1 border border-tropical/30"
                       onerror="this.src='https://images.unsplash.com/photo-1511707171634-5f897ff02aa9?q=80&w=150&auto=format&fit=crop'"
                       alt="<?= htmlspecialchars($p['name']) ?>">
                  <div class="flex-1 min-w-0">
                    <p class="text-sm font-medium text-ink truncate" title="<?= htmlspecialchars($p['name']) ?>"><?= htmlspecialchars($p['name']) ?></p>
                    <p class="text-xs text-wethersfield font-mono"><?= $p['units_sold'] ?> sold all-time</p>
                  </div>
                  <p class="font-mono text-sm font-semibold"><?= formatPrice($p['revenue']) ?></p>
                </div>
              <?php endforeach; ?>
            </div>
          <?php endif; ?>
          <a href="reports.php" class="block text-center text-sm font-semibold text-siberian mt-6 hover:underline">View Full Report →</a>
        </div>
      </div>

      <!-- ============ RECENT ORDERS ============ -->
      <div class="bg-white border border-tropical/50 rounded-2xl overflow-hidden">
        <div class="flex items-center justify-between p-7 pb-0">
          <p class="font-display font-semibold text-lg text-ink">Recent Orders</p>
          <a href="orders.php" class="text-sm font-semibold text-siberian hover:underline">View All →</a>
        </div>
        <?php if (empty($recentOrders)): ?>
          <div class="flex flex-col items-center justify-center py-12">
            <svg class="w-10 h-10 text-tropical/40 mb-3" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.2">
              <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 10.5V6a3.75 3.75 0 10-7.5 0v4.5m11.356-1.993l1.263 12.02a1.125 1.125 0 01-1.12 1.23H4.252a1.125 1.125 0 01-1.12-1.23l1.263-12.02a1.125 1.125 0 011.12-.99h12.726a1.125 1.125 0 011.12.99z" />
            </svg>
            <p class="text-sm text-wethersfield">No orders placed yet</p>
            <p class="text-xs text-wethersfield/70 mt-1">Recent orders will appear here once customers place orders</p>
          </div>
        <?php else: ?>
          <div class="overflow-x-auto mt-5">
            <table class="w-full text-sm min-w-[640px]">
              <thead>
                <tr class="text-left font-mono text-xs uppercase tracking-widest text-wethersfield border-b border-tropical/40">
                  <th class="px-7 py-3">Order #</th>
                  <th class="px-7 py-3">Customer</th>
                  <th class="px-7 py-3">Items</th>
                  <th class="px-7 py-3">Total</th>
                  <th class="px-7 py-3">Status</th>
                </tr>
              </thead>
              <tbody class="divide-y divide-tropical/30">
                <?php foreach ($recentOrders as $order): ?>
                  <tr class="hover:bg-glacial/50 transition-colors">
                    <td class="px-7 py-4 font-mono text-ink font-medium">#<?= htmlspecialchars($order['order_number']) ?></td>
                    <td class="px-7 py-4"><?= htmlspecialchars($order['customer_name']) ?></td>
                    <td class="px-7 py-4 text-wethersfield"><?= $order['item_count'] ?> item<?= $order['item_count'] == 1 ? '' : 's' ?></td>
                    <td class="px-7 py-4 font-mono"><?= formatPrice($order['total']) ?></td>
                    <td class="px-7 py-4"><span class="font-mono text-xs <?= $statusBadgeClass[$order['current_status']] ?? 'bg-wethersfield/10 text-wethersfield' ?> px-3 py-1.5 rounded-full"><?= htmlspecialchars($order['current_status']) ?></span></td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        <?php endif; ?>
        <div class="h-6"></div>
      </div>

    </div>
  </div>
</div>

</body>
</html>