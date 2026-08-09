<?php
session_start();
$redirectPrefix = '../';
require_once __DIR__ . '/../includes/admin-guard.php';
require_once __DIR__ . '/../config/db.php';

/**
 * ============================================================
 * ADMIN SETTINGS PAGE — admin/settings.php
 * Three tabs, each saving to a different place:
 *   - Shop Profile      → the single row in shop_settings
 *   - Admin Account     → the users table (name/email/phone/password)
 *   - Notifications     → four boolean columns on users
 * ============================================================
 */

$settings = $pdo->query("SELECT * FROM shop_settings LIMIT 1")->fetch();

$stmt = $pdo->prepare("SELECT * FROM users WHERE id = :id");
$stmt->execute(['id' => $_SESSION['user_id']]);
$admin = $stmt->fetch();
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Settings — Western Mobile Admin</title>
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

        input:focus,
        textarea:focus,
        select:focus {
            outline: none;
            border-color: #50605A;
        }

        .settings-tab {
            transition: background .2s ease, color .2s ease;
        }

        .settings-tab.active {
            background: #121212;
            color: #EBF1ED;
        }

        .tab-panel {
            display: none;
        }

        .tab-panel.active {
            display: block;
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
                        <h1 class="font-display font-bold text-xl text-ink">Settings</h1>
                        <p class="text-xs text-wethersfield font-mono hidden sm:block">Shop profile and account
                            preferences</p>
                    </div>
                </div>
            </header>

            <div class="p-6 lg:p-10 max-w-3xl">

                <?php if (!empty($_SESSION['admin_message'])): ?>
                    <div class="bg-siberian/10 border border-siberian/30 text-siberian text-sm rounded-xl px-5 py-4 mb-6">
                        <?= htmlspecialchars($_SESSION['admin_message']) ?>
                        <?php unset($_SESSION['admin_message']); ?>
                    </div>
                <?php endif; ?>
                <?php if (!empty($_SESSION['admin_error'])): ?>
                    <div class="bg-carbon/5 border border-carbon/20 text-carbon text-sm rounded-xl px-5 py-4 mb-6">
                        <?= htmlspecialchars($_SESSION['admin_error']) ?>
                        <?php unset($_SESSION['admin_error']); ?>
                    </div>
                <?php endif; ?>

                <!-- Settings tabs -->
                <div class="flex flex-wrap gap-2 mb-8 font-mono text-xs">
                    <button onclick="showTab('shop', this)" class="settings-tab active px-4 py-2 rounded-full">Shop
                        Profile</button>
                    <button onclick="showTab('account', this)"
                        class="settings-tab px-4 py-2 rounded-full bg-white border border-tropical">Admin
                        Account</button>
                    <button onclick="showTab('notifications', this)"
                        class="settings-tab px-4 py-2 rounded-full bg-white border border-tropical">Notifications</button>
                </div>

                <!-- ============ SHOP PROFILE ============ -->
                <div id="shop" class="tab-panel active">
                    <form action="../api/admin/settings/save-shop.php" method="POST" class="space-y-6">
                        <div class="bg-white border border-tropical/50 rounded-2xl p-7">
                            <p class="font-display font-semibold text-lg text-ink mb-5">Shop Information</p>
                            <div class="space-y-5">
                                <div>
                                    <label
                                        class="text-xs font-mono uppercase tracking-widest text-wethersfield mb-2 block">Shop
                                        Name</label>
                                    <input type="text" name="shop_name"
                                        value="<?= htmlspecialchars($settings['shop_name']) ?>"
                                        class="w-full border border-tropical rounded-xl px-4 py-3 text-sm">
                                </div>
                                <div class="grid sm:grid-cols-2 gap-4">
                                    <div>
                                        <label
                                            class="text-xs font-mono uppercase tracking-widest text-wethersfield mb-2 block">Contact
                                            Phone</label>
                                        <input type="tel" name="contact_phone"
                                            value="<?= htmlspecialchars($settings['contact_phone']) ?>"
                                            class="w-full border border-tropical rounded-xl px-4 py-3 text-sm">
                                    </div>
                                    <div>
                                        <label
                                            class="text-xs font-mono uppercase tracking-widest text-wethersfield mb-2 block">Contact
                                            Email</label>
                                        <input type="email" name="contact_email"
                                            value="<?= htmlspecialchars($settings['contact_email']) ?>"
                                            class="w-full border border-tropical rounded-xl px-4 py-3 text-sm">
                                    </div>
                                </div>
                                <div>
                                    <label
                                        class="text-xs font-mono uppercase tracking-widest text-wethersfield mb-2 block">Shop
                                        Address</label>
                                    <textarea name="address" rows="2"
                                        class="w-full border border-tropical rounded-xl px-4 py-3 text-sm resize-none"><?= htmlspecialchars($settings['address']) ?></textarea>
                                </div>
                                <div class="grid sm:grid-cols-2 gap-4">
                                    <div>
                                        <label
                                            class="text-xs font-mono uppercase tracking-widest text-wethersfield mb-2 block">Opening
                                            Time</label>
                                        <input type="time" name="opening_time"
                                            value="<?= substr($settings['opening_time'], 0, 5) ?>"
                                            class="w-full border border-tropical rounded-xl px-4 py-3 text-sm font-mono">
                                    </div>
                                    <div>
                                        <label
                                            class="text-xs font-mono uppercase tracking-widest text-wethersfield mb-2 block">Closing
                                            Time</label>
                                        <input type="time" name="closing_time"
                                            value="<?= substr($settings['closing_time'], 0, 5) ?>"
                                            class="w-full border border-tropical rounded-xl px-4 py-3 text-sm font-mono">
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="bg-white border border-tropical/50 rounded-2xl p-7">
                            <p class="font-display font-semibold text-lg text-ink mb-5">Order & Delivery</p>
                            <div class="space-y-5">
                                <div class="grid sm:grid-cols-2 gap-4">
                                    <div>
                                        <label
                                            class="text-xs font-mono uppercase tracking-widest text-wethersfield mb-2 block">Standard
                                            Delivery Fee (Rs.)</label>
                                        <input type="number" step="0.01" name="delivery_fee"
                                            value="<?= $settings['delivery_fee'] ?>"
                                            class="w-full border border-tropical rounded-xl px-4 py-3 text-sm font-mono">
                                    </div>
                                    <div>
                                        <label
                                            class="text-xs font-mono uppercase tracking-widest text-wethersfield mb-2 block">Default
                                            Low Stock Threshold</label>
                                        <input type="number" name="low_stock_threshold"
                                            value="<?= $settings['low_stock_threshold'] ?>"
                                            class="w-full border border-tropical rounded-xl px-4 py-3 text-sm font-mono">
                                    </div>
                                </div>
                                <div
                                    class="flex items-center justify-between border border-tropical rounded-xl px-5 py-4">
                                    <div>
                                        <p class="text-sm font-medium text-ink">Allow Store Pickup</p>
                                        <p class="text-xs text-wethersfield font-mono">Customers can collect orders in
                                            person</p>
                                    </div>
                                    <label class="relative inline-flex items-center cursor-pointer">
                                        <input type="checkbox" name="allow_pickup" value="1"
                                            <?= $settings['allow_pickup'] ? 'checked' : '' ?> class="sr-only peer">
                                        <div
                                            class="w-11 h-6 bg-tropical rounded-full peer-checked:bg-siberian transition-colors">
                                        </div>
                                        <div
                                            class="absolute left-1 top-1 w-4 h-4 bg-white rounded-full transition-transform peer-checked:translate-x-5">
                                        </div>
                                    </label>
                                </div>
                            </div>
                        </div>

                        <button type="submit"
                            class="btn-primary bg-siberian text-glacial px-7 py-3 rounded-full font-semibold text-sm">Save
                            Shop Settings</button>
                    </form>
                </div>

                <!-- ============ ADMIN ACCOUNT ============ -->
                <div id="account" class="tab-panel">
                    <form action="../api/admin/settings/save-account.php" method="POST" class="space-y-6">
                        <div class="bg-white border border-tropical/50 rounded-2xl p-7">
                            <p class="font-display font-semibold text-lg text-ink mb-5">Profile Information</p>
                            <div class="space-y-5">
                                <div class="grid sm:grid-cols-2 gap-4">
                                    <div>
                                        <label
                                            class="text-xs font-mono uppercase tracking-widest text-wethersfield mb-2 block">Full
                                            Name</label>
                                        <input type="text" name="name" value="<?= htmlspecialchars($admin['name']) ?>"
                                            class="w-full border border-tropical rounded-xl px-4 py-3 text-sm">
                                    </div>
                                    <div>
                                        <label
                                            class="text-xs font-mono uppercase tracking-widest text-wethersfield mb-2 block">Admin
                                            Email</label>
                                        <input type="email" name="email"
                                            value="<?= htmlspecialchars($admin['email']) ?>"
                                            class="w-full border border-tropical rounded-xl px-4 py-3 text-sm">
                                    </div>
                                </div>
                                <div>
                                    <label
                                        class="text-xs font-mono uppercase tracking-widest text-wethersfield mb-2 block">Phone
                                        Number</label>
                                    <input type="tel" name="phone" value="<?= htmlspecialchars($admin['phone']) ?>"
                                        class="w-full border border-tropical rounded-xl px-4 py-3 text-sm">
                                </div>
                            </div>
                        </div>

                        <div class="bg-white border border-tropical/50 rounded-2xl p-7">
                            <p class="font-display font-semibold text-lg text-ink mb-1">Change Password</p>
                            <p class="text-xs text-wethersfield font-mono mb-5">Leave blank to keep your current
                                password</p>
                            <div class="space-y-5">
                                <div>
                                    <label
                                        class="text-xs font-mono uppercase tracking-widest text-wethersfield mb-2 block">Current
                                        Password</label>
                                    <input type="password" name="current_password"
                                        placeholder="Required only if changing password"
                                        class="w-full border border-tropical rounded-xl px-4 py-3 text-sm">
                                </div>
                                <div class="grid sm:grid-cols-2 gap-4">
                                    <div>
                                        <label
                                            class="text-xs font-mono uppercase tracking-widest text-wethersfield mb-2 block">New
                                            Password</label>
                                        <input type="password" name="new_password" placeholder="Minimum 8 characters"
                                            class="w-full border border-tropical rounded-xl px-4 py-3 text-sm">
                                    </div>
                                    <div>
                                        <label
                                            class="text-xs font-mono uppercase tracking-widest text-wethersfield mb-2 block">Confirm
                                            New Password</label>
                                        <input type="password" name="confirm_password" placeholder="Re-enter password"
                                            class="w-full border border-tropical rounded-xl px-4 py-3 text-sm">
                                    </div>
                                </div>
                            </div>
                        </div>

                        <button type="submit"
                            class="btn-primary bg-siberian text-glacial px-7 py-3 rounded-full font-semibold text-sm">Save
                            Account Settings</button>
                    </form>
                </div>

                <!-- ============ NOTIFICATIONS ============ -->
                <div id="notifications" class="tab-panel">
                    <form action="../api/admin/settings/save-notifications.php" method="POST" class="space-y-6">
                        <div class="bg-white border border-tropical/50 rounded-2xl p-7 space-y-5">
                            <p class="font-display font-semibold text-lg text-ink mb-1">Notify Me When...</p>

                            <div class="flex items-center justify-between border border-tropical rounded-xl px-5 py-4">
                                <div>
                                    <p class="text-sm font-medium text-ink">New order is placed</p>
                                    <p class="text-xs text-wethersfield font-mono">In-app alert</p>
                                </div>
                                <label class="relative inline-flex items-center cursor-pointer">
                                    <input type="checkbox" name="notify_new_order" value="1"
                                        <?= $admin['notify_new_order'] ? 'checked' : '' ?> class="sr-only peer">
                                    <div
                                        class="w-11 h-6 bg-tropical rounded-full peer-checked:bg-siberian transition-colors">
                                    </div>
                                    <div
                                        class="absolute left-1 top-1 w-4 h-4 bg-white rounded-full transition-transform peer-checked:translate-x-5">
                                    </div>
                                </label>
                            </div>

                            <div class="flex items-center justify-between border border-tropical rounded-xl px-5 py-4">
                                <div>
                                    <p class="text-sm font-medium text-ink">Product stock is low</p>
                                    <p class="text-xs text-wethersfield font-mono">In-app alert</p>
                                </div>
                                <label class="relative inline-flex items-center cursor-pointer">
                                    <input type="checkbox" name="notify_low_stock" value="1"
                                        <?= $admin['notify_low_stock'] ? 'checked' : '' ?> class="sr-only peer">
                                    <div
                                        class="w-11 h-6 bg-tropical rounded-full peer-checked:bg-siberian transition-colors">
                                    </div>
                                    <div
                                        class="absolute left-1 top-1 w-4 h-4 bg-white rounded-full transition-transform peer-checked:translate-x-5">
                                    </div>
                                </label>
                            </div>

                            <div class="flex items-center justify-between border border-tropical rounded-xl px-5 py-4">
                                <div>
                                    <p class="text-sm font-medium text-ink">Customer leaves a review</p>
                                    <p class="text-xs text-wethersfield font-mono">In-app alert</p>
                                </div>
                                <label class="relative inline-flex items-center cursor-pointer">
                                    <input type="checkbox" name="notify_reviews" value="1" <?= $admin['notify_reviews'] ? 'checked' : '' ?> class="sr-only peer">
                                    <div
                                        class="w-11 h-6 bg-tropical rounded-full peer-checked:bg-siberian transition-colors">
                                    </div>
                                    <div
                                        class="absolute left-1 top-1 w-4 h-4 bg-white rounded-full transition-transform peer-checked:translate-x-5">
                                    </div>
                                </label>
                            </div>

                            <div class="flex items-center justify-between border border-tropical rounded-xl px-5 py-4">
                                <div>
                                    <p class="text-sm font-medium text-ink">Weekly sales summary</p>
                                    <p class="text-xs text-wethersfield font-mono">In-app alert, every Monday</p>
                                </div>
                                <label class="relative inline-flex items-center cursor-pointer">
                                    <input type="checkbox" name="notify_weekly_summary" value="1"
                                        <?= $admin['notify_weekly_summary'] ? 'checked' : '' ?> class="sr-only peer">
                                    <div
                                        class="w-11 h-6 bg-tropical rounded-full peer-checked:bg-siberian transition-colors">
                                    </div>
                                    <div
                                        class="absolute left-1 top-1 w-4 h-4 bg-white rounded-full transition-transform peer-checked:translate-x-5">
                                    </div>
                                </label>
                            </div>
                        </div>

                        <button type="submit"
                            class="btn-primary bg-siberian text-glacial px-7 py-3 rounded-full font-semibold text-sm">Save
                            Preferences</button>
                    </form>
                </div>

            </div>
        </div>
    </div>

    <script>
        function showTab(id, btn) {
            document.querySelectorAll('.tab-panel').forEach(p => p.classList.remove('active'));
            document.querySelectorAll('.settings-tab').forEach(b => {
                b.classList.remove('active');
                if (!b.classList.contains('bg-white')) b.classList.add('bg-white', 'border', 'border-tropical');
            });
            document.getElementById(id).classList.add('active');
            btn.classList.add('active');
            btn.classList.remove('bg-white', 'border', 'border-tropical');
        }
    </script>

</body>

</html>