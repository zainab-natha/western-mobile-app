<?php
/**
 * ============================================================
 * UPDATE CATEGORY — api/admin/categories/update.php
 * Allows editing an existing category name and icon.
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
$icon = trim($_POST['icon'] ?? '');

if ($id <= 0 || $name === '') {
    $_SESSION['admin_error'] = 'Please enter a valid category name.';
    header('Location: ../../../admin/catalog.php');
    exit;
}

// Generate slug from the new name
$slug = strtolower(trim(preg_replace('/[^a-zA-Z0-9]+/', '-', $name), '-'));

try {
    $stmt = $pdo->prepare("UPDATE categories SET name = :name, slug = :slug, icon = :icon WHERE id = :id");
    $stmt->execute(['name' => $name, 'slug' => $slug, 'icon' => $icon, 'id' => $id]);
    $_SESSION['admin_message'] = "Category updated to \"{$name}\".";
} catch (PDOException $e) {
    $_SESSION['admin_error'] = "A category named \"{$name}\" already exists.";
}

header('Location: ../../../admin/catalog.php');
exit;