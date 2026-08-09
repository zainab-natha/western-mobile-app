<?php
/**
 * ============================================================
 * Database Connection File
 * Smart Mobile Management System — Western Mobile Shop, Eravur
 * SEU/IS/21/MIT/084
 * ============================================================
 *
 * Every other PHP file (pages + API endpoints) includes this file
 * to get a single, shared database connection.
 *
 * Usage in any other file:
 *   require_once __DIR__ . '/../config/db.php';
 *   // then use the $pdo variable to run queries
 *
 * We use PDO (not mysqli) because:
 *  - It supports prepared statements cleanly, which protects
 *    against SQL Injection (a requirement from Chapter 3, Section 3.3.3)
 *  - It throws real PHP exceptions on error, so mistakes are loud
 *    and easy to debug instead of failing silently
 */

// ---- Database credentials (XAMPP defaults) ----
$DB_HOST = 'localhost';
$DB_NAME = 'western_mobile_shop';
$DB_USER = 'root';
$DB_PASS = '';        // XAMPP's default MySQL root password is empty
$DB_CHARSET = 'utf8mb4';

// ---- Build the connection ----
$dsn = "mysql:host={$DB_HOST};dbname={$DB_NAME};charset={$DB_CHARSET}";

$options = [
    // Turn MySQL errors into PHP exceptions instead of silent failures
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,

    // Return rows as associative arrays, e.g. $row['name'] instead of $row[0]
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,

    // Use real prepared statements (safer against SQL injection than emulated ones)
    PDO::ATTR_EMULATE_PREPARES   => false,
];

try {
    $pdo = new PDO($dsn, $DB_USER, $DB_PASS, $options);
} catch (PDOException $e) {
    // In development, showing the real error helps you fix setup issues fast.
    // Before final submission/deployment, replace this with a generic
    // message so database details are never exposed to a real visitor.
    die('Database connection failed: ' . $e->getMessage());
}

/**
 * From here on, $pdo is available to any file that requires this one.
 *
 * Example query pattern used throughout the project (prevents SQL injection
 * because the value is bound, never concatenated into the query string):
 *
 *   $stmt = $pdo->prepare("SELECT * FROM products WHERE id = :id");
 *   $stmt->execute(['id' => $productId]);
 *   $product = $stmt->fetch();
 */