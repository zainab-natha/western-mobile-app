<?php
/**
 * ============================================================
 * REUSABLE ADMIN SIDEBAR — admin/includes/sidebar.php
 * Include this in every admin page:
 *   require_once __DIR__ . '/includes/sidebar.php';
 * 
 * It automatically detects the current page and sets the
 * "active" class on the correct menu item.
 * ============================================================
 */

// Get the current page filename (e.g., "dashboard.php")
$currentPage = basename($_SERVER['PHP_SELF']);

// Helper function to check if a page is active
function isActive($page)
{
    global $currentPage;
    return $currentPage === $page ? 'active' : '';
}

// Get counts for badges
$pendingOrders = $pdo->query("SELECT COUNT(*) FROM orders WHERE current_status = 'Pending'")->fetchColumn();
$pendingContacts = $pdo->query("SELECT COUNT(*) FROM contact_messages WHERE status = 'new'")->fetchColumn();
$pendingFeedback = $pdo->query("SELECT COUNT(*) FROM feedback WHERE status = 'new'")->fetchColumn();
$newReviews = $pdo->query("SELECT COUNT(*) FROM reviews WHERE status = 'new'")->fetchColumn();
?>
<aside class="hidden lg:flex flex-col w-64 bg-ink text-glacial shrink-0">
    <div class="h-20 flex items-center px-7 border-b border-white/10">
        <a href="../index.php" class="font-display font-bold text-xl tracking-tight">Western<span class="text-tropical">Mobile</span></a>
    </div>

    <p class="px-7 pt-6 pb-2 text-[10px] font-mono uppercase tracking-widest text-wethersfield">Overview</p>
    <nav class="flex flex-col gap-1 px-3">
        <a href="dashboard.php" class="sidebar-link <?= isActive('dashboard.php') ?> flex items-center gap-3 px-4 py-3 rounded-xl text-sm font-medium">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6A2.25 2.25 0 016 3.75h2.25A2.25 2.25 0 0110.5 6v2.25a2.25 2.25 0 01-2.25 2.25H6a2.25 2.25 0 01-2.25-2.25V6zM3.75 15.75A2.25 2.25 0 016 13.5h2.25a2.25 2.25 0 012.25 2.25V18a2.25 2.25 0 01-2.25 2.25H6A2.25 2.25 0 013.75 18v-2.25zM13.5 6a2.25 2.25 0 012.25-2.25H18A2.25 2.25 0 0120.25 6v2.25A2.25 2.25 0 0118 10.5h-2.25a2.25 2.25 0 01-2.25-2.25V6zM13.5 15.75a2.25 2.25 0 012.25-2.25H18a2.25 2.25 0 012.25 2.25V18A2.25 2.25 0 0118 20.25h-2.25A2.25 2.25 0 0113.5 18v-2.25z" />
            </svg>
            Dashboard
        </a>
    </nav>

    <p class="px-7 pt-6 pb-2 text-[10px] font-mono uppercase tracking-widest text-wethersfield">Shop Management</p>
    <nav class="flex flex-col gap-1 px-3">
        <a href="products.php" class="sidebar-link <?= isActive('products.php') ?> flex items-center gap-3 px-4 py-3 rounded-xl text-sm font-medium">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M20.25 7.5l-.625 10.632a2.25 2.25 0 01-2.247 2.118H6.622a2.25 2.25 0 01-2.247-2.118L3.75 7.5M10 11.25h4M3.75 7.5a2.25 2.25 0 012.25-2.25h12a2.25 2.25 0 012.25 2.25" />
            </svg>
            Products
        </a>
        <a href="catalog.php" class="sidebar-link <?= isActive('catalog.php') ? 'active' : '' ?> flex items-center gap-3 px-4 py-3 rounded-xl text-sm font-medium pl-8 text-xs">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M9.568 3H5.25A2.25 2.25 0 003 5.25v4.318c0 .597.237 1.17.659 1.591l9.581 9.581c.699.699 1.78.872 2.607.33a18.95 18.95 0 005.223-5.223c.542-.827.369-1.908-.33-2.607L11.16 3.66A2.25 2.25 0 009.568 3z" />
                <path stroke-linecap="round" stroke-linejoin="round" d="M6 6h.008v.008H6V6z" />
            </svg>
            Brands &amp; Categories
        </a>
        <a href="orders.php" class="sidebar-link <?= isActive('orders.php') ?> flex items-center gap-3 px-4 py-3 rounded-xl text-sm font-medium">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 10.5V6a3.75 3.75 0 10-7.5 0v4.5m11.356-1.993l1.263 12.02a1.125 1.125 0 01-1.12 1.23H4.252a1.125 1.125 0 01-1.12-1.23l1.263-12.02a1.125 1.125 0 011.12-.99h12.726a1.125 1.125 0 011.12.99z" />
            </svg>
            Orders
            <?php if ($pendingOrders > 0): ?>
                <span class="ml-auto bg-tropical text-ink text-[10px] font-bold w-5 h-5 rounded-full flex items-center justify-center"><?= $pendingOrders ?></span>
            <?php endif; ?>
        </a>
        <a href="customers.php" class="sidebar-link <?= isActive('customers.php') ?> flex items-center gap-3 px-4 py-3 rounded-xl text-sm font-medium">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 6a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0zM4.501 20.118a7.5 7.5 0 0114.998 0A17.933 17.933 0 0112 21.75c-2.676 0-5.216-.584-7.499-1.632z" />
            </svg>
            Customers
        </a>
        <a href="reports.php" class="sidebar-link <?= isActive('reports.php') ?> flex items-center gap-3 px-4 py-3 rounded-xl text-sm font-medium">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 3v11.25A2.25 2.25 0 006 16.5h2.25M3.75 3h-1.5m1.5 0h16.5m0 0h1.5m-1.5 0v11.25A2.25 2.25 0 0118 16.5h-2.25m-7.5 0h7.5m-7.5 0l-1 3m7.5-3l1 3m0-15V21m0 0h-1.5m1.5 0h1.5" />
            </svg>
            Reports
        </a>
    </nav>

    <!-- ============ COMMUNICATION ============ -->
    <p class="px-7 pt-6 pb-2 text-[10px] font-mono uppercase tracking-widest text-wethersfield">Communication</p>
    <nav class="flex flex-col gap-1 px-3">
        <a href="contact-messages.php" class="sidebar-link <?= isActive('contact-messages.php') ?> flex items-center gap-3 px-4 py-3 rounded-xl text-sm font-medium">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M21.75 6.75v10.5a2.25 2.25 0 01-2.25 2.25h-15a2.25 2.25 0 01-2.25-2.25V6.75m19.5 0A2.25 2.25 0 0019.5 4.5h-15a2.25 2.25 0 00-2.25 2.25m19.5 0v.243a2.25 2.25 0 01-1.07 1.916l-7.5 4.615a2.25 2.25 0 01-2.36 0L3.32 8.91a2.25 2.25 0 01-1.07-1.916V6.75" />
            </svg>
            Contact Messages
            <?php if ($pendingContacts > 0): ?>
                <span class="ml-auto bg-tropical text-ink text-[10px] font-bold w-5 h-5 rounded-full flex items-center justify-center"><?= $pendingContacts ?></span>
            <?php endif; ?>
        </a>
        <a href="feedback.php" class="sidebar-link <?= isActive('feedback.php') ?> flex items-center gap-3 px-4 py-3 rounded-xl text-sm font-medium">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M11.48 3.499a.562.562 0 011.04 0l2.125 5.111a.563.563 0 00.475.345l5.518.442c.499.04.701.663.321.988l-4.204 3.602a.563.563 0 00-.182.557l1.285 5.385a.562.562 0 01-.84.61l-4.725-2.885a.563.563 0 00-.586 0L6.982 20.54a.562.562 0 01-.84-.61l1.285-5.386a.562.562 0 00-.182-.557l-4.204-3.602a.563.563 0 01.321-.988l5.518-.442a.563.563 0 00.475-.345L11.48 3.5z" />
            </svg>
            Feedback
            <?php if ($pendingFeedback > 0): ?>
                <span class="ml-auto bg-tropical text-ink text-[10px] font-bold w-5 h-5 rounded-full flex items-center justify-center"><?= $pendingFeedback ?></span>
            <?php endif; ?>
        </a>
        <a href="reviews.php" class="sidebar-link <?= isActive('reviews.php') ?> flex items-center gap-3 px-4 py-3 rounded-xl text-sm font-medium">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M11.48 3.499a.562.562 0 011.04 0l2.125 5.111a.563.563 0 00.475.345l5.518.442c.499.04.701.663.321.988l-4.204 3.602a.563.563 0 00-.182.557l1.285 5.385a.562.562 0 01-.84.61l-4.725-2.885a.563.563 0 00-.586 0L6.982 20.54a.562.562 0 01-.84-.61l1.285-5.386a.562.562 0 00-.182-.557l-4.204-3.602a.563.563 0 01.321-.988l5.518-.442a.563.563 0 00.475-.345L11.48 3.5z" />
            </svg>
            Product Reviews
            <?php if ($newReviews > 0): ?>
                <span class="ml-auto bg-tropical text-ink text-[10px] font-bold w-5 h-5 rounded-full flex items-center justify-center"><?= $newReviews ?></span>
            <?php endif; ?>
        </a>
    </nav>

    <p class="px-7 pt-6 pb-2 text-[10px] font-mono uppercase tracking-widest text-wethersfield">Account</p>
    <nav class="flex flex-col gap-1 px-3">
        <a href="settings.php" class="sidebar-link <?= isActive('settings.php') ?> flex items-center gap-3 px-4 py-3 rounded-xl text-sm font-medium">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M9.594 3.94c.09-.542.56-.94 1.11-.94h2.593c.55 0 1.02.398 1.11.94l.213 1.281c.063.374.313.686.645.87.074.04.147.083.22.127.324.196.72.257 1.075.124l1.217-.456a1.125 1.125 0 011.37.49l1.296 2.247a1.125 1.125 0 01-.26 1.431l-1.003.827c-.293.24-.438.613-.431.992a6.759 6.759 0 010 .255c-.007.378.138.75.43.99l1.005.828c.424.35.534.954.26 1.43l-1.298 2.247a1.125 1.125 0 01-1.369.491l-1.217-.456c-.355-.133-.75-.072-1.076.124a6.57 6.57 0 01-.22.128c-.331.183-.581.495-.644.869l-.213 1.28c-.09.543-.56.941-1.11.941h-2.594c-.55 0-1.02-.398-1.11-.94l-.213-1.281c-.062-.374-.312-.686-.644-.87a6.52 6.52 0 01-.22-.127c-.325-.196-.72-.257-1.076-.124l-1.217.456a1.125 1.125 0 01-1.369-.49l-1.297-2.247a1.125 1.125 0 01.26-1.431l1.004-.827c.292-.24.437-.613.43-.992a6.932 6.932 0 010-.255c.007-.378-.138-.75-.43-.99l-1.004-.828a1.125 1.125 0 01-.26-1.43l1.297-2.247a1.125 1.125 0 011.37-.491l1.216.456c.356.133.751.072 1.076-.124.072-.044.146-.087.22-.128.332-.183.582-.495.644-.869l.214-1.281z" />
                <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
            </svg>
            Settings
        </a>
        <a href="../api/auth/logout.php" class="sidebar-link flex items-center gap-3 px-4 py-3 rounded-xl text-sm font-medium text-wethersfield hover:text-glacial">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 9V5.25A2.25 2.25 0 0013.5 3h-6a2.25 2.25 0 00-2.25 2.25v13.5A2.25 2.25 0 007.5 21h6a2.25 2.25 0 002.25-2.25V15M12 9l-3 3m0 0l3 3m-3-3h12.75" />
            </svg>
            Log Out
        </a>
    </nav>

    <div class="mt-auto p-5">
        <div class="bg-carbon rounded-2xl p-4 flex items-center gap-3">
            <div class="w-10 h-10 rounded-full bg-siberian flex items-center justify-center font-bold text-glacial text-sm">
                <?= strtoupper(substr($_SESSION['user_name'], 0, 1)) ?>
            </div>
            <div class="min-w-0">
                <p class="text-sm font-medium truncate"><?= htmlspecialchars($_SESSION['user_name']) ?></p>
                <p class="text-xs text-wethersfield font-mono truncate">Western Mobile</p>
            </div>
        </div>
    </div>
</aside>

<!-- ============ MOBILE SIDEBAR ============ -->
<div id="mobileSidebar" class="fixed inset-0 z-[70] -translate-x-full lg:hidden">
    <div class="absolute inset-0 bg-ink/60" onclick="document.getElementById('mobileSidebar').classList.add('-translate-x-full')"></div>
    <aside class="relative w-64 h-full bg-ink text-glacial flex flex-col">
        <div class="h-20 flex items-center justify-between px-6 border-b border-white/10">
            <span class="font-display font-bold text-xl">Western<span class="text-tropical">Mobile</span></span>
            <button onclick="document.getElementById('mobileSidebar').classList.add('-translate-x-full')" class="text-2xl leading-none">&times;</button>
        </div>
        <nav class="flex flex-col gap-1 px-3 pt-4 overflow-y-auto">
            <a href="dashboard.php" class="sidebar-link <?= isActive('dashboard.php') ?> flex items-center gap-3 px-4 py-3 rounded-xl text-sm font-medium">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6A2.25 2.25 0 016 3.75h2.25A2.25 2.25 0 0110.5 6v2.25a2.25 2.25 0 01-2.25 2.25H6a2.25 2.25 0 01-2.25-2.25V6zM3.75 15.75A2.25 2.25 0 016 13.5h2.25a2.25 2.25 0 012.25 2.25V18a2.25 2.25 0 01-2.25 2.25H6A2.25 2.25 0 013.75 18v-2.25zM13.5 6a2.25 2.25 0 012.25-2.25H18A2.25 2.25 0 0120.25 6v2.25A2.25 2.25 0 0118 10.5h-2.25a2.25 2.25 0 01-2.25-2.25V6zM13.5 15.75a2.25 2.25 0 012.25-2.25H18a2.25 2.25 0 012.25 2.25V18A2.25 2.25 0 0118 20.25h-2.25A2.25 2.25 0 0113.5 18v-2.25z" />
                </svg>
                Dashboard
            </a>
            <a href="products.php" class="sidebar-link <?= isActive('products.php') ?> flex items-center gap-3 px-4 py-3 rounded-xl text-sm font-medium">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M20.25 7.5l-.625 10.632a2.25 2.25 0 01-2.247 2.118H6.622a2.25 2.25 0 01-2.247-2.118L3.75 7.5M10 11.25h4M3.75 7.5a2.25 2.25 0 012.25-2.25h12a2.25 2.25 0 012.25 2.25" />
                </svg>
                Products
            </a>
            <a href="orders.php" class="sidebar-link <?= isActive('orders.php') ?> flex items-center gap-3 px-4 py-3 rounded-xl text-sm font-medium">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 10.5V6a3.75 3.75 0 10-7.5 0v4.5m11.356-1.993l1.263 12.02a1.125 1.125 0 01-1.12 1.23H4.252a1.125 1.125 0 01-1.12-1.23l1.263-12.02a1.125 1.125 0 011.12-.99h12.726a1.125 1.125 0 011.12.99z" />
                </svg>
                Orders
            </a>
            <a href="customers.php" class="sidebar-link <?= isActive('customers.php') ?> flex items-center gap-3 px-4 py-3 rounded-xl text-sm font-medium">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 6a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0zM4.501 20.118a7.5 7.5 0 0114.998 0A17.933 17.933 0 0112 21.75c-2.676 0-5.216-.584-7.499-1.632z" />
                </svg>
                Customers
            </a>
            <a href="reports.php" class="sidebar-link <?= isActive('reports.php') ?> flex items-center gap-3 px-4 py-3 rounded-xl text-sm font-medium">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 3v11.25A2.25 2.25 0 006 16.5h2.25M3.75 3h-1.5m1.5 0h16.5m0 0h1.5m-1.5 0v11.25A2.25 2.25 0 0118 16.5h-2.25m-7.5 0h7.5m-7.5 0l-1 3m7.5-3l1 3m0-15V21m0 0h-1.5m1.5 0h1.5" />
                </svg>
                Reports
            </a>
            <a href="contact-messages.php" class="sidebar-link <?= isActive('contact-messages.php') ?> flex items-center gap-3 px-4 py-3 rounded-xl text-sm font-medium">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M21.75 6.75v10.5a2.25 2.25 0 01-2.25 2.25h-15a2.25 2.25 0 01-2.25-2.25V6.75m19.5 0A2.25 2.25 0 0019.5 4.5h-15a2.25 2.25 0 00-2.25 2.25m19.5 0v.243a2.25 2.25 0 01-1.07 1.916l-7.5 4.615a2.25 2.25 0 01-2.36 0L3.32 8.91a2.25 2.25 0 01-1.07-1.916V6.75" />
                </svg>
                Contact Messages
            </a>
            <a href="feedback.php" class="sidebar-link <?= isActive('feedback.php') ?> flex items-center gap-3 px-4 py-3 rounded-xl text-sm font-medium">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M11.48 3.499a.562.562 0 011.04 0l2.125 5.111a.563.563 0 00.475.345l5.518.442c.499.04.701.663.321.988l-4.204 3.602a.563.563 0 00-.182.557l1.285 5.385a.562.562 0 01-.84.61l-4.725-2.885a.563.563 0 00-.586 0L6.982 20.54a.562.562 0 01-.84-.61l1.285-5.386a.562.562 0 00-.182-.557l-4.204-3.602a.563.563 0 01.321-.988l5.518-.442a.563.563 0 00.475-.345L11.48 3.5z" />
                </svg>
                Feedback
            </a>
            <a href="reviews.php" class="sidebar-link <?= isActive('reviews.php') ?> flex items-center gap-3 px-4 py-3 rounded-xl text-sm font-medium">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M11.48 3.499a.562.562 0 011.04 0l2.125 5.111a.563.563 0 00.475.345l5.518.442c.499.04.701.663.321.988l-4.204 3.602a.563.563 0 00-.182.557l1.285 5.385a.562.562 0 01-.84.61l-4.725-2.885a.563.563 0 00-.586 0L6.982 20.54a.562.562 0 01-.84-.61l1.285-5.386a.562.562 0 00-.182-.557l-4.204-3.602a.563.563 0 01.321-.988l5.518-.442a.563.563 0 00.475-.345L11.48 3.5z" />
                </svg>
                Product Reviews
            </a>
            <a href="settings.php" class="sidebar-link <?= isActive('settings.php') ?> flex items-center gap-3 px-4 py-3 rounded-xl text-sm font-medium">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9.594 3.94c.09-.542.56-.94 1.11-.94h2.593c.55 0 1.02.398 1.11.94l.213 1.281c.063.374.313.686.645.87.074.04.147.083.22.127.324.196.72.257 1.075.124l1.217-.456a1.125 1.125 0 011.37.49l1.296 2.247a1.125 1.125 0 01-.26 1.431l-1.003.827c-.293.24-.438.613-.431.992a6.759 6.759 0 010 .255c-.007.378.138.75.43.99l1.005.828c.424.35.534.954.26 1.43l-1.298 2.247a1.125 1.125 0 01-1.369.491l-1.217-.456c-.355-.133-.75-.072-1.076.124a6.57 6.57 0 01-.22.128c-.331.183-.581.495-.644.869l-.213 1.28c-.09.543-.56.941-1.11.941h-2.594c-.55 0-1.02-.398-1.11-.94l-.213-1.281c-.062-.374-.312-.686-.644-.87a6.52 6.52 0 01-.22-.127c-.325-.196-.72-.257-1.076-.124l-1.217.456a1.125 1.125 0 01-1.369-.49l-1.297-2.247a1.125 1.125 0 01.26-1.431l1.004-.827c.292-.24.437-.613.43-.992a6.932 6.932 0 010-.255c.007-.378-.138-.75-.43-.99l-1.004-.828a1.125 1.125 0 01-.26-1.43l1.297-2.247a1.125 1.125 0 011.37-.491l1.216.456c.356.133.751.072 1.076-.124.072-.044.146-.087.22-.128.332-.183.582-.495.644-.869l.214-1.281z" />
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                </svg>
                Settings
            </a>
            <a href="../api/auth/logout.php" class="sidebar-link flex items-center gap-3 px-4 py-3 rounded-xl text-sm font-medium text-wethersfield hover:text-glacial mt-2">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 9V5.25A2.25 2.25 0 0013.5 3h-6a2.25 2.25 0 00-2.25 2.25v13.5A2.25 2.25 0 007.5 21h6a2.25 2.25 0 002.25-2.25V15M12 9l-3 3m0 0l3 3m-3-3h12.75" />
                </svg>
                Log Out
            </a>
        </nav>
        <div class="mt-auto p-5 border-t border-white/10">
            <div class="bg-carbon rounded-2xl p-4 flex items-center gap-3">
                <div class="w-10 h-10 rounded-full bg-siberian flex items-center justify-center font-bold text-glacial text-sm">
                    <?= strtoupper(substr($_SESSION['user_name'], 0, 1)) ?>
                </div>
                <div class="min-w-0">
                    <p class="text-sm font-medium truncate"><?= htmlspecialchars($_SESSION['user_name']) ?></p>
                    <p class="text-xs text-wethersfield font-mono truncate">Western Mobile</p>
                </div>
            </div>
        </div>
    </aside>
</div>