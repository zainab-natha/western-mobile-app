<?php
session_start();
$redirectPrefix = '../';
require_once __DIR__ . '/../includes/admin-guard.php';
require_once __DIR__ . '/../config/db.php';

/**
 * ============================================================
 * ADMIN REVIEWS PAGE — admin/reviews.php
 * Displays all product reviews with product info and user info.
 * ============================================================
 */

$search = trim($_GET['search'] ?? '');
$ratingFilter = isset($_GET['rating']) ? (int) $_GET['rating'] : 0;
$statusFilter = $_GET['status'] ?? 'all';

$where = [];
$params = [];

if ($search !== '') {
    $where[] = "(u.name LIKE :search OR p.name LIKE :search OR r.comment LIKE :search)";
    $params['search'] = "%{$search}%";
}
if ($ratingFilter > 0 && $ratingFilter <= 5) {
    $where[] = "r.rating = :rating";
    $params['rating'] = $ratingFilter;
}
if ($statusFilter !== 'all') {
    $where[] = "r.status = :status";
    $params['status'] = $statusFilter;
}

$whereSql = $where ? ('WHERE ' . implode(' AND ', $where)) : '';

$stmt = $pdo->prepare("
    SELECT r.*, u.name AS user_name, u.email AS user_email,
           p.name AS product_name, p.id AS product_id,
           (SELECT image_url FROM product_images WHERE product_id = p.id ORDER BY sort_order LIMIT 1) AS product_image
    FROM reviews r
    JOIN users u ON r.user_id = u.id
    JOIN products p ON r.product_id = p.id
    {$whereSql}
    ORDER BY r.created_at DESC
");
$stmt->execute($params);
$reviews = $stmt->fetchAll();

$totalReviews = count($reviews);

// Rating counts for filter
$ratingCounts = [];
for ($i = 1; $i <= 5; $i++) {
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM reviews WHERE rating = :rating");
    $stmt->execute(['rating' => $i]);
    $ratingCounts[$i] = (int) $stmt->fetchColumn();
}

// Status counts
$statusCounts = $pdo->query("
    SELECT status, COUNT(*) AS total FROM reviews GROUP BY status
")->fetchAll(PDO::FETCH_KEY_PAIR);

function getStarRating($rating) {
    return str_repeat('★', $rating) . str_repeat('☆', 5 - $rating);
}

function statusBadge($status) {
    return match($status) {
        'new' => 'bg-tropical/20 text-carbon',
        'read' => 'bg-wethersfield/20 text-wethersfield',
        default => 'bg-glacial text-wethersfield',
    };
}

// Helper function to get correct image path (works with any folder name)
function getImagePath($imageUrl) {
    if (empty($imageUrl)) {
        return 'https://images.unsplash.com/photo-1511707171634-5f897ff02aa9?q=80&w=50&auto=format&fit=crop';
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
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Product Reviews — Western Mobile Admin</title>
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
        body { font-family: 'Inter', sans-serif; background: #EBF1ED; }
        .font-display { font-family: 'Bricolage Grotesque', sans-serif; }
        .sidebar-link { transition: background .2s ease, color .2s ease; }
        .sidebar-link:hover { background: rgba(235,241,237,0.06); }
        .sidebar-link.active { background: #50605A; color: #EBF1ED; }
        #mobileSidebar { transition: transform .3s ease; }
        .filter-tab.active { background: #121212; color: #EBF1ED; }
        #reviewDrawer, #reviewDrawer .drawer-panel { transition: opacity .25s ease, transform .3s ease; }
        tbody tr { cursor: pointer; transition: background .2s ease; }
        tbody tr:hover { background: #EBF1ED; }
        .btn-delete { transition: opacity .2s ease; }
        .btn-delete:hover { opacity: 1; }
        .btn-delete { opacity: 0.5; }
    </style>
</head>
<body class="text-carbon bg-glacial">

<div class="flex min-h-screen">
    <?php require_once __DIR__ . '/includes/sidebar.php'; ?>

    <div class="flex-1 min-w-0">
        <header class="bg-white border-b border-tropical/40 h-20 flex items-center justify-between px-6 lg:px-10 sticky top-0 z-40">
            <div class="flex items-center gap-4">
                <button onclick="document.getElementById('mobileSidebar').classList.remove('-translate-x-full')" class="lg:hidden">
                    <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5M3.75 17.25h16.5"/></svg>
                </button>
                <div>
                    <h1 class="font-display font-bold text-xl text-ink">Product Reviews</h1>
                    <p class="text-xs text-wethersfield font-mono hidden sm:block"><?= $totalReviews ?> total reviews</p>
                </div>
            </div>
        </header>

        <div class="p-6 lg:p-10">
            <?php if (!empty($_SESSION['admin_message'])): ?>
                <div class="bg-siberian/10 border border-siberian/30 text-siberian text-sm rounded-xl px-5 py-4 mb-6"><?= htmlspecialchars($_SESSION['admin_message']) ?><?php unset($_SESSION['admin_message']); ?></div>
            <?php endif; ?>

            <form method="GET" action="reviews.php" class="flex flex-wrap items-center gap-2 mb-6 font-mono text-xs">
                <a href="reviews.php" class="filter-tab px-4 py-2 rounded-full <?= $ratingFilter == 0 && $statusFilter == 'all' ? 'active' : 'bg-white border border-tropical' ?>">All <span class="opacity-60"><?= $totalReviews ?></span></a>
                <?php for ($i = 5; $i >= 1; $i--): ?>
                    <button type="submit" name="rating" value="<?= $i ?>" class="filter-tab px-4 py-2 rounded-full <?= $ratingFilter == $i && $statusFilter == 'all' ? 'active' : 'bg-white border border-tropical' ?>">
                        <?= $i ?>★ <span class="opacity-60"><?= $ratingCounts[$i] ?? 0 ?></span>
                    </button>
                <?php endfor; ?>
                <button type="submit" name="status" value="new" class="filter-tab px-4 py-2 rounded-full <?= $statusFilter == 'new' ? 'active' : 'bg-white border border-tropical' ?>">
                    New <span class="opacity-60"><?= $statusCounts['new'] ?? 0 ?></span>
                </button>
                <button type="submit" name="status" value="read" class="filter-tab px-4 py-2 rounded-full <?= $statusFilter == 'read' ? 'active' : 'bg-white border border-tropical' ?>">
                    Read <span class="opacity-60"><?= $statusCounts['read'] ?? 0 ?></span>
                </button>
                <div class="ml-auto"><input type="text" name="search" value="<?= htmlspecialchars($search) ?>" placeholder="Search reviews..." class="pl-4 pr-4 py-2.5 border border-tropical rounded-full text-sm w-64 bg-white font-body"></div>
            </form>

            <div class="bg-white border border-tropical/50 rounded-2xl overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full text-sm min-w-[800px]">
                        <thead>
                            <tr class="text-left font-mono text-xs uppercase tracking-widest text-wethersfield border-b border-tropical/40 bg-glacial">
                                <th class="px-6 py-4">Product</th>
                                <th class="px-6 py-4">User</th>
                                <th class="px-6 py-4">Rating</th>
                                <th class="px-6 py-4">Review</th>
                                <th class="px-6 py-4">Date</th>
                                <th class="px-6 py-4">Status</th>
                                <th class="px-6 py-4 text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($reviews)): ?>
                                <tr><td colspan="7" class="px-6 py-12 text-center text-wethersfield">No reviews found.</td></tr>
                            <?php endif; ?>
                            <?php foreach ($reviews as $review): 
                                $imagePath = getImagePath($review['product_image']);
                            ?>
                                <tr>
                                    <td class="px-6 py-4 cursor-pointer" onclick="openDrawer(<?= $review['id'] ?>)">
                                        <div class="flex items-center gap-3">
                                            <img src="<?= htmlspecialchars($imagePath) ?>" 
                                                class="w-8 h-8 rounded-lg object-contain bg-glacial p-1 border border-tropical/30"
                                                onerror="this.src='https://images.unsplash.com/photo-1511707171634-5f897ff02aa9?q=80&w=50&auto=format&fit=crop'"
                                                alt="<?= htmlspecialchars($review['product_name']) ?>">
                                            <span class="font-medium text-ink"><?= htmlspecialchars($review['product_name']) ?></span>
                                        </div>
                                    </td>
                                    <td class="px-6 py-4 cursor-pointer" onclick="openDrawer(<?= $review['id'] ?>)">
                                        <p class="font-medium text-ink"><?= htmlspecialchars($review['user_name']) ?></p>
                                        <p class="text-xs text-wethersfield font-mono"><?= htmlspecialchars($review['user_email']) ?></p>
                                    </td>
                                    <td class="px-6 py-4 cursor-pointer" onclick="openDrawer(<?= $review['id'] ?>)">
                                        <span class="text-siberian text-sm"><?= getStarRating($review['rating']) ?></span>
                                    </td>
                                    <td class="px-6 py-4 cursor-pointer max-w-[200px] truncate" onclick="openDrawer(<?= $review['id'] ?>)"><?= htmlspecialchars(substr($review['comment'] ?? '', 0, 60)) ?>...</td>
                                    <td class="px-6 py-4 cursor-pointer text-wethersfield font-mono" onclick="openDrawer(<?= $review['id'] ?>)"><?= date('d M Y, g:i A', strtotime($review['created_at'])) ?></td>
                                    <td class="px-6 py-4 cursor-pointer" onclick="openDrawer(<?= $review['id'] ?>)">
                                        <span class="font-mono text-xs <?= statusBadge($review['status'] ?? 'new') ?> px-3 py-1.5 rounded-full">
                                            <?= ucfirst($review['status'] ?? 'new') ?>
                                        </span>
                                    </td>
                                    <td class="px-6 py-4 text-right">
                                        <form action="../api/admin/reviews/delete.php" method="POST" onsubmit="return confirm('Delete this review?');" class="inline">
                                            <input type="hidden" name="id" value="<?= $review['id'] ?>">
                                            <button type="submit" class="btn-delete text-wethersfield hover:text-carbon" title="Delete">
                                                <svg class="w-4 h-4 inline" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.6">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M14.74 9l-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 01-2.244 2.077H8.084a2.25 2.25 0 01-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 00-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 013.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 00-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 00-7.5 0" />
                                                </svg>
                                            </button>
                                        </form>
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

<!-- Review Detail Drawer -->
<div id="reviewDrawer" class="fixed inset-0 z-[80] hidden opacity-0">
    <div class="absolute inset-0 bg-ink/60" onclick="closeDrawer()"></div>
    <div class="drawer-panel absolute right-0 top-0 h-full w-full sm:w-[480px] bg-white overflow-y-auto translate-x-full">
        <div id="drawerContent" class="p-7"><p class="text-wethersfield text-sm font-mono">Loading...</p></div>
    </div>
</div>

<script>
function openDrawer(id) {
    const drawer = document.getElementById('reviewDrawer');
    const panel = drawer.querySelector('.drawer-panel');
    drawer.classList.remove('hidden');
    requestAnimationFrame(() => { drawer.classList.remove('opacity-0'); panel.classList.remove('translate-x-full'); });
    document.getElementById('drawerContent').innerHTML = '<p class="text-wethersfield text-sm font-mono">Loading...</p>';
    fetch('../api/admin/reviews/detail.php?id=' + id)
        .then(res => res.text()).then(html => { document.getElementById('drawerContent').innerHTML = html; })
        .catch(() => { document.getElementById('drawerContent').innerHTML = '<p class="text-wethersfield text-sm">Could not load review.</p>'; });
}
function closeDrawer() {
    const drawer = document.getElementById('reviewDrawer');
    const panel = drawer.querySelector('.drawer-panel');
    drawer.classList.add('opacity-0'); panel.classList.add('translate-x-full');
    setTimeout(() => drawer.classList.add('hidden'), 300);
}
</script>
</body>
</html>