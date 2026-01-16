<?php
require_once 'includes/config.php';
$page_title = "Shop";
include 'includes/header.php';

// Get filter parameters
$search = $_GET['search'] ?? '';
$category_id = $_GET['category'] ?? '';
$min_price = $_GET['min_price'] ?? '';
$max_price = $_GET['max_price'] ?? '';

// Build query
$sql = "SELECT p.*, u.full_name as vendor_name, pi.image_path 
        FROM products p 
        JOIN users u ON p.vendor_id = u.user_id 
        LEFT JOIN product_images pi ON p.product_id = pi.product_id AND pi.is_primary = 1
        WHERE p.is_active = 1";

$params = [];
$types = "";

if (!empty($search)) {
    $sql .= " AND (p.title LIKE ? OR p.description LIKE ?)";
    $search_term = "%$search%";
    $params[] = $search_term;
    $params[] = $search_term;
    $types .= "ss";
}

if (!empty($category_id)) {
    $sql .= " AND p.category_id = ?";
    $params[] = $category_id;
    $types .= "i";
}

if (!empty($min_price)) {
    $sql .= " AND p.price >= ?";
    $params[] = $min_price;
    $types .= "d";
}

if (!empty($max_price)) {
    $sql .= " AND p.price <= ?";
    $params[] = $max_price;
    $types .= "d";
}

$sql .= " ORDER BY p.created_at DESC";

// Prepare and execute
$stmt = $conn->prepare($sql);
if ($params) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$result = $stmt->get_result();

// Get categories for filter dropdown
$categories_sql = "SELECT * FROM categories ORDER BY gender, name";
$categories_result = $conn->query($categories_sql);
?>

<div class="shop-header">
    <h1>Shop Products</h1>
    
    <!-- Filters -->
    <form method="GET" action="shop.php" class="filters-form" style="background: white; padding: 1.5rem; border-radius: 8px; margin: 2rem 0; box-shadow: 0 2px 4px rgba(0,0,0,0.1);">
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 1rem;">
            <div class="form-group">
                <label>Search</label>
                <input type="text" name="search" class="form-control" placeholder="Product name or description" value="<?php echo htmlspecialchars($search); ?>">
            </div>
            
            <div class="form-group">
                <label>Category</label>
                <select name="category" class="form-control">
                    <option value="">All Categories</option>
                    <?php while ($cat = $categories_result->fetch_assoc()): ?>
                        <option value="<?php echo $cat['category_id']; ?>" <?php echo ($category_id == $cat['category_id']) ? 'selected' : ''; ?>>
                            <?php echo ucfirst($cat['gender']) . ' ' . $cat['name']; ?>
                        </option>
                    <?php endwhile; ?>
                </select>
            </div>
            
            <div class="form-group">
                <label>Min Price</label>
                <input type="number" name="min_price" class="form-control" placeholder="0" min="0" step="0.01" value="<?php echo htmlspecialchars($min_price); ?>">
            </div>
            
            <div class="form-group">
                <label>Max Price</label>
                <input type="number" name="max_price" class="form-control" placeholder="1000" min="0" step="0.01" value="<?php echo htmlspecialchars($max_price); ?>">
            </div>
        </div>
        
        <div style="display: flex; gap: 1rem; margin-top: 1rem;">
            <button type="submit" class="btn">Apply Filters</button>
            <a href="shop.php" class="btn btn-secondary">Clear Filters</a>
        </div>
    </form>
</div>

<!-- Products Grid -->
<?php if ($result->num_rows > 0): ?>
    <div class="products-grid">
        <?php while ($product = $result->fetch_assoc()): ?>
            <div class="product-card">
                <a href="product-detail.php?id=<?php echo $product['product_id']; ?>">
                    <?php if ($product['image_path']): ?>
                        <img src="<?php echo SITE_URL . '/uploads/' . $product['image_path']; ?>" alt="<?php echo $product['title']; ?>" class="product-image">
                    <?php else: ?>
                        <img src="<?php echo SITE_URL; ?>/assets/images/placeholder.jpg" alt="No image" class="product-image">
                    <?php endif; ?>
                    
                    <div class="product-info">
                        <h3 class="product-title"><?php echo $product['title']; ?></h3>
                        <div class="product-price">$<?php echo number_format($product['price'], 2); ?></div>
                        <div class="product-vendor">By <?php echo $product['vendor_name']; ?></div>
                        <?php if ($product['stock_quantity'] <= 0): ?>
                            <div style="color: #e74c3c; font-weight: bold; margin-top: 0.5rem;">Out of Stock</div>
                        <?php endif; ?>
                    </div>
                </a>
            </div>
        <?php endwhile; ?>
    </div>
<?php else: ?>
    <div style="text-align: center; padding: 4rem; background: white; border-radius: 8px;">
        <h3>No products found</h3>
        <p>Try adjusting your search filters</p>
    </div>
<?php endif; ?>

<?php include 'includes/footer.php'; ?>