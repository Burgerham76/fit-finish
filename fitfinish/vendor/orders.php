<?php
require_once '../includes/config.php';
requireVendor();

$page_title = "Manage Orders";
include '../includes/header.php';

$vendor_id = $_SESSION['user_id'];
$message = '';

// Handle status update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_status'])) {
    $order_id = (int)$_POST['order_id'];
    $status = sanitize($_POST['status']);
    $tracking_number = isset($_POST['tracking_number']) ? sanitize($_POST['tracking_number']) : null;
    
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
            $message = '<div class="alert alert-success">Order status updated successfully.</div>';
        } else {
            $message = '<div class="alert alert-danger">Failed to update order status.</div>';
        }
    }
}

// Get filter parameters
$status_filter = $_GET['status'] ?? '';
$search = $_GET['search'] ?? '';

// Build query
$sql = "SELECT o.*, u.full_name as customer_name 
        FROM orders o 
        JOIN users u ON o.customer_id = u.user_id 
        WHERE o.vendor_id = ?";
        
$params = [$vendor_id];
$types = "i";

if (!empty($status_filter)) {
    $sql .= " AND o.status = ?";
    $params[] = $status_filter;
    $types .= "s";
}

if (!empty($search)) {
    $sql .= " AND (o.order_id = ? OR u.full_name LIKE ? OR u.email LIKE ?)";
    $params[] = $search;
    $params[] = "%$search%";
    $params[] = "%$search%";
    $types .= "sss";
}

$sql .= " ORDER BY o.created_at DESC";

// Execute query
$stmt = $conn->prepare($sql);
$stmt->bind_param($types, ...$params);
$stmt->execute();
$orders = $stmt->get_result();
?>

<div class="container">
    <h1>Manage Orders</h1>
    
    <?php echo $message; ?>
    
    <!-- Filters -->
    <div style="background: white; padding: 1.5rem; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); margin-bottom: 2rem;">
        <form method="GET" action="">
            <div style="display: grid; grid-template-columns: 1fr 1fr auto; gap: 1rem; align-items: end;">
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
                    <label>Search</label>
                    <input type="text" name="search" class="form-control" placeholder="Order ID or Customer Name" value="<?php echo htmlspecialchars($search); ?>">
                </div>
                
                <div>
                    <button type="submit" class="btn">Filter</button>
                    <a href="orders.php" class="btn btn-secondary">Clear</a>
                </div>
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
                            <td><?php echo $order['customer_name']; ?></td>
                            <td><?php echo date('M j, Y', strtotime($order['created_at'])); ?></td>
                            <td>$<?php echo number_format($order['total_amount'], 2); ?></td>
                            <td>
    <form method="POST" action="update-order-status.php" style="display: inline;">
        <input type="hidden" name="order_id" value="<?php echo $order['order_id']; ?>">
        <input type="hidden" name="source" value="orders">
        <select name="status" onchange="if(confirm('Update order status to ' + this.value + '?')){this.form.submit()}" 
                style="padding: 0.25rem; border-radius: 4px; border: 1px solid #ddd;">
            <option value="placed" <?php echo $order['status'] == 'placed' ? 'selected' : ''; ?>>Placed</option>
            <option value="processing" <?php echo $order['status'] == 'processing' ? 'selected' : ''; ?>>Processing</option>
            <option value="shipped" <?php echo $order['status'] == 'shipped' ? 'selected' : ''; ?>>Shipped</option>
            <option value="delivered" <?php echo $order['status'] == 'delivered' ? 'selected' : ''; ?>>Delivered</option>
        </select>
    </form>
</td>
                            <td>
                                <?php echo $order['payment_method'] == 'cod' ? 'COD' : 'Card'; ?>
                            </td>
                            <td>
                                <div style="display: flex; gap: 0.5rem;">
                                    <a href="order-details.php?id=<?php echo $order['order_id']; ?>" class="btn btn-secondary" style="padding: 0.5rem;">
                                        <i class="fas fa-eye"></i>
                                    </a>
                                    
                                    <!-- Tracking Number Form (for shipping) -->
                                    <?php if ($order['status'] == 'processing' || $order['status'] == 'shipped'): ?>
                                        <button type="button" class="btn" style="padding: 0.5rem;" 
                                                onclick="showTrackingForm(<?php echo $order['order_id']; ?>, '<?php echo $order['tracking_number'] ?? ''; ?>')">
                                            <i class="fas fa-truck"></i>
                                        </button>
                                    <?php endif; ?>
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

<!-- Tracking Modal -->
<div id="trackingModal" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); z-index: 1000; justify-content: center; align-items: center;">
    <div style="background: white; padding: 2rem; border-radius: 8px; width: 90%; max-width: 500px;">
        <h3>Update Tracking Information</h3>
        <form method="POST" action="" id="trackingForm">
            <input type="hidden" name="order_id" id="modalOrderId">
            <input type="hidden" name="status" value="shipped">
            
            <div class="form-group">
                <label>Tracking Number</label>
                <input type="text" name="tracking_number" id="modalTrackingNumber" class="form-control" placeholder="Enter tracking number">
            </div>
            
            <div style="display: flex; gap: 1rem; margin-top: 1.5rem;">
                <button type="submit" name="update_status" class="btn">Update</button>
                <button type="button" onclick="hideTrackingForm()" class="btn btn-secondary">Cancel</button>
            </div>
        </form>
    </div>
</div>

<script>
function showTrackingForm(orderId, currentTracking) {
    document.getElementById('modalOrderId').value = orderId;
    document.getElementById('modalTrackingNumber').value = currentTracking || '';
    document.getElementById('trackingModal').style.display = 'flex';
}

function hideTrackingForm() {
    document.getElementById('trackingModal').style.display = 'none';
}

// Close modal when clicking outside
document.getElementById('trackingModal').addEventListener('click', function(e) {
    if (e.target === this) {
        hideTrackingForm();
    }
});
</script>

<?php include '../includes/footer.php'; ?>