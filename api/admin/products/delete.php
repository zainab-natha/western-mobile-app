<?php
/**
 * ============================================================
 * DELETE PRODUCT — api/admin/products/delete.php
 * 
 * When a product is deleted:
 * - The product is removed from the database
 * - The associated image file is deleted from the server
 * - ON DELETE CASCADE handles related tables (product_images, 
 *   product_specifications, cart_items, wishlist, reviews)
 * - ON DELETE RESTRICT on order_items prevents deletion if 
 *   the product appears in past orders
 * ============================================================
 */

session_start();
$redirectPrefix = '../../../';
require_once __DIR__ . '/../../../includes/admin-guard.php';
require_once __DIR__ . '/../../../config/db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../../../admin/products.php');
    exit;
}

// ---- Helper function to delete image file ----
function deleteImageFile($imageUrl) {
    if (empty($imageUrl)) return;
    
    // Only delete local files (starts with "assets/uploads/")
    if (strpos($imageUrl, 'assets/uploads/') === 0) {
        $filePath = __DIR__ . '/../../../' . $imageUrl;
        if (file_exists($filePath)) {
            unlink($filePath);
        }
    }
}

$productId = (int) ($_POST['product_id'] ?? 0);

if ($productId > 0) {
    // ---- Get product details before deletion ----
    $stmt = $pdo->prepare("SELECT name FROM products WHERE id = :id");
    $stmt->execute(['id' => $productId]);
    $product = $stmt->fetch();

    if ($product) {
        // ---- Get the product image URL before deletion ----
        $stmt = $pdo->prepare("SELECT image_url FROM product_images WHERE product_id = :id ORDER BY sort_order LIMIT 1");
        $stmt->execute(['id' => $productId]);
        $image = $stmt->fetch();
        $imageUrl = $image ? $image['image_url'] : null;
        
        try {
            // ---- Delete the product (CASCADE handles related tables) ----
            $stmt = $pdo->prepare("DELETE FROM products WHERE id = :id");
            $stmt->execute(['id' => $productId]);
            
            // ---- Delete the image file from the server ----
            if ($imageUrl) {
                deleteImageFile($imageUrl);
            }

            // ---- Log the action ----
            $pdo->prepare("INSERT INTO activity_log (admin_id, action) VALUES (:admin_id, :action)")
                ->execute([
                    'admin_id' => $_SESSION['user_id'],
                    'action' => "Deleted product \"{$product['name']}\"",
                ]);

            $_SESSION['admin_message'] = "\"{$product['name']}\" was removed from the catalogue and its image was deleted.";
            
        } catch (PDOException $e) {
            // This fires if the product appears in order_items (ON DELETE RESTRICT)
            $_SESSION['admin_message'] = "\"{$product['name']}\" can't be deleted because it appears in past orders. Unpublish it instead by editing the product.";
        }
    }
}

header('Location: ../../../admin/products.php');
exit;