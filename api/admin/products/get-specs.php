<?php
/**
 * ============================================================
 * GET PRODUCT SPECIFICATIONS — api/admin/products/get-specs.php
 * Returns specifications as JSON for the edit modal's dynamic rows.
 * ============================================================
 */

session_start();
require_once __DIR__ . '/../../../config/db.php';

if (empty($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
    exit('Access denied.');
}

$productId = (int) ($_GET['id'] ?? 0);

if ($productId <= 0) {
    exit('[]');
}

// Check if text format is requested (fallback)
$format = $_GET['format'] ?? 'json';

if ($format === 'text') {
    $stmt = $pdo->prepare("
        SELECT spec_key, spec_value 
        FROM product_specifications 
        WHERE product_id = :id 
        ORDER BY sort_order
    ");
    $stmt->execute(['id' => $productId]);
    $specs = $stmt->fetchAll();

    $output = [];
    foreach ($specs as $spec) {
        $output[] = $spec['spec_key'] . ': ' . $spec['spec_value'];
    }
    echo implode("\n", $output);
    exit;
}

// Default: return JSON
$stmt = $pdo->prepare("
    SELECT spec_key, spec_value 
    FROM product_specifications 
    WHERE product_id = :id 
    ORDER BY sort_order
");
$stmt->execute(['id' => $productId]);
$specs = $stmt->fetchAll();

header('Content-Type: application/json');
echo json_encode($specs);
exit;