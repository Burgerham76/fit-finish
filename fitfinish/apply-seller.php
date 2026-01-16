<?php
require_once 'includes/config.php';
$page_title = "Become a Seller";
include 'includes/header.php';

// Require login
if (!isLoggedIn()) {
    header('Location: login.php');
    exit();
}

// Check if user is already a vendor or has pending application
$check_sql = "SELECT role FROM users WHERE user_id = ?";
$stmt = $conn->prepare($check_sql);
$stmt->bind_param("i", $_SESSION['user_id']);
$stmt->execute();
$result = $stmt->get_result();
$user = $result->fetch_assoc();

if ($user['role'] == 'vendor') {
    header('Location: vendor/dashboard.php');
    exit();
}

// Check for pending application
$app_sql = "SELECT status FROM vendor_applications WHERE user_id = ? AND status = 'pending'";
$app_stmt = $conn->prepare($app_sql);
$app_stmt->bind_param("i", $_SESSION['user_id']);
$app_stmt->execute();
$app_result = $app_stmt->get_result();

$error = '';
$success = '';

if ($app_result->num_rows > 0) {
    $error = "You already have a pending vendor application.";
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $business_name = sanitize($_POST['business_name']);
    $business_description = sanitize($_POST['business_description']);
    $contact_email = sanitize($_POST['contact_email']);
    $contact_phone = sanitize($_POST['contact_phone']);
    
    if (empty($business_name) || empty($business_description) || empty($contact_email)) {
        $error = "Please fill all required fields.";
    } else {
        $insert_sql = "INSERT INTO vendor_applications (user_id, business_name, business_description, contact_email, contact_phone, status) VALUES (?, ?, ?, ?, ?, 'pending')";
        $stmt = $conn->prepare($insert_sql);
        $stmt->bind_param("issss", $_SESSION['user_id'], $business_name, $business_description, $contact_email, $contact_phone);
        
        if ($stmt->execute()) {
            $success = "Your application has been submitted successfully! We will review it and get back to you soon.";
        } else {
            $error = "Failed to submit application. Please try again.";
        }
    }
}
?>

<div class="container" style="max-width: 800px; margin: 2rem auto;">
    <h1>Become a Seller on Fit & Finish</h1>
    
    <div style="background: #e8f4ff; padding: 1.5rem; border-radius: 8px; margin: 1.5rem 0;">
        <h3 style="color: #3498db;"><i class="fas fa-info-circle"></i> Vendor Benefits</h3>
        <ul style="margin-top: 1rem; padding-left: 1.5rem;">
            <li>Sell your products to thousands of customers</li>
            <li>Easy-to-use dashboard to manage products and orders</li>
            <li>Receive payments directly</li>
            <li>No setup fees - only commission on sales</li>
            <li>Marketing support from our team</li>
        </ul>
    </div>
    
    <?php if ($error): ?>
        <div class="alert alert-danger"><?php echo $error; ?></div>
    <?php endif; ?>
    
    <?php if ($success): ?>
        <div class="alert alert-success"><?php echo $success; ?></div>
    <?php elseif ($app_result->num_rows == 0): ?>
        <form method="POST" action="">
            <div style="background: white; padding: 2rem; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.1);">
                <h2>Vendor Application Form</h2>
                <p style="color: #666; margin-bottom: 1.5rem;">
                    Please provide accurate information about your business. Our team will review your application within 2-3 business days.
                </p>
                
                <div class="form-group">
                    <label>Business Name *</label>
                    <input type="text" name="business_name" class="form-control" required>
                </div>
                
                <div class="form-group">
                    <label>Business Description *</label>
                    <textarea name="business_description" class="form-control" rows="5" required placeholder="Tell us about your business, what you sell, your experience, etc."></textarea>
                </div>
                
                <div class="form-group">
                    <label>Contact Email *</label>
                    <input type="email" name="contact_email" class="form-control" required>
                    <small style="color: #666;">This email will be used for business communications</small>
                </div>
                
                <div class="form-group">
                    <label>Contact Phone</label>
                    <input type="tel" name="contact_phone" class="form-control">
                </div>
                
                <div style="background: #f8f9fa; padding: 1.5rem; border-radius: 4px; margin: 1.5rem 0;">
                    <h4>Terms & Conditions</h4>
                    <p style="font-size: 0.9rem; color: #666;">
                        By submitting this application, you agree to our Vendor Agreement. You will be responsible for:
                    </p>
                    <ul style="font-size: 0.9rem; color: #666; padding-left: 1.5rem;">
                        <li>Providing accurate product descriptions and images</li>
                        <li>Maintaining adequate stock levels</li>
                        <li>Shipping orders within 2-3 business days</li>
                        <li>Providing excellent customer service</li>
                        <li>Paying applicable commissions on sales</li>
                    </ul>
                </div>
                
                <button type="submit" class="btn">
                    Submit Application
                </button>
            </div>
        </form>
    <?php endif; ?>
</div>

<?php include 'includes/footer.php'; ?>