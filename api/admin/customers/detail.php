<?php
/**
 * ============================================================
 * CUSTOMER DETAIL (AJAX fragment) — api/admin/customers/detail.php
 * Returns just the drawer's inner HTML, loaded via fetch() from
 * admin/customers.php when a row is clicked.
 * ============================================================
 */

session_start();
$redirectPrefix = '../../../';
require_once __DIR__ . '/../../../includes/admin-guard.php';
require_once __DIR__ . '/../../../config/db.php';

function formatPrice($price) { return 'Rs. ' . number_format($price, 0); }

$customerId = (int) ($_GET['id'] ?? 0);

$stmt = $pdo->prepare("SELECT * FROM users WHERE id = :id AND role = 'customer'");
$stmt->execute(['id' => $customerId]);
$customer = $stmt->fetch();

if (!$customer) {
    echo '<p class="text-wethersfield text-sm">Customer not found.</p>';
    exit;
}

// ---- Default/most recent address on file ----
$stmt = $pdo->prepare("SELECT * FROM addresses WHERE user_id = :id ORDER BY is_default DESC, created_at DESC LIMIT 1");
$stmt->execute(['id' => $customerId]);
$address = $stmt->fetch();

// ---- Order stats + recent orders ----
$stmt = $pdo->prepare("SELECT COUNT(*) AS order_count, COALESCE(SUM(total),0) AS total_spent FROM orders WHERE user_id = :id");
$stmt->execute(['id' => $customerId]);
$stats = $stmt->fetch();

$stmt = $pdo->prepare("SELECT order_number, created_at, total FROM orders WHERE user_id = :id ORDER BY created_at DESC LIMIT 5");
$stmt->execute(['id' => $customerId]);
$recentOrders = $stmt->fetchAll();

$initialsParts = explode(' ', trim($customer['name']));
$initials = strtoupper(substr($initialsParts[0], 0, 1) . (count($initialsParts) > 1 ? substr(end($initialsParts), 0, 1) : ''));
?>
<div class="flex items-center justify-between p-7 border-b border-tropical/40 sticky top-0 bg-white z-10">
  <p class="font-display font-semibold text-xl text-ink">Customer Details</p>
  <button onclick="closeDrawer()" class="text-2xl leading-none text-wethersfield hover:text-carbon">&times;</button>
</div>

<div class="p-7">
  <div class="flex items-center gap-4">
    <div class="avatar-ring w-16 h-16 rounded-full flex items-center justify-center text-glacial text-xl font-bold"><?= $initials ?></div>
    <div>
      <p class="font-display font-semibold text-lg text-ink"><?= htmlspecialchars($customer['name']) ?></p>
      <span class="font-mono text-xs bg-siberian/10 text-siberian px-3 py-1 rounded-full inline-block mt-1"><?= $stats['order_count'] > 5 ? 'VIP' : 'Active' ?></span>
    </div>
  </div>

  <div class="grid grid-cols-2 gap-4 mt-7 font-mono text-sm">
    <div>
      <p class="text-xs text-wethersfield uppercase tracking-widest mb-1">Email</p>
      <p class="text-ink text-xs break-all"><?= htmlspecialchars($customer['email']) ?></p>
    </div>
    <div>
      <p class="text-xs text-wethersfield uppercase tracking-widest mb-1">Phone</p>
      <p class="text-ink"><?= htmlspecialchars($customer['phone'] ?? '—') ?></p>
    </div>
    <div>
      <p class="text-xs text-wethersfield uppercase tracking-widest mb-1">Joined</p>
      <p class="text-ink"><?= date('d M Y', strtotime($customer['created_at'])) ?></p>
    </div>
    <div>
      <p class="text-xs text-wethersfield uppercase tracking-widest mb-1">Total Orders</p>
      <p class="text-ink"><?= $stats['order_count'] ?></p>
    </div>
  </div>

  <?php if ($address): ?>
  <div class="mt-6">
    <p class="text-xs font-mono text-wethersfield uppercase tracking-widest mb-2">Default Address</p>
    <p class="text-sm text-ink leading-relaxed">
      <?= htmlspecialchars($address['street']) ?><br>
      <?= htmlspecialchars($address['city']) ?>, <?= htmlspecialchars($address['district']) ?>
    </p>
  </div>
  <?php endif; ?>

  <div class="mt-6 bg-glacial rounded-2xl p-5 flex items-center justify-between">
    <div>
      <p class="text-xs font-mono text-wethersfield uppercase tracking-widest">Lifetime Spend</p>
      <p class="font-display font-bold text-2xl text-ink mt-1"><?= formatPrice($stats['total_spent']) ?></p>
    </div>
    <svg class="w-8 h-8 text-siberian" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M2.25 18.75a60.07 60.07 0 0115.797 2.101c.727.198 1.453-.342 1.453-1.096V18.75M3.75 4.5v.75A.75.75 0 013 6h-.75m0 0v-.375c0-.621.504-1.125 1.125-1.125H20.25M2.25 6v9m18-10.5v.75c0 .414.336.75.75.75h.75m-1.5-1.5h.375c.621 0 1.125.504 1.125 1.125v9.75c0 .621-.504 1.125-1.125 1.125h-.375m1.5-1.5H21a.75.75 0 00-.75.75v.75m0 0H3.75m0 0h-.375a1.125 1.125 0 01-1.125-1.125V15m1.5 1.5v-.75A.75.75 0 003 15h-.75M15 10.5a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
  </div>

  <p class="text-xs font-mono text-wethersfield uppercase tracking-widest mt-7 mb-3">Recent Orders</p>
  <?php if (empty($recentOrders)): ?>
    <p class="text-sm text-wethersfield">No orders placed yet.</p>
  <?php else: ?>
    <div class="space-y-3">
      <?php foreach ($recentOrders as $order): ?>
        <div class="flex items-center justify-between text-sm border-b border-tropical/30 pb-3">
          <span class="font-mono text-ink">#<?= htmlspecialchars($order['order_number']) ?></span>
          <span class="text-wethersfield font-mono text-xs"><?= date('d M Y', strtotime($order['created_at'])) ?></span>
          <span class="font-mono"><?= formatPrice($order['total']) ?></span>
        </div>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</div>

<div class="flex gap-3 p-7 border-t border-tropical/40 sticky bottom-0 bg-white">
  <button onclick="closeDrawer()" class="flex-1 border border-tropical py-3 rounded-full font-semibold text-sm">Close</button>
  <a href="orders.php" class="flex-1 text-center bg-siberian text-glacial py-3 rounded-full font-semibold text-sm hover:bg-[#3f4c47] transition-colors">View All Orders</a>
</div>