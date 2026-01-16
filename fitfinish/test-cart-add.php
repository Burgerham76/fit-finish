<?php
require_once 'includes/config.php';

// Start session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

echo "<h2>Direct Cart Add Test</h2>";

// Use existing product ID 2
$product_id = 2;
$user_id = $_SESSION['user_id'] ?? 0;
$quantity = 1;

if ($user_id == 0) {
    echo "❌ Not logged in";
    exit;
}

echo "User ID: $user_id<br>";
echo "Product ID: $product_id<br>";

// 1. Check if product exists and is active
$check_sql = "SELECT * FROM products WHERE product_id = ? AND is_active = 1";
$stmt = $conn->prepare($check_sql);
$stmt->bind_param("i", $product_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows == 0) {
    echo "❌ Product not found or inactive<br>";
} else {
    $product = $result->fetch_assoc();
    echo "✅ Product found: " . $product['title'] . "<br>";
    echo "Vendor ID: " . $product['vendor_id'] . "<br>";
    echo "Stock: " . $product['stock_quantity'] . "<br>";
    
    // 2. Try to add to cart
    $insert_sql = "INSERT INTO cart (user_id, product_id, quantity) VALUES (?, ?, ?)";
    $insert_stmt = $conn->prepare($insert_sql);
    $insert_stmt->bind_param("iii", $user_id, $product_id, $quantity);
    
    if ($insert_stmt->execute()) {
        echo "✅ SUCCESS! Added to cart. Cart ID: " . $insert_stmt->insert_id . "<br>";
        
        // Verify
        $verify_sql = "SELECT * FROM cart WHERE user_id = ?";
        $verify_stmt = $conn->prepare($verify_sql);
        $verify_stmt->bind_param("i", $user_id);
        $verify_stmt->execute();
        $verify_result = $verify_stmt->get_result();
        
        echo "Cart items: " . $verify_result->num_rows . "<br>";
        
        // Show cart
        echo "<h3>Cart Contents:</h3>";
        while ($item = $verify_result->fetch_assoc()) {
            echo "Cart ID: " . $item['cart_id'] . ", ";
            echo "Product ID: " . $item['product_id'] . ", ";
            echo "Quantity: " . $item['quantity'] . "<br>";
        }
        
    } else {
        echo "❌ FAILED to add to cart. Error: " . $conn->error . "<br>";
        
        // Check for foreign key or unique constraint
        if (strpos($conn->error, "foreign key") !== false) {
            echo "Foreign key constraint failed!<br>";
            
            // Check if user exists
            $user_sql = "SELECT * FROM users WHERE user_id = ?";
            $user_stmt = $conn->prepare($user_sql);
            $user_stmt->bind_param("i", $user_id);
            $user_stmt->execute();
            $user_result = $user_stmt->get_result();
            echo "User exists: " . ($user_result->num_rows > 0 ? "Yes" : "No") . "<br>";
            
            // Check if product exists
            $prod_sql = "SELECT * FROM products WHERE product_id = ?";
            $prod_stmt = $conn->prepare($prod_sql);
            $prod_stmt->bind_param("i", $product_id);
            $prod_stmt->execute();
            $prod_result = $prod_stmt->get_result();
            echo "Product exists: " . ($prod_result->num_rows > 0 ? "Yes" : "No") . "<br>";
        }
        
        if (strpos($conn->error, "Duplicate entry") !== false) {
            echo "Item already in cart! Try updating quantity.<br>";
            
            // Try update instead
            $update_sql = "UPDATE cart SET quantity = quantity + 1 WHERE user_id = ? AND product_id = ?";
            $update_stmt = $conn->prepare($update_sql);
            $update_stmt->bind_param("ii", $user_id, $product_id);
            if ($update_stmt->execute()) {
                echo "✅ Updated quantity instead!<br>";
            }
        }
    }
}

// Check cart table structure
echo "<h3>Cart Table Structure:</h3>";
$structure = $conn->query("DESCRIBE cart");
echo "<table border='1'>";
while ($row = $structure->fetch_assoc()) {
    echo "<tr>";
    echo "<td>" . $row['Field'] . "</td>";
    echo "<td>" . $row['Type'] . "</td>";
    echo "<td>" . $row['Null'] . "</td>";
    echo "<td>" . $row['Key'] . "</td>";
    echo "<td>" . $row['Default'] . "</td>";
    echo "</tr>";
}
echo "</table>";

// Check UNIQUE constraint
echo "<h3>Unique Constraint Check:</h3>";
$indexes = $conn->query("SHOW INDEX FROM cart");
echo "<table border='1'>";
while ($row = $indexes->fetch_assoc()) {
    echo "<tr>";
    echo "<td>" . $row['Key_name'] . "</td>";
    echo "<td>" . $row['Column_name'] . "</td>";
    echo "<td>" . $row['Non_unique'] . "</td>";
    echo "</tr>";
}
echo "</table>";
?>