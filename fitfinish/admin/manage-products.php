<?php
require_once '../includes/config.php';
requireAdmin();

$page_title = "Manage Products";
include '../includes/header.php';

$message = '';

// Handle product actions
if (isset($_GET['action']) && isset($_GET['id'])) {
    $action = $_GET['action'];
    $product_id = (int)$_GET['id'];
    
    if ($action == 'delete') {
        // Soft delete (deactivate)
        $sql = "UPDATE products SET is_active = 0 WHERE product_id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("i", $product_id);
        
        if ($stmt->execute()) {
            $message = '<div class="alert alert-success">Product deactivated successfully.</div>';
        }
    } elseif ($action == 'activate') {
        // Activate product
        $sql = "UPDATE products SET is_active = 1 WHERE product_id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("i", $product_id);
        
        if ($stmt->execute()) {
            $message = '<div class="alert alert-success">Product activated successfully.</div>';
        }
    } elseif ($action == 'feature') {
        // Toggle featured status (if you add a featured column)
        // $sql = "UPDATE products SET is_featured = NOT is_featured WHERE product_id = ?";
        // Implement if needed
    }
}

// Get filter parameters
$status_filter = $_GET['status'] ?? 'active';
$category_filter = $_GET['category'] ?? '';
$vendor_filter = $_GET['vendor'] ?? '';
$search = $_GET['search'] ?? '';

// Build query
$sql = "SELECT p.*, u.full_name as vendor_name, c.name as category_name, c.gender as category_gender 
        FROM products p 
        JOIN users u ON p.vendor_id = u.user_id 
        JOIN categories c ON p.category_id = c.category_id 
        WHERE 1=1";
        
$params = [];
$types = "";

if ($status_filter == 'active') {
    $sql .= " AND p.is_active = 1";
} elseif ($status_filter == 'inactive') {
    $sql .= " AND p.is_active = 0";
}

if (!empty($category_filter)) {
    $sql .= " AND p.category_id = ?";
    $params[] = $category_filter;
    $types .= "i";
}

if (!empty($vendor_filter)) {
    $sql .= " AND p.vendor_id = ?";
    $params[] = $vendor_filter;
    $types .= "i";
}

if (!empty($search)) {
    $sql .= " AND (p.title LIKE ? OR p.description LIKE ? OR u.full_name LIKE ?)";
    $search_term = "%$search%";
    $params[] = $search_term;
    $params[] = $search_term;
    $params[] = $search_term;
    $types .= "sss";
}

$sql .= " ORDER BY p.created_at DESC";

// Execute query
if (!empty($params)) {
    $stmt = $conn->prepare($sql);
    $stmt->bind_param($types, ...$params);
    $stmt->execute();
    $products = $stmt->get_result();
} else {
    $products = $conn->query($sql);
}

// Get categories for filter
$categories_sql = "SELECT * FROM categories ORDER BY gender, name";
$categories = $conn->query($categories_sql);

// Get vendors for filter
$vendors_sql = "SELECT user_id, full_name FROM users WHERE role = 'vendor' ORDER BY full_name";
$vendors = $conn->query($vendors_sql);
?>

<div class="container">
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 2rem;">
        <h1>Manage Products</h1>
    </div>
    
    <?php echo $message; ?>
    
    <!-- Filters -->
    <div style="background: white; padding: 1.5rem; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); margin-bottom: 2rem;">
        <form method="GET" action="">
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 1rem; margin-bottom: 1rem;">
                <div class="form-group">
                    <label>Status</label>
                    <select name="status" class="form-control">
                        <option value="active" <?php echo $status_filter == 'active' ? 'selected' : ''; ?>>Active</option>
                        <option value="inactive" <?php echo $status_filter == 'inactive' ? 'selected' : ''; ?>>Inactive</option>
                        <option value="all">All</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <label>Category</label>
                    <select name="category" class="form-control">
                        <option value="">All Categories</option>
                        <?php while ($cat = $categories->fetch_assoc()): ?>
                            <option value="<?php echo $cat['category_id']; ?>" <?php echo $category_filter == $cat['category_id'] ? 'selected' : ''; ?>>
                                <?php echo ucfirst($cat['gender']) . ' ' . $cat['name']; ?>
                            </option>
                        <?php endwhile; ?>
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
                    <label>Search</label>
                    <input type="text" name="search" class="form-control" placeholder="Product, description, or vendor" value="<?php echo htmlspecialchars($search); ?>">
                </div>
            </div>
            
            <div style="display: flex; gap: 1rem;">
                <button type="submit" class="btn">Filter</button>
                <a href="manage-products.php" class="btn btn-secondary">Clear</a>
            </div>
        </form>
    </div>
    
    <!-- Products Table -->
    <?php if ($products->num_rows === 0): ?>
        <div style="text-align: center; padding: 4rem; background: white; border-radius: 8px;">
            <h3>No products found</h3>
            <p>Try adjusting your filters</p>
        </div>
    <?php else: ?>
        <div class="table" style="overflow-x: auto;">
            <table style="width: 100%;">
                <thead>
                    <tr>
                        <th>Product</th>
                        <th>Vendor</th>
                        <th>Category</th>
                        <th>Price</th>
                        <th>Stock</th>
                        <th>Status</th>
                        <th>Created</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($product = $products->fetch_assoc()): ?>
                        <tr>
                            <td>
                                <div style="display: flex; align-items: center; gap: 1rem;">
                                    <div style="width: 60px; height: 60px; background: #f8f9fa; border-radius: 4px; display: flex; align-items: center; justify-content: center;">
                                        <i class="fas fa-image" style="color: #bdc3c7;"></i>
                                    </div>
                                    <div>
                                        <strong><?php echo $product['title']; ?></strong><br>
                                        <small style="color: #666;">ID: <?php echo $product['product_id']; ?></small>
                                    </div>
                                </div>
                            </td>
                            <td>
                                <a href="manage-users.php?search=<?php echo urlencode($product['vendor_name']); ?>" style="color: #3498db;">
                                    <?php echo $product['vendor_name']; ?>
                                </a>
                            </td>
                            <td>
                                <?php echo ucfirst($product['category_gender']) . ' ' . $product['category_name']; ?>
                            </td>
                            <td>$<?php echo number_format($product['price'], 2); ?></td>
                            <td>
                                <?php if ($product['stock_quantity'] <= 0): ?>
                                    <span style="color: #e74c3c; font-weight: bold;">Out</span>
                                <?php elseif ($product['stock_quantity'] <= 5): ?>
                                    <span style="color: #e67e22;"><?php echo $product['stock_quantity']; ?></span>
                                <?php else: ?>
                                    <span style="color: #27ae60;"><?php echo $product['stock_quantity']; ?></span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ($product['is_active']): ?>
                                    <span style="padding: 0.25rem 0.5rem; background: #d4edda; color: #155724; border-radius: 4px; font-size: 0.9rem;">
                                        Active
                                    </span>
                                <?php else: ?>
                                    <span style="padding: 0.25rem 0.5rem; background: #f8d7da; color: #721c24; border-radius: 4px; font-size: 0.9rem;">
                                        Inactive
                                    </span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php echo date('M j, Y', strtotime($product['created_at'])); ?>
                            </td>
                            <td>
                                <div style="display: flex; gap: 0.5rem;">
                                    <a href="../product-detail.php?id=<?php echo $product['product_id']; ?>" 
                                       class="btn btn-secondary" 
                                       style="padding: 0.5rem;"
                                       target="_blank">
                                        <i class="fas fa-eye"></i>
                                    </a>
                                    
                                    <?php if ($product['is_active']): ?>
                                        <a href="manage-products.php?action=delete&id=<?php echo $product['product_id']; ?>" 
                                           class="btn btn-danger" 
                                           style="padding: 0.5rem;"
                                           onclick="return confirm('Deactivate this product?')">
                                            <i class="fas fa-ban"></i>
                                        </a>
                                    <?php else: ?>
                                        <a href="manage-products.php?action=activate&id=<?php echo $product['product_id']; ?>" 
                                           class="btn btn-success" 
                                           style="padding: 0.5rem;"
                                           onclick="return confirm('Activate this product?')">
                                            <i class="fas fa-check"></i>
                                        </a>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
        
        <div style="margin-top: 2rem; text-align: center; color: #666;">
            Showing <?php echo $products->num_rows; ?> product(s)
        </div>
    <?php endif; ?>
</div>

<?php include '../includes/footer.php'; ?>