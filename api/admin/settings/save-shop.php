<?php
/**
 * ============================================================
 * SAVE SHOP SETTINGS — api/admin/settings/save-shop.php
 * Updates the single row in shop_settings.
 * ============================================================
 */

session_start();
$redirectPrefix = '../../../';
require_once __DIR__ . '/../../../includes/admin-guard.php';
require_once __DIR__ . '/../../../config/db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../../../admin/settings.php');
    exit;
}

$stmt = $pdo->prepare("
    UPDATE shop_settings SET
        shop_name = :shop_name,
        contact_phone = :contact_phone,
        contact_email = :contact_email,
        address = :address,
        opening_time = :opening_time,
        closing_time = :closing_time,
        delivery_fee = :delivery_fee,
        low_stock_threshold = :low_stock_threshold,
        allow_pickup = :allow_pickup
    WHERE id = (SELECT id FROM (SELECT id FROM shop_settings LIMIT 1) AS t)
");
$stmt->execute([
    'shop_name'            => trim($_POST['shop_name'] ?? ''),
    'contact_phone'        => trim($_POST['contact_phone'] ?? ''),
    'contact_email'        => trim($_POST['contact_email'] ?? ''),
    'address'              => trim($_POST['address'] ?? ''),
    'opening_time'         => $_POST['opening_time'] ?? '08:30',
    'closing_time'         => $_POST['closing_time'] ?? '20:00',
    'delivery_fee'         => (float) ($_POST['delivery_fee'] ?? 0),
    'low_stock_threshold'  => (int) ($_POST['low_stock_threshold'] ?? 5),
    'allow_pickup'         => isset($_POST['allow_pickup']) ? 1 : 0,
]);

$pdo->prepare("INSERT INTO activity_log (admin_id, action) VALUES (:admin_id, 'Updated shop settings')")
    ->execute(['admin_id' => $_SESSION['user_id']]);

$_SESSION['admin_message'] = 'Shop settings saved successfully.';
header('Location: ../../../admin/settings.php');
exit;