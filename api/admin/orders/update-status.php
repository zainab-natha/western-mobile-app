<?php
/**
 * ============================================================
 * UPDATE ORDER STATUS — api/admin/orders/update-status.php
 * Called by the status form inside the order detail drawer.
 *
 * This writes to TWO tables:
 *   1. orders.current_status  → the "live" status shown everywhere
 *   2. order_status_history   → a permanent record of every change
 *
 * IMPORTANT: When an order is CANCELLED, ALL product stock is
 * restored back to the products table.
 * ============================================================
 */

session_start();
$redirectPrefix = '../../../';
require_once __DIR__ . '/../../../includes/admin-guard.php';
require_once __DIR__ . '/../../../config/db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../../../admin/orders.php');
    exit;
}

$orderId = (int) ($_POST['order_id'] ?? 0);
$newStatus = $_POST['status'] ?? '';

$validStatuses = ['Pending', 'Processing', 'Shipped', 'Delivered', 'Cancelled'];
if ($orderId <= 0 || !in_array($newStatus, $validStatuses, true)) {
    header('Location: ../../../admin/orders.php');
    exit;
}

// ---- Look up the order details ----
$stmt = $pdo->prepare("SELECT order_number, current_status FROM orders WHERE id = :id");
$stmt->execute(['id' => $orderId]);
$order = $stmt->fetch();

if (!$order) {
    header('Location: ../../../admin/orders.php');
    exit;
}

// ---- If status hasn't changed, just redirect ----
if ($order['current_status'] === $newStatus) {
    header('Location: ../../../admin/orders.php');
    exit;
}

try {
    $pdo->beginTransaction();

    // ---- Check if we need to restore stock (when cancelling) ----
    $oldStatus = $order['current_status'];
    $isCancelling = ($newStatus === 'Cancelled' && $oldStatus !== 'Cancelled');
    $isUncancelling = ($oldStatus === 'Cancelled' && $newStatus !== 'Cancelled');

    // ---- Fetch order items once for both scenarios ----
    $stmt = $pdo->prepare("
        SELECT product_id, quantity 
        FROM order_items 
        WHERE order_id = :order_id
    ");
    $stmt->execute(['order_id' => $orderId]);
    $orderItems = $stmt->fetchAll();

    if ($isCancelling) {
        // ---- RESTORE stock when cancelling ----
        $restoreStmt = $pdo->prepare("
            UPDATE products 
            SET stock_quantity = stock_quantity + :quantity 
            WHERE id = :product_id
        ");
        
        $restoredCount = 0;
        foreach ($orderItems as $item) {
            $restoreStmt->execute([
                'quantity' => $item['quantity'],
                'product_id' => $item['product_id'],
            ]);
            $restoredCount++;
        }

        // Log the stock restoration
        $pdo->prepare("INSERT INTO activity_log (admin_id, action) VALUES (:admin_id, :action)")
            ->execute([
                'admin_id' => $_SESSION['user_id'],
                'action' => "Restored stock for {$restoredCount} product(s) in cancelled order #{$order['order_number']}",
            ]);

    } elseif ($isUncancelling) {
        // ---- REDUCE stock when un-cancelling (reactivating) ----
        // We need to check if there's enough stock FIRST
        $canRestore = true;
        $stockErrors = [];

        foreach ($orderItems as $item) {
            // Check current stock
            $stmt = $pdo->prepare("SELECT stock_quantity, name FROM products WHERE id = :id");
            $stmt->execute(['id' => $item['product_id']]);
            $product = $stmt->fetch();

            if (!$product) {
                $stockErrors[] = "Product ID {$item['product_id']} no longer exists";
                $canRestore = false;
                continue;
            }

            if ($product['stock_quantity'] < $item['quantity']) {
                $stockErrors[] = "Not enough stock for \"{$product['name']}\" (need {$item['quantity']}, has {$product['stock_quantity']})";
                $canRestore = false;
            }
        }

        if (!$canRestore) {
            // Rollback and show error with details
            $pdo->rollBack();
            $_SESSION['admin_message'] = 'Cannot reactivate order: ' . implode('; ', $stockErrors);
            header('Location: ../../../admin/orders.php');
            exit;
        }

        // Reduce stock for each product
        $reduceStmt = $pdo->prepare("
            UPDATE products 
            SET stock_quantity = stock_quantity - :quantity 
            WHERE id = :product_id
        ");
        
        $reducedCount = 0;
        foreach ($orderItems as $item) {
            $reduceStmt->execute([
                'quantity' => $item['quantity'],
                'product_id' => $item['product_id'],
            ]);
            $reducedCount++;
        }

        // Log the stock reduction
        $pdo->prepare("INSERT INTO activity_log (admin_id, action) VALUES (:admin_id, :action)")
            ->execute([
                'admin_id' => $_SESSION['user_id'],
                'action' => "Reduced stock for {$reducedCount} product(s) in reactivated order #{$order['order_number']}",
            ]);
    }

    // ---- Update the order status ----
    $pdo->prepare("UPDATE orders SET current_status = :status WHERE id = :id")
        ->execute(['status' => $newStatus, 'id' => $orderId]);

    // ---- Record in status history ----
    $pdo->prepare("
        INSERT INTO order_status_history (order_id, status, changed_by)
        VALUES (:order_id, :status, :changed_by)
    ")->execute([
        'order_id' => $orderId,
        'status' => $newStatus,
        'changed_by' => $_SESSION['user_id'],
    ]);

    // ---- Log the status change ----
    $pdo->prepare("INSERT INTO activity_log (admin_id, action) VALUES (:admin_id, :action)")
        ->execute([
            'admin_id' => $_SESSION['user_id'],
            'action' => "Changed order #{$order['order_number']} status from {$oldStatus} to {$newStatus}",
        ]);

    $pdo->commit();

    // ---- Set success message ----
    if ($isCancelling) {
        $_SESSION['admin_message'] = "Order #{$order['order_number']} cancelled. Stock has been restored.";
    } elseif ($isUncancelling) {
        $_SESSION['admin_message'] = "Order #{$order['order_number']} reactivated. Stock has been reduced.";
    } else {
        $_SESSION['admin_message'] = "Order #{$order['order_number']} is now marked as {$newStatus}.";
    }

} catch (PDOException $e) {
    $pdo->rollBack();
    $_SESSION['admin_message'] = 'Database error: ' . $e->getMessage();
} catch (Exception $e) {
    $pdo->rollBack();
    $_SESSION['admin_message'] = 'Something went wrong updating the order status. Please try again.';
}

header('Location: ../../../admin/orders.php');
exit;