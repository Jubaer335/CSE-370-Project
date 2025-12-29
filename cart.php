<?php
require_once 'config/database.php';
requireLogin();

$current_user_id = getCurrentUserId();
$conn = getDBConnection();

$error = '';
$success = '';
$cart_id = 0;

// Get or create user's cart
$cart_result = $conn->query("SELECT cart_ID FROM Profile_has_Cart WHERE profile_ID = $current_user_id");

if (!$cart_result) {
    $error = "Database error: " . $conn->error;
} elseif ($cart_result->num_rows == 0) {
    // Create new cart if user doesn't have one
    $cart_id_result = $conn->query("SELECT COALESCE(MAX(cart_ID), 0) + 1 as next_cart_id FROM Cart");
    
    if ($cart_id_result && $cart_id_result->num_rows > 0) {
        $next_cart_id = $cart_id_result->fetch_assoc()['next_cart_id'];
        $insert_cart = $conn->query("INSERT INTO Cart (cart_ID) VALUES ($next_cart_id)");
        $insert_link = $conn->query("INSERT INTO Profile_has_Cart (profile_ID, cart_ID) VALUES ($current_user_id, $next_cart_id)");
        
        if ($insert_cart && $insert_link) {
            $cart_id = $next_cart_id;
        } else {
            $error = "Failed to create cart: " . $conn->error;
        }
    } else {
        $error = "Failed to get next cart ID: " . $conn->error;
    }
} else {
    $cart = $cart_result->fetch_assoc();
    $cart_id = $cart['cart_ID'];
}

// Remove item from cart
if (isset($_GET['remove']) && $cart_id > 0) {
    $item_name = $_GET['remove'];
    $conn->query("DELETE FROM Cart_Items WHERE cart_ID = $cart_id AND item_name = '$item_name'");
    header('Location: cart.php');
    exit();
}

// Handle checkout - creates pending rental requests
if (isset($_POST['checkout']) && $cart_id > 0) {
    $items = $conn->query("SELECT ci.*, i.item_id, i.price, i.profile_ID as owner_id 
                           FROM Cart_Items ci 
                           JOIN Item i ON ci.item_name = i.name 
                           WHERE ci.cart_ID = $cart_id");
    
    if (!$items) {
        $error = "Failed to load cart items for checkout: " . $conn->error;
    } else {
        while ($item = $items->fetch_assoc()) {
            $owner_id = $item['owner_id'];
            $total_price = $item['price'] * $item['quantity'];
            $date = date('Y-m-d');
            $requested_quantity = $item['quantity'];
            
            // Get next rental ID
            $rent_id_result = $conn->query("SELECT COALESCE(MAX(rent_ID), 0) + 1 as next_rent_id FROM Renting");
            $next_rent_id = $rent_id_result->fetch_assoc()['next_rent_id'];
            
            // Create pending rental request (quantity not reduced until renter approves)
            $conn->query("INSERT INTO Renting (rent_ID, renter_ID, rentee_ID, item_ID, quantity, price, date, status) 
                         VALUES ($next_rent_id, $owner_id, $current_user_id, {$item['item_id']}, $requested_quantity, $total_price, '$date', 'pending')");
        }
        
        // Clear cart
        $conn->query("DELETE FROM Cart_Items WHERE cart_ID = $cart_id");
        
        $_SESSION['checkout_success'] = "Your rental requests have been submitted! The item owners will review and approve your requests.";
        header('Location: orders.php');
        exit();
    }
}

// Get cart items to display
$cart_items = null;
$total = 0;

if ($cart_id > 0 && empty($error)) {
    // Check if image column exists (for backward compatibility)
    $check_image = $conn->query("SHOW COLUMNS FROM Item LIKE 'image'");
    $has_image = $check_image && $check_image->num_rows > 0;
    
    if ($has_image) {
        $cart_items = $conn->query("SELECT ci.*, i.item_id, i.price, i.category, i.image, p.name as owner_name 
                                    FROM Cart_Items ci 
                                    JOIN Item i ON ci.item_name = i.name 
                                    JOIN Profile p ON i.profile_ID = p.profile_ID 
                                    WHERE ci.cart_ID = $cart_id");
    } else {
        $cart_items = $conn->query("SELECT ci.*, i.item_id, i.price, i.category, p.name as owner_name 
                                    FROM Cart_Items ci 
                                    JOIN Item i ON ci.item_name = i.name 
                                    JOIN Profile p ON i.profile_ID = p.profile_ID 
                                    WHERE ci.cart_ID = $cart_id");
    }
    
    if (!$cart_items) {
        $error = "Failed to load cart items: " . $conn->error;
        $cart_items = false;
    }
} else {
    if (empty($error)) {
        $error = "Cart not found. Please try again.";
    }
    $cart_items = false;
}

$page_title = 'Shopping Cart';
include 'includes/header.php';
?>

<h1>Shopping Cart</h1>

<?php if (!empty($error)): ?>
    <div class="alert alert-error"><?php echo $error; ?></div>
<?php endif; ?>

<?php if (!empty($success)): ?>
    <div class="alert alert-success"><?php echo $success; ?></div>
<?php endif; ?>

<?php if ($cart_items !== false && $cart_items && $cart_items->num_rows > 0): ?>
    <?php while ($item = $cart_items->fetch_assoc()): ?>
        <?php
        $item_total = $item['price'] * $item['quantity'];
        $total += $item_total;
        ?>
        <div class="cart-item">
            <?php if (isset($item['image']) && !empty($item['image'])): ?>
                <img src="<?php echo $item['image']; ?>" alt="<?php echo $item['item_name']; ?>" class="cart-item-image" style="width: 120px; height: 120px; object-fit: cover; border-radius: 12px;">
            <?php else: ?>
                <div class="cart-item-image"></div>
            <?php endif; ?>
            
            <div class="cart-item-info">
                <h3><?php echo $item['item_name']; ?></h3>
                <p>Owner: <?php echo $item['owner_name']; ?></p>
                <p>Category: <?php echo $item['category']; ?></p>
                <p>Price: ৳<?php echo number_format($item['price'], 2); ?> per hour</p>
                <p>Quantity: <?php echo $item['quantity']; ?></p>
                <p><strong>Subtotal: ৳<?php echo number_format($item_total, 2); ?></strong></p>
            </div>
            
            <div class="cart-item-actions">
                <a href="cart.php?remove=<?php echo urlencode($item['item_name']); ?>" class="btn btn-danger">Remove</a>
            </div>
        </div>
    <?php endwhile; ?>
    
    <div class="empty-state" style="text-align: right;">
        <h2 style="margin-bottom: 1rem;">Total: ৳<?php echo number_format($total, 2); ?></h2>
        <form method="POST" style="text-align: right; margin-top: 1rem;">
            <button type="submit" name="checkout" class="btn btn-primary">Checkout</button>
        </form>
    </div>
<?php else: ?>
    <div class="empty-state">
        <p>🛒 Your cart is empty.</p>
        <a href="index.php" class="btn btn-primary mt-1">Browse Items</a>
    </div>
<?php endif; ?>

<?php
$conn->close();
include 'includes/footer.php';
?>
