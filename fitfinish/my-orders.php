<?php
require_once 'includes/config.php';
$page_title = "My Orders";
include 'includes/header.php';

// Require login
if (!isLoggedIn()) {
    header('Location: login.php');
    exit();
}

// Fetch customer orders
$sql = "SELECT o.*, u.full_name as vendor_name 
        FROM orders o 
        JOIN users u ON o.vendor_id = u.user_id 
        WHERE o.customer_id = ? 
        ORDER BY o.created_at DESC";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $_SESSION['user_id']);
$stmt->execute();
$orders = $stmt->get_result();
?>

<div class="container">
    <h1>My Orders</h1>
    
    <?php if ($orders->num_rows === 0): ?>
        <div style="text-align: center; padding: 4rem; background: white; border-radius: 8px;">
            <h3>No orders yet</h3>
            <p>Start shopping to see your orders here!</p>
            <a href="shop.php" class="btn" style="margin-top: 1rem;">Browse Products</a>
        </div>
    <?php else: ?>
        <div class="orders-list">
            <?php while ($order = $orders->fetch_assoc()): ?>
                <div style="background: white; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); margin-bottom: 1.5rem; overflow: hidden;">
                    <!-- Order Header -->
                    <div style="display: flex; justify-content: space-between; align-items: center; padding: 1rem 1.5rem; background: #f8f9fa; border-bottom: 1px solid #eee;">
                        <div>
                            <strong>Order #<?php echo $order['order_id']; ?></strong>
                            <span style="margin-left: 1rem; color: #666;">
                                <?php echo date('M j, Y', strtotime($order['created_at'])); ?>
                            </span>
                        </div>
                        <div>
                            <span style="font-weight: bold; color: #e74c3c;">
                                $<?php echo number_format($order['total_amount'], 2); ?>
                            </span>
                            <span style="margin-left: 1rem; padding: 0.25rem 0.75rem; background: #e8f4ff; color: #3498db; border-radius: 4px; font-size: 0.9rem;">
                                <?php echo ucfirst($order['status']); ?>
                            </span>
                        </div>
                    </div>
                    
                    <!-- Order Details -->
                    <div style="padding: 1.5rem;">
                        <div style="display: grid; grid-template-columns: 2fr 1fr 1fr; gap: 1.5rem;">
                            <div>
                                <h4>Vendor</h4>
                                <p><?php echo $order['vendor_name']; ?></p>
                            </div>
                            
                            <div>
                                <h4>Payment Method</h4>
                                <p><?php echo $order['payment_method'] == 'cod' ? 'Cash on Delivery' : 'Credit/Debit Card'; ?></p>
                            </div>
                            
                            <div>
                                <h4>Shipping Address</h4>
                                <p style="color: #666; font-size: 0.9rem;">
                                    <?php echo substr($order['shipping_address'], 0, 50); ?>...
                                </p>
                            </div>
                        </div>
                        
                        <!-- Order Actions -->
                        <div style="display: flex; justify-content: flex-end; gap: 1rem; margin-top: 1.5rem;">
                            <a href="order-details.php?id=<?php echo $order['order_id']; ?>" class="btn btn-secondary" style="padding: 0.5rem 1rem;">
                                <i class="fas fa-eye"></i> View Details
                            </a>
                        </div>
                    </div>
                </div>
            <?php endwhile; ?>
        </div>
    <?php endif; ?>
</div>

<?php include 'includes/footer.php'; ?>