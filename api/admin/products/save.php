<?php
/**
 * ============================================================
 * SAVE PRODUCT (Add or Edit) — api/admin/products/save.php
 *
 * One endpoint handles BOTH creating a new product and editing
 * an existing one: if the hidden "product_id" field is empty,
 * we INSERT; if it has a value, we UPDATE that row instead.
 * 
 * Image handling:
 * - Supports file upload OR image URL
 * - If updating and a new image is provided, the old image file is deleted
 * - If no new image, existing image is kept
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
    
    // Extract the file path from the URL (e.g., "assets/uploads/product-5-123.jpg")
    $filePath = __DIR__ . '/../../../' . $imageUrl;
    if (file_exists($filePath)) {
        unlink($filePath); // Delete the file
    }
}

// ---- 1. Collect form fields ----
$productId      = (int) ($_POST['product_id'] ?? 0);
$name           = trim($_POST['name'] ?? '');
$sku            = trim($_POST['sku'] ?? '');
$brandId        = (int) ($_POST['brand_id'] ?? 0);
$categoryId     = (int) ($_POST['category_id'] ?? 0);
$price          = (float) ($_POST['price'] ?? 0);
$stockQuantity  = (int) ($_POST['stock_quantity'] ?? 0);
$description    = trim($_POST['description'] ?? '');
$specifications = trim($_POST['specifications'] ?? '');
$isPublished    = isset($_POST['is_published']) ? 1 : 0;
$existingImage  = trim($_POST['existing_image'] ?? '');

// ---- Image URL from form (if URL option was used) ----
$imageUrlFromForm = trim($_POST['image_url'] ?? '');

if ($name === '' || $sku === '' || $price <= 0) {
    $_SESSION['admin_message'] = 'Please fill in the product name, SKU, and a valid price.';
    header('Location: ../../../admin/products.php');
    exit;
}

try {
    $pdo->beginTransaction();

    // ---- Check if this is a new product or an update ----
    $isNewProduct = ($productId <= 0);
    
    // ---- Fetch existing image URL if updating ----
    $oldImageUrl = null;
    if (!$isNewProduct) {
        $stmt = $pdo->prepare("SELECT image_url FROM product_images WHERE product_id = :id ORDER BY sort_order LIMIT 1");
        $stmt->execute(['id' => $productId]);
        $oldImage = $stmt->fetch();
        $oldImageUrl = $oldImage ? $oldImage['image_url'] : null;
    }

    // ---- Handle product data (INSERT or UPDATE) ----
    if (!$isNewProduct) {
        // ---- UPDATE an existing product ----
        $stmt = $pdo->prepare("
            UPDATE products
            SET name = :name, sku = :sku, brand_id = :brand_id, category_id = :category_id,
                price = :price, stock_quantity = :stock_quantity, description = :description,
                is_published = :is_published
            WHERE id = :id
        ");
        $stmt->execute([
            'name' => $name, 'sku' => $sku, 'brand_id' => $brandId, 'category_id' => $categoryId,
            'price' => $price, 'stock_quantity' => $stockQuantity, 'description' => $description,
            'is_published' => $isPublished, 'id' => $productId,
        ]);
        $_SESSION['admin_message'] = "\"{$name}\" was updated successfully.";
    } else {
        // ---- INSERT a new product ----
        $stmt = $pdo->prepare("
            INSERT INTO products (name, sku, brand_id, category_id, price, stock_quantity, description, is_published)
            VALUES (:name, :sku, :brand_id, :category_id, :price, :stock_quantity, :description, :is_published)
        ");
        $stmt->execute([
            'name' => $name, 'sku' => $sku, 'brand_id' => $brandId, 'category_id' => $categoryId,
            'price' => $price, 'stock_quantity' => $stockQuantity, 'description' => $description,
            'is_published' => $isPublished,
        ]);
        $productId = $pdo->lastInsertId();
        $_SESSION['admin_message'] = "\"{$name}\" was added to the catalogue.";
    }

    // ---- 2. Handle the product image ----
    $newImageUrl = null;
    $imageProvided = false;

    // Check if a file was uploaded
    if (!empty($_FILES['image']['name']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
        $uploadDir = __DIR__ . '/../../../assets/uploads/';
        
        // Create directory if it doesn't exist
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }
        
        $extension = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION));
        $allowed = ['jpg', 'jpeg', 'png', 'webp', 'gif'];

        if (in_array($extension, $allowed)) {
            $fileName = 'product-' . $productId . '-' . time() . '.' . $extension;
            $filePath = $uploadDir . $fileName;
            
            if (move_uploaded_file($_FILES['image']['tmp_name'], $filePath)) {
                $newImageUrl = 'assets/uploads/' . $fileName;
                $imageProvided = true;
            }
        }
    }
    
    // If no file was uploaded, check if an image URL was provided
    if (!$imageProvided && !empty($imageUrlFromForm) && filter_var($imageUrlFromForm, FILTER_VALIDATE_URL)) {
        $newImageUrl = $imageUrlFromForm;
        $imageProvided = true;
    }

    // ---- If an image was provided, update the product_images table ----
    if ($imageProvided) {
        // If updating, delete the old image file
        if (!$isNewProduct && $oldImageUrl) {
            // Only delete if it's a local file (starts with "assets/uploads/")
            if (strpos($oldImageUrl, 'assets/uploads/') === 0) {
                deleteImageFile($oldImageUrl);
            }
        }
        
        // Replace the image in the database
        $pdo->prepare("DELETE FROM product_images WHERE product_id = :id")
            ->execute(['id' => $productId]);
        $pdo->prepare("INSERT INTO product_images (product_id, image_url, sort_order) VALUES (:id, :url, 0)")
            ->execute(['id' => $productId, 'url' => $newImageUrl]);
    }

    // ---- 3. Replace specifications (delete old, insert the new list) ----
    if ($specifications !== '') {
        $pdo->prepare("DELETE FROM product_specifications WHERE product_id = :id")
            ->execute(['id' => $productId]);

        $lines = array_filter(array_map('trim', explode("\n", $specifications)));
        $sortOrder = 0;
        $specStmt = $pdo->prepare("
            INSERT INTO product_specifications (product_id, spec_key, spec_value, sort_order)
            VALUES (:product_id, :spec_key, :spec_value, :sort_order)
        ");
        foreach ($lines as $line) {
            if (strpos($line, ':') === false) continue;
            [$key, $value] = array_map('trim', explode(':', $line, 2));
            if ($key === '' || $value === '') continue;
            $specStmt->execute([
                'product_id' => $productId,
                'spec_key'   => $key,
                'spec_value' => $value,
                'sort_order' => $sortOrder++,
            ]);
        }
    }

    // ---- 4. Log this action ----
    $pdo->prepare("INSERT INTO activity_log (admin_id, action) VALUES (:admin_id, :action)")
        ->execute([
            'admin_id' => $_SESSION['user_id'],
            'action'   => "Saved product \"{$name}\" (SKU: {$sku})",
        ]);

    $pdo->commit();

} catch (Exception $e) {
    $pdo->rollBack();
    $_SESSION['admin_message'] = 'Something went wrong saving the product. Please try again.';
}

header('Location: ../../../admin/products.php');
exit;