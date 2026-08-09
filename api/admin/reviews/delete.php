<?php
session_start();
require_once __DIR__ . '/../../../config/db.php';

if (empty($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
    header('Location: ../../../admin/reviews.php');
    exit;
}

$id = (int) ($_POST['id'] ?? 0);
if ($id <= 0) {
    header('Location: ../../../admin/reviews.php');
    exit;
}

$stmt = $pdo->prepare("DELETE FROM reviews WHERE id = :id");
$stmt->execute(['id' => $id]);

$_SESSION['admin_message'] = 'Review deleted successfully.';
header('Location: ../../../admin/reviews.php');
exit;