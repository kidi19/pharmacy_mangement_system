<?php
require_once 'includes/auth_session.php';
require_once 'includes/db_connect.php';
require_once 'includes/functions.php';

// Check if cart is empty
if (empty($_SESSION['cart'])) {
    setToast('error', 'Cart is empty!');
    header("Location: pos.php");
    exit();
}

// Get form data
$customerName = sanitizeInput($_GET['customer_name'] ?? '');
$paymentMethod = sanitizeInput($_GET['payment_method'] ?? 'cash');

// Calculate total
$totalAmount = 0;
foreach ($_SESSION['cart'] as $item) {
    $totalAmount += $item['price'] * $item['quantity'];
}

// Begin transaction
$conn->begin_transaction();

try {
    // Generate transaction ID
    $transactionId = generateTransactionID();
    
    // Insert sale record
    $stmt = $conn->prepare("INSERT INTO sales (transaction_id, total_amount, payment_method, customer_name, served_by) VALUES (?, ?, ?, ?, ?)");
    $stmt->bind_param("sdssi", $transactionId, $totalAmount, $paymentMethod, $customerName, $userId);
    $stmt->execute();
    $saleId = $conn->insert_id;
    $stmt->close();
    
    // Insert sale items and update inventory
    foreach ($_SESSION['cart'] as $medicineId => $item) {
        $subtotal = $item['price'] * $item['quantity'];
        
        // Insert sale item
        $stmt = $conn->prepare("INSERT INTO sale_items (sale_id, medicine_id, medicine_name, quantity, unit_price, subtotal) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("iisidd", $saleId, $medicineId, $item['name'], $item['quantity'], $item['price'], $subtotal);
        $stmt->execute();
        $stmt->close();
        
        // Update medicine inventory
        $stmt = $conn->prepare("UPDATE medicines SET quantity = quantity - ? WHERE id = ?");
        $stmt->bind_param("ii", $item['quantity'], $medicineId);
        $stmt->execute();
        $stmt->close();
        
        // Check if stock is now low and create notification
        $stockCheck = $conn->query("SELECT name, quantity, reorder_level FROM medicines WHERE id = $medicineId")->fetch_assoc();
        if ($stockCheck['quantity'] <= $stockCheck['reorder_level']) {
            createNotification(
                $conn,
                'low_stock',
                'Low Stock Alert',
                "Medicine '{$stockCheck['name']}' is running low. Current stock: {$stockCheck['quantity']} units.",
                $medicineId
            );
        }
    }
    
    // Log activity
    logActivity($conn, $userId, 'Complete Sale', 'sale', $saleId, "Processed sale: $transactionId - Total: $totalAmount");
    
    // Commit transaction
    $conn->commit();
    
    // Clear cart
    $_SESSION['sale_summary'] = [
        'transaction_id' => $transactionId,
        'total_amount' => $totalAmount,
        'payment_method' => $paymentMethod,
        'customer_name' => $customerName,
        'items' => $_SESSION['cart']
    ];
    $_SESSION['cart'] = [];
    
    // Redirect to success page
    header("Location: sale_success.php");
    exit();
    
} catch (Exception $e) {
    // Rollback on error
    $conn->rollback();
    
    setToast('error', 'Transaction failed: ' . $e->getMessage());
    header("Location: pos.php");
    exit();
}
?>
