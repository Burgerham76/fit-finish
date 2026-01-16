<?php
require_once 'includes/config.php';
$page_title = "Order Confirmation";
include 'includes/header.php';

// Require login
if (!isLoggedIn()) {
    header('Location: login.php');
    exit();
}

// Check if order IDs are in session
if (!isset($_SESSION['order_ids']) || empty($_SESSION['order_ids'])) {
    header('Location: index.php');
    exit();
}

$order_ids = $_SESSION['order_ids'];

// Fetch order details
$orders = [];
foreach ($order_ids as $order_id) {
    $sql = "SELECT o.*, u.full_name as vendor_name 
            FROM orders o 
            JOIN users u ON o.vendor_id = u.user_id 
            WHERE o.order_id = ? AND o.customer_id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ii", $order_id, $_SESSION['user_id']);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        $order = $result->fetch_assoc();
        
        // Get order items
        $items_sql = "SELECT oi.*, p.title 
                      FROM order_items oi 
                      JOIN products p ON oi.product_id = p.product_id 
                      WHERE oi.order_id = ?";
        $items_stmt = $conn->prepare($items_sql);
        $items_stmt->bind_param("i", $order_id);
        $items_stmt->execute();
        $items_result = $items_stmt->get_result();
        $order['items'] = [];
        
        while ($item = $items_result->fetch_assoc()) {
            $order['items'][] = $item;
        }
        
        $orders[] = $order;
    }
}

// Clear session order IDs
unset($_SESSION['order_ids']);
?>

<div class="container">
    <div style="text-align: center; padding: 2rem; background: #d4edda; border-radius: 8px; margin-bottom: 2rem;">
        <i class="fas fa-check-circle" style="font-size: 4rem; color: #28a745;"></i>
        <h1 style="margin: 1rem 0; color: #155724;">Order Confirmed!</h1>
        <p style="font-size: 1.1rem; color: #155724;">
            Thank you for your purchase. Your orders have been placed successfully.
        </p>
    </div>
    
    <!-- Order Details -->
    <div style="background: white; padding: 2rem; border-radius: 8px; box-shadow: 0 4px 6px rgba(0,0,0,0.1);">
        <h2>Order Details</h2>
        <p style="margin-bottom: 1.5rem; color: #666;">
            Order placed on <?php echo date('F j, Y, g:i a'); ?>
        </p>
        
        <?php foreach ($orders as $order): ?>
            <div style="margin-bottom: 2rem; padding-bottom: 2rem; border-bottom: 1px solid #eee;">
                <div style="display: flex; justify-content: space-between; margin-bottom: 1rem;">
                    <div>
                        <h3>Order #<?php echo $order['order_id']; ?></h3>
                        <p style="color: #666;">Vendor: <?php echo $order['vendor_name']; ?></p>
                    </div>
                    <div>
                        <span style="font-weight: bold; color: #e74c3c; font-size: 1.2rem;">
                            $<?php echo number_format($order['total_amount'], 2); ?>
                        </span>
                    </div>
                </div>
                
                <!-- Order Items -->
                <table style="width: 100%; border-collapse: collapse; margin-bottom: 1rem;">
                    <thead>
                        <tr style="background: #f8f9fa;">
                            <th style="padding: 0.75rem; text-align: left;">Product</th>
                            <th style="padding: 0.75rem; text-align: center;">Quantity</th>
                            <th style="padding: 0.75rem; text-align: right;">Price</th>
                            <th style="padding: 0.75rem; text-align: right;">Total</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($order['items'] as $item): ?>
                            <tr style="border-bottom: 1px solid #eee;">
                                <td style="padding: 0.75rem;"><?php echo $item['title']; ?></td>
                                <td style="padding: 0.75rem; text-align: center;"><?php echo $item['quantity']; ?></td>
                                <td style="padding: 0.75rem; text-align: right;">$<?php echo number_format($item['price_at_time'], 2); ?></td>
                                <td style="padding: 0.75rem; text-align: right;">$<?php echo number_format($item['price_at_time'] * $item['quantity'], 2); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                
                <!-- Shipping Info -->
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1.5rem; margin-top: 1.5rem;">
                    <div>
                        <h4>Shipping Address</h4>
                        <p style="color: #666;"><?php echo nl2br(htmlspecialchars($order['shipping_address'])); ?></p>
                    </div>
                    <div>
                        <h4>Payment Method</h4>
                        <p style="color: #666;">
                            <?php echo $order['payment_method'] == 'cod' ? 'Cash on Delivery' : 'Credit/Debit Card'; ?>
                        </p>
                        <p style="color: #666;">Order Status: <strong><?php echo ucfirst($order['status']); ?></strong></p>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
        
        <!-- Next Steps -->
        <div style="margin-top: 2rem; text-align: center;">
            <p style="margin-bottom: 1.5rem; color: #666;">
                You will receive email updates about your order status. You can also track your orders from your account.
            </p>
            
            <div style="display: flex; gap: 1rem; justify-content: center;">
                <a href="my-orders.php" class="btn">
                    <i class="fas fa-box"></i> View My Orders
                </a>
                <a href="shop.php" class="btn btn-secondary">
                    <i class="fas fa-shopping-bag"></i> Continue Shopping
                </a>
            </div>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>