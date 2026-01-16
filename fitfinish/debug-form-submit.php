<?php
require_once 'includes/config.php';
session_start();

// Set test session if not set
if (!isset($_SESSION['user_id'])) {
    $_SESSION['user_id'] = 3;
    $_SESSION['role'] = 'customer';
    $_SESSION['full_name'] = 'Test User';
}

echo "<h2>Form Submit Debug</h2>";

// Log ALL POST data
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    echo "<h3 style='color:green;'>✅ FORM WAS SUBMITTED!</h3>";
    echo "<pre>";
    print_r($_POST);
    echo "</pre>";
    
    // Check what was submitted
    if (isset($_POST['add_to_cart'])) {
        echo "<p>✅ add_to_cart button was clicked</p>";
    }
    
    // Try to add to cart
    if (isset($_POST['product_id'])) {
        $product_id = (int)$_POST['product_id'];
        $quantity = (int)($_POST['quantity'] ?? 1);
        
        $sql = "INSERT INTO cart (user_id, product_id, quantity) VALUES (?, ?, ?)";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("iii", $_SESSION['user_id'], $product_id, $quantity);
        
        if ($stmt->execute()) {
            echo "<p style='color:green;'>✅ Added to cart successfully!</p>";
        } else {
            echo "<p style='color:red;'>❌ Error: " . $conn->error . "</p>";
        }
    }
}

// Test with EXACT same form as product-detail.php
echo "<h3>Testing EXACT product-detail form:</h3>";
?>
<form method="POST" action="">
    <input type="hidden" name="product_id" value="2">
    
    <div class="form-group" style="margin-bottom: 1.5rem;">
        <label>Quantity:</label>
        <div class="quantity-controls" style="display: flex; align-items: center; gap: 0.5rem;">
            <button type="button" class="quantity-btn" onclick="decreaseQuantity()">-</button>
            <input type="number" name="quantity" id="quantity" value="1" min="1" max="50" 
                   style="width: 80px; padding: 0.5rem; text-align: center; border: 1px solid #ddd; border-radius: 4px;">
            <button type="button" class="quantity-btn" onclick="increaseQuantity()">+</button>
        </div>
    </div>
    
    <button type="submit" name="add_to_cart" class="btn" style="padding: 1rem 2rem; font-size: 1.1rem;">
        <i class="fas fa-shopping-cart"></i> Add to Cart
    </button>
</form>

<script>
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
</script>

<?php
// Also test a SIMPLE form
echo "<h3>Simple Form (for comparison):</h3>";
?>
<form method="POST" action="">
    <input type="hidden" name="test_simple" value="1">
    <input type="hidden" name="product_id" value="2">
    Quantity: <input type="number" name="quantity" value="1">
    <button type="submit">Simple Add to Cart</button>
</form>