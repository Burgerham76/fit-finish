<?php
require_once 'includes/config.php';
$page_title = "Home";
include 'includes/header.php';

// Get categories for display
$categories_sql = "SELECT * FROM categories ORDER BY gender, category_id";
$categories_result = $conn->query($categories_sql);
?>

<!-- Hero Section -->
<section class="hero">
    <h1>Welcome to Fit & Finish</h1>
    <p>Your premium destination for fashion from curated vendors. Discover quality clothing, footwear, accessories, and fragrances.</p>
    <a href="shop.php" class="btn">Start Shopping</a>
</section>

<!-- Categories Section -->
<section class="categories-section">
    <h2 style="text-align: center; margin-bottom: 2rem;">Shop by Category</h2>
    
    <div class="categories">
        <?php while ($category = $categories_result->fetch_assoc()): ?>
            <a href="shop.php?category=<?php echo $category['category_id']; ?>" class="category-card">
                <div class="content">
                    <h3><?php echo ucfirst($category['gender']) . ' ' . $category['name']; ?></h3>
                    <p>Browse Collection →</p>
                </div>
            </a>
        <?php endwhile; ?>
    </div>
</section>

<?php
// Get featured products (recently added)
$products_sql = "SELECT p.*, u.full_name as vendor_name, pi.image_path 
                 FROM products p 
                 JOIN users u ON p.vendor_id = u.user_id 
                 LEFT JOIN product_images pi ON p.product_id = pi.product_id AND pi.is_primary = 1
                 WHERE p.is_active = 1 
                 ORDER BY p.created_at DESC 
                 LIMIT 8";
$products_result = $conn->query($products_sql);

if ($products_result->num_rows > 0):
?>
<section class="featured-products" style="margin-top: 4rem;">
    <h2 style="text-align: center; margin-bottom: 2rem;">New Arrivals</h2>
    
    <div class="products-grid">
        <?php while ($product = $products_result->fetch_assoc()): ?>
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
                    </div>
                </a>
            </div>
        <?php endwhile; ?>
    </div>
    
    <div style="text-align: center; margin-top: 2rem;">
        <a href="shop.php" class="btn">View All Products</a>
    </div>
</section>
<?php endif; ?>

<?php include 'includes/footer.php'; ?>