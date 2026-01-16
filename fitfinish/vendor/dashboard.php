<?php
require_once '../includes/config.php';
requireVendor(); // Only vendors can access

$page_title = "Vendor Dashboard";
include '../includes/header.php';

// Get vendor stats
$vendor_id = $_SESSION['user_id'];

// Total products
$products_sql = "SELECT COUNT(*) as total FROM products WHERE vendor_id = ? AND is_active = 1";
$stmt = $conn->prepare($products_sql);
$stmt->bind_param("i", $vendor_id);
$stmt->execute();
$products_result = $stmt->get_result();
$total_products = $products_result->fetch_assoc()['total'];

// Total orders
$orders_sql = "SELECT COUNT(*) as total FROM orders WHERE vendor_id = ?";
$stmt = $conn->prepare($orders_sql);
$stmt->bind_param("i", $vendor_id);
$stmt->execute();
$orders_result = $stmt->get_result();
$total_orders = $orders_result->fetch_assoc()['total'];

// Pending orders
$pending_sql = "SELECT COUNT(*) as total FROM orders WHERE vendor_id = ? AND status = 'placed'";
$stmt = $conn->prepare($pending_sql);
$stmt->bind_param("i", $vendor_id);
$stmt->execute();
$pending_result = $stmt->get_result();
$pending_orders = $pending_result->fetch_assoc()['total'];

// Total revenue
$revenue_sql = "SELECT SUM(total_amount) as total FROM orders WHERE vendor_id = ? AND status != 'cancelled'";
$stmt = $conn->prepare($revenue_sql);
$stmt->bind_param("i", $vendor_id);
$stmt->execute();
$revenue_result = $stmt->get_result();
$total_revenue = $revenue_result->fetch_assoc()['total'] ?? 0;

// Recent orders
$recent_orders_sql = "SELECT o.*, u.full_name as customer_name 
                      FROM orders o 
                      JOIN users u ON o.customer_id = u.user_id 
                      WHERE o.vendor_id = ? 
                      ORDER BY o.created_at DESC 
                      LIMIT 5";
$stmt = $conn->prepare($recent_orders_sql);
$stmt->bind_param("i", $vendor_id);
$stmt->execute();
$recent_orders = $stmt->get_result();

// Low stock products
$low_stock_sql = "SELECT * FROM products WHERE vendor_id = ? AND stock_quantity <= 5 AND is_active = 1 LIMIT 5";
$stmt = $conn->prepare($low_stock_sql);
$stmt->bind_param("i", $vendor_id);
$stmt->execute();
$low_stock = $stmt->get_result();
?>

<div class="container">
    <h1>Vendor Dashboard</h1>
    <p style="color: #666; margin-bottom: 2rem;">Welcome back, <?php echo $_SESSION['full_name']; ?>! Here's your business overview.</p>
    
    <!-- Stats Cards -->
    <div class="dashboard-stats">
        <div class="stat-card">
            <div class="stat-number"><?php echo $total_products; ?></div>
            <div class="stat-label">Total Products</div>
            <a href="products.php" style="display: block; margin-top: 0.5rem; font-size: 0.9rem;">Manage Products →</a>
        </div>
        
        <div class="stat-card">
            <div class="stat-number"><?php echo $total_orders; ?></div>
            <div class="stat-label">Total Orders</div>
            <a href="orders.php" style="display: block; margin-top: 0.5rem; font-size: 0.9rem;">View All Orders →</a>
        </div>
        
        <div class="stat-card">
            <div class="stat-number"><?php echo $pending_orders; ?></div>
            <div class="stat-label">Pending Orders</div>
            <a href="orders.php?status=placed" style="display: block; margin-top: 0.5rem; font-size: 0.9rem;">Process Now →</a>
        </div>
        
        <div class="stat-card">
            <div class="stat-number">$<?php echo number_format($total_revenue, 2); ?></div>
            <div class="stat-label">Total Revenue</div>
            <div style="margin-top: 0.5rem; font-size: 0.9rem; color: #666;">Lifetime earnings</div>
        </div>
    </div>
    
    <div style="display: grid; grid-template-columns: 2fr 1fr; gap: 2rem; margin-top: 2rem;">
        <!-- Left Column: Recent Orders -->
        <div>
            <div style="background: white; padding: 1.5rem; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.1);">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1rem;">
                    <h3>Recent Orders</h3>
                    <a href="orders.php" class="btn btn-secondary" style="padding: 0.5rem 1rem;">View All</a>
                </div>
                
                <?php if ($recent_orders->num_rows > 0): ?>
                    <table style="width: 100%;">
                        <thead>
                            <tr style="border-bottom: 1px solid #eee;">
                                <th style="padding: 0.75rem; text-align: left;">Order #</th>
                                <th style="padding: 0.75rem; text-align: left;">Customer</th>
                                <th style="padding: 0.75rem; text-align: right;">Amount</th>
                                <th style="padding: 0.75rem; text-align: center;">Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($order = $recent_orders->fetch_assoc()): ?>
                                <tr style="border-bottom: 1px solid #f8f9fa;">
                                    <td style="padding: 0.75rem;">
                                        <a href="order-details.php?id=<?php echo $order['order_id']; ?>" style="color: #3498db;">
                                            #<?php echo $order['order_id']; ?>
                                        </a>
                                    </td>
                                    <td style="padding: 0.75rem;"><?php echo $order['customer_name']; ?></td>
                                    <td style="padding: 0.75rem; text-align: right;">$<?php echo number_format($order['total_amount'], 2); ?></td>
                                    <td style="padding: 0.75rem; text-align: center;">
                                        <span style="padding: 0.25rem 0.5rem; background: #e8f4ff; color: #3498db; border-radius: 4px; font-size: 0.9rem;">
                                            <?php echo ucfirst($order['status']); ?>
                                        </span>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                <?php else: ?>
                    <p style="text-align: center; padding: 2rem; color: #666;">No orders yet.</p>
                <?php endif; ?>
            </div>
        </div>
        
        <!-- Right Column: Quick Actions & Low Stock -->
        <div>
            <!-- Quick Actions -->
            <div style="background: white; padding: 1.5rem; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); margin-bottom: 1.5rem;">
                <h3>Quick Actions</h3>
                <div style="display: flex; flex-direction: column; gap: 0.75rem; margin-top: 1rem;">
                    <a href="add-product.php" class="btn">
                        <i class="fas fa-plus"></i> Add New Product
                    </a>
                    <a href="products.php" class="btn btn-secondary">
                        <i class="fas fa-edit"></i> Manage Products
                    </a>
                    <a href="orders.php" class="btn btn-secondary">
                        <i class="fas fa-box"></i> Manage Orders
                    </a>
                </div>
            </div>
            
            <!-- Low Stock Alert -->
            <?php if ($low_stock->num_rows > 0): ?>
                <div style="background: #fff8e1; padding: 1.5rem; border-radius: 8px; border: 1px solid #ffd54f;">
                    <h3><i class="fas fa-exclamation-triangle" style="color: #ff9800;"></i> Low Stock Alert</h3>
                    <p style="color: #666; margin: 0.5rem 0;">These products are running low:</p>
                    <ul style="margin-top: 1rem;">
                        <?php while ($product = $low_stock->fetch_assoc()): ?>
                            <li style="margin-bottom: 0.5rem;">
                                <a href="edit-product.php?id=<?php echo $product['product_id']; ?>" style="color: #3498db;">
                                    <?php echo $product['title']; ?>
                                </a>
                                <span style="color: #e74c3c; font-weight: bold;"> (<?php echo $product['stock_quantity']; ?> left)</span>
                            </li>
                        <?php endwhile; ?>
                    </ul>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>