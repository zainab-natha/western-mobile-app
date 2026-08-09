<?php
/**
 * ============================================================
 * LOGIN — api/auth/login_handler.php
 * Handles the "Sign In" form on login.php
 * ============================================================
 */

session_start();
require_once __DIR__ . '/../../config/db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../../login.php');
    exit;
}

// ---- 1. Collect submitted values ----
$identifier = trim($_POST['identifier'] ?? '');
$password   = $_POST['password'] ?? '';

if ($identifier === '' || $password === '') {
    $_SESSION['login_error'] = 'Please enter your email/phone and password.';
    header('Location: ../../login.php');
    exit;
}

// ---- 2. Look up the user by email OR phone ----
// FIXED: Use different placeholder names or positional placeholders
$stmt = $pdo->prepare("
    SELECT id, name, password_hash, role
    FROM users
    WHERE email = :email OR phone = :phone
    LIMIT 1
");
$stmt->execute([
    'email' => $identifier,
    'phone' => $identifier
]);
$user = $stmt->fetch();

// ---- 3. Verify the password ----
if (!$user || !password_verify($password, $user['password_hash'])) {
    $_SESSION['login_error'] = 'Incorrect email/phone or password.';
    header('Location: ../../login.php');
    exit;
}

// ---- 4. Success — start the session ----
$_SESSION['user_id']   = $user['id'];
$_SESSION['user_name'] = $user['name'];
$_SESSION['user_role'] = $user['role'];

// Optional: Add login timestamp for activity tracking
$_SESSION['login_time'] = date('Y-m-d H:i:s');

// ---- 5. Redirect based on role ----
if ($user['role'] === 'admin') {
    header('Location: ../../admin/dashboard.php');
} else {
    header('Location: ../../index.php');
}
exit;
?>