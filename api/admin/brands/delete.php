<?php
session_start();
$redirectPrefix = '../../../';
require_once __DIR__ . '/../../../includes/admin-guard.php';
require_once __DIR__ . '/../../../config/db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../../../admin/catalog.php');
    exit;
}

$brandId = (int) ($_POST['brand_id'] ?? 0);

if ($brandId > 0) {
    // Same as categories — ON DELETE SET NULL means products using this
    // brand just lose their brand label rather than breaking anything.
    $stmt = $pdo->prepare("DELETE FROM brands WHERE id = :id");
    $stmt->execute(['id' => $brandId]);
    $_SESSION['admin_message'] = 'Brand deleted.';
}

header('Location: ../../../admin/catalog.php');
exit;