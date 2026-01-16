<?php
require_once 'includes/config.php';

// Start session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

echo "<h2>Add to Cart Debug</h2>";

// Simulate product detail page POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    echo "<h3>POST Data Received:</h3>";
    echo "<pre>";
    print_r($_POST);
    echo "</pre>";
    
    // Check if it's an add to cart request
    if (isset($_POST['add_to_cart'])) {
        echo "✅ add_to_cart POST detected<br>";
        
        // Check product ID
        $product_id = $_POST['product_id'] ?? 0;
        echo "Product ID from POST: $product_id<br>";
        
        // Check quantity
        $quantity = $_POST['quantity'] ?? 1;
        echo "Quantity: $quantity<br>";
        
        // Check if logged in
        if (isset($_SESSION['user_id'])) {
            echo "✅ User logged in: " . $_SESSION['user_id'] . "<br>";
            
            // Check if product exists
            $check_sql = "SELECT * FROM products WHERE product_id = ? AND is_active = 1";
            $stmt = $conn->prepare($check_sql);
            $stmt->bind_param("i", $product_id);
            $stmt->execute();
            $result = $stmt->get_result();
            
            if ($result->num_rows > 0) {
                $product = $result->fetch_assoc();
                echo "✅ Product found: " . $product['title'] . "<br>";
                
                // Try to add to cart
                $insert_sql = "INSERT INTO cart (user_id, product_id, quantity) VALUES (?, ?, ?)";
                $insert_stmt = $conn->prepare($insert_sql);
                $insert_stmt->bind_param("iii", $_SESSION['user_id'], $product_id, $quantity);
                
                if ($insert_stmt->execute()) {
                    echo "✅ SUCCESS! Added to cart. Cart ID: " . $insert_stmt->insert_id . "<br>";
                } else {
                    echo "❌ FAILED: " . $conn->error . "<br>";
                    
                    // Try update if duplicate
                    if (strpos($conn->error, "Duplicate") !== false) {
                        echo "Item already in cart, trying update...<br>";
                        $update_sql = "UPDATE cart SET quantity = quantity + ? WHERE user_id = ? AND product_id = ?";
                        $update_stmt = $conn->prepare($update_sql);
                        $update_stmt->bind_param("iii", $quantity, $_SESSION['user_id'], $product_id);
                        if ($update_stmt->execute()) {
                            echo "✅ Updated quantity instead!<br>";
                        }
                    }
                }
            } else {
                echo "❌ Product not found or inactive<br>";
            }
        } else {
            echo "❌ Not logged in<br>";
        }
    }
}

// Test form
echo "<h3>Test Add to Cart Form:</h3>";
echo '<form method="POST" action="">';
echo '<input type="hidden" name="add_to_cart" value="1">';
echo '<input type="hidden" name="product_id" value="2">'; // Your product ID
echo 'Quantity: <input type="number" name="quantity" value="1" min="1">';
echo '<button type="submit">Test Add to Cart</button>';
echo '</form>';

// Show current cart
if (isset($_SESSION['user_id'])) {
    echo "<h3>Current Cart (Database):</h3>";
    $cart_sql = "SELECT * FROM cart WHERE user_id = ?";
    $stmt = $conn->prepare($cart_sql);
    $stmt->bind_param("i", $_SESSION['user_id']);
    $stmt->execute();
    $cart_result = $stmt->get_result();
    
    if ($cart_result->num_rows > 0) {
        echo "<table border='1'>";
        while ($row = $cart_result->fetch_assoc()) {
            echo "<tr>";
            echo "<td>Cart ID: " . $row['cart_id'] . "</td>";
            echo "<td>Product ID: " . $row['product_id'] . "</td>";
            echo "<td>Quantity: " . $row['quantity'] . "</td>";
            echo "</tr>";
        }
        echo "</table>";
    } else {
        echo "Cart is empty<br>";
    }
}
?>