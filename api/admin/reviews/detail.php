<?php
session_start();
require_once __DIR__ . '/../../../config/db.php';

if (empty($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
    exit('Access denied.');
}

$id = (int) ($_GET['id'] ?? 0);
if ($id <= 0) exit('Invalid review ID.');

$stmt = $pdo->prepare("
    SELECT r.*, u.name AS user_name, u.email AS user_email,
           p.name AS product_name, p.id AS product_id,
           (SELECT image_url FROM product_images WHERE product_id = p.id ORDER BY sort_order LIMIT 1) AS product_image
    FROM reviews r
    JOIN users u ON r.user_id = u.id
    JOIN products p ON r.product_id = p.id
    WHERE r.id = :id
");
$stmt->execute(['id' => $id]);
$review = $stmt->fetch();

if (!$review) exit('Review not found.');

// ---- MARK AS READ ----
if ($review['status'] === 'new') {
    $update = $pdo->prepare("UPDATE reviews SET status = 'read' WHERE id = :id");
    $update->execute(['id' => $id]);
    // Refresh the review data to show updated status
    $stmt = $pdo->prepare("
        SELECT r.*, u.name AS user_name, u.email AS user_email,
               p.name AS product_name, p.id AS product_id,
               (SELECT image_url FROM product_images WHERE product_id = p.id ORDER BY sort_order LIMIT 1) AS product_image
        FROM reviews r
        JOIN users u ON r.user_id = u.id
        JOIN products p ON r.product_id = p.id
        WHERE r.id = :id
    ");
    $stmt->execute(['id' => $id]);
    $review = $stmt->fetch();
}

function getStarRating($rating) {
    return str_repeat('★', $rating) . str_repeat('☆', 5 - $rating);
}

function getProductImage($imageUrl) {
    if (empty($imageUrl)) {
        return 'https://images.unsplash.com/photo-1511707171634-5f897ff02aa9?q=80&w=150&auto=format&fit=crop';
    }
    if (strpos($imageUrl, 'http://') === 0 || strpos($imageUrl, 'https://') === 0) {
        return $imageUrl;
    }
    if (strpos($imageUrl, 'assets/') === 0) {
        return '../' . $imageUrl;
    }
    if (strpos($imageUrl, 'uploads/') === 0) {
        return '../assets/' . $imageUrl;
    }
    return '../' . $imageUrl;
}

$productImagePath = getProductImage($review['product_image']);
$statusBadge = $review['status'] === 'new' ? 'bg-tropical/20 text-carbon' : 'bg-wethersfield/20 text-wethersfield';
?>
<div class="flex items-center justify-between p-7 border-b border-tropical/40 sticky top-0 bg-white z-10">
    <p class="font-display font-semibold text-xl text-ink">Review Detail</p>
    <button onclick="closeDrawer()" class="text-2xl leading-none text-wethersfield hover:text-carbon">&times;</button>
</div>
<div class="p-7 space-y-5">
    <div class="grid grid-cols-2 gap-4 text-sm">
        <div class="col-span-2">
            <p class="text-xs font-mono text-wethersfield uppercase tracking-widest">Product</p>
            <div class="flex items-center gap-3 mt-1">
                <img src="<?= htmlspecialchars($productImagePath) ?>" 
                     class="w-12 h-12 rounded-lg object-contain bg-glacial p-1 border border-tropical/30"
                     onerror="this.src='https://images.unsplash.com/photo-1511707171634-5f897ff02aa9?q=80&w=150&auto=format&fit=crop'"
                     alt="<?= htmlspecialchars($review['product_name']) ?>">
                <a href="../product.php?id=<?= $review['product_id'] ?>" target="_blank" class="font-medium text-siberian hover:underline">
                    <?= htmlspecialchars($review['product_name']) ?>
                </a>
            </div>
        </div>
        <div><p class="text-xs font-mono text-wethersfield uppercase tracking-widest">Rating</p><p class="text-siberian text-lg"><?= getStarRating($review['rating']) ?></p></div>
        <div><p class="text-xs font-mono text-wethersfield uppercase tracking-widest">Reviewer</p><p class="font-medium"><?= htmlspecialchars($review['user_name']) ?></p></div>
        <div><p class="text-xs font-mono text-wethersfield uppercase tracking-widest">Email</p><p><?= htmlspecialchars($review['user_email']) ?></p></div>
        <div><p class="text-xs font-mono text-wethersfield uppercase tracking-widest">Status</p><p><span class="font-mono text-xs <?= $statusBadge ?> px-3 py-1 rounded-full"><?= ucfirst($review['status']) ?></span></p></div>
        <div><p class="text-xs font-mono text-wethersfield uppercase tracking-widest">Posted</p><p class="font-mono"><?= date('d F Y, g:i A', strtotime($review['created_at'])) ?></p></div>
        <div class="col-span-2"><p class="text-xs font-mono text-wethersfield uppercase tracking-widest">Review</p><p class="text-sm leading-relaxed bg-glacial p-4 rounded-xl"><?= nl2br(htmlspecialchars($review['comment'])) ?></p></div>
    </div>
    <div class="flex gap-3 pt-4 border-t border-tropical/40">
        <button onclick="closeDrawer()" class="flex-1 border border-tropical py-3 rounded-full font-semibold text-sm">Close</button>
        <a href="../product.php?id=<?= $review['product_id'] ?>" target="_blank" class="flex-1 bg-siberian text-glacial py-3 rounded-full font-semibold text-sm text-center hover:bg-[#3f4c47] transition-colors">View Product</a>
    </div>
</div>