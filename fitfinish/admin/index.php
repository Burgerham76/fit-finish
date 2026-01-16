<?php
require_once '../includes/config.php';
requireAdmin(); // Only admins can access

$page_title = "Admin Dashboard";
include '../includes/header.php';

// Get stats
// Total users
$users_sql = "SELECT COUNT(*) as total FROM users";
$users_result = $conn->query($users_sql);
$total_users = $users_result->fetch_assoc()['total'];

// Total vendors
$vendors_sql = "SELECT COUNT(*) as total FROM users WHERE role = 'vendor'";
$vendors_result = $conn->query($vendors_sql);
$total_vendors = $vendors_result->fetch_assoc()['total'];

// Total orders
$orders_sql = "SELECT COUNT(*) as total FROM orders";
$orders_result = $conn->query($orders_sql);
$total_orders = $orders_result->fetch_assoc()['total'];

// Pending applications
$apps_sql = "SELECT COUNT(*) as total FROM vendor_applications WHERE status = 'pending'";
$apps_result = $conn->query($apps_sql);
$pending_apps = $apps_result->fetch_assoc()['total'];

// Today's orders
$today_sql = "SELECT COUNT(*) as total FROM orders WHERE DATE(created_at) = CURDATE()";
$today_result = $conn->query($today_sql);
$today_orders = $today_result->fetch_assoc()['total'];

// Recent orders
$recent_orders_sql = "SELECT o.*, u.full_name as customer_name, v.full_name as vendor_name 
                      FROM orders o 
                      JOIN users u ON o.customer_id = u.user_id 
                      JOIN users v ON o.vendor_id = v.user_id 
                      ORDER BY o.created_at DESC 
                      LIMIT 5";
$recent_orders = $conn->query($recent_orders_sql);

// Recent applications
$recent_apps_sql = "SELECT a.*, u.full_name as applicant_name, u.email 
                    FROM vendor_applications a 
                    JOIN users u ON a.user_id = u.user_id 
                    WHERE a.status = 'pending' 
                    ORDER BY a.applied_at DESC 
                    LIMIT 5";
$recent_apps = $conn->query($recent_apps_sql);
?>

<div class="container">
    <h1>Admin Dashboard</h1>
    <p style="color: #666; margin-bottom: 2rem;">Welcome, <?php echo $_SESSION['full_name']; ?>! Here's your site overview.</p>
    
    <!-- Stats Cards -->
    <div class="dashboard-stats">
        <div class="stat-card">
            <div class="stat-number"><?php echo $total_users; ?></div>
            <div class="stat-label">Total Users</div>
            <a href="manage-users.php" style="display: block; margin-top: 0.5rem; font-size: 0.9rem;">Manage Users →</a>
        </div>
        
        <div class="stat-card">
            <div class="stat-number"><?php echo $total_vendors; ?></div>
            <div class="stat-label">Vendors</div>
            <a href="manage-applications.php" style="display: block; margin-top: 0.5rem; font-size: 0.9rem;">View Applications →</a>
        </div>
        
        <div class="stat-card">
            <div class="stat-number"><?php echo $total_orders; ?></div>
            <div class="stat-label">Total Orders</div>
            <a href="manage-orders.php" style="display: block; margin-top: 0.5rem; font-size: 0.9rem;">View Orders →</a>
        </div>
        
        <div class="stat-card">
            <div class="stat-number"><?php echo $pending_apps; ?></div>
            <div class="stat-label">Pending Apps</div>
            <a href="manage-applications.php" style="display: block; margin-top: 0.5rem; font-size: 0.9rem;">Review Now →</a>
        </div>
        
        <div class="stat-card">
            <div class="stat-number"><?php echo $today_orders; ?></div>
            <div class="stat-label">Today's Orders</div>
            <div style="margin-top: 0.5rem; font-size: 0.9rem; color: #666;">Last 24 hours</div>
        </div>
    </div>
    
    <div style="display: grid; grid-template-columns: 2fr 1fr; gap: 2rem; margin-top: 2rem;">
        <!-- Left Column: Recent Orders & Applications -->
        <div>
            <!-- Recent Orders -->
            <div style="background: white; padding: 1.5rem; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); margin-bottom: 1.5rem;">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1rem;">
                    <h3>Recent Orders</h3>
                    <a href="manage-orders.php" class="btn btn-secondary" style="padding: 0.5rem 1rem;">View All</a>
                </div>
                
                <?php if ($recent_orders->num_rows > 0): ?>
                    <table style="width: 100%;">
                        <thead>
                            <tr style="border-bottom: 1px solid #eee;">
                                <th style="padding: 0.75rem; text-align: left;">Order #</th>
                                <th style="padding: 0.75rem; text-align: left;">Customer</th>
                                <th style="padding: 0.75rem; text-align: left;">Vendor</th>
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
                                    <td style="padding: 0.75rem;"><?php echo $order['vendor_name']; ?></td>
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
            
            <!-- Pending Applications -->
            <div style="background: white; padding: 1.5rem; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.1);">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1rem;">
                    <h3>Pending Applications</h3>
                    <a href="manage-applications.php" class="btn btn-secondary" style="padding: 0.5rem 1rem;">View All</a>
                </div>
                
                <?php if ($recent_apps->num_rows > 0): ?>
                    <table style="width: 100%;">
                        <thead>
                            <tr style="border-bottom: 1px solid #eee;">
                                <th style="padding: 0.75rem; text-align: left;">Applicant</th>
                                <th style="padding: 0.75rem; text-align: left;">Business</th>
                                <th style="padding: 0.75rem; text-align: left;">Applied</th>
                                <th style="padding: 0.75rem; text-align: center;">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($app = $recent_apps->fetch_assoc()): ?>
                                <tr style="border-bottom: 1px solid #f8f9fa;">
                                    <td style="padding: 0.75rem;">
                                        <?php echo $app['applicant_name']; ?><br>
                                        <small style="color: #666;"><?php echo $app['email']; ?></small>
                                    </td>
                                    <td style="padding: 0.75rem;"><?php echo $app['business_name']; ?></td>
                                    <td style="padding: 0.75rem;">
                                        <?php echo date('M j, Y', strtotime($app['applied_at'])); ?>
                                    </td>
                                    <td style="padding: 0.75rem; text-align: center;">
                                        <a href="manage-applications.php?review=<?php echo $app['application_id']; ?>" 
                                           class="btn" style="padding: 0.25rem 0.5rem; font-size: 0.9rem;">
                                            Review
                                        </a>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                <?php else: ?>
                    <p style="text-align: center; padding: 2rem; color: #666;">No pending applications.</p>
                <?php endif; ?>
            </div>
        </div>
        
        <!-- Right Column: Quick Actions -->
        <div>
            <!-- Quick Actions -->
            <div style="background: white; padding: 1.5rem; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); margin-bottom: 1.5rem;">
                <h3>Quick Actions</h3>
                <div style="display: flex; flex-direction: column; gap: 0.75rem; margin-top: 1rem;">
                    <a href="manage-applications.php" class="btn">
                        <i class="fas fa-user-check"></i> Review Applications
                    </a>
                    <a href="manage-products.php" class="btn btn-secondary">
                        <i class="fas fa-box"></i> Manage Products
                    </a>
                    <a href="manage-orders.php" class="btn btn-secondary">
                        <i class="fas fa-shopping-cart"></i> Manage Orders
                    </a>
                    <a href="manage-users.php" class="btn btn-secondary">
                        <i class="fas fa-users"></i> Manage Users
                    </a>
                </div>
            </div>
            
            <!-- System Info -->
            <div style="background: #f8f9fa; padding: 1.5rem; border-radius: 8px;">
                <h3>System Information</h3>
                <div style="margin-top: 1rem;">
                    <p><strong>PHP Version:</strong> <?php echo phpversion(); ?></p>
                    <p><strong>MySQL Version:</strong> <?php echo $conn->server_info; ?></p>
                    <p><strong>Server Time:</strong> <?php echo date('Y-m-d H:i:s'); ?></p>
                    <p><strong>Site URL:</strong> <?php echo SITE_URL; ?></p>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>