<?php
require_once '../includes/config.php';
require_once '../includes/upload.php';
requireVendor();

$page_title = "Edit Product";
include '../includes/header.php';

$vendor_id = $_SESSION['user_id'];
$errors = [];
$success = '';

// Check product ID
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header('Location: products.php');
    exit();
}

$product_id = (int)$_GET['id'];

// Verify product belongs to vendor
$check_sql = "SELECT * FROM products WHERE product_id = ? AND vendor_id = ?";
$stmt = $conn->prepare($check_sql);
$stmt->bind_param("ii", $product_id, $vendor_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    header('Location: products.php');
    exit();
}

$product = $result->fetch_assoc();

// Get categories
$categories_sql = "SELECT * FROM categories ORDER BY gender, name";
$categories_result = $conn->query($categories_sql);

// Get existing images
$images_sql = "SELECT * FROM product_images WHERE product_id = ? ORDER BY is_primary DESC";
$img_stmt = $conn->prepare($images_sql);
$img_stmt->bind_param("i", $product_id);
$img_stmt->execute();
$existing_images = $img_stmt->get_result();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = sanitize($_POST['title']);
    $description = sanitize($_POST['description']);
    $price = (float)$_POST['price'];
    $category_id = (int)$_POST['category_id'];
    $stock_quantity = (int)$_POST['stock_quantity'];
    
    // Validate
    if (empty($title) || empty($description) || $price <= 0 || $category_id <= 0) {
        $errors[] = "Please fill all required fields correctly.";
    }
    
    // Handle new image uploads
    $new_image_paths = [];
    
    if (isset($_FILES['images']) && !empty($_FILES['images']['name'][0])) {
        $total_images = count($_FILES['images']['name']);
        
        if ($total_images > 5) {
            $errors[] = "Maximum 5 images allowed per product.";
        } else {
            for ($i = 0; $i < $total_images; $i++) {
                if ($_FILES['images']['error'][$i] === UPLOAD_ERR_OK) {
                    $file = [
                        'name' => $_FILES['images']['name'][$i],
                        'type' => $_FILES['images']['type'][$i],
                        'tmp_name' => $_FILES['images']['tmp_name'][$i],
                        'error' => $_FILES['images']['error'][$i],
                        'size' => $_FILES['images']['size'][$i]
                    ];
                    
                    $upload_result = handleImageUpload($file, 'product');
                    
                    if (isset($upload_result['errors'])) {
                        $errors = array_merge($errors, $upload_result['errors']);
                    } else {
                        $new_image_paths[] = $upload_result['file_name'];
                    }
                }
            }
        }
    }
    
    // Handle image deletions
    $deleted_images = isset($_POST['delete_images']) ? $_POST['delete_images'] : [];
    
    // If no errors, update product
    if (empty($errors)) {
        $conn->begin_transaction();
        
        try {
            // Update product
            $update_sql = "UPDATE products SET title = ?, description = ?, price = ?, category_id = ?, stock_quantity = ? WHERE product_id = ? AND vendor_id = ?";
            $stmt = $conn->prepare($update_sql);
            $stmt->bind_param("ssdiiii", $title, $description, $price, $category_id, $stock_quantity, $product_id, $vendor_id);
            
            if (!$stmt->execute()) {
                throw new Exception("Failed to update product.");
            }
            
            // Delete selected images
            if (!empty($deleted_images)) {
                foreach ($deleted_images as $image_id) {
                    $image_id = (int)$image_id;
                    
                    // Get image path before deleting
                    $get_path_sql = "SELECT image_path FROM product_images WHERE image_id = ? AND product_id = ?";
                    $path_stmt = $conn->prepare($get_path_sql);
                    $path_stmt->bind_param("ii", $image_id, $product_id);
                    $path_stmt->execute();
                    $path_result = $path_stmt->get_result();
                    
                    if ($path_result->num_rows > 0) {
                        $image_path = $path_result->fetch_assoc()['image_path'];
                        
                        // Delete from database
                        $delete_sql = "DELETE FROM product_images WHERE image_id = ? AND product_id = ?";
                        $del_stmt = $conn->prepare($delete_sql);
                        $del_stmt->bind_param("ii", $image_id, $product_id);
                        $del_stmt->execute();
                        
                        // Delete file
                        if (file_exists(UPLOAD_PATH . $image_path)) {
                            unlink(UPLOAD_PATH . $image_path);
                        }
                    }
                }
                
                // If primary image was deleted, set a new one
                $check_primary_sql = "SELECT COUNT(*) as count FROM product_images WHERE product_id = ? AND is_primary = 1";
                $check_stmt = $conn->prepare($check_primary_sql);
                $check_stmt->bind_param("i", $product_id);
                $check_stmt->execute();
                $check_result = $check_stmt->get_result();
                $has_primary = $check_result->fetch_assoc()['count'];
                
                if ($has_primary == 0) {
                    $set_primary_sql = "UPDATE product_images SET is_primary = 1 WHERE product_id = ? LIMIT 1";
                    $set_stmt = $conn->prepare($set_primary_sql);
                    $set_stmt->bind_param("i", $product_id);
                    $set_stmt->execute();
                }
            }
            
            // Add new images
            foreach ($new_image_paths as $path) {
                $is_primary = 0;
                
                // Check if this is the first image
                $count_sql = "SELECT COUNT(*) as count FROM product_images WHERE product_id = ?";
                $count_stmt = $conn->prepare($count_sql);
                $count_stmt->bind_param("i", $product_id);
                $count_stmt->execute();
                $count_result = $count_stmt->get_result();
                $image_count = $count_result->fetch_assoc()['count'];
                
                if ($image_count == 0) {
                    $is_primary = 1;
                }
                
                $insert_sql = "INSERT INTO product_images (product_id, image_path, is_primary) VALUES (?, ?, ?)";
                $insert_stmt = $conn->prepare($insert_sql);
                $insert_stmt->bind_param("isi", $product_id, $path, $is_primary);
                $insert_stmt->execute();
            }
            
            $conn->commit();
            $success = "Product updated successfully!";
            
            // Refresh product data
            $stmt = $conn->prepare($check_sql);
            $stmt->bind_param("ii", $product_id, $vendor_id);
            $stmt->execute();
            $product = $stmt->get_result()->fetch_assoc();
            
            // Refresh images
            $img_stmt->execute();
            $existing_images = $img_stmt->get_result();
            
        } catch (Exception $e) {
            $conn->rollback();
            $errors[] = "Error: " . $e->getMessage();
            
            // Clean up uploaded files if transaction failed
            foreach ($new_image_paths as $path) {
                if (file_exists(UPLOAD_PATH . $path)) {
                    unlink(UPLOAD_PATH . $path);
                }
            }
        }
    }
}
?>

<div class="container" style="max-width: 800px;">
    <h1>Edit Product</h1>
    
    <?php if (!empty($errors)): ?>
        <div class="alert alert-danger">
            <h4>Please fix the following errors:</h4>
            <ul>
                <?php foreach ($errors as $error): ?>
                    <li><?php echo $error; ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>
    
    <?php if ($success): ?>
        <div class="alert alert-success"><?php echo $success; ?></div>
    <?php endif; ?>
    
    <form method="POST" action="" enctype="multipart/form-data">
        <div style="background: white; padding: 2rem; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.1);">
            <!-- Basic Info -->
            <div style="margin-bottom: 2rem;">
                <h3>Basic Information</h3>
                
                <div class="form-group">
                    <label>Product Title *</label>
                    <input type="text" name="title" class="form-control" value="<?php echo htmlspecialchars($product['title']); ?>" required>
                </div>
                
                <div class="form-group">
                    <label>Description *</label>
                    <textarea name="description" class="form-control" rows="5" required><?php echo htmlspecialchars($product['description']); ?></textarea>
                </div>
                
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem;">
                    <div class="form-group">
                        <label>Price ($) *</label>
                        <input type="number" name="price" class="form-control" step="0.01" min="0.01" value="<?php echo $product['price']; ?>" required>
                    </div>
                    
                    <div class="form-group">
                        <label>Stock Quantity *</label>
                        <input type="number" name="stock_quantity" class="form-control" min="0" value="<?php echo $product['stock_quantity']; ?>" required>
                    </div>
                </div>
                
                <div class="form-group">
                    <label>Category *</label>
                    <select name="category_id" class="form-control" required>
                        <?php 
                        $categories_result->data_seek(0); // Reset pointer
                        while ($category = $categories_result->fetch_assoc()): 
                        ?>
                            <option value="<?php echo $category['category_id']; ?>" 
                                <?php echo ($product['category_id'] == $category['category_id']) ? 'selected' : ''; ?>>
                                <?php echo ucfirst($category['gender']) . ' ' . $category['name']; ?>
                            </option>
                        <?php endwhile; ?>
                    </select>
                </div>
            </div>
            
            <!-- Existing Images -->
            <div style="margin-bottom: 2rem;">
                <h3>Current Images</h3>
                
                <?php if ($existing_images->num_rows > 0): ?>
                    <div style="display: flex; flex-wrap: wrap; gap: 1rem; margin-top: 1rem;">
                        <?php while ($image = $existing_images->fetch_assoc()): ?>
                            <div style="position: relative;">
                                <img src="<?php echo SITE_URL; ?>/uploads/<?php echo $image['image_path']; ?>" 
                                     style="width: 150px; height: 150px; object-fit: cover; border-radius: 4px; border: 2px solid <?php echo $image['is_primary'] ? '#3498db' : '#ddd'; ?>;">
                                
                                <div style="position: absolute; top: 5px; left: 5px; background: rgba(0,0,0,0.7); color: white; padding: 0.25rem 0.5rem; border-radius: 4px; font-size: 0.8rem;">
                                    <?php echo $image['is_primary'] ? 'Primary' : ''; ?>
                                </div>
                                
                                <div style="margin-top: 0.5rem; text-align: center;">
                                    <label>
                                        <input type="checkbox" name="delete_images[]" value="<?php echo $image['image_id']; ?>">
                                        Delete
                                    </label>
                                </div>
                            </div>
                        <?php endwhile; ?>
                    </div>
                <?php else: ?>
                    <p style="color: #666;">No images uploaded yet.</p>
                <?php endif; ?>
            </div>
            
            <!-- New Images -->
            <div style="margin-bottom: 2rem;">
                <h3>Add New Images</h3>
                <p style="color: #666; margin-bottom: 1rem;">
                    Upload additional images (Max 5MB each, JPG/PNG/GIF)
                </p>
                
                <div class="form-group">
                    <label>Select Images</label>
                    <input type="file" name="images[]" class="form-control" multiple accept="image/*">
                    <small style="color: #666;">Hold Ctrl/Cmd to select multiple images</small>
                </div>
            </div>
            
            <!-- Submit -->
            <div style="display: flex; gap: 1rem;">
                <button type="submit" class="btn">
                    <i class="fas fa-save"></i> Update Product
                </button>
                <a href="products.php" class="btn btn-secondary">Cancel</a>
                <a href="../product-detail.php?id=<?php echo $product_id; ?>" class="btn btn-secondary" target="_blank">
                    <i class="fas fa-eye"></i> View Product
                </a>
            </div>
        </div>
    </form>
</div>

<?php include '../includes/footer.php'; ?>