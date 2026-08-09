<?php
session_start();
require_once __DIR__ . '/config/db.php';
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Share Feedback — Western Mobile</title>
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

        textarea:focus {
            outline: none;
            border-color: #50605A;
        }

        .star {
            cursor: pointer;
            transition: transform .15s ease;
        }

        .star:hover {
            transform: scale(1.15);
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
                <span class="text-tropical">Feedback</span></p>
            <h1 class="font-display text-4xl font-bold mt-3">How Are We Doing?</h1>
            <p class="text-wethersfield mt-2 text-sm max-w-md">Your feedback helps Western Mobile Shop improve — good or
                bad, we want to hear it.</p>
        </div>
    </section>

    <?php if (!empty($_SESSION['feedback_success'])): ?>
        <div class="max-w-xl mx-auto px-6 lg:px-10 mt-8">
            <div class="bg-siberian/10 border border-siberian/30 text-siberian text-sm rounded-xl px-5 py-4 text-center">
                <?= htmlspecialchars($_SESSION['feedback_success']) ?>
                <?php unset($_SESSION['feedback_success']); ?>
            </div>
        </div>
    <?php endif; ?>

    <!-- ============ FEEDBACK FORM ============ -->
    <section class="max-w-xl mx-auto px-6 lg:px-10 py-16">
        <div class="bg-white border border-tropical/50 rounded-2xl p-8">
            <form action="api/feedback/submit.php" method="POST" class="space-y-6">

                <div class="text-center">
                    <label class="text-xs font-mono uppercase tracking-widest text-wethersfield mb-4 block">Overall, how
                        would you rate us?</label>
                    <input type="hidden" name="rating" id="ratingInput" value="5">
                    <div class="flex justify-center gap-2" id="starRow">
                        <?php for ($i = 1; $i <= 5; $i++): ?>
                            <svg data-value="<?= $i ?>" onclick="setRating(<?= $i ?>)" class="star w-9 h-9 text-siberian"
                                fill="currentColor" viewBox="0 0 20 20">
                                <path
                                    d="M10 15l-5.878 3.09 1.123-6.545L.489 6.91l6.572-.955L10 0l2.939 5.955 6.572.955-4.756 4.635 1.123 6.545z" />
                            </svg>
                        <?php endfor; ?>
                    </div>
                </div>

                <div>
                    <label class="text-xs font-mono uppercase tracking-widest text-wethersfield mb-2 block">Your
                        Feedback</label>
                    <textarea name="message" rows="5" required
                        placeholder="Tell us what we're doing well, or what we could improve..."
                        class="w-full border border-tropical rounded-xl px-4 py-3 text-sm resize-none"></textarea>
                </div>

                <button type="submit"
                    class="btn-primary w-full bg-siberian text-glacial py-3.5 rounded-full font-semibold text-sm">Submit
                    Feedback</button>
                <p class="text-xs text-wethersfield font-mono text-center">
                    <?php if (!empty($_SESSION['user_id'])): ?>
                        Submitting as <?= htmlspecialchars($_SESSION['user_name']) ?>
                    <?php else: ?>
                        You can share feedback without signing in
                    <?php endif; ?>
                </p>
            </form>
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
                    <li><a href="feedback.php" class="hover:text-tropical">Share Feedback</a></li>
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

    <script>
        function setRating(value) {
            document.getElementById('ratingInput').value = value;
            document.querySelectorAll('#starRow .star').forEach(star => {
                const starValue = parseInt(star.dataset.value);
                star.classList.toggle('text-siberian', starValue <= value);
                star.classList.toggle('text-tropical', starValue > value);
            });
        }
        setRating(5); // default to 5 stars selected
    </script>

</body>

</html>