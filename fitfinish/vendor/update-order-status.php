<?php
require_once '../includes/config.php';
requireVendor();

$vendor_id = $_SESSION['user_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $order_id = (int)$_POST['order_id'];
    $status = sanitize($_POST['status']);
    $tracking_number = isset($_POST['tracking_number']) ? sanitize($_POST['tracking_number']) : null;
    $source = $_POST['source'] ?? 'orders'; // 'orders' or 'order-details'
    
    // Verify order belongs to vendor
    $check_sql = "SELECT order_id FROM orders WHERE order_id = ? AND vendor_id = ?";
    $stmt = $conn->prepare($check_sql);
    $stmt->bind_param("ii", $order_id, $vendor_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        $update_sql = "UPDATE orders SET status = ?, tracking_number = ? WHERE order_id = ?";
        $stmt = $conn->prepare($update_sql);
        $stmt->bind_param("ssi", $status, $tracking_number, $order_id);
        
        if ($stmt->execute()) {
            $_SESSION['success'] = "Order status updated successfully.";
        } else {
            $_SESSION['error'] = "Failed to update order status.";
        }
    } else {
        $_SESSION['error'] = "Order not found or you don't have permission.";
    }
    
    // Redirect back to correct page
    if ($source === 'order-details') {
        header('Location: order-details.php?id=' . $order_id);
    } else {
        header('Location: orders.php');
    }
    exit();
} else {
    header('Location: orders.php');
    exit();
}
?>