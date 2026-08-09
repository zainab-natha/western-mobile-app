<?php
/**
 * ============================================================
 * SUBMIT PRODUCT REVIEW — api/reviews/submit.php
 * Requires login. Each user can only review a product once.
 * If admin deletes the review, user can submit again.
 * ============================================================
 */

session_start();
require_once __DIR__ . '/../../config/db.php';

if (empty($_SESSION['user_id'])) {
    header('Location: ../../login.php');
    exit;
}
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../../products.php');
    exit;
}

$userId    = $_SESSION['user_id'];
$productId = (int) ($_POST['product_id'] ?? 0);
$rating    = (int) ($_POST['rating'] ?? 0);
$comment   = trim($_POST['comment'] ?? '');

if ($productId <= 0 || $rating < 1 || $rating > 5 || $comment === '') {
    header('Location: ../../product.php?id=' . $productId);
    exit;
}

// Make sure the product actually exists
$stmt = $pdo->prepare("SELECT id FROM products WHERE id = :id");
$stmt->execute(['id' => $productId]);
if (!$stmt->fetch()) {
    header('Location: ../../products.php');
    exit;
}

// ---- Check if this user already reviewed this product ----
// If the review exists (even if status is 'read' or 'new'), block the submission
$stmt = $pdo->prepare("SELECT id, status FROM reviews WHERE user_id = :user_id AND product_id = :product_id");
$stmt->execute(['user_id' => $userId, 'product_id' => $productId]);
$existing = $stmt->fetch();

if ($existing) {
    // If the review exists, check if it was deleted (soft delete) - but we use hard delete
    // So if it exists, it's active and user can't submit again
    $_SESSION['review_error'] = 'You have already reviewed this product.';
    header('Location: ../../product.php?id=' . $productId);
    exit;
}

// ---- Insert the review with status 'new' ----
$stmt = $pdo->prepare("
    INSERT INTO reviews (product_id, user_id, rating, comment, status)
    VALUES (:product_id, :user_id, :rating, :comment, 'new')
");
$stmt->execute([
    'product_id' => $productId,
    'user_id'    => $userId,
    'rating'     => $rating,
    'comment'    => $comment,
]);

$_SESSION['review_success'] = 'Thanks — your review has been posted.';
header('Location: ../../product.php?id=' . $productId);
exit;