<?php
session_start();
require_once __DIR__ . '/config/db.php';

/**
 * ============================================================
 * CHECKOUT PAGE — checkout.php
 * Shows the real cart total and collects delivery/payment info.
 * The form submits to api/checkout/place-order.php, which does
 * the actual database work of creating the order.
 * ============================================================
 */

if (empty($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}
$userId = $_SESSION['user_id'];

// ---- Fetch cart items (redirect back if empty — nothing to check out) ----
$stmt = $pdo->prepare("
    SELECT ci.id AS cart_id, ci.quantity, p.id AS product_id, p.name, p.price,
           (SELECT image_url FROM product_images WHERE product_id = p.id ORDER BY sort_order LIMIT 1) AS image_url
    FROM cart_items ci
    JOIN products p ON ci.product_id = p.id
    WHERE ci.user_id = :user_id
");
$stmt->execute(['user_id' => $userId]);
$cartItems = $stmt->fetchAll();

if (empty($cartItems)) {
    header('Location: cart.php');
    exit;
}

$settings = $pdo->query("SELECT delivery_fee FROM shop_settings LIMIT 1")->fetch();
$homeDeliveryFee = (float) ($settings['delivery_fee'] ?? 500);

$subtotal = 0;
foreach ($cartItems as $item) {
    $subtotal += $item['price'] * $item['quantity'];
}

// ---- Apply any coupon carried over from the cart page ----
$discount = 0;
$appliedCoupon = $_SESSION['applied_coupon'] ?? null;
if ($appliedCoupon) {
    if ($appliedCoupon['discount_type'] === 'percent') {
        $discount = $subtotal * ($appliedCoupon['discount_value'] / 100);
    } else {
        $discount = min($appliedCoupon['discount_value'], $subtotal);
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
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Checkout — Western Mobile</title>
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
        select:focus,
        textarea:focus {
            outline: none;
            border-color: #50605A;
        }

        .pay-option input:checked+div {
            border-color: #50605A;
            background: #50605A0D;
        }

        .step-line {
            background: #B9CABE;
        }

        .step-active {
            background: #50605A;
            color: #EBF1ED;
        }

        .step-done {
            background: #50605A;
            color: #EBF1ED;
        }

        /* Card fields animation */
        .card-fields {
            transition: opacity 0.3s ease, max-height 0.4s ease;
            overflow: hidden;
            max-height: 0;
            opacity: 0;
        }

        .card-fields.visible {
            max-height: 400px;
            opacity: 1;
        }
    </style>
</head>

<body class="text-carbon">

    <!-- ============ SIMPLIFIED CHECKOUT HEADER ============ -->
    <header class="bg-ink text-glacial">
        <div class="max-w-6xl mx-auto px-6 lg:px-10 flex items-center justify-between h-20">
            <a href="index.php" class="font-display font-bold text-2xl tracking-tight">Western<span
                    class="text-tropical">Mobile</span></a>
            <div class="flex items-center gap-2 text-xs font-mono text-wethersfield">
                <svg class="w-4 h-4 text-siberian" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                    stroke-width="1.6">
                    <path stroke-linecap="round" stroke-linejoin="round"
                        d="M16.5 10.5V6.75a4.5 4.5 0 10-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 002.25-2.25v-6.75a2.25 2.25 0 00-2.25-2.25H6.75a2.25 2.25 0 00-2.25 2.25v6.75a2.25 2.25 0 002.25 2.25z" />
                </svg>
                Secure Checkout
            </div>
        </div>
    </header>

    <!-- ============ PROGRESS STEPS ============ -->
    <div class="max-w-6xl mx-auto px-6 lg:px-10 py-10">
        <div class="flex items-center justify-center gap-3 font-mono text-xs">
            <div class="flex items-center gap-2">
                <span class="step-done w-7 h-7 rounded-full flex items-center justify-center">✓</span>
                <span class="text-ink font-medium hidden sm:inline">Cart</span>
            </div>
            <span class="w-10 h-px step-line"></span>
            <div class="flex items-center gap-2">
                <span class="step-active w-7 h-7 rounded-full flex items-center justify-center">2</span>
                <span class="text-ink font-medium hidden sm:inline">Checkout</span>
            </div>
            <span class="w-10 h-px step-line"></span>
            <div class="flex items-center gap-2">
                <span class="bg-tropical/50 text-ink w-7 h-7 rounded-full flex items-center justify-center">3</span>
                <span class="text-wethersfield hidden sm:inline">Confirmation</span>
            </div>
        </div>
    </div>

    <?php if (!empty($_SESSION['checkout_error'])): ?>
        <div class="max-w-6xl mx-auto px-6 lg:px-10 mb-6">
            <div class="bg-carbon/5 border border-carbon/20 text-carbon text-sm rounded-xl px-5 py-4">
                <?= htmlspecialchars($_SESSION['checkout_error']) ?>
                <?php unset($_SESSION['checkout_error']); ?>
            </div>
        </div>
    <?php endif; ?>

    <!-- ============ CHECKOUT CONTENT ============ -->
    <section class="max-w-6xl mx-auto px-6 lg:px-10 pb-24">
        <form action="api/checkout/place-order.php" method="POST" class="grid lg:grid-cols-[1fr_380px] gap-10" id="checkoutForm">

            <!-- Form -->
            <div class="space-y-8">

                <!-- Delivery -->
                <div class="bg-white border border-tropical/50 rounded-2xl p-7">
                    <p class="font-display font-semibold text-lg text-ink mb-5">Delivery Address</p>
                    <div class="grid sm:grid-cols-2 gap-4">
                        <div>
                            <label class="text-xs font-mono uppercase tracking-widest text-wethersfield mb-2 block">Full
                                Name <span class="text-carbon">*</span></label>
                            <input type="text" name="full_name" required
                                value="<?= htmlspecialchars($_SESSION['user_name']) ?>"
                                class="w-full border border-tropical rounded-xl px-4 py-3 text-sm">
                        </div>
                        <div>
                            <label class="text-xs font-mono uppercase tracking-widest text-wethersfield mb-2 block">Phone
                                Number <span class="text-carbon">*</span></label>
                            <input type="tel" name="phone" required placeholder="07X XXX XXXX"
                                class="w-full border border-tropical rounded-xl px-4 py-3 text-sm">
                        </div>
                        <div class="sm:col-span-2">
                            <label class="text-xs font-mono uppercase tracking-widest text-wethersfield mb-2 block">Street
                                Address <span class="text-carbon">*</span></label>
                            <input type="text" name="street" required placeholder="No, Street, City"
                                class="w-full border border-tropical rounded-xl px-4 py-3 text-sm">
                        </div>
                        <div>
                            <label class="text-xs font-mono uppercase tracking-widest text-wethersfield mb-2 block">City
                                / Town <span class="text-carbon">*</span></label>
                            <input type="text" name="city" required placeholder="Eravur"
                                class="w-full border border-tropical rounded-xl px-4 py-3 text-sm">
                        </div>
                        <div>
                            <label class="text-xs font-mono uppercase tracking-widest text-wethersfield mb-2 block">District
                                <span class="text-carbon">*</span></label>
                            <select name="district" required
                                class="w-full border border-tropical rounded-xl px-4 py-3 text-sm bg-white">
                                <option value="">Select District</option>
                                <option>Batticaloa</option>
                                <option>Ampara</option>
                                <option>Trincomalee</option>
                                <option>Colombo</option>
                                <option>Kandy</option>
                                <option>Galle</option>
                                <option>Matara</option>
                                <option>Jaffna</option>
                                <option>Kurunegala</option>
                                <option>Anuradhapura</option>
                            </select>
                        </div>
                    </div>

                    <div class="mt-5 flex gap-4 font-mono text-sm">
                        <label class="pay-option flex-1">
                            <input type="radio" name="delivery_method" value="Home Delivery" checked class="hidden peer"
                                onchange="document.getElementById('deliveryFeeDisplay').textContent = '<?= formatPrice($homeDeliveryFee) ?>'; document.getElementById('totalDisplay').textContent = '<?= formatPrice($subtotal + $homeDeliveryFee - $discount) ?>';">
                            <div
                                class="border border-tropical peer-checked:border-siberian rounded-xl px-4 py-3 flex items-center justify-between">
                                <span>Home Delivery</span><span
                                    class="text-wethersfield text-xs"><?= formatPrice($homeDeliveryFee) ?></span>
                            </div>
                        </label>
                        <label class="pay-option flex-1">
                            <input type="radio" name="delivery_method" value="Store Pickup" class="hidden peer"
                                onchange="document.getElementById('deliveryFeeDisplay').textContent = 'Free'; document.getElementById('totalDisplay').textContent = '<?= formatPrice($subtotal - $discount) ?>';">
                            <div
                                class="border border-tropical peer-checked:border-siberian rounded-xl px-4 py-3 flex items-center justify-between">
                                <span>Pickup in Shop</span><span class="text-siberian text-xs">Free</span>
                            </div>
                        </label>
                    </div>
                </div>

                <!-- Payment -->
                <div class="bg-white border border-tropical/50 rounded-2xl p-7">
                    <p class="font-display font-semibold text-lg text-ink mb-5">Payment Method</p>
                    <div class="space-y-3">
                        <label class="pay-option block">
                            <input type="radio" name="payment_method" value="Card" class="hidden peer" onchange="toggleCardFields(true)">
                            <div class="border border-tropical peer-checked:border-siberian rounded-xl px-5 py-4 flex items-center gap-4">
                                <svg class="w-5 h-5 text-siberian" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                                    stroke-width="1.6">
                                    <path stroke-linecap="round" stroke-linejoin="round"
                                        d="M2.25 8.25h19.5M2.25 9h19.5m-16.5 5.25h6m-6 2.25h3m-9-10.5h16.5a1.5 1.5 0 011.5 1.5v9a1.5 1.5 0 01-1.5 1.5H3.75a1.5 1.5 0 01-1.5-1.5v-9a1.5 1.5 0 011.5-1.5z" />
                                </svg>
                                <div class="flex-1">
                                    <p class="font-body font-medium text-sm text-ink">Credit / Debit Card</p>
                                    <p class="text-xs text-wethersfield mt-0.5">Visa, Mastercard supported</p>
                                </div>
                            </div>
                        </label>
                        <label class="pay-option block">
                            <input type="radio" name="payment_method" value="Cash on Delivery" checked class="hidden peer" onchange="toggleCardFields(false)">
                            <div class="border border-tropical peer-checked:border-siberian rounded-xl px-5 py-4 flex items-center gap-4">
                                <svg class="w-5 h-5 text-siberian" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                                    stroke-width="1.6">
                                    <path stroke-linecap="round" stroke-linejoin="round"
                                        d="M21 12a2.25 2.25 0 00-2.25-2.25H15a3 3 0 11-6 0H5.25A2.25 2.25 0 003 12m18 0v6a2.25 2.25 0 01-2.25 2.25H5.25A2.25 2.25 0 013 18v-6m18 0V9M3 12V9m18 0a2.25 2.25 0 00-2.25-2.25H5.25A2.25 2.25 0 003 9m18 0V6a2.25 2.25 0 00-2.25-2.25H5.25A2.25 2.25 0 003 6v3" />
                                </svg>
                                <div class="flex-1">
                                    <p class="font-body font-medium text-sm text-ink">Cash on Delivery</p>
                                    <p class="text-xs text-wethersfield mt-0.5">Pay when your order arrives</p>
                                </div>
                            </div>
                        </label>
                    </div>

                    <!-- ============ CARD FIELDS (Hidden by default) ============ -->
                    <div id="cardFields" class="card-fields mt-5">
                        <div class="border-t border-tropical/40 pt-5">
                            <p class="text-xs font-mono uppercase tracking-widest text-wethersfield mb-4">Card Details</p>
                            <div class="grid sm:grid-cols-2 gap-4">
                                <div class="sm:col-span-2">
                                    <label class="text-xs font-mono uppercase tracking-widest text-wethersfield mb-2 block">Card
                                        Number <span class="text-carbon">*</span></label>
                                    <input type="text" id="card_number" name="card_number" placeholder="1234 5678 9012 3456"
                                        class="w-full border border-tropical rounded-xl px-4 py-3 text-sm font-mono">
                                </div>
                                <div class="grid grid-cols-2 gap-4 sm:col-span-2">
                                    <div>
                                        <label class="text-xs font-mono uppercase tracking-widest text-wethersfield mb-2 block">Expiry
                                            <span class="text-carbon">*</span></label>
                                        <input type="text" id="card_expiry" name="card_expiry" placeholder="MM / YY"
                                            class="w-full border border-tropical rounded-xl px-4 py-3 text-sm font-mono">
                                    </div>
                                    <div>
                                        <label class="text-xs font-mono uppercase tracking-widest text-wethersfield mb-2 block">CVV
                                            <span class="text-carbon">*</span></label>
                                        <input type="text" id="card_cvv" name="card_cvv" placeholder="•••"
                                            class="w-full border border-tropical rounded-xl px-4 py-3 text-sm font-mono">
                                    </div>
                                </div>
                                <div class="sm:col-span-2">
                                    <label class="text-xs font-mono uppercase tracking-widest text-wethersfield mb-2 block">Cardholder
                                        Name <span class="text-carbon">*</span></label>
                                    <input type="text" id="card_name" name="card_name" placeholder="Name on card"
                                        class="w-full border border-tropical rounded-xl px-4 py-3 text-sm">
                                </div>
                            </div>
                            <p class="text-xs text-wethersfield font-mono mt-3 flex items-center gap-1.5">
                                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
                                </svg>
                                Your card details are encrypted and secure
                            </p>
                        </div>
                    </div>
                </div>

                <button type="submit"
                    class="btn-primary w-full bg-siberian text-glacial py-4 rounded-full font-semibold text-sm lg:hidden">Place
                    Order</button>
            </div>

            <!-- Order Summary -->
            <div>
                <div class="bg-white border border-tropical/50 rounded-2xl p-7 sticky top-10">
                    <p class="font-display font-semibold text-lg text-ink mb-6">Order Summary</p>

                    <div class="space-y-4 pb-5 border-b border-tropical/40">
                        <?php foreach ($cartItems as $item): ?>
                            <div class="flex gap-3 items-center">
                                <img src="<?= htmlspecialchars($item['image_url'] ?: 'https://images.unsplash.com/photo-1511707171634-5f897ff02aa9?q=80&w=200&auto=format&fit=crop') ?>"
                                    class="w-14 h-14 rounded-lg object-cover bg-glacial">
                                <div class="flex-1">
                                    <p class="text-sm font-medium text-ink"><?= htmlspecialchars($item['name']) ?></p>
                                    <p class="text-xs text-wethersfield font-mono">Qty <?= $item['quantity'] ?></p>
                                </div>
                                <p class="text-sm font-mono"><?= formatPrice($item['price'] * $item['quantity']) ?></p>
                            </div>
                        <?php endforeach; ?>
                    </div>

                    <div class="font-mono text-sm space-y-3 py-5 border-b border-tropical/40">
                        <div class="flex justify-between"><span
                                class="text-wethersfield">Subtotal</span><span><?= formatPrice($subtotal) ?></span>
                        </div>
                        <div class="flex justify-between"><span class="text-wethersfield">Delivery</span><span
                                id="deliveryFeeDisplay"><?= formatPrice($homeDeliveryFee) ?></span></div>
                        <?php if ($discount > 0): ?>
                            <div class="flex justify-between"><span class="text-wethersfield">Discount
                                    (<?= htmlspecialchars($appliedCoupon['code']) ?>)</span><span class="text-siberian">−
                                    <?= formatPrice($discount) ?></span></div>
                        <?php endif; ?>
                    </div>

                    <div class="flex justify-between items-center py-5">
                        <p class="font-display font-semibold text-ink">Total</p>
                        <p class="font-display font-bold text-2xl text-ink" id="totalDisplay">
                            <?= formatPrice($subtotal + $homeDeliveryFee - $discount) ?></p>
                    </div>

                    <button type="submit"
                        class="btn-primary hidden lg:block w-full bg-siberian text-glacial py-3.5 rounded-full font-semibold text-sm">Place
                        Order</button>

                    <p class="text-xs text-wethersfield font-mono mt-5 text-center leading-relaxed">By placing this
                        order you agree to Western Mobile's terms of sale.</p>
                </div>
            </div>
        </form>
    </section>

    <!-- ============ MINIMAL FOOTER ============ -->
    <footer class="bg-ink text-glacial py-8">
        <div class="max-w-6xl mx-auto px-6 lg:px-10 flex flex-wrap justify-between items-center gap-3">
            <p class="font-display font-semibold">Western<span class="text-tropical">Mobile</span></p>
            <p class="text-xs text-wethersfield font-mono">© 2026 Western Mobile Shop, Eravur — Secure Checkout</p>
        </div>
    </footer>

    <script>
        // ============ TOGGLE CARD FIELDS ============
        function toggleCardFields(show) {
            const cardFields = document.getElementById('cardFields');
            const cardInputs = cardFields.querySelectorAll('input');
            
            if (show) {
                cardFields.classList.add('visible');
                cardInputs.forEach(input => {
                    input.setAttribute('required', 'required');
                    // Remove disabled attribute if present
                    input.removeAttribute('disabled');
                });
            } else {
                cardFields.classList.remove('visible');
                cardInputs.forEach(input => {
                    input.removeAttribute('required');
                    input.setAttribute('disabled', 'disabled');
                    input.value = ''; // Clear the values when hidden
                });
            }
        }

        // ============ FORMAT CARD NUMBER ============
        document.getElementById('card_number')?.addEventListener('input', function(e) {
            let value = this.value.replace(/\D/g, '');
            if (value.length > 16) value = value.slice(0, 16);
            let formatted = '';
            for (let i = 0; i < value.length; i++) {
                if (i > 0 && i % 4 === 0) formatted += ' ';
                formatted += value[i];
            }
            this.value = formatted;
        });

        // ============ FORMAT EXPIRY ============
        document.getElementById('card_expiry')?.addEventListener('input', function(e) {
            let value = this.value.replace(/\D/g, '');
            if (value.length > 4) value = value.slice(0, 4);
            if (value.length >= 2) {
                const month = parseInt(value.slice(0, 2));
                if (month > 12) {
                    this.value = '12' + (value.length > 2 ? '/' + value.slice(2) : '');
                    return;
                }
            }
            let formatted = '';
            for (let i = 0; i < value.length; i++) {
                if (i === 2) formatted += ' / ';
                formatted += value[i];
            }
            this.value = formatted;
        });

        // ============ CVV - ONLY NUMBERS ============
        document.getElementById('card_cvv')?.addEventListener('input', function(e) {
            this.value = this.value.replace(/\D/g, '').slice(0, 4);
        });

        // ============ CARD NAME - ONLY LETTERS ============
        document.getElementById('card_name')?.addEventListener('input', function(e) {
            this.value = this.value.replace(/[^a-zA-Z\s]/g, '');
        });

        // ============ INITIAL STATE (Cash on Delivery selected by default) ============
        document.addEventListener('DOMContentLoaded', function() {
            toggleCardFields(false);
        });
    </script>

</body>

</html>