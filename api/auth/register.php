<?php
/**
 * ============================================================
 * REGISTER — api/auth/register.php
 * Handles the "Create Account" form on login.php
 * 
 * CORRECT FLOW:
 * 1. User submits registration form
 * 2. Account is created in database
 * 3. User is redirected to login page with success message
 * 4. User logs in manually
 * ============================================================
 */

session_start();
require_once __DIR__ . '/../../config/db.php';

// Only allow this script to run if the form was actually submitted
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../../login.php');
    exit;
}

// ---- 1. Collect and clean the submitted values ----
$name     = trim($_POST['name'] ?? '');
$phone    = trim($_POST['phone'] ?? '');
$email    = trim($_POST['email'] ?? '');
$password = $_POST['password'] ?? '';
$confirm  = $_POST['confirm_password'] ?? '';

// ---- 2. Validate ----
$errors = [];

if ($name === '' || $phone === '' || $email === '' || $password === '') {
    $errors[] = 'Please fill in all fields.';
}
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $errors[] = 'Please enter a valid email address.';
}
if (strlen($password) < 8) {
    $errors[] = 'Password must be at least 8 characters.';
}
if ($password !== $confirm) {
    $errors[] = 'Passwords do not match.';
}

// ---- 3. Check the email isn't already registered ----
if (empty($errors)) {
    $stmt = $pdo->prepare("SELECT id FROM users WHERE email = :email");
    $stmt->execute(['email' => $email]);
    if ($stmt->fetch()) {
        $errors[] = 'An account with this email already exists.';
    }
}

// ---- 4. If anything failed, send the user back with an error message ----
if (!empty($errors)) {
    $_SESSION['register_error'] = implode(' ', $errors);
    header('Location: ../../login.php?form=register');
    exit;
}

// ---- 5. Create the account ----
$passwordHash = password_hash($password, PASSWORD_DEFAULT);

$stmt = $pdo->prepare("
    INSERT INTO users (name, email, phone, password_hash, role)
    VALUES (:name, :email, :phone, :password_hash, 'customer')
");
$stmt->execute([
    'name'          => $name,
    'email'         => $email,
    'phone'         => $phone,
    'password_hash' => $passwordHash,
]);

// ---- 6. Set success message and redirect to login page ----
$_SESSION['register_success'] = 'Account created successfully! Please sign in.';
header('Location: ../../login.php');
exit;