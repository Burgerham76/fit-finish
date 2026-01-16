<?php
require_once '../includes/config.php';
requireAdmin();

$page_title = "Order Details";
include '../includes/header.php';

// Check order ID
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header('Location: manage-orders.php');
    exit();
}

$order_id = (int)$_GET['id'];

// Fetch order
$sql = "SELECT o.*, c.full_name as customer_name, c.email as customer_email, c.phone as customer_phone,
               v.full_name as vendor_name, v.email as vendor_email
        FROM orders o 
        JOIN users c ON o.customer_id = c.user_id 
        JOIN users v ON o.vendor_id = v.user_id 
        WHERE o.order_id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $order_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    header('Location: manage-orders.php');
    exit();
}

$order = $result->fetch_assoc();

// Fetch order items
$items_sql = "SELECT oi.*, p.title, p.product_id 
              FROM order_items oi 
              JOIN products p ON oi.product_id = p.product_id 
              WHERE oi.order_id = ?";
$items_stmt = $conn->prepare($items_sql);
$items_stmt->bind_param("i", $order_id);
$items_stmt->execute();
$items_result = $items_stmt->get_result();
?>

<div class="container">
    <div style="margin-bottom: 1.5rem;">
        <a href="manage-orders.php" class="btn btn-secondary">
            <i class="fas fa-arrow-left"></i> Back to Orders
        </a>
    </div>
    
    <div style="background: white; padding: 2rem; border-radius: 8px; box-shadow: 0 4px 6px rgba(0,0,0,0.1);">
        <!-- Order Header -->
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 2rem; padding-bottom: 1rem; border-bottom: 1px solid #eee;">
            <div>
                <h1>Order #<?php echo $order['order_id']; ?></h1>
                <p style="color: #666;">
                    Placed on <?php echo date('F j, Y, g:i a', strtotime($order['created_at'])); ?>
                </p>
            </div>
            <div style="text-align: right;">
                <div style="font-size: 1.5rem; font-weight: bold; color: #e74c3c;">
                    $<?php echo number_format($order['total_amount'], 2); ?>
                </div>
                <div style="margin-top: 0.5rem;">
                    <span style="padding: 0.5rem 1rem; background: #e8f4ff; color: #3498db; border-radius: 4px;">
                        <?php echo ucfirst($order['status']); ?>
                    </span>
                </div>
            </div>
        </div>
        
        <div style="display: grid; grid-template-columns: 2fr 1fr; gap: 2rem;">
            <!-- Left Column: Items & Customer Info -->
            <div>
                <!-- Order Items -->
                <div style="margin-bottom: 2rem;">
                    <h3>Order Items</h3>
                    <table style="width: 100%; border-collapse: collapse; margin-top: 1rem;">
                        <thead>
                            <tr style="background: #f8f9fa;">
                                <th style="padding: 0.75rem; text-align: left;">Product</th>
                                <th style="padding: 0.75rem; text-align: center;">Quantity</th>
                                <th style="padding: 0.75rem; text-align: right;">Price</th>
                                <th style="padding: 0.75rem; text-align: right;">Total</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($item = $items_result->fetch_assoc()): ?>
                                <tr style="border-bottom: 1px solid #eee;">
                                    <td style="padding: 0.75rem;">
                                        <a href="../product-detail.php?id=<?php echo $item['product_id']; ?>" style="color: #3498db;">
                                            <?php echo $item['title']; ?>
                                        </a>
                                    </td>
                                    <td style="padding: 0.75rem; text-align: center;"><?php echo $item['quantity']; ?></td>
                                    <td style="padding: 0.75rem; text-align: right;">$<?php echo number_format($item['price_at_time'], 2); ?></td>
                                    <td style="padding: 0.75rem; text-align: right; font-weight: bold;">
                                        $<?php echo number_format($item['price_at_time'] * $item['quantity'], 2); ?>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        </tbody>
                        <tfoot>
                            <tr>
                                <td colspan="3" style="padding: 0.75rem; text-align: right; font-weight: bold;">Total:</td>
                                <td style="padding: 0.75rem; text-align: right; font-weight: bold; font-size: 1.1rem;">
                                    $<?php echo number_format($order['total_amount'], 2); ?>
                                </td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
                
                <!-- Customer Information -->
                <div>
                    <h3>Customer Information</h3>
                    <div style="background: #f8f9fa; padding: 1.5rem; border-radius: 4px; margin-top: 1rem;">
                        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem;">
                            <div>
                                <p><strong>Name:</strong> <?php echo htmlspecialchars($order['customer_name']); ?></p>
                                <p><strong>Email:</strong> <?php echo htmlspecialchars($order['customer_email']); ?></p>
                                <p><strong>Phone:</strong> <?php echo htmlspecialchars($order['customer_phone']); ?></p>
                            </div>
                            <div>
                                <p><strong>Shipping Address:</strong></p>
                                <p><?php echo nl2br(htmlspecialchars($order['shipping_address'])); ?></p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Right Column: Vendor Info & Order Details -->
            <div>
                <!-- Vendor Information -->
                <div style="background: #f8f9fa; padding: 1.5rem; border-radius: 8px; margin-bottom: 1.5rem;">
                    <h3>Vendor Information</h3>
                    <p><strong>Name:</strong> <?php echo htmlspecialchars($order['vendor_name']); ?></p>
                    <p><strong>Email:</strong> <?php echo htmlspecialchars($order['vendor_email']); ?></p>
                    <p><strong>Vendor ID:</strong> <?php echo $order['vendor_id']; ?></p>
                    <a href="manage-users.php?search=<?php echo urlencode($order['vendor_name']); ?>" class="btn btn-secondary" style="margin-top: 1rem; width: 100%;">
                        View Vendor Profile
                    </a>
                </div>
                
                <!-- Order Summary -->
                <div style="background: white; padding: 1.5rem; border-radius: 8px; border: 1px solid #eee; margin-bottom: 1.5rem;">
                    <h3>Order Summary</h3>
                    
                    <div style="margin-top: 1rem;">
                        <div style="display: flex; justify-content: space-between; margin-bottom: 0.5rem;">
                            <span>Subtotal:</span>
                            <span>$<?php echo number_format($order['total_amount'], 2); ?></span>
                        </div>
                        
                        <div style="display: flex; justify-content: space-between; margin-bottom: 0.5rem;">
                            <span>Shipping:</span>
                            <span>Free</span>
                        </div>
                        
                        <div style="display: flex; justify-content: space-between; margin-bottom: 0.5rem;">
                            <span>Tax:</span>
                            <span>$0.00</span>
                        </div>
                        
                        <div style="border-top: 1px solid #eee; margin: 1rem 0; padding-top: 1rem; font-size: 1.2rem; font-weight: bold; display: flex; justify-content: space-between;">
                            <span>Total:</span>
                            <span>$<?php echo number_format($order['total_amount'], 2); ?></span>
                        </div>
                    </div>
                </div>
                
                <!-- Payment & Shipping Info -->
                <div style="background: #f8f9fa; padding: 1.5rem; border-radius: 8px;">
                    <h3>Payment & Shipping</h3>
                    <p><strong>Payment Method:</strong> 
                        <?php echo $order['payment_method'] == 'cod' ? 'Cash on Delivery' : 'Credit/Debit Card'; ?>
                    </p>
                    <p><strong>Order Status:</strong> <?php echo ucfirst($order['status']); ?></p>
                    
                    <?php if (!empty($order['tracking_number'])): ?>
                        <p><strong>Tracking Number:</strong> <?php echo $order['tracking_number']; ?></p>
                    <?php endif; ?>
                    
                    <p><strong>Customer Phone:</strong> <?php echo $order['customer_phone']; ?></p>
                </div>
            </div>
        </div>
        
        <!-- Admin Actions -->
        <div style="margin-top: 2rem; padding-top: 1rem; border-top: 1px solid #eee; text-align: center;">
            <a href="manage-orders.php?action=delete&id=<?php echo $order['order_id']; ?>" 
               class="btn btn-danger"
               onclick="return confirm('Delete this order? This action cannot be undone.')">
                <i class="fas fa-trash"></i> Delete Order
            </a>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>