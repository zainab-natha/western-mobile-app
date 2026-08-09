<?php
/**
 * ============================================================
 * SUBMIT NEW PASSWORD — api/auth/reset-password.php
 * Only works if verify-email.php already confirmed a real
 * account and set $_SESSION['reset_user_id'] — there is no
 * other way to reach this endpoint meaningfully.
 * ============================================================
 */

session_start();
require_once __DIR__ . '/../../config/db.php';

if (empty($_SESSION['reset_user_id'])) {
    header('Location: ../../forgot-password.php');
    exit;
}
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../../reset-password.php');
    exit;
}

$newPassword     = $_POST['new_password'] ?? '';
$confirmPassword = $_POST['confirm_password'] ?? '';

if (strlen($newPassword) < 8) {
    $_SESSION['reset_error'] = 'Password must be at least 8 characters.';
    header('Location: ../../reset-password.php');
    exit;
}
if ($newPassword !== $confirmPassword) {
    $_SESSION['reset_error'] = 'Passwords do not match.';
    header('Location: ../../reset-password.php');
    exit;
}

$newHash = password_hash($newPassword, PASSWORD_DEFAULT);

$stmt = $pdo->prepare("UPDATE users SET password_hash = :hash WHERE id = :id");
$stmt->execute([
    'hash' => $newHash,
    'id'   => $_SESSION['reset_user_id'],
]);

// Clear the reset session state now that it's been used — it should
// not still work if someone reused the back button later
unset($_SESSION['reset_user_id']);
unset($_SESSION['reset_user_name']);

$_SESSION['login_success'] = 'Your password has been reset. Please sign in with your new password.';
header('Location: ../../login.php');
exit;