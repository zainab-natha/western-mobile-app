<?php
session_start();
require_once __DIR__ . '/config/db.php';

// ---- Categories with live product counts, for the "Shop by category" grid ----
$categories = $pdo->query("
    SELECT c.id, c.name, c.slug, c.icon, COUNT(p.id) AS product_count
    FROM categories c
    LEFT JOIN products p ON p.category_id = c.id AND p.is_published = 1
    GROUP BY c.id, c.name, c.slug, c.icon
    ORDER BY c.name
")->fetchAll();

// A small icon per category name, since categories.icon isn't populated by default
$categoryIcons = [
    'mobile' => '<path stroke-linecap="round" stroke-linejoin="round" d="M10.5 1.5H8.25A2.25 2.25 0 006 3.75v16.5a2.25 2.25 0 002.25 2.25h7.5A2.25 2.25 0 0018 20.25V3.75a2.25 2.25 0 00-2.25-2.25H13.5m-3 0V3h3V1.5m-3 0h3m-3 18.75h3"/>',
    'smartphone' => '<path stroke-linecap="round" stroke-linejoin="round" d="M10.5 1.5H8.25A2.25 2.25 0 006 3.75v16.5a2.25 2.25 0 002.25 2.25h7.5A2.25 2.25 0 0018 20.25V3.75a2.25 2.25 0 00-2.25-2.25H13.5m-3 0V3h3V1.5m-3 0h3m-3 18.75h3"/>',
    'tablet' => '<path stroke-linecap="round" stroke-linejoin="round" d="M9.75 3.75h4.5a.75.75 0 01.75.75v15a.75.75 0 01-.75.75h-4.5a.75.75 0 01-.75-.75v-15a.75.75 0 01.75-.75zM12 18.75h.008v.008H12v-.008z"/>',
    'laptop' => '<path stroke-linecap="round" stroke-linejoin="round" d="M9 17.25v1.007a3 3 0 01-.879 2.122L7.5 21h9l-.621-.621A3 3 0 0115 18.257V17.25m6-12V15a2.25 2.25 0 01-2.25 2.25H5.25A2.25 2.25 0 013 15V5.25m18 0A2.25 2.25 0 0018.75 3H5.25A2.25 2.25 0 003 5.25m18 0V12a2.25 2.25 0 01-2.25 2.25H5.25A2.25 2.25 0 013 12V5.25"/>',
    'headphones' => '<path stroke-linecap="round" stroke-linejoin="round" d="M19.114 5.636a9 9 0 010 12.728M16.463 8.288a5.25 5.25 0 010 7.424M6.75 8.25l4.72-4.72a.75.75 0 011.28.53v15.88a.75.75 0 01-1.28.53l-4.72-4.72H4.51c-.88 0-1.704-.507-1.938-1.354A9.01 9.01 0 012.25 12c0-.83.112-1.633.322-2.396C2.806 8.756 3.63 8.25 4.51 8.25H6.75z"/>',
    'earbuds' => '<path stroke-linecap="round" stroke-linejoin="round" d="M19.114 5.636a9 9 0 010 12.728M16.463 8.288a5.25 5.25 0 010 7.424M6.75 8.25l4.72-4.72a.75.75 0 011.28.53v15.88a.75.75 0 01-1.28.53l-4.72-4.72H4.51c-.88 0-1.704-.507-1.938-1.354A9.01 9.01 0 012.25 12c0-.83.112-1.633.322-2.396C2.806 8.756 3.63 8.25 4.51 8.25H6.75z"/>',
    'watch' => '<path stroke-linecap="round" stroke-linejoin="round" d="M12 6.75a.75.75 0 01.75.75v3.75a.75.75 0 01-.75.75h-3.75a.75.75 0 010-1.5h3V7.5a.75.75 0 01.75-.75zM12 9.75h3.75a.75.75 0 010 1.5H12v3.75a.75.75 0 01-1.5 0V12H6.75a.75.75 0 010-1.5h3.75V6.75a.75.75 0 011.5 0v3z"/>',
    'charger' => '<path stroke-linecap="round" stroke-linejoin="round" d="M3.75 13.5l10.5-11.25L12 10.5h8.25L9.75 21.75 12 13.5H3.75z"/>',
    'accessory' => '<path stroke-linecap="round" stroke-linejoin="round" d="M9 9V4.5M9 9H4.5M9 9L3.75 3.75M15 9h4.5M15 9V4.5M15 9l5.25-5.25M9 15v4.5M9 15H4.5M9 15l-5.25 5.25M15 15h4.5M15 15v4.5m0-4.5l5.25 5.25"/>',
    'camera' => '<path stroke-linecap="round" stroke-linejoin="round" d="M6.827 6.175A2.31 2.31 0 015.186 7.23c-.38.054-.757.112-1.134.175C2.999 7.58 2.25 8.507 2.25 9.574V18a2.25 2.25 0 002.25 2.25h15A2.25 2.25 0 0021.75 18V9.574c0-1.067-.75-1.994-1.802-2.169a47.865 47.865 0 00-1.134-.175 2.31 2.31 0 01-1.64-1.055l-.822-1.316a2.192 2.192 0 00-1.736-1.039 48.774 48.774 0 00-5.232 0 2.192 2.192 0 00-1.736 1.039l-.821 1.316z"/>',
    'speaker' => '<path stroke-linecap="round" stroke-linejoin="round" d="M19.114 5.636a9 9 0 010 12.728M16.463 8.288a5.25 5.25 0 010 7.424M6.75 8.25l4.72-4.72a.75.75 0 011.28.53v15.88a.75.75 0 01-1.28.53l-4.72-4.72H4.51c-.88 0-1.704-.507-1.938-1.354A9.01 9.01 0 012.25 12c0-.83.112-1.633.322-2.396C2.806 8.756 3.63 8.25 4.51 8.25H6.75z"/>',
    'gamepad' => '<path stroke-linecap="round" stroke-linejoin="round" d="M9.53 16.122a3 3 0 00-5.78 1.128 2.25 2.25 0 01-2.4 2.245 4.5 4.5 0 008.4-2.245c0-.399-.078-.78-.22-1.128zm0 0a15.998 15.998 0 003.388-1.62m-5.043-.025a15.994 15.994 0 011.622-3.395m3.42 3.42a15.995 15.995 0 004.764-4.648l3.876-5.814a1.151 1.151 0 00-1.597-1.597L14.146 6.32a15.996 15.996 0 00-4.649 4.763m3.42 3.42a6.776 6.776 0 00-3.42-3.42"/>',
];
// ---- Default icon (mobile shopping bag) ----
$defaultIcon = '<path stroke-linecap="round" stroke-linejoin="round" d="M15.75 10.5V6a3.75 3.75 0 10-7.5 0v4.5m11.356-1.993l1.263 12.02a1.125 1.125 0 01-1.12 1.23H4.252a1.125 1.125 0 01-1.12-1.23l1.263-12.02a1.125 1.125 0 011.12-.99h12.726a1.125 1.125 0 011.12.99z" />';

// ---- Featured products for the "Popular this week" grid ----
// Falls back to the newest products if nothing is explicitly marked featured
$featuredProducts = $pdo->query("
    SELECT p.id, p.name, p.price, p.stock_quantity, p.low_stock_threshold, p.is_featured,
           b.name AS brand_name,
           (SELECT image_url FROM product_images WHERE product_id = p.id ORDER BY sort_order LIMIT 1) AS image_url
    FROM products p
    LEFT JOIN brands b ON p.brand_id = b.id
    WHERE p.is_published = 1
    ORDER BY p.is_featured DESC, p.created_at DESC
    LIMIT 4
")->fetchAll();

$totalProductCount = $pdo->query("SELECT COUNT(*) FROM products WHERE is_published = 1")->fetchColumn();

// ---- Compare section: Get 2 random products with their specs ----
// First, get 2 random products that have specifications
$compareProducts = $pdo->query("
    SELECT p.id, p.name, p.price, p.stock_quantity,
           b.name AS brand_name,
           (SELECT image_url FROM product_images WHERE product_id = p.id ORDER BY sort_order LIMIT 1) AS image_url
    FROM products p
    LEFT JOIN brands b ON p.brand_id = b.id
    WHERE p.is_published = 1 
      AND p.stock_quantity > 0
      AND EXISTS (SELECT 1 FROM product_specifications WHERE product_id = p.id)
    ORDER BY RAND()
    LIMIT 2
")->fetchAll();

// If we got 2 products, fetch their specifications
$compareSpecs = [];
if (count($compareProducts) == 2) {
    foreach ($compareProducts as $index => $product) {
        $stmt = $pdo->prepare("
            SELECT spec_key, spec_value 
            FROM product_specifications 
            WHERE product_id = :id 
            ORDER BY sort_order 
            LIMIT 4
        ");
        $stmt->execute(['id' => $product['id']]);
        $compareSpecs[$index] = $stmt->fetchAll();
    }
}

function formatPrice($price)
{
    return 'Rs. ' . number_format($price, 0);
}
?>
<!DOCTYPE html>

<html lang="en">

<head>
    <meta charset="utf-8" />
    <meta content="width=device-width, initial-scale=1.0" name="viewport" />
    <title>Western Mobile — Smart Mobile Management System</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com" rel="preconnect" />
    <link
        href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:opsz,wght@12..96,400;12..96,500;12..96,600;12..96,700;12..96,800&amp;family=Inter:wght@400;500;600;700&amp;family=IBM+Plex+Mono:wght@400;500;600&amp;display=swap"
        rel="stylesheet" />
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

        @keyframes floaty {

            0%,
            100% {
                transform: translateY(0px) rotate(-2deg);
            }

            50% {
                transform: translateY(-16px) rotate(1deg);
            }
        }

        .float-phone {
            animation: floaty 6s ease-in-out infinite;
        }

        @keyframes orbit-fade {

            0%,
            100% {
                opacity: 0.55;
                transform: translateY(0);
            }

            50% {
                opacity: 1;
                transform: translateY(-6px);
            }
        }

        .chip-1 {
            animation: orbit-fade 4.5s ease-in-out infinite;
        }

        .chip-2 {
            animation: orbit-fade 5.5s ease-in-out infinite 0.8s;
        }

        .chip-3 {
            animation: orbit-fade 5s ease-in-out infinite 1.6s;
        }

        .glow-ring {
            background: radial-gradient(circle at 50% 50%, rgba(80, 96, 90, 0.55) 0%, rgba(80, 96, 90, 0.12) 45%, rgba(18, 18, 18, 0) 70%);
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

        .marquee-track {
            animation: scroll-left 28s linear infinite;
        }

        @keyframes scroll-left {
            from {
                transform: translateX(0);
            }

            to {
                transform: translateX(-50%);
            }
        }

        ::selection {
            background: #B9CABE;
            color: #121212;
        }
    </style>
</head>

<body class="text-carbon">

    <!-- ============ HEADER ============ -->
    <?php require_once __DIR__ . '/includes/header.php'; ?>

    <!-- ============ HERO ============ -->
    <section class="bg-ink text-glacial relative overflow-hidden">
        <div class="max-w-7xl mx-auto px-6 lg:px-10 py-20 lg:py-28 grid lg:grid-cols-2 gap-16 items-center">
            <div class="relative z-10">
                <p class="font-mono text-xs tracking-[0.25em] text-tropical uppercase mb-6">Western Mobile Shop · Eravur
                </p>
                <h1 class="font-display text-5xl sm:text-6xl font-bold leading-[1.05] tracking-tight">
                    Every spec,<br />
                    <span class="text-tropical">side by side.</span>
                </h1>
                <p class="mt-6 text-wethersfield text-lg max-w-md leading-relaxed">
                    Browse the latest smartphones and accessories, compare real specifications, and order online — from
                    a shop you already know, now in your pocket.
                </p>
                <div class="mt-9 flex flex-wrap gap-4">
                    <a class="btn-primary bg-siberian text-glacial px-7 py-3.5 rounded-full font-semibold text-sm"
                        href="products.php">Browse Products</a>
                    <a class="border border-wethersfield/50 text-glacial px-7 py-3.5 rounded-full font-semibold text-sm hover:border-tropical transition-colors"
                        href="compare.php">Compare Models</a>
                </div>
                <div class="mt-14 flex gap-10 font-mono">
                    <div>
                        <p class="text-2xl font-semibold text-glacial"><?= $totalProductCount ?>+</p>
                        <p class="text-xs text-wethersfield uppercase tracking-wide mt-1">Devices Listed</p>
                    </div>
                    <div>
                        <p class="text-2xl font-semibold text-glacial">24h</p>
                        <p class="text-xs text-wethersfield uppercase tracking-wide mt-1">Order Processing</p>
                    </div>
                    <div>
                        <p class="text-2xl font-semibold text-glacial">100%</p>
                        <p class="text-xs text-wethersfield uppercase tracking-wide mt-1">Local Stock</p>
                    </div>
                </div>
            </div>
            <!-- Signature hero visual: floating phone + orbiting spec chips -->
            <div class="relative h-[460px] flex items-center justify-center">
                <div class="absolute inset-0 glow-ring rounded-full scale-110"></div>
                <img alt="Latest smartphone"
                    class="float-phone relative z-10 w-[240px] sm:w-[280px] rounded-[2.2rem] shadow-2xl ring-1 ring-white/10 object-contain h-[420px]"
                    src="./assets/uploads/R__1_-removebg-preview 1.png" />
                <div
                    class="chip-1 absolute top-8 left-0 sm:left-4 bg-carbon/90 backdrop-blur border border-wethersfield/30 rounded-xl px-4 py-2 font-mono text-xs">
                    <p class="text-tropical">RAM</p>
                    <p class="text-glacial font-semibold">12 GB LPDDR5</p>
                </div>
                <div
                    class="chip-2 absolute bottom-16 -left-2 sm:left-0 bg-carbon/90 backdrop-blur border border-wethersfield/30 rounded-xl px-4 py-2 font-mono text-xs">
                    <p class="text-tropical">CAMERA</p>
                    <p class="text-glacial font-semibold">108 MP · OIS</p>
                </div>
                <div
                    class="chip-3 absolute top-24 right-0 sm:-right-4 bg-carbon/90 backdrop-blur border border-wethersfield/30 rounded-xl px-4 py-2 font-mono text-xs">
                    <p class="text-tropical">BATTERY</p>
                    <p class="text-glacial font-semibold">5000 mAh</p>
                </div>
            </div>
        </div>
        <!-- brand marquee -->
        <div class="border-t border-white/10 py-6 overflow-hidden">
            <div
                class="marquee-track flex gap-16 whitespace-nowrap font-display text-2xl font-semibold text-wethersfield/50 w-max">
                <span>Samsung</span><span>Apple</span><span>Xiaomi</span><span>Huawei</span><span>OPPO</span><span>Vivo</span><span>Nokia</span>
                <span>Samsung</span><span>Apple</span><span>Xiaomi</span><span>Huawei</span><span>OPPO</span><span>Vivo</span><span>Nokia</span>
            </div>
        </div>
    </section>
    <!-- ============ PROMO SLIDER ============ -->
    <section class="max-w-7xl mx-auto px-6 lg:px-10 py-16">
        <div class="relative rounded-3xl overflow-hidden h-[320px] sm:h-[380px]" id="slider">
            <!-- Slide 1 -->
            <div class="slide absolute inset-0 transition-opacity duration-700 opacity-100">
                <img alt="New arrivals" class="w-full h-full object-cover"
                    src="https://images.unsplash.com/photo-1580910051074-3eb694886505?q=80&amp;w=1600&amp;auto=format&amp;fit=crop" />
                <div class="absolute inset-0 bg-gradient-to-r from-ink/90 via-ink/40 to-transparent"></div>
                <div class="absolute inset-0 flex flex-col justify-center px-8 sm:px-14 text-glacial max-w-md">
                    <p class="font-mono text-xs tracking-[0.25em] text-tropical uppercase mb-3">Just Landed</p>
                    <h3 class="font-display text-3xl sm:text-4xl font-bold leading-tight">New arrivals are in-store now
                    </h3>
                    <p class="text-wethersfield mt-3 text-sm">Fresh stock of this season's smartphones and accessories.
                    </p>
                    <a class="mt-6 inline-block bg-siberian text-glacial px-6 py-3 rounded-full font-semibold text-sm w-fit"
                        href="#featured">Shop New Arrivals</a>
                </div>
            </div>
            <!-- Slide 2 -->
            <div class="slide absolute inset-0 transition-opacity duration-700 opacity-0">
                <img alt="Accessories sale" class="w-full h-full object-cover"
                    src="https://images.unsplash.com/photo-1585060544812-6b45742d762f?q=80&amp;w=1600&amp;auto=format&amp;fit=crop" />
                <div class="absolute inset-0 bg-gradient-to-r from-carbon/90 via-carbon/40 to-transparent"></div>
                <div class="absolute inset-0 flex flex-col justify-center px-8 sm:px-14 text-glacial max-w-md">
                    <p class="font-mono text-xs tracking-[0.25em] text-tropical uppercase mb-3">Limited Time</p>
                    <h3 class="font-display text-3xl sm:text-4xl font-bold leading-tight">Up to 30% off accessories</h3>
                    <p class="text-wethersfield mt-3 text-sm">Chargers, earphones and cases — while stocks last.</p>
                    <a class="mt-6 inline-block bg-glacial text-ink px-6 py-3 rounded-full font-semibold text-sm w-fit"
                        href="#featured">View Offers</a>
                </div>
            </div>
            <!-- Slide 3 -->
            <div class="slide absolute inset-0 transition-opacity duration-700 opacity-0">
                <img alt="Compare and decide" class="w-full h-full object-cover"
                    src="https://images.unsplash.com/photo-1533228876829-65c94e7b5025?q=80&amp;w=1600&amp;auto=format&amp;fit=crop" />
                <div class="absolute inset-0 bg-gradient-to-r from-ink/90 via-ink/40 to-transparent"></div>
                <div class="absolute inset-0 flex flex-col justify-center px-8 sm:px-14 text-glacial max-w-md">
                    <p class="font-mono text-xs tracking-[0.25em] text-tropical uppercase mb-3">Not Sure Which One?</p>
                    <h3 class="font-display text-3xl sm:text-4xl font-bold leading-tight">Compare specs before you buy
                    </h3>
                    <p class="text-wethersfield mt-3 text-sm">Put two models side by side and see exactly what's
                        different.</p>
                    <a class="mt-6 inline-block bg-siberian text-glacial px-6 py-3 rounded-full font-semibold text-sm w-fit"
                        href="compare.php">Compare Now</a>
                </div>
            </div>
            <!-- Arrows -->
            <button
                class="absolute left-4 top-1/2 -translate-y-1/2 bg-glacial/90 hover:bg-glacial w-10 h-10 rounded-full flex items-center justify-center text-ink z-10"
                onclick="changeSlide(-1)">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewbox="0 0 24 24">
                    <path d="M15.75 19.5L8.25 12l7.5-7.5" stroke-linecap="round" stroke-linejoin="round"></path>
                </svg>
            </button>
            <button
                class="absolute right-4 top-1/2 -translate-y-1/2 bg-glacial/90 hover:bg-glacial w-10 h-10 rounded-full flex items-center justify-center text-ink z-10"
                onclick="changeSlide(1)">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewbox="0 0 24 24">
                    <path d="M8.25 4.5l7.5 7.5-7.5 7.5" stroke-linecap="round" stroke-linejoin="round"></path>
                </svg>
            </button>
            <!-- Dots -->
            <div class="absolute bottom-5 left-1/2 -translate-x-1/2 flex gap-2 z-10">
                <button class="dot w-2.5 h-2.5 rounded-full bg-glacial" data-dot="" onclick="goToSlide(0)"></button>
                <button class="dot w-2.5 h-2.5 rounded-full bg-glacial/40" data-dot="" onclick="goToSlide(1)"></button>
                <button class="dot w-2.5 h-2.5 rounded-full bg-glacial/40" data-dot="" onclick="goToSlide(2)"></button>
            </div>
        </div>
    </section>
    <script>
        let currentSlide = 0;
        const slides = () => document.querySelectorAll('#slider .slide');
        const dots = () => document.querySelectorAll('#slider .dot');

        function renderSlide() {
            slides().forEach((s, i) => s.classList.toggle('opacity-100', i === currentSlide));
            slides().forEach((s, i) => s.classList.toggle('opacity-0', i !== currentSlide));
            dots().forEach((d, i) => {
                d.classList.toggle('bg-glacial', i === currentSlide);
                d.classList.toggle('bg-glacial/40', i !== currentSlide);
            });
        }
        function changeSlide(dir) {
            currentSlide = (currentSlide + dir + slides().length) % slides().length;
            renderSlide();
        }
        function goToSlide(i) { currentSlide = i; renderSlide(); }

        setInterval(() => changeSlide(1), 5000);
    </script>
    <!-- ============ CATEGORIES ============ -->
    <section class="max-w-7xl mx-auto px-6 lg:px-10 py-24" id="categories">
        <div class="flex items-end justify-between mb-12 flex-wrap gap-4">
            <div>
                <p class="font-mono text-xs tracking-[0.25em] text-siberian uppercase mb-3">Browse</p>
                <h2 class="font-display text-4xl font-bold text-ink">Shop by category</h2>
            </div>
            <a class="text-sm font-semibold text-siberian border-b border-siberian/40 hover:border-siberian pb-0.5"
                href="products.php">View all products →</a>
        </div>
        <div class="grid grid-cols-2 md:grid-cols-4 gap-5">
            <?php foreach ($categories as $cat): ?>
                <a class="card-hover group bg-white border border-tropical/60 rounded-2xl p-7 flex flex-col gap-4"
                    href="products.php?category[]=<?= $cat['id'] ?>">
                    <!-- Show selected icon if exists, otherwise default mobile shopping bag -->
                    <?php if (!empty($cat['icon']) && isset($categoryIcons[$cat['icon']])): ?>
                        <svg class="w-8 h-8 text-siberian" fill="none" stroke="currentColor" stroke-width="1.5"
                            viewBox="0 0 24 24">
                            <?= $categoryIcons[$cat['icon']] ?>
                        </svg>
                    <?php else: ?>
                        <!-- Default: mobile shopping bag icon -->
                        <svg class="w-8 h-8 text-siberian" fill="none" stroke="currentColor" stroke-width="1.5"
                            viewBox="0 0 24 24">
                            <?= $defaultIcon ?>
                        </svg>
                    <?php endif; ?>
                    <div>
                        <p class="font-display font-semibold text-lg text-ink"><?= htmlspecialchars($cat['name']) ?></p>
                        <p class="text-sm text-wethersfield mt-1"><?= $cat['product_count'] ?>
                            item<?= $cat['product_count'] == 1 ? '' : 's' ?></p>
                    </div>
                </a>
            <?php endforeach; ?>
        </div>
    </section>
    <!-- ============ FEATURED PRODUCTS ============ -->
    <?php
    // ---- Get all categories for the filter buttons ----
    $allCategories = $pdo->query("
    SELECT id, name 
    FROM categories 
    ORDER BY name
")->fetchAll();

    // ---- Pick 2 random categories for the dynamic buttons ----
    $randomCategories = [];
    if (count($allCategories) >= 2) {
        shuffle($allCategories);
        $randomCategories = array_slice($allCategories, 0, 2);
    } else {
        $randomCategories = $allCategories; // fallback if less than 2 categories
    }

    // ---- Get featured products with optional category filter ----
    $featuredCategoryFilter = isset($_GET['featured_cat']) ? (int) $_GET['featured_cat'] : 0;

    $featuredSql = "
    SELECT p.id, p.name, p.price, p.stock_quantity, p.low_stock_threshold, p.is_featured,
           b.name AS brand_name,
           (SELECT image_url FROM product_images WHERE product_id = p.id ORDER BY sort_order LIMIT 1) AS image_url
    FROM products p
    LEFT JOIN brands b ON p.brand_id = b.id
    WHERE p.is_published = 1
";

    if ($featuredCategoryFilter > 0) {
        $featuredSql .= " AND p.category_id = " . (int) $featuredCategoryFilter;
    }

    $featuredSql .= " ORDER BY p.is_featured DESC, p.created_at DESC LIMIT 4";

    $featuredProducts = $pdo->query($featuredSql)->fetchAll();

    // ---- Helper to truncate category names ----
    // function truncateName($name, $maxLength = 10)
    // {
    //     if (strlen($name) <= $maxLength)
    //         return $name;
    //     return substr($name, 0, $maxLength) . '…';
    // }
    ?>
    <section class="bg-white py-24" id="featured">
        <div class="max-w-7xl mx-auto px-6 lg:px-10">
            <div class="flex items-end justify-between mb-12 flex-wrap gap-4">
                <div>
                    <p class="font-mono text-xs tracking-[0.25em] text-siberian uppercase mb-3">Featured</p>
                    <h2 class="font-display text-4xl font-bold text-ink">Popular this week</h2>
                </div>
                <div class="flex gap-2 font-mono text-xs">
                    <!-- All button -->
                    <a href="index.php#featured"
                        class="px-4 py-2 rounded-full <?= $featuredCategoryFilter == 0 ? 'bg-ink text-glacial' : 'text-wethersfield hover:bg-glacial' ?> transition-colors">
                        All
                    </a>

                    <!-- Dynamic category buttons with title attribute for full name on hover -->
                    <?php foreach ($randomCategories as $cat): ?>
                        <a href="index.php?featured_cat=<?= $cat['id'] ?>#featured"
                            title="<?= htmlspecialchars($cat['name']) ?>"
                            class="px-4 py-2 rounded-full <?= $featuredCategoryFilter == $cat['id'] ? 'bg-ink text-glacial' : 'text-wethersfield hover:bg-glacial' ?> transition-colors">
                            <?= htmlspecialchars(truncateName($cat['name'], 8)) ?>
                        </a>
                    <?php endforeach; ?>
                </div>
            </div>
            <div class="grid sm:grid-cols-2 lg:grid-cols-4 gap-6">
                <?php if (empty($featuredProducts)): ?>
                    <p class="col-span-full text-center text-wethersfield py-12">
                        <?= $featuredCategoryFilter > 0 ? 'No products in this category yet.' : 'No products added yet — check back soon.' ?>
                    </p>
                <?php endif; ?>
                <?php foreach ($featuredProducts as $product):
                    $isOutOfStock = $product['stock_quantity'] <= 0;
                    $isLowStock = !$isOutOfStock && $product['stock_quantity'] <= $product['low_stock_threshold'];
                    $imageUrl = $product['image_url'] ?: 'https://images.unsplash.com/photo-1511707171634-5f897ff02aa9?q=80&w=500&auto=format&fit=crop';
                    ?>
                    <div class="card-hover bg-glacial border border-tropical/50 rounded-2xl overflow-hidden flex flex-col cursor-pointer"
                        onclick="window.location='product.php?id=<?= $product['id'] ?>'">
                        <div class="relative bg-white h-52 flex items-center justify-center">
                            <?php if ($product['is_featured']): ?>
                                <span
                                    class="absolute top-3 left-3 bg-siberian text-glacial text-[10px] font-mono px-2.5 py-1 rounded-full">FEATURED</span>
                            <?php elseif ($isOutOfStock): ?>
                                <span
                                    class="absolute top-3 left-3 bg-wethersfield text-glacial text-[10px] font-mono px-2.5 py-1 rounded-full">OUT
                                    OF STOCK</span>
                            <?php elseif ($isLowStock): ?>
                                <span
                                    class="absolute top-3 left-3 bg-carbon text-glacial text-[10px] font-mono px-2.5 py-1 rounded-full">LOW
                                    STOCK</span>
                            <?php endif; ?>
                            <img alt="<?= htmlspecialchars($product['name']) ?>" class="h-40 object-contain"
                                src="<?= htmlspecialchars($imageUrl) ?>" />
                        </div>
                        <div class="p-5 flex flex-col gap-3 flex-1">
                            <div>
                                <p class="font-display font-semibold text-ink"><?= htmlspecialchars($product['name']) ?></p>
                                <p class="text-xs text-wethersfield font-mono mt-1">
                                    <?= htmlspecialchars($product['brand_name'] ?? '') ?>
                                </p>
                            </div>
                            <div class="mt-auto flex items-center justify-between">
                                <p class="font-display font-bold text-lg text-ink"><?= formatPrice($product['price']) ?></p>
                                <form action="api/cart/add.php" method="POST" onclick="event.stopPropagation()">
                                    <input type="hidden" name="product_id" value="<?= $product['id'] ?>">
                                    <button type="submit" <?= $isOutOfStock ? 'disabled' : '' ?>
                                        class="bg-ink text-glacial w-9 h-9 rounded-full flex items-center justify-center hover:bg-siberian transition-colors disabled:opacity-30">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2"
                                            viewBox="0 0 24 24">
                                            <path d="M12 4.5v15m7.5-7.5h-15" stroke-linecap="round" stroke-linejoin="round">
                                            </path>
                                        </svg>
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>
    <!-- ============ COMPARE SPECS (signature/differentiator section) ============ -->
    <section class="bg-ink text-glacial py-24" id="compare">
        <div class="max-w-7xl mx-auto px-6 lg:px-10">
            <p class="font-mono text-xs tracking-[0.25em] text-tropical uppercase mb-3 text-center">The Western Mobile
                Difference</p>
            <h2 class="font-display text-4xl font-bold text-center max-w-xl mx-auto">Don't guess the specs. Compare
                them.</h2>
            <p class="text-wethersfield text-center max-w-md mx-auto mt-4">Put two models side by side and see exactly
                what changes — before you decide.</p>

            <?php if (count($compareProducts) == 2): ?>
                <div class="mt-14 grid md:grid-cols-2 gap-6 max-w-3xl mx-auto">
                    <!-- Product 1 -->
                    <div class="bg-carbon rounded-2xl p-7 border border-wethersfield/20">
                        <div class="flex items-center gap-4">
                            <img alt="<?= htmlspecialchars($compareProducts[0]['name']) ?>"
                                class="w-14 h-14 rounded-xl object-cover"
                                src="<?= htmlspecialchars($compareProducts[0]['image_url'] ?: 'https://images.unsplash.com/photo-1511707171634-5f897ff02aa9?q=80&amp;w=200&amp;auto=format&amp;fit=crop') ?>" />
                            <div>
                                <p class="font-display font-semibold"><?= htmlspecialchars($compareProducts[0]['name']) ?>
                                </p>
                                <p class="text-xs text-wethersfield"><?= formatPrice($compareProducts[0]['price']) ?></p>
                            </div>
                        </div>
                        <div class="mt-6 font-mono text-sm divide-y divide-wethersfield/15">
                            <?php if (!empty($compareSpecs[0])): ?>
                                <?php foreach ($compareSpecs[0] as $spec): ?>
                                    <div class="flex justify-between py-2.5">
                                        <span class="text-wethersfield"><?= htmlspecialchars($spec['spec_key']) ?></span>
                                        <span><?= htmlspecialchars($spec['spec_value']) ?></span>
                                    </div>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <div class="flex justify-between py-2.5"><span
                                        class="text-wethersfield">Specs</span><span>Coming soon</span></div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- Product 2 (Highlighted) -->
                    <div class="bg-carbon rounded-2xl p-7 border border-tropical/40 ring-1 ring-tropical/20">
                        <div class="flex items-center gap-4">
                            <img alt="<?= htmlspecialchars($compareProducts[1]['name']) ?>"
                                class="w-14 h-14 rounded-xl object-cover"
                                src="<?= htmlspecialchars($compareProducts[1]['image_url'] ?: 'https://images.unsplash.com/photo-1567581935884-3349723552ca?q=80&amp;w=200&amp;auto=format&amp;fit=crop') ?>" />
                            <div>
                                <p class="font-display font-semibold"><?= htmlspecialchars($compareProducts[1]['name']) ?>
                                </p>
                                <p class="text-xs text-tropical"><?= formatPrice($compareProducts[1]['price']) ?></p>
                            </div>
                        </div>
                        <div class="mt-6 font-mono text-sm divide-y divide-wethersfield/15">
                            <?php if (!empty($compareSpecs[1])): ?>
                                <?php foreach ($compareSpecs[1] as $spec): ?>
                                    <div class="flex justify-between py-2.5">
                                        <span class="text-wethersfield"><?= htmlspecialchars($spec['spec_key']) ?></span>
                                        <span class="text-tropical"><?= htmlspecialchars($spec['spec_value']) ?></span>
                                    </div>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <div class="flex justify-between py-2.5"><span
                                        class="text-wethersfield">Specs</span><span>Coming soon</span></div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            <?php else: ?>
                <!-- Fallback: If not enough products, show a message -->
                <div class="mt-14 text-center text-wethersfield text-sm">
                    <p>Add at least two products with specifications to see the comparison here.</p>
                </div>
            <?php endif; ?>

            <div class="text-center mt-10">
                <a class="btn-primary inline-block bg-siberian text-glacial px-8 py-3.5 rounded-full font-semibold text-sm"
                    href="compare.php">Open Full Comparison Tool →</a>
            </div>
        </div>
    </section>
    <!-- ============ WHY US / TRUST ============ -->
    <section class="max-w-7xl mx-auto px-6 lg:px-10 py-24 grid md:grid-cols-3 gap-8">
        <div>
            <div class="w-11 h-11 rounded-full bg-siberian/10 flex items-center justify-center mb-5">
                <svg class="w-5 h-5 text-siberian" fill="none" stroke="currentColor" stroke-width="1.6"
                    viewbox="0 0 24 24">
                    <path
                        d="M9 12.75L11.25 15 15 9.75m-3-7.036A11.959 11.959 0 013.598 6 11.99 11.99 0 003 9.749c0 5.592 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.31-.21-2.571-.598-3.751h-.152c-3.196 0-6.1-1.248-8.25-3.285z"
                        stroke-linecap="round" stroke-linejoin="round"></path>
                </svg>
            </div>
            <p class="font-display font-semibold text-lg text-ink">Real, live stock</p>
            <p class="text-sm text-wethersfield mt-2 leading-relaxed">What you see online is what's actually on our
                shelves in Eravur — no phantom listings.</p>
        </div>
        <div>
            <div class="w-11 h-11 rounded-full bg-siberian/10 flex items-center justify-center mb-5">
                <svg class="w-5 h-5 text-siberian" fill="none" stroke="currentColor" stroke-width="1.6"
                    viewbox="0 0 24 24">
                    <path
                        d="M8.25 18.75a1.5 1.5 0 01-3 0m3 0a1.5 1.5 0 00-3 0m3 0h6m-9 0H3.375a1.125 1.125 0 01-1.125-1.125V14.25m17.25 4.5a1.5 1.5 0 01-3 0m3 0a1.5 1.5 0 00-3 0m3 0h1.125c.621 0 1.129-.504 1.09-1.124a17.902 17.902 0 00-3.213-9.193 2.056 2.056 0 00-1.58-.86H14.25M16.5 18.75h-2.25m0-11.177v-.958c0-.568-.422-1.048-.987-1.106a48.554 48.554 0 00-10.026 0 1.106 1.106 0 00-.987 1.106v7.635m12-6.677v6.677m0 0h-12"
                        stroke-linecap="round" stroke-linejoin="round"></path>
                </svg>
            </div>
            <p class="font-display font-semibold text-lg text-ink">Order tracking, start to end</p>
            <p class="text-sm text-wethersfield mt-2 leading-relaxed">Follow your order through Processing, Shipped, and
                Delivered — no guessing games.</p>
        </div>
        <div>
            <div class="w-11 h-11 rounded-full bg-siberian/10 flex items-center justify-center mb-5">
                <svg class="w-5 h-5 text-siberian" fill="none" stroke="currentColor" stroke-width="1.6"
                    viewbox="0 0 24 24">
                    <path
                        d="M16.5 10.5V6.75a4.5 4.5 0 10-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 002.25-2.25v-6.75a2.25 2.25 0 00-2.25-2.25H6.75a2.25 2.25 0 00-2.25 2.25v6.75a2.25 2.25 0 002.25 2.25z"
                        stroke-linecap="round" stroke-linejoin="round"></path>
                </svg>
            </div>
            <p class="font-display font-semibold text-lg text-ink">Secure checkout</p>
            <p class="text-sm text-wethersfield mt-2 leading-relaxed">Encrypted accounts and validated checkout, built
                with the same care as a much bigger store.</p>
        </div>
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
                    <li><a class="hover:text-tropical" href="#">Smartphones</a></li>
                    <li><a class="hover:text-tropical" href="#">Accessories</a></li>
                    <li><a class="hover:text-tropical" href="#">Compare Models</a></li>
                </ul>
            </div>
            <div>
                <p class="font-mono text-xs uppercase tracking-widest text-wethersfield mb-4">Account</p>
                <ul class="space-y-2.5 text-sm">
                    <li><a class="hover:text-tropical" href="order-tracking.php">Track Order</a></li>
                    <li><a class="hover:text-tropical" href="cart.php">My Cart</a></li>
                    <li><a class="hover:text-tropical" href="login.php">Sign In</a></li>
                </ul>
            </div>
            <div>
                <p class="font-mono text-xs uppercase tracking-widest text-wethersfield mb-4">Visit Us</p>
                <p class="text-sm text-wethersfield leading-relaxed">Western Mobile Shop<br />Eravur, Sri Lanka</p>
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