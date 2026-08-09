<?php
session_start();
require_once __DIR__ . '/../../../config/db.php';

if (empty($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
    header('Location: ../../../admin/contact-messages.php');
    exit;
}

$id = (int) ($_POST['id'] ?? 0);
if ($id <= 0) {
    header('Location: ../../../admin/contact-messages.php');
    exit;
}

$stmt = $pdo->prepare("DELETE FROM contact_messages WHERE id = :id");
$stmt->execute(['id' => $id]);

$_SESSION['admin_message'] = 'Message deleted successfully.';
header('Location: ../../../admin/contact-messages.php');
exit;