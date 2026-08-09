<?php
/**
 * ============================================================
 * REUSABLE CUSTOMER HEADER — includes/header.php
 * Include this in every customer-facing page after session_start()
 * and db.php inclusion.
 * 
 * Usage:
 *   session_start();
 *   require_once __DIR__ . '/config/db.php';
 *   require_once __DIR__ . '/includes/header.php';
 * ============================================================
 */

// Get the current page filename for active state
$currentPage = basename($_SERVER['PHP_SELF']);

// ---- Get cart count for the badge ----
$cartCount = 0;
if (!empty($_SESSION['user_id'])) {
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM cart_items WHERE user_id = :user_id");
    $stmt->execute(['user_id' => $_SESSION['user_id']]);
    $cartCount = (int) $stmt->fetchColumn();
}

// ---- Get shop settings for contact info ----
$settings = $pdo->query("SELECT * FROM shop_settings LIMIT 1")->fetch();

// Helper function to check active page
function isActive($page)
{
    global $currentPage;
    return $currentPage === $page ? 'text-tropical' : '';
}

// Helper to truncate name
function truncateName($name, $maxLength = 12)
{
    if (strlen($name) <= $maxLength)
        return $name;
    return substr($name, 0, $maxLength) . '…';
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $pageTitle ?? 'Western Mobile' ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link
        href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:opsz,wght@12..96,400;12..96,500;12..96,600;12..96,700;12..96,800&family=Inter:wght@400;500;600;700&family=IBM+Plex+Mono:wght@400;500;600&display=swap"
        rel="stylesheet">
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        glacial: '#EBF1ED',
                        tropical: '#B9CABE',
                        wethersfield: '#81938A',
                        siberian: '#50605A',
                        carbon: '#2D2E2B',
                        ink: '#121212',
                    },
                    fontFamily: {
                        display: ['"Bricolage Grotesque"', 'sans-serif'],
                        body: ['Inter', 'sans-serif'],
                        mono: ['"IBM Plex Mono"', 'monospace'],
                    }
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
            transition: color .2s ease;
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

        .nav-link:hover::after,
        .nav-link.active::after {
            width: 100%;
        }

        .nav-link.active {
            color: #B9CABE;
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

        #mobileMenu {
            transition: transform .3s ease, opacity .3s ease;
        }

        /* Search dropdown */
        .search-results {
            max-height: 300px;
            overflow-y: auto;
        }

        .search-results::-webkit-scrollbar {
            width: 4px;
        }

        .search-results::-webkit-scrollbar-track {
            background: #EBF1ED;
        }

        .search-results::-webkit-scrollbar-thumb {
            background: #50605A;
            border-radius: 4px;
        }

        /* Fix for crowded header on tablet sizes */
        @media (min-width: 1024px) and (max-width: 1150px) {
            .nav-link {
                font-size: 0.75rem !important;
                padding-left: 0.25rem;
                padding-right: 0.25rem;
            }
            .header-nav {
                gap: 0.5rem !important;
            }
            .header-logo {
                font-size: 1.25rem !important;
            }
            .header-search {
                width: 140px !important;
            }
            .user-name {
                max-width: 60px !important;
            }
        }

        @media (min-width: 1151px) and (max-width: 1280px) {
            .header-nav {
                gap: 0.75rem !important;
            }
            .header-search {
                width: 160px !important;
            }
            .user-name {
                max-width: 80px !important;
            }
        }
    </style>
</head>

<body class="text-carbon">

    <!-- ============ HEADER ============ -->
    <header class="bg-ink text-glacial sticky top-0 z-50">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex items-center justify-between h-16 md:h-20">
                <!-- Logo -->
                <a href="index.php" class="header-logo font-display font-bold text-xl sm:text-2xl tracking-tight shrink-0">
                    Western<span class="text-tropical">Mobile</span>
                </a>

                <!-- Desktop Navigation -->
                <nav class="header-nav hidden lg:flex items-center gap-4 xl:gap-8 text-sm font-medium">
                    <a href="index.php" class="nav-link <?= isActive('index.php') ?>">Home</a>
                    <a href="products.php" class="nav-link <?= isActive('products.php') ?>">Shop</a>
                    <a href="compare.php" class="nav-link <?= isActive('compare.php') ?>">Compare</a>
                    <a href="order-tracking.php" class="nav-link <?= isActive('order-tracking.php') ?>">Track</a>
                    <a href="wishlist.php" class="nav-link <?= isActive('wishlist.php') ?>">Wishlist</a>
                    <a href="contact.php" class="nav-link <?= isActive('contact.php') ?>">Contact</a>
                    <?php if (!empty($_SESSION['user_id']) && $_SESSION['user_role'] === 'admin'): ?>
                        <a href="admin/dashboard.php" class="nav-link text-wethersfield hover:text-glacial">Admin</a>
                    <?php endif; ?>
                </nav>

                <!-- Right side: Search (desktop), User, Cart -->
                <div class="flex items-center gap-3 sm:gap-4">
                    <!-- Desktop Search -->
                    <div class="hidden lg:block relative" id="desktopSearchWrapper">
                        <form action="products.php" method="GET" class="relative">
                            <input type="text" name="search" id="desktopSearchInput" placeholder="Search..."
                                class="header-search w-36 xl:w-48 bg-carbon/60 border border-wethersfield/30 rounded-full px-3 sm:px-4 py-1.5 text-sm text-glacial placeholder-wethersfield/60 focus:outline-none focus:border-tropical transition-colors">
                            <button type="submit" class="absolute right-2 sm:right-3 top-1/2 -translate-y-1/2">
                                <svg class="w-4 h-4 text-wethersfield" fill="none" stroke="currentColor"
                                    viewBox="0 0 24 24" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round"
                                        d="M21 21l-5.197-5.197m0 0A7.5 7.5 0 105.196 5.196a7.5 7.5 0 0010.607 10.607z" />
                                </svg>
                            </button>
                        </form>
                    </div>

                    <!-- User -->
                    <?php if (!empty($_SESSION['user_id'])): ?>
                        <div class="relative group">
                            <button class="flex items-center gap-1.5 sm:gap-2 text-sm hover:text-tropical transition-colors">
                                <div
                                    class="w-7 h-7 sm:w-8 sm:h-8 rounded-full bg-siberian flex items-center justify-center text-glacial font-bold text-[10px] sm:text-xs">
                                    <?= strtoupper(substr($_SESSION['user_name'], 0, 1)) ?>
                                </div>
                                <span class="user-name hidden sm:inline-block max-w-[50px] md:max-w-[70px] xl:max-w-[100px] truncate"
                                    title="<?= htmlspecialchars($_SESSION['user_name']) ?>">
                                    <?= htmlspecialchars(truncateName($_SESSION['user_name'], 8)) ?>
                                </span>
                                <svg class="w-2.5 h-2.5 sm:w-3 sm:h-3 text-wethersfield hidden sm:block" fill="none" stroke="currentColor" viewBox="0 0 24 24"
                                    stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 8.25l-7.5 7.5-7.5-7.5" />
                                </svg>
                            </button>
                            <div
                                class="absolute right-0 mt-2 w-48 bg-carbon rounded-xl shadow-xl border border-wethersfield/20 opacity-0 invisible group-hover:opacity-100 group-hover:visible transition-all duration-200 z-50">
                                <div class="p-3 border-b border-wethersfield/20">
                                    <p class="text-sm font-medium text-glacial truncate"
                                        title="<?= htmlspecialchars($_SESSION['user_name']) ?>">
                                        <?= htmlspecialchars($_SESSION['user_name']) ?>
                                    </p>
                                    <p class="text-xs text-wethersfield">
                                        <?= htmlspecialchars($_SESSION['user_email'] ?? '') ?></p>
                                </div>
                                <div class="py-2">
                                    <a href="order-tracking.php"
                                        class="block px-4 py-2 text-sm text-glacial hover:bg-siberian/30 transition-colors">My
                                        Orders</a>
                                    <a href="wishlist.php"
                                        class="block px-4 py-2 text-sm text-glacial hover:bg-siberian/30 transition-colors">Wishlist</a>
                                    <a href="feedback.php"
                                        class="block px-4 py-2 text-sm text-glacial hover:bg-siberian/30 transition-colors">Feedback</a>
                                    <hr class="border-wethersfield/20 my-1">
                                    <a href="api/auth/logout.php"
                                        class="block px-4 py-2 text-sm text-wethersfield hover:bg-siberian/30 hover:text-glacial transition-colors">Log
                                        Out</a>
                                </div>
                            </div>
                        </div>
                    <?php else: ?>
                        <a href="login.php" class="hidden sm:block text-sm font-medium nav-link">Sign In</a>
                    <?php endif; ?>

                    <!-- Cart -->
                    <a href="cart.php" class="relative shrink-0">
                        <svg class="w-5 h-5 sm:w-6 sm:h-6 hover:text-tropical transition-colors" fill="none" stroke="currentColor"
                            viewBox="0 0 24 24" stroke-width="1.6">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                d="M2.25 3h1.386c.51 0 .955.343 1.087.835l.383 1.437M7.5 14.25a3 3 0 00-3 3h15.75m-12.75-3h11.218c1.121-2.3 1.87-4.706 2.281-7.183a1.51 1.51 0 00-1.484-1.767H5.106M7.5 14.25L5.106 5.272M6 20.25a.75.75 0 11-1.5 0 .75.75 0 011.5 0zm12.75 0a.75.75 0 11-1.5 0 .75.75 0 011.5 0z" />
                        </svg>
                        <?php if ($cartCount > 0): ?>
                            <span
                                class="absolute -top-1.5 -right-1.5 sm:-top-2 sm:-right-2 bg-tropical text-ink text-[9px] sm:text-[10px] font-bold w-4 h-4 sm:w-5 sm:h-5 rounded-full flex items-center justify-center">
                                <?= $cartCount > 99 ? '99+' : $cartCount ?>
                            </span>
                        <?php endif; ?>
                    </a>

                    <!-- Mobile menu toggle -->
                    <button onclick="toggleMobileMenu()"
                        class="lg:hidden text-glacial hover:text-tropical transition-colors p-1">
                        <svg class="w-6 h-6 sm:w-7 sm:h-7" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.8">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5" />
                        </svg>
                    </button>
                </div>
            </div>
        </div>
    </header>

    <!-- ============ MOBILE MENU ============ -->
    <div id="mobileMenu" class="fixed inset-0 z-[100] lg:hidden pointer-events-none opacity-0 -translate-y-full">
        <div class="absolute inset-0 bg-ink/90 backdrop-blur-sm" onclick="toggleMobileMenu()"></div>
        <div class="relative h-full bg-ink text-glacial flex flex-col overflow-y-auto">
            <div class="flex items-center justify-between p-4 sm:p-6 border-b border-wethersfield/20">
                <span class="font-display font-bold text-xl">Western<span class="text-tropical">Mobile</span></span>
                <button onclick="toggleMobileMenu()"
                    class="text-2xl text-wethersfield hover:text-glacial">&times;</button>
            </div>

            <!-- Mobile Search -->
            <div class="p-4 sm:p-6 border-b border-wethersfield/20">
                <form action="products.php" method="GET" class="relative">
                    <input type="text" name="search" placeholder="Search products..."
                        class="w-full bg-carbon/60 border border-wethersfield/30 rounded-full px-4 py-3 text-sm text-glacial placeholder-wethersfield/60 focus:outline-none focus:border-tropical">
                    <button type="submit" class="absolute right-4 top-1/2 -translate-y-1/2">
                        <svg class="w-5 h-5 text-wethersfield" fill="none" stroke="currentColor" viewBox="0 0 24 24"
                            stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                d="M21 21l-5.197-5.197m0 0A7.5 7.5 0 105.196 5.196a7.5 7.5 0 0010.607 10.607z" />
                        </svg>
                    </button>
                </form>
            </div>

            <nav class="flex-1 p-4 sm:p-6 space-y-1">
                <a href="index.php"
                    class="block px-4 py-3 rounded-xl hover:bg-siberian/20 transition-colors <?= isActive('index.php') ? 'bg-siberian/20 text-tropical' : '' ?>"
                    onclick="toggleMobileMenu()">Home</a>
                <a href="products.php"
                    class="block px-4 py-3 rounded-xl hover:bg-siberian/20 transition-colors <?= isActive('products.php') ? 'bg-siberian/20 text-tropical' : '' ?>"
                    onclick="toggleMobileMenu()">Shop</a>
                <a href="compare.php"
                    class="block px-4 py-3 rounded-xl hover:bg-siberian/20 transition-colors <?= isActive('compare.php') ? 'bg-siberian/20 text-tropical' : '' ?>"
                    onclick="toggleMobileMenu()">Compare</a>
                <a href="order-tracking.php"
                    class="block px-4 py-3 rounded-xl hover:bg-siberian/20 transition-colors <?= isActive('order-tracking.php') ? 'bg-siberian/20 text-tropical' : '' ?>"
                    onclick="toggleMobileMenu()">Track Order</a>
                <a href="wishlist.php"
                    class="block px-4 py-3 rounded-xl hover:bg-siberian/20 transition-colors <?= isActive('wishlist.php') ? 'bg-siberian/20 text-tropical' : '' ?>"
                    onclick="toggleMobileMenu()">Wishlist</a>
                <a href="contact.php"
                    class="block px-4 py-3 rounded-xl hover:bg-siberian/20 transition-colors <?= isActive('contact.php') ? 'bg-siberian/20 text-tropical' : '' ?>"
                    onclick="toggleMobileMenu()">Contact</a>
                <a href="feedback.php"
                    class="block px-4 py-3 rounded-xl hover:bg-siberian/20 transition-colors <?= isActive('feedback.php') ? 'bg-siberian/20 text-tropical' : '' ?>"
                    onclick="toggleMobileMenu()">Feedback</a>
                <?php if (!empty($_SESSION['user_id']) && $_SESSION['user_role'] === 'admin'): ?>
                    <a href="admin/dashboard.php"
                        class="block px-4 py-3 rounded-xl hover:bg-siberian/20 transition-colors text-wethersfield"
                        onclick="toggleMobileMenu()">Admin Panel</a>
                <?php endif; ?>
            </nav>

            <!-- Mobile user info -->
            <div class="p-4 sm:p-6 border-t border-wethersfield/20">
                <?php if (!empty($_SESSION['user_id'])): ?>
                    <div class="flex items-center gap-3">
                        <div
                            class="w-10 h-10 rounded-full bg-siberian flex items-center justify-center text-glacial font-bold text-sm">
                            <?= strtoupper(substr($_SESSION['user_name'], 0, 1)) ?>
                        </div>
                        <div>
                            <p class="font-medium truncate max-w-[180px]"
                                title="<?= htmlspecialchars($_SESSION['user_name']) ?>">
                                <?= htmlspecialchars($_SESSION['user_name']) ?>
                            </p>
                            <p class="text-xs text-wethersfield"><?= htmlspecialchars($_SESSION['user_email'] ?? '') ?></p>
                        </div>
                    </div>
                    <a href="api/auth/logout.php"
                        class="mt-4 block text-center text-sm text-wethersfield hover:text-glacial transition-colors">Log
                        Out</a>
                <?php else: ?>
                    <a href="login.php"
                        class="block text-center bg-siberian text-glacial py-3 rounded-full font-semibold text-sm hover:bg-[#3f4c47] transition-colors"
                        onclick="toggleMobileMenu()">Sign In</a>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <script>
        function toggleMobileMenu() {
            const menu = document.getElementById('mobileMenu');
            const isOpen = !menu.classList.contains('opacity-0');
            if (isOpen) {
                menu.classList.add('opacity-0', '-translate-y-full');
                menu.classList.remove('pointer-events-auto');
                menu.style.pointerEvents = 'none';
            } else {
                menu.classList.remove('opacity-0', '-translate-y-full');
                menu.classList.add('pointer-events-auto');
                menu.style.pointerEvents = 'auto';
            }
        }

        // Close mobile menu on escape key
        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape') {
                const menu = document.getElementById('mobileMenu');
                if (!menu.classList.contains('opacity-0')) {
                    toggleMobileMenu();
                }
            }
        });
    </script>