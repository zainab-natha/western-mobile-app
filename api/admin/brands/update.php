<?php
/**
 * ============================================================
 * UPDATE BRAND — api/admin/brands/update.php
 * Allows editing an existing brand name.
 * ============================================================
 */

session_start();
$redirectPrefix = '../../../';
require_once __DIR__ . '/../../../includes/admin-guard.php';
require_once __DIR__ . '/../../../config/db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../../../admin/catalog.php');
    exit;
}

$id = (int) ($_POST['id'] ?? 0);
$name = trim($_POST['name'] ?? '');

if ($id <= 0 || $name === '') {
    $_SESSION['admin_error'] = 'Please enter a valid brand name.';
    header('Location: ../../../admin/catalog.php');
    exit;
}

try {
    $stmt = $pdo->prepare("UPDATE brands SET name = :name WHERE id = :id");
    $stmt->execute(['name' => $name, 'id' => $id]);
    $_SESSION['admin_message'] = "Brand updated to \"{$name}\".";
} catch (PDOException $e) {
    $_SESSION['admin_error'] = "A brand named \"{$name}\" already exists.";
}

header('Location: ../../../admin/catalog.php');
exit;