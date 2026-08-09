<?php
/**
 * ============================================================
 * ORDER DETAIL (AJAX fragment) — api/admin/orders/detail.php
 *
 * Called via fetch() from admin/orders.php when a row is clicked.
 * This does NOT return a full HTML page — just the inner content
 * of the drawer, which gets dropped straight into the page with
 * drawerContent.innerHTML = html
 * ============================================================
 */

session_start();
$redirectPrefix = '../../../';
require_once __DIR__ . '/../../../includes/admin-guard.php';
require_once __DIR__ . '/../../../config/db.php';

function formatPrice($price)
{
    return 'Rs. ' . number_format($price, 0);
}

// ---- Helper function to get correct image path (same as products.php) ----
function getProductImage($imageUrl)
{
    if (empty($imageUrl)) {
        return 'https://images.unsplash.com/photo-1511707171634-5f897ff02aa9?q=80&w=150&auto=format&fit=crop';
    }
    // If it's already a full URL (starts with http:// or https://), return as-is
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

$orderId = (int) ($_GET['id'] ?? 0);

$stmt = $pdo->prepare("
    SELECT o.*, u.name AS customer_name, u.email AS customer_email,
           a.full_name, a.phone, a.street, a.city, a.district
    FROM orders o
    JOIN users u ON o.user_id = u.id
    LEFT JOIN addresses a ON o.address_id = a.id
    WHERE o.id = :id
");
$stmt->execute(['id' => $orderId]);
$order = $stmt->fetch();

if (!$order) {
    echo '<p class="text-wethersfield text-sm">Order not found.</p>';
    exit;
}

$stmt = $pdo->prepare("
    SELECT oi.quantity, oi.price_at_purchase, p.name,
           (SELECT image_url FROM product_images WHERE product_id = p.id ORDER BY sort_order LIMIT 1) AS image_url
    FROM order_items oi
    JOIN products p ON oi.product_id = p.id
    WHERE oi.order_id = :id
");
$stmt->execute(['id' => $orderId]);
$items = $stmt->fetchAll();

$statuses = ['Pending', 'Processing', 'Shipped', 'Delivered', 'Cancelled'];
?>
<div class="flex items-center justify-between p-7 border-b border-tropical/40 sticky top-0 bg-white z-10">
    <div>
        <p class="text-xs font-mono text-wethersfield uppercase tracking-widest">Order</p>
        <p class="font-display font-bold text-xl text-ink mt-0.5">#<?= htmlspecialchars($order['order_number']) ?></p>
    </div>
    <button onclick="closeDrawer()" class="text-2xl leading-none text-wethersfield hover:text-carbon">&times;</button>
</div>

<div class="p-7 space-y-6">
    <div class="grid grid-cols-2 gap-4 font-mono text-sm">
        <div>
            <p class="text-xs text-wethersfield uppercase tracking-widest mb-1">Customer</p>
            <p class="text-ink font-body font-medium"><?= htmlspecialchars($order['customer_name']) ?></p>
            <p class="text-xs text-wethersfield"><?= htmlspecialchars($order['customer_email']) ?></p>
        </div>
        <div>
            <p class="text-xs text-wethersfield uppercase tracking-widest mb-1">Date Placed</p>
            <p class="text-ink"><?= date('d M Y, g:i A', strtotime($order['created_at'])) ?></p>
        </div>
        <div>
            <p class="text-xs text-wethersfield uppercase tracking-widest mb-1">Payment</p>
            <p class="text-ink"><?= htmlspecialchars($order['payment_method']) ?></p>
        </div>
        <div>
            <p class="text-xs text-wethersfield uppercase tracking-widest mb-1">Total</p>
            <p class="text-ink font-semibold"><?= formatPrice($order['total']) ?></p>
        </div>
    </div>

    <div>
        <p class="text-xs font-mono text-wethersfield uppercase tracking-widest mb-2">Delivery Address</p>
        <p class="text-sm text-ink leading-relaxed">
            <?= htmlspecialchars($order['full_name'] ?? '—') ?><br>
            <?= htmlspecialchars($order['street'] ?? '') ?><br>
            <?= htmlspecialchars($order['city'] ?? '') ?><?= $order['district'] ? ', ' . htmlspecialchars($order['district']) : '' ?>
            <?= $order['delivery_method'] === 'Store Pickup' ? '<span class="text-siberian"> (Store Pickup)</span>' : '' ?>
        </p>
    </div>

    <div>
        <p class="text-xs font-mono text-wethersfield uppercase tracking-widest mb-3">Items</p>
        <div class="space-y-3">
            <?php foreach ($items as $item): 
                $imagePath = getProductImage($item['image_url']);
            ?>
                <div class="flex items-center gap-3">
                    <img src="<?= htmlspecialchars($imagePath) ?>" 
                        class="w-12 h-12 rounded-lg object-contain bg-glacial p-1 border border-tropical/30"
                        onerror="this.src='https://images.unsplash.com/photo-1511707171634-5f897ff02aa9?q=80&w=150&auto=format&fit=crop'"
                        alt="<?= htmlspecialchars($item['name']) ?>">
                    <div class="flex-1">
                        <p class="text-sm font-medium"><?= htmlspecialchars($item['name']) ?></p>
                        <p class="text-xs text-wethersfield font-mono">Qty <?= $item['quantity'] ?></p>
                    </div>
                    <p class="font-mono text-sm"><?= formatPrice($item['price_at_purchase'] * $item['quantity']) ?></p>
                </div>
            <?php endforeach; ?>
        </div>
    </div>

    <form action="../api/admin/orders/update-status.php" method="POST">
        <input type="hidden" name="order_id" value="<?= $order['id'] ?>">
        <p class="text-xs font-mono text-wethersfield uppercase tracking-widest mb-3">Update Status</p>
        <div class="grid grid-cols-2 gap-2 mb-5">
            <?php foreach ($statuses as $status):
                $isCurrent = $status === $order['current_status']; ?>
                <label class="cursor-pointer">
                    <input type="radio" name="status" value="<?= $status ?>" <?= $isCurrent ? 'checked' : '' ?>
                        class="hidden peer">
                    <div
                        class="peer-checked:bg-siberian peer-checked:text-glacial peer-checked:border-siberian border border-tropical rounded-xl py-2.5 text-sm font-medium text-center transition-colors">
                        <?= $status ?>
                    </div>
                </label>
            <?php endforeach; ?>
        </div>
        <div class="flex gap-3">
            <button type="button" onclick="closeDrawer()"
                class="flex-1 border border-tropical py-3 rounded-full font-semibold text-sm">Close</button>
            <button type="submit"
                class="flex-1 bg-siberian text-glacial py-3 rounded-full font-semibold text-sm hover:bg-[#3f4c47] transition-colors">Save
                Changes</button>
        </div>
    </form>
</div>