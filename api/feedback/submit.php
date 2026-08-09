<?php
/**
 * ============================================================
 * SUBMIT FEEDBACK — api/feedback/submit.php
 * user_id is nullable in the schema, so this works whether or
 * not someone is logged in when they submit feedback.
 * ============================================================
 */

session_start();
require_once __DIR__ . '/../../config/db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../../feedback.php');
    exit;
}

$rating = (int) ($_POST['rating'] ?? 0);
$message = trim($_POST['message'] ?? '');
$userId = $_SESSION['user_id'] ?? null;

if ($rating < 1 || $rating > 5 || $message === '') {
    header('Location: ../../feedback.php');
    exit;
}

$stmt = $pdo->prepare("
    INSERT INTO feedback (user_id, rating, message)
    VALUES (:user_id, :rating, :message)
");
$stmt->execute([
    'user_id' => $userId,
    'rating' => $rating,
    'message' => $message,
]);

$_SESSION['feedback_success'] = 'Thank you for your feedback — it genuinely helps us improve.';
header('Location: ../../feedback.php');
exit;