<?php
require_once 'includes/config.php';
$page_title = "Product Details";

// Check if product ID is provided
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header('Location: shop.php');
    exit();
}

$product_id = (int)$_GET['id'];

// Fetch product details
$sql = "SELECT p.*, u.full_name as vendor_name, u.user_id as vendor_id, 
               c.name as category_name, c.gender as category_gender
        FROM products p 
        JOIN users u ON p.vendor_id = u.user_id 
        JOIN categories c ON p.category_id = c.category_id
        WHERE p.product_id = ? AND p.is_active = 1";
        
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $product_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    header('Location: shop.php');
    exit();
}

$product = $result->fetch_assoc();

// Fetch product images
$images_sql = "SELECT * FROM product_images WHERE product_id = ? ORDER BY is_primary DESC";
$images_stmt = $conn->prepare($images_sql);
$images_stmt->bind_param("i", $product_id);
$images_stmt->execute();
$images_result = $images_stmt->get_result();

// Handle add to cart - FIXED VERSION
$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_to_cart'])) {
    // Debug: Check what we received
    error_log("Add to cart - POST received: " . print_r($_POST, true));
    
    if (!isLoggedIn()) {
        $_SESSION['redirect_url'] = $_SERVER['REQUEST_URI'];
        header('Location: login.php');
        exit();
    }
    
    // Get product ID from POST (not from URL, in case there's an issue)
    $post_product_id = isset($_POST['product_id']) ? (int)$_POST['product_id'] : $product_id;
    $quantity = isset($_POST['quantity']) ? (int)$_POST['quantity'] : 1;
    
    error_log("Attempting to add: Product $post_product_id, Quantity $quantity, User " . $_SESSION['user_id']);
    
    if ($quantity < 1) {
        $error = "Quantity must be at least 1.";
    } elseif ($quantity > $product['stock_quantity']) {
        $error = "Cannot add more than available stock. Available: " . $product['stock_quantity'];
    } else {
        // Check if item already in cart
        $check_sql = "SELECT cart_id, quantity FROM cart WHERE user_id = ? AND product_id = ?";
        $check_stmt = $conn->prepare($check_sql);
        $check_stmt->bind_param("ii", $_SESSION['user_id'], $post_product_id);
        $check_stmt->execute();
        $check_result = $check_stmt->get_result();
        
        if ($check_result->num_rows > 0) {
            // Update quantity
            $cart_item = $check_result->fetch_assoc();
            $new_quantity = $cart_item['quantity'] + $quantity;
            
            if ($new_quantity > $product['stock_quantity']) {
                $error = "Cannot add more than available stock. You already have " . $cart_item['quantity'] . " in cart.";
            } else {
                $update_sql = "UPDATE cart SET quantity = ? WHERE cart_id = ?";
                $update_stmt = $conn->prepare($update_sql);
                $update_stmt->bind_param("ii", $new_quantity, $cart_item['cart_id']);
                
                if ($update_stmt->execute()) {
                    $success = "Cart updated successfully! You now have " . $new_quantity . " in cart.";
                } else {
                    $error = "Failed to update cart. Error: " . $conn->error;
                }
            }
        } else {
            // Add new item to cart
            $insert_sql = "INSERT INTO cart (user_id, product_id, quantity) VALUES (?, ?, ?)";
            $insert_stmt = $conn->prepare($insert_sql);
            $insert_stmt->bind_param("iii", $_SESSION['user_id'], $post_product_id, $quantity);
            
            if ($insert_stmt->execute()) {
                $success = "Product added to cart!";
                // Refresh to show updated cart count
                header("Refresh:0");
                exit();
            } else {
                $error = "Failed to add to cart. Error: " . $conn->error;
                
                // Try ON DUPLICATE KEY UPDATE if unique constraint fails
                if (strpos($conn->error, "Duplicate") !== false) {
                    $duplicate_sql = "INSERT INTO cart (user_id, product_id, quantity) 
                                     VALUES (?, ?, ?) 
                                     ON DUPLICATE KEY UPDATE quantity = quantity + VALUES(quantity)";
                    $dup_stmt = $conn->prepare($duplicate_sql);
                    $dup_stmt->bind_param("iii", $_SESSION['user_id'], $post_product_id, $quantity);
                    
                    if ($dup_stmt->execute()) {
                        $success = "Product added to cart!";
                        header("Refresh:0");
                        exit();
                    }
                }
            }
        }
    }
    
    // If there's an error or success, show it
    if ($error || $success) {
        // Continue to show page with message
    }
}

include 'includes/header.php';
?>

<div class="container">
    <!-- Breadcrumb -->
    <div style="margin: 1rem 0; color: #666;">
        <a href="index.php">Home</a> &gt; 
        <a href="shop.php">Shop</a> &gt; 
        <a href="shop.php?category=<?php echo $product['category_id']; ?>">
            <?php echo ucfirst($product['category_gender']) . ' ' . $product['category_name']; ?>
        </a> &gt; 
        <span><?php echo $product['title']; ?></span>
    </div>
    
    <!-- Display messages -->
    <?php if (!empty($success)): ?>
        <div class="alert alert-success"><?php echo $success; ?></div>
    <?php endif; ?>
    
    <?php if (!empty($error)): ?>
        <div class="alert alert-danger"><?php echo $error; ?></div>
    <?php endif; ?>
    
    <div class="product-detail" style="display: grid; grid-template-columns: 1fr 1fr; gap: 3rem; background: white; padding: 2rem; border-radius: 8px; box-shadow: 0 4px 6px rgba(0,0,0,0.1);">
        <!-- Product Images -->
        <div class="product-images">
            <?php if ($images_result->num_rows > 0): ?>
                <!-- Main Image -->
                <?php 
                $images_result->data_seek(0);
                $first_image = $images_result->fetch_assoc(); 
                ?>
                <div class="main-image" style="margin-bottom: 1rem; text-align: center;">
                    <img src="<?php echo SITE_URL; ?>/uploads/<?php echo $first_image['image_path']; ?>" 
                         alt="<?php echo $product['title']; ?>" 
                         id="main-product-image"
                         style="max-width: 100%; max-height: 400px; object-fit: contain; border-radius: 4px;">
                </div>
                
                <!-- Thumbnails -->
                <?php if ($images_result->num_rows > 1): ?>
                    <div class="thumbnails" style="display: flex; gap: 0.5rem; flex-wrap: wrap; justify-content: center;">
                        <?php 
                        // Reset pointer and display all images
                        $images_result->data_seek(0);
                        while ($image = $images_result->fetch_assoc()): 
                        ?>
                            <img src="<?php echo SITE_URL; ?>/uploads/<?php echo $image['image_path']; ?>" 
                                 alt="Thumbnail" 
                                 class="thumbnail"
                                 data-image="<?php echo SITE_URL; ?>/uploads/<?php echo $image['image_path']; ?>"
                                 style="width: 80px; height: 80px; object-fit: cover; border-radius: 4px; cursor: pointer; border: 2px solid #ddd;">
                        <?php endwhile; ?>
                    </div>
                <?php endif; ?>
            <?php else: ?>
                <div class="main-image" style="text-align: center;">
                    <img src="<?php echo SITE_URL; ?>/assets/images/placeholder.jpg" 
                         alt="No image" 
                         style="max-width: 100%; max-height: 400px; object-fit: cover; border-radius: 4px;">
                </div>
            <?php endif; ?>
        </div>
        
        <!-- Product Info -->
        <div class="product-info">
            <h1 style="font-size: 2rem; margin-bottom: 0.5rem;"><?php echo htmlspecialchars($product['title']); ?></h1>
            
            <div style="color: #7f8c8d; margin-bottom: 1rem;">
                Sold by: <strong><?php echo htmlspecialchars($product['vendor_name']); ?></strong>
            </div>
            
            <div class="price" style="font-size: 1.8rem; color: #e74c3c; font-weight: bold; margin: 1.5rem 0;">
                $<?php echo number_format($product['price'], 2); ?>
            </div>
            
            <div class="stock-status" style="margin: 1rem 0;">
                <?php if ($product['stock_quantity'] > 0): ?>
                    <span style="color: #27ae60; font-weight: 500;">
                        <i class="fas fa-check-circle"></i> In Stock (<?php echo $product['stock_quantity']; ?> available)
                    </span>
                <?php else: ?>
                    <span style="color: #e74c3c; font-weight: 500;">
                        <i class="fas fa-times-circle"></i> Out of Stock
                    </span>
                <?php endif; ?>
            </div>
            
            <div class="description" style="margin: 2rem 0;">
                <h3>Description</h3>
                <p style="line-height: 1.8; color: #555;"><?php echo nl2br(htmlspecialchars($product['description'])); ?></p>
            </div>
            
            <!-- Add to Cart Form - FIXED -->
            <!-- Replace the ENTIRE "Add to Cart Form" section with this: -->
<?php if ($product['stock_quantity'] > 0): ?>
    <form method="POST" action="">
        <input type="hidden" name="product_id" value="<?php echo $product_id; ?>">
        
        <div style="margin-bottom: 1.5rem;">
            <label>Quantity:</label>
            <input type="number" name="quantity" value="1" min="1" max="<?php echo $product['stock_quantity']; ?>" 
                   style="width: 80px; padding: 0.5rem; text-align: center; border: 1px solid #ddd; border-radius: 4px;">
        </div>
        
<button type="submit" name="add_to_cart" class="btn" style="padding: 1rem 2rem; font-size: 1.1rem;"
        onclick="console.log('Button clicked'); return true;">
    <i class="fas fa-shopping-cart"></i> Add to Cart
</button>
    </form>
<?php endif; ?>
            
            <!-- Product Details -->
            <div class="product-meta" style="margin-top: 2rem; padding-top: 1rem; border-top: 1px solid #eee;">
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem;">
                    <div>
                        <strong>Category:</strong><br>
                        <?php echo ucfirst($product['category_gender']) . ' ' . $product['category_name']; ?>
                    </div>
                    <div>
                        <strong>Seller:</strong><br>
                        <?php echo htmlspecialchars($product['vendor_name']); ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
// Image gallery functionality
document.addEventListener('DOMContentLoaded', function() {
    const thumbnails = document.querySelectorAll('.thumbnail');
    const mainImage = document.getElementById('main-product-image');
    
    thumbnails.forEach(thumb => {
        thumb.addEventListener('click', function() {
            // Update main image
            mainImage.src = this.getAttribute('data-image');
            
            // Update active thumbnail
            thumbnails.forEach(t => t.style.borderColor = '#ddd');
            this.style.borderColor = '#3498db';
        });
    });
    
    // Set first thumbnail as active initially
    if (thumbnails.length > 0) {
        thumbnails[0].style.borderColor = '#3498db';
    }
});

// Quantity controls
function decreaseQuantity() {
    const input = document.getElementById('quantity');
    const min = parseInt(input.min) || 1;
    const newValue = parseInt(input.value) - 1;
    input.value = newValue >= min ? newValue : min;
}

function increaseQuantity() {
    const input = document.getElementById('quantity');
    const max = parseInt(input.max) || Infinity;
    const newValue = parseInt(input.value) + 1;
    input.value = newValue <= max ? newValue : max;
}

// Update quantity input validation
document.getElementById('quantity')?.addEventListener('input', function() {
    const max = parseInt(this.max) || Infinity;
    const min = parseInt(this.min) || 1;
    let value = parseInt(this.value);
    
    if (isNaN(value)) value = min;
    if (value < min) value = min;
    if (value > max) value = max;
    
    this.value = value;
});
</script>

<?php include 'includes/footer.php'; ?>

<script>
// Debug form submission
document.addEventListener('DOMContentLoaded', function() {
    const form = document.querySelector('form');
    if (form) {
        console.log('Form found:', form);
        
        form.addEventListener('submit', function(e) {
            console.log('Form submitting!');
            console.log('Form data:', new FormData(form));
            console.log('Product ID:', document.querySelector('input[name="product_id"]').value);
            console.log('Quantity:', document.querySelector('input[name="quantity"]').value);
            
            // Let it submit normally
        });
        
        // Check if button works
        const button = document.querySelector('button[name="add_to_cart"]');
        if (button) {
            button.addEventListener('click', function(e) {
                console.log('Add to Cart button clicked!');
            });
        }
    }
});
</script>