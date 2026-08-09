<?php
session_start();
$redirectPrefix = '../';
require_once __DIR__ . '/../includes/admin-guard.php';
require_once __DIR__ . '/../config/db.php';

/**
 * ============================================================
 * ADMIN CUSTOMERS PAGE — admin/customers.php
 * Lists real customers (role = 'customer') with order count and
 * lifetime spend, calculated live from the orders table.
 * Clicking a row loads full detail via AJAX from
 * api/admin/customers/detail.php
 * ============================================================
 */

$search = trim($_GET['search'] ?? '');
$sort = $_GET['sort'] ?? 'recent';

$where = ["u.role = 'customer'"];
$params = [];

if ($search !== '') {
    $where[] = "(u.name LIKE :search OR u.email LIKE :search OR u.phone LIKE :search)";
    $params['search'] = "%{$search}%";
}
$whereSql = implode(' AND ', $where);

$orderBy = match ($sort) {
    'orders' => 'order_count DESC',
    'spend' => 'total_spent DESC',
    default => 'u.created_at DESC',
};

$stmt = $pdo->prepare("
    SELECT u.id, u.name, u.email, u.phone, u.created_at,
           COUNT(o.id) AS order_count,
           COALESCE(SUM(o.total), 0) AS total_spent
    FROM users u
    LEFT JOIN orders o ON o.user_id = u.id
    WHERE {$whereSql}
    GROUP BY u.id, u.name, u.email, u.phone, u.created_at
    ORDER BY {$orderBy}
");
$stmt->execute($params);
$customers = $stmt->fetchAll();

// ---- Summary stats ----
$totalCustomers = $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'customer'")->fetchColumn();

$repeatCustomers = $pdo->query("
    SELECT COUNT(*) FROM (
        SELECT user_id FROM orders GROUP BY user_id HAVING COUNT(*) > 1
    ) AS repeat_buyers
")->fetchColumn();

$avgLifetimeValue = $pdo->query("
    SELECT COALESCE(AVG(customer_total), 0) FROM (
        SELECT user_id, SUM(total) AS customer_total FROM orders GROUP BY user_id
    ) AS totals
")->fetchColumn();

function formatPrice($price)
{
    return 'Rs. ' . number_format($price, 0);
}

function initials($name)
{
    $parts = explode(' ', trim($name));
    $letters = strtoupper(substr($parts[0], 0, 1) . (count($parts) > 1 ? substr(end($parts), 0, 1) : ''));
    return $letters;
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Customers — Western Mobile Admin</title>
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

        #mobileSidebar {
            transition: transform .3s ease;
        }

        .kpi-card {
            transition: transform .3s ease, box-shadow .3s ease;
        }

        .kpi-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 16px 32px -10px rgba(18, 18, 18, 0.15);
        }

        tbody tr {
            cursor: pointer;
            transition: background .2s ease;
        }

        tbody tr:hover {
            background: #EBF1ED;
        }

        #customerDrawer,
        #customerDrawer .drawer-panel {
            transition: opacity .25s ease, transform .3s ease;
        }

        .avatar-ring {
            background: linear-gradient(135deg, #50605A, #B9CABE);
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
                        <h1 class="font-display font-bold text-xl text-ink">Customers</h1>
                        <p class="text-xs text-wethersfield font-mono hidden sm:block"><?= $totalCustomers ?> registered
                            customers</p>
                    </div>
                </div>
            </header>

            <div class="p-6 lg:p-10">

                <!-- Stats -->
                <div class="grid sm:grid-cols-3 gap-5 mb-8">
                    <div class="kpi-card bg-white border border-tropical/50 rounded-2xl p-6">
                        <p class="text-xs font-mono uppercase tracking-widest text-wethersfield">Total Customers</p>
                        <p class="font-display font-bold text-3xl text-ink mt-3"><?= $totalCustomers ?></p>
                    </div>
                    <div class="kpi-card bg-white border border-tropical/50 rounded-2xl p-6">
                        <p class="text-xs font-mono uppercase tracking-widest text-wethersfield">Repeat Customers</p>
                        <p class="font-display font-bold text-3xl text-ink mt-3"><?= $repeatCustomers ?></p>
                        <p class="text-xs font-mono text-wethersfield mt-1">
                            <?= $totalCustomers > 0 ? round(($repeatCustomers / $totalCustomers) * 100, 1) : 0 ?>% of
                            total base</p>
                    </div>
                    <div class="kpi-card bg-white border border-tropical/50 rounded-2xl p-6">
                        <p class="text-xs font-mono uppercase tracking-widest text-wethersfield">Avg. Lifetime Value</p>
                        <p class="font-display font-bold text-3xl text-ink mt-3"><?= formatPrice($avgLifetimeValue) ?>
                        </p>
                    </div>
                </div>

                <!-- Toolbar -->
                <form method="GET" action="customers.php"
                    class="flex flex-wrap items-center justify-between gap-4 mb-6">
                    <input type="text" name="search" value="<?= htmlspecialchars($search) ?>"
                        placeholder="Search by name, email or phone"
                        class="pl-4 pr-4 py-2.5 border border-tropical rounded-full text-sm w-72 bg-white">
                    <select name="sort" onchange="this.form.submit()"
                        class="border border-tropical rounded-full px-4 py-2.5 text-sm bg-white">
                        <option value="recent" <?= $sort === 'recent' ? 'selected' : '' ?>>Sort: Most Recent</option>
                        <option value="orders" <?= $sort === 'orders' ? 'selected' : '' ?>>Sort: Most Orders</option>
                        <option value="spend" <?= $sort === 'spend' ? 'selected' : '' ?>>Sort: Highest Spend</option>
                    </select>
                    <button type="submit" class="hidden">Search</button>
                </form>

                <!-- Customers table -->
                <div class="bg-white border border-tropical/50 rounded-2xl overflow-hidden">
                    <div class="overflow-x-auto">
                        <table class="w-full text-sm min-w-[760px]">
                            <thead>
                                <tr
                                    class="text-left font-mono text-xs uppercase tracking-widest text-wethersfield border-b border-tropical/40 bg-glacial">
                                    <th class="px-6 py-4">Customer</th>
                                    <th class="px-6 py-4">Contact</th>
                                    <th class="px-6 py-4">Orders</th>
                                    <th class="px-6 py-4">Total Spent</th>
                                    <th class="px-6 py-4">Joined</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-tropical/30">
                                <?php if (empty($customers)): ?>
                                    <tr>
                                        <td colspan="5" class="px-6 py-12 text-center text-wethersfield">No customers match
                                            this search.</td>
                                    </tr>
                                <?php endif; ?>
                                <?php foreach ($customers as $c): ?>
                                    <tr onclick="openDrawer(<?= $c['id'] ?>)">
                                        <td class="px-6 py-4">
                                            <div class="flex items-center gap-3">
                                                <div
                                                    class="avatar-ring w-9 h-9 rounded-full flex items-center justify-center text-glacial text-xs font-bold">
                                                    <?= initials($c['name']) ?></div>
                                                <p class="font-medium text-ink"><?= htmlspecialchars($c['name']) ?></p>
                                            </div>
                                        </td>
                                        <td class="px-6 py-4">
                                            <p class="text-ink"><?= htmlspecialchars($c['email']) ?></p>
                                            <p class="text-xs text-wethersfield font-mono">
                                                <?= htmlspecialchars($c['phone'] ?? '—') ?></p>
                                        </td>
                                        <td class="px-6 py-4 font-mono"><?= $c['order_count'] ?></td>
                                        <td class="px-6 py-4 font-mono"><?= formatPrice($c['total_spent']) ?></td>
                                        <td class="px-6 py-4 text-wethersfield font-mono">
                                            <?= date('d M Y', strtotime($c['created_at'])) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- ============ CUSTOMER DETAIL DRAWER ============ -->
    <div id="customerDrawer" class="fixed inset-0 z-[80] hidden opacity-0">
        <div class="absolute inset-0 bg-ink/60" onclick="closeDrawer()"></div>
        <div
            class="drawer-panel absolute right-0 top-0 h-full w-full sm:w-[440px] bg-white overflow-y-auto translate-x-full">
            <div id="drawerContent" class="p-7">
                <p class="text-wethersfield text-sm font-mono">Loading customer details...</p>
            </div>
        </div>
    </div>

    <script>
        function openDrawer(customerId) {
            const drawer = document.getElementById('customerDrawer');
            const panel = drawer.querySelector('.drawer-panel');
            drawer.classList.remove('hidden');
            requestAnimationFrame(() => {
                drawer.classList.remove('opacity-0');
                panel.classList.remove('translate-x-full');
            });

            document.getElementById('drawerContent').innerHTML = '<p class="text-wethersfield text-sm font-mono">Loading customer details...</p>';

            fetch('../api/admin/customers/detail.php?id=' + customerId)
                .then(res => res.text())
                .then(html => { document.getElementById('drawerContent').innerHTML = html; })
                .catch(() => {
                    document.getElementById('drawerContent').innerHTML = '<p class="text-wethersfield text-sm">Could not load this customer. Please try again.</p>';
                });
        }

        function closeDrawer() {
            const drawer = document.getElementById('customerDrawer');
            const panel = drawer.querySelector('.drawer-panel');
            drawer.classList.add('opacity-0');
            panel.classList.add('translate-x-full');
            setTimeout(() => drawer.classList.add('hidden'), 300);
        }
    </script>

</body>

</html>