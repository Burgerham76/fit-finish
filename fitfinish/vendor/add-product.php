<?php
require_once '../includes/config.php';
require_once '../includes/upload.php';
requireVendor();

$page_title = "Add New Product";
include '../includes/header.php';

$vendor_id = $_SESSION['user_id'];
$errors = [];
$success = '';

// Get categories for dropdown
$categories_sql = "SELECT * FROM categories ORDER BY gender, name";
$categories_result = $conn->query($categories_sql);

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
    
    if ($price > 99999.99) {
        $errors[] = "Price is too high.";
    }
    
    // Handle image uploads
    $image_paths = [];
    $primary_image_set = false;
    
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
                        $image_paths[] = [
                            'path' => $upload_result['file_name'],
                            'is_primary' => ($i == 0 && !$primary_image_set) ? 1 : 0
                        ];
                        if ($i == 0) $primary_image_set = true;
                    }
                }
            }
        }
    } else {
        $errors[] = "At least one product image is required.";
    }
    
    // If no errors, insert product
    if (empty($errors)) {
        $conn->begin_transaction();
        
        try {
            // Insert product
            $product_sql = "INSERT INTO products (vendor_id, category_id, title, description, price, stock_quantity) VALUES (?, ?, ?, ?, ?, ?)";
            $stmt = $conn->prepare($product_sql);
            $stmt->bind_param("iissdi", $vendor_id, $category_id, $title, $description, $price, $stock_quantity);
            
            if (!$stmt->execute()) {
                throw new Exception("Failed to add product.");
            }
            
            $product_id = $stmt->insert_id;
            
            // Insert images
            foreach ($image_paths as $image) {
                $image_sql = "INSERT INTO product_images (product_id, image_path, is_primary) VALUES (?, ?, ?)";
                $img_stmt = $conn->prepare($image_sql);
                $img_stmt->bind_param("isi", $product_id, $image['path'], $image['is_primary']);
                $img_stmt->execute();
            }
            
            $conn->commit();
            $success = "Product added successfully! <a href='products.php'>View all products</a>";
            
            // Clear form
            $_POST = [];
            
        } catch (Exception $e) {
            $conn->rollback();
            $errors[] = "Error: " . $e->getMessage();
            
            // Clean up uploaded files if transaction failed
            foreach ($image_paths as $image) {
                if (file_exists(UPLOAD_PATH . $image['path'])) {
                    unlink(UPLOAD_PATH . $image['path']);
                }
            }
        }
    }
}
?>

<div class="container" style="max-width: 800px;">
    <h1>Add New Product</h1>
    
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
                    <input type="text" name="title" class="form-control" value="<?php echo $_POST['title'] ?? ''; ?>" required>
                </div>
                
                <div class="form-group">
                    <label>Description *</label>
                    <textarea name="description" class="form-control" rows="5" required><?php echo $_POST['description'] ?? ''; ?></textarea>
                </div>
                
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem;">
                    <div class="form-group">
                        <label>Price ($) *</label>
                        <input type="number" name="price" class="form-control" step="0.01" min="0.01" value="<?php echo $_POST['price'] ?? ''; ?>" required>
                    </div>
                    
                    <div class="form-group">
                        <label>Stock Quantity *</label>
                        <input type="number" name="stock_quantity" class="form-control" min="0" value="<?php echo $_POST['stock_quantity'] ?? 1; ?>" required>
                    </div>
                </div>
                
                <div class="form-group">
                    <label>Category *</label>
                    <select name="category_id" class="form-control" required>
                        <option value="">Select Category</option>
                        <?php while ($category = $categories_result->fetch_assoc()): ?>
                            <option value="<?php echo $category['category_id']; ?>" 
                                <?php echo (($_POST['category_id'] ?? '') == $category['category_id']) ? 'selected' : ''; ?>>
                                <?php echo ucfirst($category['gender']) . ' ' . $category['name']; ?>
                            </option>
                        <?php endwhile; ?>
                    </select>
                </div>
            </div>
            
            <!-- Images -->
            <div style="margin-bottom: 2rem;">
                <h3>Product Images</h3>
                <p style="color: #666; margin-bottom: 1rem;">
                    Upload up to 5 images. The first image will be set as primary. (Max 5MB each, JPG/PNG/GIF)
                </p>
                
                <div class="form-group">
                    <label>Select Images *</label>
                    <input type="file" name="images[]" class="form-control" multiple accept="image/*" required>
                    <small style="color: #666;">Hold Ctrl/Cmd to select multiple images</small>
                </div>
                
                <div id="image-preview" style="margin-top: 1rem; display: none;">
                    <h4>Selected Images:</h4>
                    <div id="preview-container" style="display: flex; flex-wrap: wrap; gap: 1rem; margin-top: 1rem;"></div>
                </div>
            </div>
            
            <!-- Submit -->
            <div style="display: flex; gap: 1rem;">
                <button type="submit" class="btn">
                    <i class="fas fa-plus"></i> Add Product
                </button>
                <a href="products.php" class="btn btn-secondary">Cancel</a>
            </div>
        </div>
    </form>
</div>

<script>
// Image preview
document.querySelector('input[name="images[]"]').addEventListener('change', function(e) {
    const previewContainer = document.getElementById('preview-container');
    const imagePreview = document.getElementById('image-preview');
    previewContainer.innerHTML = '';
    
    if (this.files.length > 0) {
        imagePreview.style.display = 'block';
        
        for (let i = 0; i < this.files.length; i++) {
            const file = this.files[i];
            const reader = new FileReader();
            
            reader.onload = function(e) {
                const img = document.createElement('img');
                img.src = e.target.result;
                img.style.width = '100px';
                img.style.height = '100px';
                img.style.objectFit = 'cover';
                img.style.borderRadius = '4px';
                img.style.border = '1px solid #ddd';
                previewContainer.appendChild(img);
            }
            
            reader.readAsDataURL(file);
        }
    } else {
        imagePreview.style.display = 'none';
    }
});

// Price validation
document.querySelector('input[name="price"]').addEventListener('input', function(e) {
    if (this.value < 0) this.value = 0;
});
</script>

<?php include '../includes/footer.php'; ?>