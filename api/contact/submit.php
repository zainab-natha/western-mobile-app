<?php
/**
 * ============================================================
 * SUBMIT CONTACT MESSAGE — api/contact/submit.php
 * Anyone can use this form — logged in or not — so there's no
 * admin-guard here, just basic validation before inserting.
 * ============================================================
 */

session_start();
require_once __DIR__ . '/../../config/db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../../contact.php');
    exit;
}

$name = trim($_POST['name'] ?? '');
$email = trim($_POST['email'] ?? '');
$subject = trim($_POST['subject'] ?? '');
$message = trim($_POST['message'] ?? '');

if ($name === '' || $message === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    // In a fuller version this would set an error message and redirect back;
    // kept simple here since the HTML5 "required" attributes already catch
    // most cases before the form is even submitted.
    header('Location: ../../contact.php');
    exit;
}

$stmt = $pdo->prepare("
    INSERT INTO contact_messages (name, email, subject, message, status)
    VALUES (:name, :email, :subject, :message, 'new')
");
$stmt->execute([
    'name' => $name,
    'email' => $email,
    'subject' => $subject,
    'message' => $message,
]);

$_SESSION['contact_success'] = 'Thanks for reaching out — Western Mobile Shop will get back to you soon.';
header('Location: ../../contact.php');
exit;