<?php
require_once 'includes/config.php';
$page_title = "Shopping Cart";
include 'includes/header.php';

// Require login for cart
if (!isLoggedIn()) {
    $_SESSION['redirect_url'] = $_SERVER['REQUEST_URI'];
    header('Location: login.php');
    exit();
}

// Handle cart updates
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['update_cart'])) {
        foreach ($_POST['quantity'] as $cart_id => $quantity) {
            if ($quantity <= 0) {
                // Remove item
                $delete_sql = "DELETE FROM cart WHERE cart_id = ? AND user_id = ?";
                $stmt = $conn->prepare($delete_sql);
                $stmt->bind_param("ii", $cart_id, $_SESSION['user_id']);
                $stmt->execute();
            } else {
                // Update quantity
                $update_sql = "UPDATE cart SET quantity = ? WHERE cart_id = ? AND user_id = ?";
                $stmt = $conn->prepare($update_sql);
                $stmt->bind_param("iii", $quantity, $cart_id, $_SESSION['user_id']);
                $stmt->execute();
            }
        }
        $success = "Cart updated successfully!";
    } elseif (isset($_POST['remove_item'])) {
        $cart_id = (int)$_POST['cart_id'];
        $delete_sql = "DELETE FROM cart WHERE cart_id = ? AND user_id = ?";
        $stmt = $conn->prepare($delete_sql);
        $stmt->bind_param("ii", $cart_id, $_SESSION['user_id']);
        if ($stmt->execute()) {
            $success = "Item removed from cart!";
        }
    } elseif (isset($_POST['clear_cart'])) {
        $clear_sql = "DELETE FROM cart WHERE user_id = ?";
        $stmt = $conn->prepare($clear_sql);
        $stmt->bind_param("i", $_SESSION['user_id']);
        if ($stmt->execute()) {
            $success = "Cart cleared!";
        }
    }
}

// Fetch cart items
$sql = "SELECT c.cart_id, c.quantity, 
               p.product_id, p.title, p.price, p.stock_quantity,
               u.full_name as vendor_name,
               pi.image_path
        FROM cart c
        JOIN products p ON c.product_id = p.product_id
        JOIN users u ON p.vendor_id = u.user_id
        LEFT JOIN product_images pi ON p.product_id = pi.product_id AND pi.is_primary = 1
        WHERE c.user_id = ? AND p.is_active = 1
        ORDER BY c.added_at DESC";
        
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $_SESSION['user_id']);
$stmt->execute();
$cart_items = $stmt->get_result();

// Calculate totals
$subtotal = 0;
$item_count = 0;
?>

<div class="container">
    <h1>Shopping Cart</h1>
    
    <?php if (isset($success)): ?>
        <div class="alert alert-success"><?php echo $success; ?></div>
    <?php endif; ?>
    
    <?php if ($cart_items->num_rows === 0): ?>
        <div class="empty-cart" style="text-align: center; padding: 4rem; background: white; border-radius: 8px;">
            <h3>Your cart is empty</h3>
            <p>Add some products to get started!</p>
            <a href="shop.php" class="btn" style="margin-top: 1rem;">Continue Shopping</a>
        </div>
    <?php else: ?>
        <form method="POST" action="">
            <div class="cart-table" style="background: white; border-radius: 8px; overflow: hidden; box-shadow: 0 2px 4px rgba(0,0,0,0.1);">
                <table style="width: 100%; border-collapse: collapse;">
                    <thead>
                        <tr style="background: #f8f9fa;">
                            <th style="padding: 1rem; text-align: left;">Product</th>
                            <th style="padding: 1rem; text-align: center;">Price</th>
                            <th style="padding: 1rem; text-align: center;">Quantity</th>
                            <th style="padding: 1rem; text-align: center;">Total</th>
                            <th style="padding: 1rem; text-align: center;">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($item = $cart_items->fetch_assoc()): 
                            $item_total = $item['price'] * $item['quantity'];
                            $subtotal += $item_total;
                            $item_count += $item['quantity'];
                        ?>
                            <tr style="border-bottom: 1px solid #eee;">
                                <td style="padding: 1rem;">
                                    <div style="display: flex; align-items: center; gap: 1rem;">
                                        <?php if ($item['image_path']): ?>
                                            <img src="<?php echo SITE_URL; ?>/uploads/<?php echo $item['image_path']; ?>" 
                                                 alt="<?php echo $item['title']; ?>" 
                                                 style="width: 80px; height: 80px; object-fit: cover; border-radius: 4px;">
                                        <?php else: ?>
                                            <img src="<?php echo SITE_URL; ?>/assets/images/placeholder.jpg" 
                                                 alt="No image" 
                                                 style="width: 80px; height: 80px; object-fit: cover; border-radius: 4px;">
                                        <?php endif; ?>
                                        <div>
                                            <h4 style="margin-bottom: 0.25rem;">
                                                <a href="product-detail.php?id=<?php echo $item['product_id']; ?>">
                                                    <?php echo $item['title']; ?>
                                                </a>
                                            </h4>
                                            <div style="color: #7f8c8d; font-size: 0.9rem;">
                                                Sold by: <?php echo $item['vendor_name']; ?>
                                            </div>
                                            <?php if ($item['quantity'] > $item['stock_quantity']): ?>
                                                <div style="color: #e74c3c; font-size: 0.9rem; margin-top: 0.25rem;">
                                                    Only <?php echo $item['stock_quantity']; ?> available
                                                </div>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </td>
                                <td style="padding: 1rem; text-align: center;">
                                    $<?php echo number_format($item['price'], 2); ?>
                                </td>
                                <td style="padding: 1rem; text-align: center;">
                                    <input type="number" 
                                           name="quantity[<?php echo $item['cart_id']; ?>]" 
                                           value="<?php echo min($item['quantity'], $item['stock_quantity']); ?>" 
                                           min="1" 
                                           max="<?php echo $item['stock_quantity']; ?>" 
                                           style="width: 70px; padding: 0.5rem; text-align: center; border: 1px solid #ddd; border-radius: 4px;">
                                </td>
                                <td style="padding: 1rem; text-align: center; font-weight: bold;">
                                    $<?php echo number_format($item_total, 2); ?>
                                </td>
                                <td style="padding: 1rem; text-align: center;">
                                    <button type="submit" name="remove_item" value="1" class="btn btn-danger" style="padding: 0.5rem;">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                    <input type="hidden" name="cart_id" value="<?php echo $item['cart_id']; ?>">
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
            
            <!-- Cart Summary -->
            <div style="display: grid; grid-template-columns: 2fr 1fr; gap: 2rem; margin-top: 2rem;">
                <div>
                    <a href="shop.php" class="btn btn-secondary">
                        <i class="fas fa-arrow-left"></i> Continue Shopping
                    </a>
                    <button type="submit" name="clear_cart" class="btn btn-danger" onclick="return confirm('Clear entire cart?')">
                        <i class="fas fa-trash"></i> Clear Cart
                    </button>
                </div>
                
                <div style="background: white; padding: 1.5rem; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.1);">
                    <h3 style="margin-bottom: 1rem;">Cart Summary</h3>
                    
                    <div style="display: flex; justify-content: space-between; margin-bottom: 0.5rem;">
                        <span>Items (<?php echo $item_count; ?>):</span>
                        <span>$<?php echo number_format($subtotal, 2); ?></span>
                    </div>
                    
                    <div style="display: flex; justify-content: space-between; margin-bottom: 0.5rem;">
                        <span>Shipping:</span>
                        <span>Calculated at checkout</span>
                    </div>
                    
                    <div style="border-top: 1px solid #eee; margin: 1rem 0; padding-top: 1rem; font-weight: bold; font-size: 1.2rem; display: flex; justify-content: space-between;">
                        <span>Estimated Total:</span>
                        <span>$<?php echo number_format($subtotal, 2); ?></span>
                    </div>
                    
                    <div style="display: flex; gap: 1rem; margin-top: 1.5rem;">
                        <button type="submit" name="update_cart" class="btn btn-secondary">
                            Update Cart
                        </button>
                        
                        <a href="checkout.php" class="btn" style="flex: 1; text-align: center;">
                            Proceed to Checkout <i class="fas fa-arrow-right"></i>
                        </a>
                    </div>
                </div>
            </div>
        </form>
    <?php endif; ?>
</div>

<?php include 'includes/footer.php'; ?>