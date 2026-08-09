<?php
/**
 * ============================================================
 * REMOVE COUPON — api/coupons/remove.php
 * Just clears the session — the coupon was never written to
 * the database until an order is placed, so there's nothing
 * to delete there.
 * ============================================================
 */

session_start();

unset($_SESSION['applied_coupon']);

$returnTo = $_POST['return_to'] ?? '../../cart.php';
header('Location: ' . $returnTo);
exit;