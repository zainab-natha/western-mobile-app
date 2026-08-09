<?php
session_start();
require_once __DIR__ . '/../../../config/db.php';

if (empty($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
    header('Location: ../../../admin/feedback.php');
    exit;
}

$id = (int) ($_POST['id'] ?? 0);
if ($id <= 0) {
    header('Location: ../../../admin/feedback.php');
    exit;
}

$stmt = $pdo->prepare("DELETE FROM feedback WHERE id = :id");
$stmt->execute(['id' => $id]);

$_SESSION['admin_message'] = 'Feedback deleted successfully.';
header('Location: ../../../admin/feedback.php');
exit;