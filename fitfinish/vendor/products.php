<?php
require_once '../includes/config.php';
requireVendor();

$page_title = "Manage Products";
include '../includes/header.php';

$vendor_id = $_SESSION['user_id'];
$message = '';

// Handle product deletion
if (isset($_GET['delete'])) {
    $product_id = (int)$_GET['delete'];
    
    // Verify product belongs to this vendor
    $check_sql = "SELECT product_id FROM products WHERE product_id = ? AND vendor_id = ?";
    $stmt = $conn->prepare($check_sql);
    $stmt->bind_param("ii", $product_id, $vendor_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        // Soft delete (deactivate)
        $delete_sql = "UPDATE products SET is_active = 0 WHERE product_id = ?";
        $stmt = $conn->prepare($delete_sql);
        $stmt->bind_param("i", $product_id);
        
        if ($stmt->execute()) {
            $message = '<div class="alert alert-success">Product deleted successfully.</div>';
        }
    }
}

// Fetch vendor's products
$sql = "SELECT p.*, c.name as category_name, c.gender as category_gender 
        FROM products p 
        JOIN categories c ON p.category_id = c.category_id 
        WHERE p.vendor_id = ? AND p.is_active = 1 
        ORDER BY p.created_at DESC";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $vendor_id);
$stmt->execute();
$products = $stmt->get_result();
?>

<div class="container">
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 2rem;">
        <h1>Manage Products</h1>
        <a href="add-product.php" class="btn">
            <i class="fas fa-plus"></i> Add New Product
        </a>
    </div>
    
    <?php echo $message; ?>
    
    <?php if ($products->num_rows === 0): ?>
        <div style="text-align: center; padding: 4rem; background: white; border-radius: 8px;">
            <h3>No products yet</h3>
            <p>Start by adding your first product!</p>
            <a href="add-product.php" class="btn" style="margin-top: 1rem;">Add Product</a>
        </div>
    <?php else: ?>
        <div class="table" style="overflow-x: auto;">
            <table style="width: 100%;">
                <thead>
                    <tr>
                        <th>Product</th>
                        <th>Category</th>
                        <th>Price</th>
                        <th>Stock</th>
                        <th>Status</th>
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
                                <?php echo ucfirst($product['category_gender']) . ' ' . $product['category_name']; ?>
                            </td>
                            <td>$<?php echo number_format($product['price'], 2); ?></td>
                            <td>
                                <?php if ($product['stock_quantity'] <= 0): ?>
                                    <span style="color: #e74c3c; font-weight: bold;">Out of Stock</span>
                                <?php elseif ($product['stock_quantity'] <= 5): ?>
                                    <span style="color: #e67e22; font-weight: bold;">Low (<?php echo $product['stock_quantity']; ?>)</span>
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
                                <div style="display: flex; gap: 0.5rem;">
                                    <a href="edit-product.php?id=<?php echo $product['product_id']; ?>" class="btn btn-secondary" style="padding: 0.5rem;">
                                        <i class="fas fa-edit"></i>
                                    </a>
                                    <a href="products.php?delete=<?php echo $product['product_id']; ?>" 
                                       class="btn btn-danger" 
                                       style="padding: 0.5rem;"
                                       onclick="return confirm('Are you sure you want to delete this product?')">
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
            Showing <?php echo $products->num_rows; ?> product(s)
        </div>
    <?php endif; ?>
</div>

<?php include '../includes/footer.php'; ?>