<?php
require_once 'includes/config.php';
session_start();

echo "<h2>Cart Debugging</h2>";

// Check session
echo "<h3>Session Data:</h3>";
echo "<pre>";
print_r($_SESSION);
echo "</pre>";

// Check if logged in
if (isset($_SESSION['user_id'])) {
    echo "<p>✅ User ID in session: " . $_SESSION['user_id'] . "</p>";
    echo "<p>✅ User Role: " . $_SESSION['role'] . "</p>";
    
    // Check cart in database
    $sql = "SELECT * FROM cart WHERE user_id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $_SESSION['user_id']);
    $stmt->execute();
    $result = $stmt->get_result();
    
    echo "<h3>Cart Items in Database:</h3>";
    if ($result->num_rows > 0) {
        echo "<table border='1'>";
        echo "<tr><th>Cart ID</th><th>Product ID</th><th>Quantity</th><th>Added At</th></tr>";
        while ($row = $result->fetch_assoc()) {
            echo "<tr>";
            echo "<td>" . $row['cart_id'] . "</td>";
            echo "<td>" . $row['product_id'] . "</td>";
            echo "<td>" . $row['quantity'] . "</td>";
            echo "<td>" . $row['added_at'] . "</td>";
            echo "</tr>";
        }
        echo "</table>";
    } else {
        echo "<p>❌ No items in cart</p>";
    }
    
    // Check products
    echo "<h3>Available Products:</h3>";
    $products_sql = "SELECT product_id, title, vendor_id FROM products WHERE is_active = 1 LIMIT 5";
    $products_result = $conn->query($products_sql);
    if ($products_result->num_rows > 0) {
        echo "<table border='1'>";
        echo "<tr><th>Product ID</th><th>Title</th><th>Vendor ID</th></tr>";
        while ($row = $products_result->fetch_assoc()) {
            echo "<tr>";
            echo "<td>" . $row['product_id'] . "</td>";
            echo "<td>" . $row['title'] . "</td>";
            echo "<td>" . $row['vendor_id'] . "</td>";
            echo "</tr>";
        }
        echo "</table>";
    }
    
} else {
    echo "<p>❌ NOT logged in</p>";
}

// Test product-detail.php POST handling
echo "<h3>Test Adding to Cart:</h3>";
echo '<form action="debug-cart.php" method="POST">';
echo '<input type="hidden" name="test_add_to_cart" value="1">';
echo '<input type="number" name="product_id" placeholder="Product ID" required>';
echo '<input type="number" name="quantity" value="1" min="1">';
echo '<button type="submit">Test Add to Cart</button>';
echo '</form>';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['test_add_to_cart'])) {
    $product_id = (int)$_POST['product_id'];
    $quantity = (int)$_POST['quantity'];
    
    if (!isset($_SESSION['user_id'])) {
        echo "<p style='color:red;'>❌ Not logged in</p>";
    } else {
        // Try to add to cart
        $check_sql = "SELECT * FROM products WHERE product_id = ? AND is_active = 1";
        $stmt = $conn->prepare($check_sql);
        $stmt->bind_param("i", $product_id);
        $stmt->execute();
        $product = $stmt->get_result()->fetch_assoc();
        
        if (!$product) {
            echo "<p style='color:red;'>❌ Product not found or inactive</p>";
        } else {
            // Check if already in cart
            $cart_sql = "SELECT cart_id, quantity FROM cart WHERE user_id = ? AND product_id = ?";
            $cart_stmt = $conn->prepare($cart_sql);
            $cart_stmt->bind_param("ii", $_SESSION['user_id'], $product_id);
            $cart_stmt->execute();
            $cart_result = $cart_stmt->get_result();
            
            if ($cart_result->num_rows > 0) {
                // Update
                $cart_item = $cart_result->fetch_assoc();
                $update_sql = "UPDATE cart SET quantity = quantity + ? WHERE cart_id = ?";
                $update_stmt = $conn->prepare($update_sql);
                $update_stmt->bind_param("ii", $quantity, $cart_item['cart_id']);
                if ($update_stmt->execute()) {
                    echo "<p style='color:green;'>✅ Cart updated</p>";
                }
            } else {
                // Insert
                $insert_sql = "INSERT INTO cart (user_id, product_id, quantity) VALUES (?, ?, ?)";
                $insert_stmt = $conn->prepare($insert_sql);
                $insert_stmt->bind_param("iii", $_SESSION['user_id'], $product_id, $quantity);
                if ($insert_stmt->execute()) {
                    echo "<p style='color:green;'>✅ Added to cart</p>";
                }
            }
        }
    }
}
?>