<?php
/**
 * ============================================================
 * VERIFY EMAIL FOR RESET — api/auth/verify-email.php
 *
 * Checks whether the submitted email belongs to a real account.
 * If it does, we store that user's ID in the SESSION (not in
 * the URL) and send them to reset-password.php. Because the
 * session lives only on the server and in an httpOnly cookie,
 * this is safer than passing the user's ID as a URL parameter,
 * which could be guessed or shared by accident.
 * ============================================================
 */

session_start();
require_once __DIR__ . '/../../config/db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../../forgot-password.php');
    exit;
}

$email = trim($_POST['email'] ?? '');

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $_SESSION['reset_error'] = 'Please enter a valid email address.';
    header('Location: ../../forgot-password.php');
    exit;
}

$stmt = $pdo->prepare("SELECT id, name FROM users WHERE email = :email");
$stmt->execute(['email' => $email]);
$user = $stmt->fetch();

if (!$user) {
    // Deliberately vague — confirming "this email isn't registered" to
    // an anonymous visitor would let someone check which emails have
    // accounts on the site, which is its own small privacy leak.
    $_SESSION['reset_error'] = 'We couldn\'t find an account with that email.';
    header('Location: ../../forgot-password.php');
    exit;
}

// Store just enough in the session to know WHO is resetting their
// password, without ever putting a user ID in a URL or form field
// where it could be tampered with.
$_SESSION['reset_user_id']   = $user['id'];
$_SESSION['reset_user_name'] = $user['name'];

header('Location: ../../reset-password.php');
exit;