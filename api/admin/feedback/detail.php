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
           p.name AS product_name, p.id AS product_id
    FROM reviews r
    JOIN users u ON r.user_id = u.id
    JOIN products p ON r.product_id = p.id
    WHERE r.id = :id
");
$stmt->execute(['id' => $id]);
$review = $stmt->fetch();
if (!$review) exit('Review not found.');

// Mark as read if new
if (($review['status'] ?? 'new') === 'new') {
    $pdo->prepare("UPDATE reviews SET status = 'read' WHERE id = :id")->execute(['id' => $id]);
}

function getStarRating($rating) {
    return str_repeat('★', $rating) . str_repeat('☆', 5 - $rating);
}
?>
<div class="flex items-center justify-between p-7 border-b border-tropical/40 sticky top-0 bg-white z-10">
    <p class="font-display font-semibold text-xl text-ink">Review Detail</p>
    <button onclick="closeDrawer()" class="text-2xl leading-none text-wethersfield hover:text-carbon">&times;</button>
</div>
<div class="p-7 space-y-5">
    <div class="grid grid-cols-2 gap-4 text-sm">
        <div><p class="text-xs font-mono text-wethersfield uppercase tracking-widest">Product</p><p class="font-medium"><a href="../../product.php?id=<?= $review['product_id'] ?>" target="_blank" class="text-siberian hover:underline"><?= htmlspecialchars($review['product_name']) ?></a></p></div>
        <div><p class="text-xs font-mono text-wethersfield uppercase tracking-widest">Rating</p><p class="text-siberian text-lg"><?= getStarRating($review['rating']) ?></p></div>
        <div><p class="text-xs font-mono text-wethersfield uppercase tracking-widest">Reviewer</p><p class="font-medium"><?= htmlspecialchars($review['user_name']) ?></p></div>
        <div><p class="text-xs font-mono text-wethersfield uppercase tracking-widest">Email</p><p><?= htmlspecialchars($review['user_email']) ?></p></div>
        <div class="col-span-2"><p class="text-xs font-mono text-wethersfield uppercase tracking-widest">Review</p><p class="text-sm leading-relaxed bg-glacial p-4 rounded-xl"><?= nl2br(htmlspecialchars($review['comment'])) ?></p></div>
        <div><p class="text-xs font-mono text-wethersfield uppercase tracking-widest">Status</p><p><span class="font-mono text-xs px-3 py-1 rounded-full <?= ($review['status'] ?? 'new') === 'new' ? 'bg-tropical/20 text-carbon' : 'bg-wethersfield/20 text-wethersfield' ?>"><?= ucfirst($review['status'] ?? 'new') ?></span></p></div>
        <div><p class="text-xs font-mono text-wethersfield uppercase tracking-widest">Posted</p><p class="font-mono"><?= date('d F Y, g:i A', strtotime($review['created_at'])) ?></p></div>
    </div>
    <div class="flex gap-3 pt-4 border-t border-tropical/40">
        <button onclick="closeDrawer()" class="flex-1 border border-tropical py-3 rounded-full font-semibold text-sm">Close</button>
        <a href="../../product.php?id=<?= $review['product_id'] ?>" target="_blank" class="flex-1 bg-siberian text-glacial py-3 rounded-full font-semibold text-sm text-center hover:bg-[#3f4c47] transition-colors">View Product</a>
    </div>
</div>