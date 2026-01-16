<?php
// Database connection
$conn = new mysqli('localhost', 'root', '', 'fit_and_finish');

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Hash the password '1234'
$password_hash = password_hash('1234', PASSWORD_DEFAULT);
$email = 'admin@fitandfinish.com';
$name = 'System Administrator';

// Check if admin already exists
$check_sql = "SELECT user_id FROM users WHERE email = ?";
$stmt = $conn->prepare($check_sql);
$stmt->bind_param("s", $email);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows > 0) {
    echo "Admin user already exists!";
} else {
    // Insert admin user
    $sql = "INSERT INTO users (email, password_hash, full_name, role) VALUES (?, ?, ?, 'admin')";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("sss", $email, $password_hash, $name);
    
    if ($stmt->execute()) {
        echo "✅ Admin user created successfully!<br>";
        echo "Email: <strong>admin@fitandfinish.com</strong><br>";
        echo "Password: <strong>1234</strong><br><br>";
        echo "<a href='login.php'>Click here to login</a>";
    } else {
        echo "Error creating admin user: " . $conn->error;
    }
}

$conn->close();
?>