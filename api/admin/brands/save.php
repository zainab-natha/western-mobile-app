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
    $_SESSION['admin_error'] = 'Please enter a brand name.';
    header('Location: ../../../admin/catalog.php');
    exit;
}

try {
    $stmt = $pdo->prepare("INSERT INTO brands (name) VALUES (:name)");
    $stmt->execute(['name' => $name]);
    $_SESSION['admin_message'] = "Brand \"{$name}\" added.";
} catch (PDOException $e) {
    $_SESSION['admin_error'] = "A brand named \"{$name}\" already exists.";
}

header('Location: ../../../admin/catalog.php');
exit;