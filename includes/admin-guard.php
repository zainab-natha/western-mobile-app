<?php
/**
 * ============================================================
 * ADMIN GUARD — includes/admin-guard.php
 *
 * Include this at the very top of every protected admin file,
 * right after session_start(). Before including it, set
 * $redirectPrefix to however many "../" are needed to reach
 * the project root from that file's location:
 *
 *   From /admin/dashboard.php            → $redirectPrefix = '../';
 *   From /api/admin/products/save.php    → $redirectPrefix = '../../../';
 *
 * Example:
 *   session_start();
 *   $redirectPrefix = '../';
 *   require_once __DIR__ . '/../includes/admin-guard.php';
 * ============================================================
 */

$redirectPrefix = $redirectPrefix ?? '../';

if (empty($_SESSION['user_id']) || ($_SESSION['user_role'] ?? '') !== 'admin') {
    header('Location: ' . $redirectPrefix . 'login.php');
    exit;
}