<?php
require_once 'includes/config.php';
$page_title = "Checkout";
include 'includes/header.php';

// Require login
if (!isLoggedIn()) {
    $_SESSION['redirect_url'] = $_SERVER['REQUEST_URI'];
    header('Location: login.php');
    exit();
}

// Check if cart has items
$cart_sql = "SELECT COUNT(*) as count FROM cart WHERE user_id = ?";
$stmt = $conn->prepare($cart_sql);
$stmt->bind_param("i", $_SESSION['user_id']);
$stmt->execute();
$result = $stmt->get_result();
$cart_count = $result->fetch_assoc()['count'];

if ($cart_count == 0) {
    header('Location: cart.php');
    exit();
}

// Fetch user details
$user_sql = "SELECT full_name, email, phone, address FROM users WHERE user_id = ?";
$stmt = $conn->prepare($user_sql);
$stmt->bind_param("i", $_SESSION['user_id']);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();

// Fetch cart items grouped by vendor
$cart_items_sql = "SELECT c.cart_id, c.quantity, 
                          p.product_id, p.title, p.price, p.stock_quantity, p.vendor_id,
                          u.full_name as vendor_name
                   FROM cart c
                   JOIN products p ON c.product_id = p.product_id
                   JOIN users u ON p.vendor_id = u.user_id
                   WHERE c.user_id = ? AND p.is_active = 1
                   ORDER BY p.vendor_id";
$stmt = $conn->prepare($cart_items_sql);
$stmt->bind_param("i", $_SESSION['user_id']);
$stmt->execute();
$cart_items = $stmt->get_result();

// Group items by vendor
$vendor_items = [];
$subtotal = 0;
while ($item = $cart_items->fetch_assoc()) {
    $vendor_id = $item['vendor_id'];
    if (!isset($vendor_items[$vendor_id])) {
        $vendor_items[$vendor_id] = [
            'vendor_name' => $item['vendor_name'],
            'items' => [],
            'vendor_total' => 0
        ];
    }
    $item_total = $item['price'] * $item['quantity'];
    $vendor_items[$vendor_id]['items'][] = $item;
    $vendor_items[$vendor_id]['vendor_total'] += $item_total;
    $subtotal += $item_total;
}

// Handle checkout submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $full_name = sanitize($_POST['full_name']);
    $phone = sanitize($_POST['phone']);
    $address = sanitize($_POST['address']);
    $payment_method = sanitize($_POST['payment_method']);
    
    // Validate
    if (empty($full_name) || empty($phone) || empty($address)) {
        $error = "Please fill all required fields.";
    } else {
        // Process checkout for each vendor
        $order_ids = [];
        
        foreach ($vendor_items as $vendor_id => $vendor_data) {
            // Create order for this vendor
            $order_sql = "INSERT INTO orders (customer_id, vendor_id, total_amount, shipping_address, customer_phone, payment_method, status) VALUES (?, ?, ?, ?, ?, ?, 'placed')";
            $stmt = $conn->prepare($order_sql);
            $stmt->bind_param("iidsss", $_SESSION['user_id'], $vendor_id, $vendor_data['vendor_total'], $address, $phone, $payment_method);
            
            if ($stmt->execute()) {
                $order_id = $stmt->insert_id;
                $order_ids[] = $order_id;
                
                // Add order items
                foreach ($vendor_data['items'] as $item) {
                    $order_item_sql = "INSERT INTO order_items (order_id, product_id, quantity, price_at_time) VALUES (?, ?, ?, ?)";
                    $stmt2 = $conn->prepare($order_item_sql);
                    $stmt2->bind_param("iiid", $order_id, $item['product_id'], $item['quantity'], $item['price']);
                    $stmt2->execute();
                    
                    // Update product stock
                    $update_stock_sql = "UPDATE products SET stock_quantity = stock_quantity - ? WHERE product_id = ?";
                    $stmt3 = $conn->prepare($update_stock_sql);
                    $stmt3->bind_param("ii", $item['quantity'], $item['product_id']);
                    $stmt3->execute();
                }
            }
        }
        
        // Clear cart
        $clear_cart_sql = "DELETE FROM cart WHERE user_id = ?";
        $stmt = $conn->prepare($clear_cart_sql);
        $stmt->bind_param("i", $_SESSION['user_id']);
        $stmt->execute();
        
        // Store order IDs in session for confirmation page
        $_SESSION['order_ids'] = $order_ids;
        
        // Redirect to confirmation
        header('Location: order-confirmation.php');
        exit();
    }
}
?>

<div class="container">
    <h1>Checkout</h1>
    
    <?php if (isset($error)): ?>
        <div class="alert alert-danger"><?php echo $error; ?></div>
    <?php endif; ?>
    
    <div style="display: grid; grid-template-columns: 2fr 1fr; gap: 2rem;">
        <!-- Left Column: Shipping Info -->
        <div>
            <div style="background: white; padding: 1.5rem; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); margin-bottom: 1.5rem;">
                <h2>Shipping Information</h2>
                <form method="POST" action="">
                    <div class="form-group">
                        <label>Full Name *</label>
                        <input type="text" name="full_name" class="form-control" value="<?php echo htmlspecialchars($user['full_name'] ?? ''); ?>" required>
                    </div>
                    
                    <div class="form-group">
                        <label>Phone Number *</label>
                        <input type="tel" name="phone" class="form-control" value="<?php echo htmlspecialchars($user['phone'] ?? ''); ?>" required>
                    </div>
                    
                    <div class="form-group">
                        <label>Shipping Address *</label>
                        <textarea name="address" class="form-control" rows="4" required><?php echo htmlspecialchars($user['address'] ?? ''); ?></textarea>
                    </div>
                    
                    <div class="form-group">
                        <label>Payment Method *</label>
                        <select name="payment_method" class="form-control" required>
                            <option value="cod">Cash on Delivery</option>
                            <option value="card">Credit/Debit Card</option>
                        </select>
                    </div>
            </div>
            
            <!-- Order Summary by Vendor -->
            <div style="background: white; padding: 1.5rem; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.1);">
                <h2>Order Summary</h2>
                <?php foreach ($vendor_items as $vendor_id => $vendor_data): ?>
                    <div style="margin-bottom: 1.5rem; padding-bottom: 1rem; border-bottom: 1px solid #eee;">
                        <h3 style="color: #3498db;"><?php echo $vendor_data['vendor_name']; ?></h3>
                        <table style="width: 100%; margin-top: 0.5rem;">
                            <?php foreach ($vendor_data['items'] as $item): ?>
                                <tr>
                                    <td style="padding: 0.5rem 0;"><?php echo $item['title']; ?> × <?php echo $item['quantity']; ?></td>
                                    <td style="text-align: right; padding: 0.5rem 0;">
                                        $<?php echo number_format($item['price'] * $item['quantity'], 2); ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                            <tr style="font-weight: bold; border-top: 1px solid #eee;">
                                <td style="padding: 0.5rem 0;">Vendor Total:</td>
                                <td style="text-align: right; padding: 0.5rem 0;">
                                    $<?php echo number_format($vendor_data['vendor_total'], 2); ?>
                                </td>
                            </tr>
                        </table>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
        
        <!-- Right Column: Order Total & Place Order -->
        <div>
            <div style="background: white; padding: 1.5rem; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); position: sticky; top: 100px;">
                <h2>Order Total</h2>
                
                <div style="margin: 1rem 0;">
                    <div style="display: flex; justify-content: space-between; margin-bottom: 0.5rem;">
                        <span>Subtotal:</span>
                        <span>$<?php echo number_format($subtotal, 2); ?></span>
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
                        <span>$<?php echo number_format($subtotal, 2); ?></span>
                    </div>
                </div>
                
                <button type="submit" class="btn" style="width: 100%; padding: 1rem; font-size: 1.1rem;">
                    Place Order
                </button>
                
                <p style="margin-top: 1rem; font-size: 0.9rem; color: #666; text-align: center;">
                    By placing your order, you agree to our Terms & Conditions
                </p>
                </form>
            </div>
            
            <!-- Help Section -->
            <div style="background: white; padding: 1.5rem; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); margin-top: 1.5rem;">
                <h3>Need Help?</h3>
                <p style="margin-top: 0.5rem;">Contact our support team:</p>
                <p><i class="fas fa-envelope"></i> support@fitandfinish.com</p>
                <p><i class="fas fa-phone"></i> (123) 456-7890</p>
            </div>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>