<?php
/**
 * ============================================================
 * SAVE ADMIN ACCOUNT — api/admin/settings/save-account.php
 * Updates name/email/phone always. Password is only changed
 * if the admin filled in current + new + confirm correctly.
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

$userId = $_SESSION['user_id'];

$name  = trim($_POST['name'] ?? '');
$email = trim($_POST['email'] ?? '');
$phone = trim($_POST['phone'] ?? '');

$currentPassword = $_POST['current_password'] ?? '';
$newPassword     = $_POST['new_password'] ?? '';
$confirmPassword = $_POST['confirm_password'] ?? '';

if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $_SESSION['admin_error'] = 'Please provide a valid name and email address.';
    header('Location: ../../../admin/settings.php');
    exit;
}

// ---- Update basic profile fields ----
$stmt = $pdo->prepare("UPDATE users SET name = :name, email = :email, phone = :phone WHERE id = :id");
$stmt->execute(['name' => $name, 'email' => $email, 'phone' => $phone, 'id' => $userId]);
$_SESSION['user_name'] = $name;

// ---- Optionally change the password ----
if ($newPassword !== '' || $currentPassword !== '' || $confirmPassword !== '') {
    $stmt = $pdo->prepare("SELECT password_hash FROM users WHERE id = :id");
    $stmt->execute(['id' => $userId]);
    $currentHash = $stmt->fetchColumn();

    if (!password_verify($currentPassword, $currentHash)) {
        $_SESSION['admin_error'] = 'Profile updated, but your current password was incorrect — the password was not changed.';
        header('Location: ../../../admin/settings.php');
        exit;
    }
    if (strlen($newPassword) < 8) {
        $_SESSION['admin_error'] = 'Profile updated, but the new password must be at least 8 characters — password was not changed.';
        header('Location: ../../../admin/settings.php');
        exit;
    }
    if ($newPassword !== $confirmPassword) {
        $_SESSION['admin_error'] = 'Profile updated, but the new passwords did not match — password was not changed.';
        header('Location: ../../../admin/settings.php');
        exit;
    }

    $newHash = password_hash($newPassword, PASSWORD_DEFAULT);
    $pdo->prepare("UPDATE users SET password_hash = :hash WHERE id = :id")
        ->execute(['hash' => $newHash, 'id' => $userId]);

    $_SESSION['admin_message'] = 'Account and password updated successfully.';
} else {
    $_SESSION['admin_message'] = 'Account settings updated successfully.';
}

$pdo->prepare("INSERT INTO activity_log (admin_id, action) VALUES (:admin_id, 'Updated their admin account settings')")
    ->execute(['admin_id' => $userId]);

header('Location: ../../../admin/settings.php');
exit;