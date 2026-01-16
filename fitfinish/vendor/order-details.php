<?php
require_once '../includes/config.php';
requireVendor();

$page_title = "Order Details";
include '../includes/header.php';

$vendor_id = $_SESSION['user_id'];

// Check order ID
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header('Location: orders.php');
    exit();
}

$order_id = (int)$_GET['id'];

// Fetch order with verification
$sql = "SELECT o.*, u.full_name as customer_name, u.email as customer_email, u.phone as customer_phone 
        FROM orders o 
        JOIN users u ON o.customer_id = u.user_id 
        WHERE o.order_id = ? AND o.vendor_id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("ii", $order_id, $vendor_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    header('Location: orders.php');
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
        <a href="orders.php" class="btn btn-secondary">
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
            
            <!-- Right Column: Order Management -->
            <div>
                <!-- Status Update -->
                <div style="background: #f8f9fa; padding: 1.5rem; border-radius: 8px; margin-bottom: 1.5rem;">
    <h3>Update Order Status</h3>
    <form method="POST" action="update-order-status.php" style="margin-top: 1rem;">
        <input type="hidden" name="order_id" value="<?php echo $order['order_id']; ?>">
        <input type="hidden" name="source" value="order-details">
        
        <div class="form-group">
            <label>Status</label>
            <select name="status" class="form-control">
                <option value="placed" <?php echo $order['status'] == 'placed' ? 'selected' : ''; ?>>Placed</option>
                <option value="processing" <?php echo $order['status'] == 'processing' ? 'selected' : ''; ?>>Processing</option>
                <option value="shipped" <?php echo $order['status'] == 'shipped' ? 'selected' : ''; ?>>Shipped</option>
                <option value="delivered" <?php echo $order['status'] == 'delivered' ? 'selected' : ''; ?>>Delivered</option>
            </select>
        </div>
        
        <?php if ($order['status'] == 'processing' || $order['status'] == 'shipped'): ?>
            <div class="form-group">
                <label>Tracking Number</label>
                <input type="text" name="tracking_number" class="form-control" 
                       value="<?php echo htmlspecialchars($order['tracking_number'] ?? ''); ?>" 
                       placeholder="Enter tracking number">
            </div>
        <?php endif; ?>
        
        <button type="submit" class="btn" style="width: 100%; margin-top: 1rem;">
            Update Status
        </button>
    </form>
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
                
                <!-- Payment Info -->
                <div style="background: #f8f9fa; padding: 1.5rem; border-radius: 8px;">
                    <h3>Payment Information</h3>
                    <p><strong>Method:</strong> 
                        <?php echo $order['payment_method'] == 'cod' ? 'Cash on Delivery' : 'Credit/Debit Card'; ?>
                    </p>
                    <p><strong>Status:</strong> 
                        <span style="color: #27ae60;">Paid</span>
                    </p>
                    <p><strong>Order ID:</strong> #<?php echo $order['order_id']; ?></p>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>