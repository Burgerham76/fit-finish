<?php
require_once 'config.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo SITE_NAME; ?> - <?php echo $page_title ?? 'Multi-Vendor Fashion'; ?></title>
    <link rel="stylesheet" href="<?php echo SITE_URL; ?>/assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <!-- In includes/header.php, update all navigation links: -->
<nav class="navbar">
    <div class="container">
        <div class="nav-brand">
            <a href="<?php echo SITE_URL; ?>/index.php">Fit & Finish</a>
        </div>
        
        <div class="nav-search">
            <form action="<?php echo SITE_URL; ?>/shop.php" method="GET" class="search-form">
                <input type="text" name="search" placeholder="Search products..." value="<?php echo $_GET['search'] ?? ''; ?>">
                <button type="submit"><i class="fas fa-search"></i></button>
            </form>
        </div>
        
        <div class="nav-menu">
            <a href="<?php echo SITE_URL; ?>/index.php"><i class="fas fa-home"></i> Home</a>
            <a href="<?php echo SITE_URL; ?>/shop.php"><i class="fas fa-store"></i> Shop</a>
            
            <?php if (isLoggedIn()): ?>
                <a href="<?php echo SITE_URL; ?>/cart.php"><i class="fas fa-shopping-cart"></i> Cart 
                <?php 
                // Count cart items
                if (isset($_SESSION['user_id'])) {
                    $count_sql = "SELECT COUNT(*) as count FROM cart WHERE user_id = ?";
                    $stmt = $conn->prepare($count_sql);
                    $stmt->bind_param("i", $_SESSION['user_id']);
                    $stmt->execute();
                    $result = $stmt->get_result();
                    $cart_count = $result->fetch_assoc()['count'];
                    if ($cart_count > 0) {
                        echo '<span class="cart-count">' . $cart_count . '</span>';
                    }
                }
                ?>
                </a>
                
                <div class="dropdown">
                    <a href="#"><i class="fas fa-user"></i> <?php echo $_SESSION['full_name']; ?> <i class="fas fa-chevron-down"></i></a>
                    <div class="dropdown-content">
                        <a href="<?php echo SITE_URL; ?>/my-orders.php"><i class="fas fa-box"></i> My Orders</a>
                        <?php if ($_SESSION['role'] === 'vendor'): ?>
                            <a href="<?php echo SITE_URL; ?>/vendor/dashboard.php"><i class="fas fa-chart-line"></i> Vendor Dashboard</a>
                        <?php elseif ($_SESSION['role'] === 'admin'): ?>
                            <a href="<?php echo SITE_URL; ?>/admin/index.php"><i class="fas fa-cog"></i> Admin Panel</a>
                        <?php else: ?>
                            <a href="<?php echo SITE_URL; ?>/apply-seller.php"><i class="fas fa-store-alt"></i> Become a Seller</a>
                        <?php endif; ?>
                        <a href="<?php echo SITE_URL; ?>/logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a>
                    </div>
                </div>
            <?php else: ?>
                <a href="<?php echo SITE_URL; ?>/login.php"><i class="fas fa-sign-in-alt"></i> Login</a>
                <a href="<?php echo SITE_URL; ?>/register.php"><i class="fas fa-user-plus"></i> Register</a>
            <?php endif; ?>
        </div>
    </div>
</nav>
    
    <main class="container">