<?php
require_once '../includes/config.php';
requireAdmin();

$page_title = "Manage Users";
include '../includes/header.php';

$message = '';

// Handle user actions
if (isset($_GET['action']) && isset($_GET['id'])) {
    $action = $_GET['action'];
    $user_id = (int)$_GET['id'];
    
    // Don't allow modifying the current admin
    if ($user_id == $_SESSION['user_id']) {
        $message = '<div class="alert alert-danger">You cannot modify your own account.</div>';
    } else {
        if ($action == 'suspend') {
            $sql = "UPDATE users SET is_active = 0 WHERE user_id = ?";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("i", $user_id);
            
            if ($stmt->execute()) {
                $message = '<div class="alert alert-success">User suspended successfully.</div>';
            }
        } elseif ($action == 'activate') {
            $sql = "UPDATE users SET is_active = 1 WHERE user_id = ?";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("i", $user_id);
            
            if ($stmt->execute()) {
                $message = '<div class="alert alert-success">User activated successfully.</div>';
            }
        } elseif ($action == 'delete') {
            // Check if user has orders or products
            $check_orders = "SELECT COUNT(*) as count FROM orders WHERE customer_id = ? OR vendor_id = ?";
            $stmt = $conn->prepare($check_orders);
            $stmt->bind_param("ii", $user_id, $user_id);
            $stmt->execute();
            $orders_result = $stmt->get_result();
            $orders_count = $orders_result->fetch_assoc()['count'];
            
            $check_products = "SELECT COUNT(*) as count FROM products WHERE vendor_id = ?";
            $stmt = $conn->prepare($check_products);
            $stmt->bind_param("i", $user_id);
            $stmt->execute();
            $products_result = $stmt->get_result();
            $products_count = $products_result->fetch_assoc()['count'];
            
            if ($orders_count > 0 || $products_count > 0) {
                $message = '<div class="alert alert-danger">Cannot delete user with existing orders or products.</div>';
            } else {
                // Delete user
                $sql = "DELETE FROM users WHERE user_id = ?";
                $stmt = $conn->prepare($sql);
                $stmt->bind_param("i", $user_id);
                
                if ($stmt->execute()) {
                    $message = '<div class="alert alert-success">User deleted successfully.</div>';
                }
            }
        } elseif ($action == 'make_admin') {
            $sql = "UPDATE users SET role = 'admin' WHERE user_id = ?";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("i", $user_id);
            
            if ($stmt->execute()) {
                $message = '<div class="alert alert-success">User promoted to admin.</div>';
            }
        } elseif ($action == 'make_vendor') {
            $sql = "UPDATE users SET role = 'vendor' WHERE user_id = ?";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("i", $user_id);
            
            if ($stmt->execute()) {
                $message = '<div class="alert alert-success">User promoted to vendor.</div>';
            }
        }
    }
}

// Get filter parameters
$role_filter = $_GET['role'] ?? '';
$status_filter = $_GET['status'] ?? '';
$search = $_GET['search'] ?? '';

// Build query
$sql = "SELECT u.*, 
               (SELECT COUNT(*) FROM orders WHERE customer_id = u.user_id) as order_count,
               (SELECT COUNT(*) FROM products WHERE vendor_id = u.user_id) as product_count
        FROM users u 
        WHERE 1=1";
        
$params = [];
$types = "";

if (!empty($role_filter)) {
    $sql .= " AND u.role = ?";
    $params[] = $role_filter;
    $types .= "s";
}

if ($status_filter == 'active') {
    $sql .= " AND u.is_active = 1";
} elseif ($status_filter == 'suspended') {
    $sql .= " AND u.is_active = 0";
}

if (!empty($search)) {
    $sql .= " AND (u.full_name LIKE ? OR u.email LIKE ? OR u.phone LIKE ?)";
    $search_term = "%$search%";
    $params[] = $search_term;
    $params[] = $search_term;
    $params[] = $search_term;
    $types .= "sss";
}

$sql .= " ORDER BY u.created_at DESC";

// Execute query
if (!empty($params)) {
    $stmt = $conn->prepare($sql);
    $stmt->bind_param($types, ...$params);
    $stmt->execute();
    $users = $stmt->get_result();
} else {
    $users = $conn->query($sql);
}
?>

<div class="container">
    <h1>Manage Users</h1>
    
    <?php echo $message; ?>
    
    <!-- Filters -->
    <div style="background: white; padding: 1.5rem; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); margin-bottom: 2rem;">
        <form method="GET" action="">
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 1rem; margin-bottom: 1rem;">
                <div class="form-group">
                    <label>Role</label>
                    <select name="role" class="form-control">
                        <option value="">All Roles</option>
                        <option value="customer" <?php echo $role_filter == 'customer' ? 'selected' : ''; ?>>Customer</option>
                        <option value="vendor" <?php echo $role_filter == 'vendor' ? 'selected' : ''; ?>>Vendor</option>
                        <option value="admin" <?php echo $role_filter == 'admin' ? 'selected' : ''; ?>>Admin</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <label>Status</label>
                    <select name="status" class="form-control">
                        <option value="">All Statuses</option>
                        <option value="active" <?php echo $status_filter == 'active' ? 'selected' : ''; ?>>Active</option>
                        <option value="suspended" <?php echo $status_filter == 'suspended' ? 'selected' : ''; ?>>Suspended</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <label>Search</label>
                    <input type="text" name="search" class="form-control" placeholder="Name, email, or phone" value="<?php echo htmlspecialchars($search); ?>">
                </div>
            </div>
            
            <div style="display: flex; gap: 1rem;">
                <button type="submit" class="btn">Filter</button>
                <a href="manage-users.php" class="btn btn-secondary">Clear</a>
            </div>
        </form>
    </div>
    
    <!-- Users Table -->
    <?php if ($users->num_rows === 0): ?>
        <div style="text-align: center; padding: 4rem; background: white; border-radius: 8px;">
            <h3>No users found</h3>
            <p>Try adjusting your filters</p>
        </div>
    <?php else: ?>
        <div class="table" style="overflow-x: auto;">
            <table style="width: 100%;">
                <thead>
                    <tr>
                        <th>User</th>
                        <th>Role</th>
                        <th>Orders</th>
                        <th>Products</th>
                        <th>Status</th>
                        <th>Joined</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($user = $users->fetch_assoc()): ?>
                        <tr>
                            <td>
                                <div>
                                    <strong><?php echo $user['full_name']; ?></strong><br>
                                    <small style="color: #666;"><?php echo $user['email']; ?></small><br>
                                    <small style="color: #666;">ID: <?php echo $user['user_id']; ?></small>
                                </div>
                            </td>
                            <td>
                                <span style="padding: 0.25rem 0.5rem; background: 
                                    <?php echo $user['role'] == 'admin' ? '#dc3545' : 
                                             ($user['role'] == 'vendor' ? '#28a745' : '#007bff'); ?>; 
                                    color: white; border-radius: 4px; font-size: 0.9rem;">
                                    <?php echo ucfirst($user['role']); ?>
                                </span>
                            </td>
                            <td><?php echo $user['order_count']; ?></td>
                            <td><?php echo $user['product_count']; ?></td>
                            <td>
                                <?php if ($user['is_active']): ?>
                                    <span style="padding: 0.25rem 0.5rem; background: #d4edda; color: #155724; border-radius: 4px; font-size: 0.9rem;">
                                        Active
                                    </span>
                                <?php else: ?>
                                    <span style="padding: 0.25rem 0.5rem; background: #f8d7da; color: #721c24; border-radius: 4px; font-size: 0.9rem;">
                                        Suspended
                                    </span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php echo date('M j, Y', strtotime($user['created_at'])); ?>
                            </td>
                            <td>
                                <div style="display: flex; flex-wrap: wrap; gap: 0.25rem;">
                                    <?php if ($user['user_id'] != $_SESSION['user_id']): ?>
                                        <?php if (!$user['is_active']): ?>
                                            <a href="manage-users.php?action=activate&id=<?php echo $user['user_id']; ?>" 
                                               class="btn btn-success" 
                                               style="padding: 0.25rem 0.5rem; font-size: 0.8rem;"
                                               onclick="return confirm('Activate this user?')">
                                                Activate
                                            </a>
                                        <?php else: ?>
                                            <a href="manage-users.php?action=suspend&id=<?php echo $user['user_id']; ?>" 
                                               class="btn btn-warning" 
                                               style="padding: 0.25rem 0.5rem; font-size: 0.8rem;"
                                               onclick="return confirm('Suspend this user?')">
                                                Suspend
                                            </a>
                                        <?php endif; ?>
                                        
                                        <?php if ($user['role'] != 'admin'): ?>
                                            <a href="manage-users.php?action=make_admin&id=<?php echo $user['user_id']; ?>" 
                                               class="btn btn-danger" 
                                               style="padding: 0.25rem 0.5rem; font-size: 0.8rem;"
                                               onclick="return confirm('Make this user an admin?')">
                                                Make Admin
                                            </a>
                                        <?php endif; ?>
                                        
                                        <?php if ($user['role'] != 'vendor'): ?>
                                            <a href="manage-users.php?action=make_vendor&id=<?php echo $user['user_id']; ?>" 
                                               class="btn btn-success" 
                                               style="padding: 0.25rem 0.5rem; font-size: 0.8rem;"
                                               onclick="return confirm('Make this user a vendor?')">
                                                Make Vendor
                                            </a>
                                        <?php endif; ?>
                                        
                                        <a href="manage-users.php?action=delete&id=<?php echo $user['user_id']; ?>" 
                                           class="btn btn-danger" 
                                           style="padding: 0.25rem 0.5rem; font-size: 0.8rem;"
                                           onclick="return confirm('Delete this user? This cannot be undone.')">
                                            Delete
                                        </a>
                                    <?php else: ?>
                                        <span style="color: #666; font-size: 0.9rem;">Current User</span>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
        
        <div style="margin-top: 2rem; text-align: center; color: #666;">
            Showing <?php echo $users->num_rows; ?> user(s)
        </div>
    <?php endif; ?>
</div>

<?php include '../includes/footer.php'; ?>