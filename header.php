<?php
// Include database config (require_once prevents duplicate inclusion)
if (!function_exists('getCurrentUserId')) {
    require_once '../config/database.php';
}
$current_user_id = getCurrentUserId();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo isset($page_title) ? $page_title : 'Tool Rental'; ?></title>
    <?php
    // Determine correct path to CSS based on current file location
    $css_path = (strpos($_SERVER['PHP_SELF'], '/includes/') !== false) ? '../css/style.css' : 'css/style.css';
    ?>
    <link rel="stylesheet" href="<?php echo $css_path; ?>">
</head>
<body>
    <nav class="navbar">
        <div class="container">
            <?php
            // Determine correct base path for navigation links
            $base_path = (strpos($_SERVER['PHP_SELF'], '/includes/') !== false) ? '../' : '';
            ?>
            <a href="<?php echo $base_path; ?>index.php" class="logo">🔧 ToolRent</a>
            <div class="nav-links">
                <a href="<?php echo $base_path; ?>index.php">Home</a>
                <?php if (isLoggedIn()): ?>
                    <span class="user-name">👤 <?php echo $_SESSION['name'] ?? 'User'; ?></span>
                    <a href="<?php echo $base_path; ?>profile.php">Profile</a>
                    <a href="<?php echo $base_path; ?>my_items.php">My Items</a>
                    <a href="<?php echo $base_path; ?>cart.php">🛒 Cart</a>
                    <a href="<?php echo $base_path; ?>orders.php">Orders</a>
                    <a href="<?php echo $base_path; ?>pending_requests.php">📋 Pending Requests</a>
                    <a href="<?php echo $base_path; ?>messages.php">💬 Messages</a>
                    <a href="<?php echo $base_path; ?>wishlist.php">❤️ Wishlist</a>
                    <a href="<?php echo $base_path; ?>logout.php">Logout</a>
                <?php else: ?>
                    <a href="<?php echo $base_path; ?>login.php">Login</a>
                    <a href="<?php echo $base_path; ?>register.php" class="btn-nav">Register</a>
                <?php endif; ?>
            </div>
        </div>
    </nav>
    <main class="container">

