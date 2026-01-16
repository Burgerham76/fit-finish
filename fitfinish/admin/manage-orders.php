<?php
require_once '../includes/config.php';
requireAdmin();

$page_title = "Manage Orders";
include '../includes/header.php';

$message = '';

// Handle order actions
if (isset($_GET['action']) && isset($_GET['id'])) {
    $action = $_GET['action'];
    $order_id = (int)$_GET['id'];
    
    if ($action == 'delete') {
        // Delete order (cascade will delete order_items)
        $sql = "DELETE FROM orders WHERE order_id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("i", $order_id);
        
        if ($stmt->execute()) {
            $message = '<div class="alert alert-success">Order deleted successfully.</div>';
        }
    }
}

// Get filter parameters
$status_filter = $_GET['status'] ?? '';
$vendor_filter = $_GET['vendor'] ?? '';
$date_from = $_GET['date_from'] ?? '';
$date_to = $_GET['date_to'] ?? '';
$search = $_GET['search'] ?? '';

// Build query
$sql = "SELECT o.*, c.full_name as customer_name, v.full_name as vendor_name 
        FROM orders o 
        JOIN users c ON o.customer_id = c.user_id 
        JOIN users v ON o.vendor_id = v.user_id 
        WHERE 1=1";
        
$params = [];
$types = "";

if (!empty($status_filter)) {
    $sql .= " AND o.status = ?";
    $params[] = $status_filter;
    $types .= "s";
}

if (!empty($vendor_filter)) {
    $sql .= " AND o.vendor_id = ?";
    $params[] = $vendor_filter;
    $types .= "i";
}

if (!empty($date_from)) {
    $sql .= " AND DATE(o.created_at) >= ?";
    $params[] = $date_from;
    $types .= "s";
}

if (!empty($date_to)) {
    $sql .= " AND DATE(o.created_at) <= ?";
    $params[] = $date_to;
    $types .= "s";
}

if (!empty($search)) {
    if (is_numeric($search)) {
        $sql .= " AND o.order_id = ?";
        $params[] = $search;
        $types .= "i";
    } else {
        $sql .= " AND (c.full_name LIKE ? OR c.email LIKE ? OR v.full_name LIKE ?)";
        $search_term = "%$search%";
        $params[] = $search_term;
        $params[] = $search_term;
        $params[] = $search_term;
        $types .= "sss";
    }
}

$sql .= " ORDER BY o.created_at DESC";

// Execute query
if (!empty($params)) {
    $stmt = $conn->prepare($sql);
    $stmt->bind_param($types, ...$params);
    $stmt->execute();
    $orders = $stmt->get_result();
} else {
    $orders = $conn->query($sql);
}

// Get vendors for filter
$vendors_sql = "SELECT user_id, full_name FROM users WHERE role = 'vendor' ORDER BY full_name";
$vendors = $conn->query($vendors_sql);
?>

<div class="container">
    <h1>Manage Orders</h1>
    
    <?php echo $message; ?>
    
    <!-- Filters -->
    <div style="background: white; padding: 1.5rem; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); margin-bottom: 2rem;">
        <form method="GET" action="">
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 1rem; margin-bottom: 1rem;">
                <div class="form-group">
                    <label>Status</label>
                    <select name="status" class="form-control">
                        <option value="">All Statuses</option>
                        <option value="placed" <?php echo $status_filter == 'placed' ? 'selected' : ''; ?>>Placed</option>
                        <option value="processing" <?php echo $status_filter == 'processing' ? 'selected' : ''; ?>>Processing</option>
                        <option value="shipped" <?php echo $status_filter == 'shipped' ? 'selected' : ''; ?>>Shipped</option>
                        <option value="delivered" <?php echo $status_filter == 'delivered' ? 'selected' : ''; ?>>Delivered</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <label>Vendor</label>
                    <select name="vendor" class="form-control">
                        <option value="">All Vendors</option>
                        <?php while ($vendor = $vendors->fetch_assoc()): ?>
                            <option value="<?php echo $vendor['user_id']; ?>" <?php echo $vendor_filter == $vendor['user_id'] ? 'selected' : ''; ?>>
                                <?php echo $vendor['full_name']; ?>
                            </option>
                        <?php endwhile; ?>
                    </select>
                </div>
                
                <div class="form-group">
                    <label>Date From</label>
                    <input type="date" name="date_from" class="form-control" value="<?php echo $date_from; ?>">
                </div>
                
                <div class="form-group">
                    <label>Date To</label>
                    <input type="date" name="date_to" class="form-control" value="<?php echo $date_to; ?>">
                </div>
                
                <div class="form-group">
                    <label>Search</label>
                    <input type="text" name="search" class="form-control" placeholder="Order ID or Customer/Vendor Name" value="<?php echo htmlspecialchars($search); ?>">
                </div>
            </div>
            
            <div style="display: flex; gap: 1rem;">
                <button type="submit" class="btn">Filter</button>
                <a href="manage-orders.php" class="btn btn-secondary">Clear</a>
            </div>
        </form>
    </div>
    
    <!-- Orders Table -->
    <?php if ($orders->num_rows === 0): ?>
        <div style="text-align: center; padding: 4rem; background: white; border-radius: 8px;">
            <h3>No orders found</h3>
            <p>Try adjusting your filters</p>
        </div>
    <?php else: ?>
        <div class="table" style="overflow-x: auto;">
            <table style="width: 100%;">
                <thead>
                    <tr>
                        <th>Order #</th>
                        <th>Customer</th>
                        <th>Vendor</th>
                        <th>Date</th>
                        <th>Amount</th>
                        <th>Status</th>
                        <th>Payment</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($order = $orders->fetch_assoc()): ?>
                        <tr>
                            <td>
                                <strong>#<?php echo $order['order_id']; ?></strong>
                            </td>
                            <td>
                                <?php echo $order['customer_name']; ?><br>
                                <small style="color: #666;">ID: <?php echo $order['customer_id']; ?></small>
                            </td>
                            <td>
                                <a href="manage-users.php?search=<?php echo urlencode($order['vendor_name']); ?>" style="color: #3498db;">
                                    <?php echo $order['vendor_name']; ?>
                                </a>
                            </td>
                            <td>
                                <?php echo date('M j, Y', strtotime($order['created_at'])); ?><br>
                                <small style="color: #666;"><?php echo date('g:i a', strtotime($order['created_at'])); ?></small>
                            </td>
                            <td>$<?php echo number_format($order['total_amount'], 2); ?></td>
                            <td>
                                <span style="padding: 0.25rem 0.5rem; background: 
                                    <?php echo $order['status'] == 'placed' ? '#fff3cd' : 
                                             ($order['status'] == 'processing' ? '#cce5ff' : 
                                             ($order['status'] == 'shipped' ? '#d4edda' : '#f8d7da')); ?>; 
                                    color: <?php echo $order['status'] == 'placed' ? '#856404' : 
                                                   ($order['status'] == 'processing' ? '#004085' : 
                                                   ($order['status'] == 'shipped' ? '#155724' : '#721c24')); ?>; 
                                    border-radius: 4px; font-size: 0.9rem;">
                                    <?php echo ucfirst($order['status']); ?>
                                </span>
                            </td>
                            <td>
                                <?php echo $order['payment_method'] == 'cod' ? 'COD' : 'Card'; ?>
                            </td>
                            <td>
                                <div style="display: flex; gap: 0.5rem;">
                                    <a href="order-details.php?id=<?php echo $order['order_id']; ?>" 
                                       class="btn btn-secondary" 
                                       style="padding: 0.5rem;">
                                        <i class="fas fa-eye"></i>
                                    </a>
                                    <a href="manage-orders.php?action=delete&id=<?php echo $order['order_id']; ?>" 
                                       class="btn btn-danger" 
                                       style="padding: 0.5rem;"
                                       onclick="return confirm('Delete this order? This action cannot be undone.')">
                                        <i class="fas fa-trash"></i>
                                    </a>
                                </div>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
        
        <div style="margin-top: 2rem; text-align: center; color: #666;">
            Showing <?php echo $orders->num_rows; ?> order(s)
        </div>
    <?php endif; ?>
</div>

<?php include '../includes/footer.php'; ?>