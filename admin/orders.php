<?php
session_start();
$redirectPrefix = '../';
require_once __DIR__ . '/../includes/admin-guard.php';
require_once __DIR__ . '/../config/db.php';

/**
 * ============================================================
 * ADMIN ORDERS PAGE — admin/orders.php
 * Real orders list with status filter tabs. Clicking a row loads
 * that order's full detail (items + address) via a small AJAX
 * call to api/admin/orders/detail.php, then the status update
 * form POSTs to api/admin/orders/update-status.php.
 * ============================================================
 */

$statusFilter = $_GET['status'] ?? 'All';
$search = trim($_GET['search'] ?? '');

$where = [];
$params = [];

if ($statusFilter !== 'All') {
    $where[] = "o.current_status = :status";
    $params['status'] = $statusFilter;
}
if ($search !== '') {
    $where[] = "(o.order_number LIKE :search OR u.name LIKE :search)";
    $params['search'] = "%{$search}%";
}
$whereSql = $where ? ('WHERE ' . implode(' AND ', $where)) : '';

$stmt = $pdo->prepare("
    SELECT o.id, o.order_number, o.created_at, o.total, o.payment_method, o.current_status,
           u.name AS customer_name,
           (SELECT COUNT(*) FROM order_items WHERE order_id = o.id) AS item_count
    FROM orders o
    JOIN users u ON o.user_id = u.id
    {$whereSql}
    ORDER BY o.created_at DESC
");
$stmt->execute($params);
$orders = $stmt->fetchAll();

// ---- Status counts for the filter tabs ----
$counts = $pdo->query("
    SELECT current_status, COUNT(*) AS total FROM orders GROUP BY current_status
")->fetchAll(PDO::FETCH_KEY_PAIR);
$totalOrders = array_sum($counts);

function formatPrice($price)
{
    return 'Rs. ' . number_format($price, 0);
}

$statusBadgeClass = [
    'Pending' => 'bg-wethersfield/10 text-wethersfield',
    'Processing' => 'bg-siberian/10 text-siberian',
    'Shipped' => 'bg-carbon/10 text-carbon',
    'Delivered' => 'bg-siberian text-glacial',
    'Cancelled' => 'bg-wethersfield/20 text-carbon',
];
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Orders — Western Mobile Admin</title>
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

        .sidebar-link {
            transition: background .2s ease, color .2s ease;
        }

        .sidebar-link:hover {
            background: rgba(235, 241, 237, 0.06);
        }

        .sidebar-link.active {
            background: #50605A;
            color: #EBF1ED;
        }

        .btn-primary {
            transition: background .3s ease, transform .2s ease;
        }

        .btn-primary:hover {
            background: #3f4c47;
            transform: translateY(-1px);
        }

        #mobileSidebar {
            transition: transform .3s ease;
        }

        tbody tr {
            cursor: pointer;
            transition: background .2s ease;
        }

        tbody tr:hover {
            background: #EBF1ED;
        }

        #orderDrawer,
        #orderDrawer .drawer-panel {
            transition: opacity .25s ease, transform .3s ease;
        }

        .filter-tab.active {
            background: #121212;
            color: #EBF1ED;
        }
    </style>
</head>

<body class="text-carbon bg-glacial">

    <div class="flex min-h-screen">
        
        <?php require_once __DIR__ . '/includes/sidebar.php'; ?>

        <!-- ============ MAIN ============ -->
        <div class="flex-1 min-w-0">
            <header
                class="bg-white border-b border-tropical/40 h-20 flex items-center justify-between px-6 lg:px-10 sticky top-0 z-40">
                <div class="flex items-center gap-4">
                    <button onclick="document.getElementById('mobileSidebar').classList.remove('-translate-x-full')"
                        class="lg:hidden">
                        <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                d="M3.75 6.75h16.5M3.75 12h16.5M3.75 17.25h16.5" />
                        </svg>
                    </button>
                    <div>
                        <h1 class="font-display font-bold text-xl text-ink">Orders</h1>
                        <p class="text-xs text-wethersfield font-mono hidden sm:block"><?= $totalOrders ?> total orders
                        </p>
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

                <!-- Status filter tabs -->
                <form method="GET" action="orders.php" class="flex flex-wrap items-center gap-2 mb-6 font-mono text-xs">
                    <?php foreach (['All', 'Pending', 'Processing', 'Shipped', 'Delivered', 'Cancelled'] as $status): ?>
                        <button type="submit" name="status" value="<?= $status ?>"
                            class="filter-tab px-4 py-2 rounded-full <?= $statusFilter === $status ? 'active' : 'bg-white border border-tropical' ?>">
                            <?= $status ?> <span
                                class="opacity-60"><?= $status === 'All' ? $totalOrders : ($counts[$status] ?? 0) ?></span>
                        </button>
                    <?php endforeach; ?>

                    <div class="ml-auto">
                        <input type="text" name="search" value="<?= htmlspecialchars($search) ?>"
                            placeholder="Search order # or customer"
                            class="pl-4 pr-4 py-2.5 border border-tropical rounded-full text-sm w-64 bg-white font-body">
                    </div>
                </form>

                <!-- Orders table -->
                <div class="bg-white border border-tropical/50 rounded-2xl overflow-hidden">
                    <div class="overflow-x-auto">
                        <table class="w-full text-sm min-w-[760px]">
                            <thead>
                                <tr
                                    class="text-left font-mono text-xs uppercase tracking-widest text-wethersfield border-b border-tropical/40 bg-glacial">
                                    <th class="px-6 py-4">Order #</th>
                                    <th class="px-6 py-4">Customer</th>
                                    <th class="px-6 py-4">Date</th>
                                    <th class="px-6 py-4">Items</th>
                                    <th class="px-6 py-4">Total</th>
                                    <th class="px-6 py-4">Payment</th>
                                    <th class="px-6 py-4">Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($orders)): ?>
                                    <tr>
                                        <td colspan="7" class="px-6 py-12 text-center text-wethersfield">No orders match
                                            this filter.</td>
                                    </tr>
                                <?php endif; ?>
                                <?php foreach ($orders as $order): ?>
                                    <tr onclick="openDrawer(<?= $order['id'] ?>)"
                                        class="border-b border-tropical/30 last:border-0">
                                        <td class="px-6 py-4 font-mono text-ink font-medium">
                                            #<?= htmlspecialchars($order['order_number']) ?></td>
                                        <td class="px-6 py-4"><?= htmlspecialchars($order['customer_name']) ?></td>
                                        <td class="px-6 py-4 text-wethersfield font-mono">
                                            <?= date('d M Y', strtotime($order['created_at'])) ?></td>
                                        <td class="px-6 py-4 text-wethersfield"><?= $order['item_count'] ?>
                                            item<?= $order['item_count'] == 1 ? '' : 's' ?></td>
                                        <td class="px-6 py-4 font-mono"><?= formatPrice($order['total']) ?></td>
                                        <td class="px-6 py-4 text-wethersfield">
                                            <?= htmlspecialchars($order['payment_method']) ?></td>
                                        <td class="px-6 py-4"><span
                                                class="font-mono text-xs <?= $statusBadgeClass[$order['current_status']] ?? '' ?> px-3 py-1.5 rounded-full"><?= $order['current_status'] ?></span>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- ============ ORDER DETAIL DRAWER ============ -->
    <div id="orderDrawer" class="fixed inset-0 z-[80] hidden opacity-0">
        <div class="absolute inset-0 bg-ink/60" onclick="closeDrawer()"></div>
        <div
            class="drawer-panel absolute right-0 top-0 h-full w-full sm:w-[460px] bg-white overflow-y-auto translate-x-full">
            <div id="drawerContent" class="p-7">
                <p class="text-wethersfield text-sm font-mono">Loading order details...</p>
            </div>
        </div>
    </div>

    <script>
        function openDrawer(orderId) {
            const drawer = document.getElementById('orderDrawer');
            const panel = drawer.querySelector('.drawer-panel');
            drawer.classList.remove('hidden');
            requestAnimationFrame(() => {
                drawer.classList.remove('opacity-0');
                panel.classList.remove('translate-x-full');
            });

            document.getElementById('drawerContent').innerHTML = '<p class="text-wethersfield text-sm font-mono">Loading order details...</p>';

            fetch('../api/admin/orders/detail.php?id=' + orderId)
                .then(res => res.text())
                .then(html => { document.getElementById('drawerContent').innerHTML = html; })
                .catch(() => {
                    document.getElementById('drawerContent').innerHTML = '<p class="text-wethersfield text-sm">Could not load this order. Please try again.</p>';
                });
        }

        function closeDrawer() {
            const drawer = document.getElementById('orderDrawer');
            const panel = drawer.querySelector('.drawer-panel');
            drawer.classList.add('opacity-0');
            panel.classList.add('translate-x-full');
            setTimeout(() => drawer.classList.add('hidden'), 300);
        }
    </script>

</body>

</html>