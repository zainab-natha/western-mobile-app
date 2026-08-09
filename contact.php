<?php
session_start();
require_once __DIR__ . '/config/db.php';

// Pull shop contact details from the database so this page never
// goes stale if the admin updates them in Settings
$settings = $pdo->query("SELECT * FROM shop_settings LIMIT 1")->fetch();
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Contact Us — Western Mobile</title>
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

        input:focus,
        textarea:focus {
            outline: none;
            border-color: #50605A;
        }
    </style>
</head>

<body class="text-carbon">

    <!-- ============ HEADER ============ -->
    <?php require_once __DIR__ . '/includes/header.php'; ?>

    <!-- ============ PAGE BANNER ============ -->
    <section class="bg-carbon text-glacial py-14">
        <div class="max-w-7xl mx-auto px-6 lg:px-10">
            <p class="font-mono text-xs text-wethersfield"><a href="index.php" class="hover:text-tropical">Home</a> /
                <span class="text-tropical">Contact</span></p>
            <h1 class="font-display text-4xl font-bold mt-3">Get in Touch</h1>
            <p class="text-wethersfield mt-2 text-sm max-w-md">Questions about a product, an order, or just want to say
                hi — we'd love to hear from you.</p>
        </div>
    </section>

    <?php if (!empty($_SESSION['contact_success'])): ?>
        <div class="max-w-3xl mx-auto px-6 lg:px-10 mt-8">
            <div class="bg-siberian/10 border border-siberian/30 text-siberian text-sm rounded-xl px-5 py-4">
                <?= htmlspecialchars($_SESSION['contact_success']) ?>
                <?php unset($_SESSION['contact_success']); ?>
            </div>
        </div>
    <?php endif; ?>

    <!-- ============ CONTACT CONTENT ============ -->
    <section class="max-w-6xl mx-auto px-6 lg:px-10 py-16">
        <div class="grid lg:grid-cols-[1fr_1.2fr] gap-12">

            <!-- Shop info -->
            <div class="space-y-8">
                <div>
                    <p class="font-mono text-xs tracking-[0.25em] text-siberian uppercase mb-3">Visit Us</p>
                    <p class="text-ink text-sm leading-relaxed"><?= nl2br(htmlspecialchars($settings['address'])) ?></p>
                </div>
                <div>
                    <p class="font-mono text-xs tracking-[0.25em] text-siberian uppercase mb-3">Call Us</p>
                    <a href="tel:<?= htmlspecialchars($settings['contact_phone']) ?>"
                        class="text-ink text-sm hover:text-siberian"><?= htmlspecialchars($settings['contact_phone']) ?></a>
                </div>
                <div>
                    <p class="font-mono text-xs tracking-[0.25em] text-siberian uppercase mb-3">Email Us</p>
                    <a href="mailto:<?= htmlspecialchars($settings['contact_email']) ?>"
                        class="text-ink text-sm hover:text-siberian"><?= htmlspecialchars($settings['contact_email']) ?></a>
                </div>
                <div>
                    <p class="font-mono text-xs tracking-[0.25em] text-siberian uppercase mb-3">Opening Hours</p>
                    <p class="text-ink text-sm"><?= date('g:i A', strtotime($settings['opening_time'])) ?> –
                        <?= date('g:i A', strtotime($settings['closing_time'])) ?>, Daily</p>
                </div>
            </div>

            <!-- Contact form -->
            <div class="bg-white border border-tropical/50 rounded-2xl p-8">
                <form action="api/contact/submit.php" method="POST" class="space-y-5">
                    <div class="grid sm:grid-cols-2 gap-4">
                        <div>
                            <label class="text-xs font-mono uppercase tracking-widest text-wethersfield mb-2 block">Your
                                Name</label>
                            <input type="text" name="name" required
                                value="<?= htmlspecialchars($_SESSION['user_name'] ?? '') ?>"
                                class="w-full border border-tropical rounded-xl px-4 py-3 text-sm">
                        </div>
                        <div>
                            <label class="text-xs font-mono uppercase tracking-widest text-wethersfield mb-2 block">Your
                                Email</label>
                            <input type="email" name="email" required
                                class="w-full border border-tropical rounded-xl px-4 py-3 text-sm">
                        </div>
                    </div>
                    <div>
                        <label
                            class="text-xs font-mono uppercase tracking-widest text-wethersfield mb-2 block">Subject</label>
                        <input type="text" name="subject" placeholder="e.g. Question about an order"
                            class="w-full border border-tropical rounded-xl px-4 py-3 text-sm">
                    </div>
                    <div>
                        <label
                            class="text-xs font-mono uppercase tracking-widest text-wethersfield mb-2 block">Message</label>
                        <textarea name="message" required rows="6" placeholder="How can we help?"
                            class="w-full border border-tropical rounded-xl px-4 py-3 text-sm resize-none"></textarea>
                    </div>
                    <button type="submit"
                        class="btn-primary w-full bg-siberian text-glacial py-3.5 rounded-full font-semibold text-sm">Send
                        Message</button>
                </form>
            </div>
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
                <p class="text-sm text-wethersfield leading-relaxed">
                    <?= nl2br(htmlspecialchars($settings['address'])) ?></p>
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