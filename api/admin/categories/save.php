<?php
session_start();
$redirectPrefix = '../../../';
require_once __DIR__ . '/../../../includes/admin-guard.php';
require_once __DIR__ . '/../../../config/db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../../../admin/catalog.php');
    exit;
}

$name = trim($_POST['name'] ?? '');

if ($name === '') {
    $_SESSION['admin_error'] = 'Please enter a category name.';
    header('Location: ../../../admin/catalog.php');
    exit;
}

// Turn "Smart Watches" into a URL-friendly slug
$slug = strtolower(trim(preg_replace('/[^a-zA-Z0-9]+/', '-', $name), '-'));

// Default icon if none selected
$icon = trim($_POST['icon'] ?? '');

try {
    $stmt = $pdo->prepare("INSERT INTO categories (name, slug, icon) VALUES (:name, :slug, :icon)");
    $stmt->execute(['name' => $name, 'slug' => $slug, 'icon' => $icon]);
    $_SESSION['admin_message'] = "Category \"{$name}\" added.";
} catch (PDOException $e) {
    $_SESSION['admin_error'] = "A category named \"{$name}\" already exists.";
}

header('Location: ../../../admin/catalog.php');
exit;