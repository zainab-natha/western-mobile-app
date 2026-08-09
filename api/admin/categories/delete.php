<?php
session_start();
$redirectPrefix = '../../../';
require_once __DIR__ . '/../../../includes/admin-guard.php';
require_once __DIR__ . '/../../../config/db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../../../admin/catalog.php');
    exit;
}

$categoryId = (int) ($_POST['category_id'] ?? 0);

if ($categoryId > 0) {
    // The schema uses ON DELETE SET NULL for products.category_id, so any
    // product using this category simply becomes "uncategorized" instead
    // of being deleted or blocking this action.
    $stmt = $pdo->prepare("DELETE FROM categories WHERE id = :id");
    $stmt->execute(['id' => $categoryId]);
    $_SESSION['admin_message'] = 'Category deleted.';
}

header('Location: ../../../admin/catalog.php');
exit;