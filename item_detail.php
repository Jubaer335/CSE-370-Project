<?php
require_once 'config/database.php';
requireLogin();

$item_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
$current_user_id = getCurrentUserId();

$conn = getDBConnection();

// Get item details
$result = $conn->query("SELECT i.*, p.name as owner_name, p.profile_ID as owner_id 
                        FROM Item i 
                        JOIN Profile p ON i.profile_ID = p.profile_ID 
                        WHERE i.item_id = $item_id");

if ($result->num_rows == 0) {
    header('Location: index.php');
    exit();
}

$item = $result->fetch_assoc();
$is_owner = ($item['owner_id'] == $current_user_id);

// If item is deleted and user is not the owner, redirect
if ($item['status'] == 'deleted' && !$is_owner) {
    header('Location: index.php');
    exit();
}

// Handle add to cart
if (isset($_POST['add_to_cart']) && !$is_owner && $item['status'] != 'deleted' && $item['quantity'] > 0) {
    $quantity = intval($_POST['quantity']);
    
    if ($quantity > 0 && $quantity <= $item['quantity']) {
        $cart_result = $conn->query("SELECT cart_ID FROM Profile_has_Cart WHERE profile_ID = $current_user_id");
        
        if ($cart_result->num_rows > 0) {
            $cart = $cart_result->fetch_assoc();
            $cart_id = $cart['cart_ID'];
            $item_name = $item['name'];
            
            // Check if item already in cart
            $check_result = $conn->query("SELECT quantity FROM Cart_Items 
                                         WHERE cart_ID = $cart_id 
                                         AND item_name = '$item_name'");
            
            if ($check_result->num_rows > 0) {
                // Update quantity if already in cart
                $existing = $check_result->fetch_assoc();
                $new_quantity = $existing['quantity'] + $quantity;
                $conn->query("UPDATE Cart_Items 
                             SET quantity = $new_quantity 
                             WHERE cart_ID = $cart_id 
                             AND item_name = '$item_name'");
            } else {
                // Add new item to cart
                $conn->query("INSERT INTO Cart_Items (cart_ID, item_name, quantity) 
                             VALUES ($cart_id, '$item_name', $quantity)");
            }
            
            $success = "Item added to cart!";
        }
    }
}

// Handle add to wishlist
if (isset($_POST['add_to_wishlist']) && !$is_owner && $item['status'] != 'deleted' && $item['quantity'] > 0) {
    $wishlist_result = $conn->query("SELECT wishlist_ID FROM Wishlist WHERE profile_ID = $current_user_id");
    
    if ($wishlist_result->num_rows > 0) {
        $wishlist = $wishlist_result->fetch_assoc();
        $wishlist_id = $wishlist['wishlist_ID'];
        $item_name = $item['name'];
        
        // Check if item is already in wishlist
        $check_wish_result = $conn->query("SELECT item_ID FROM Wishlist_Items 
                                          WHERE wishlist_ID = $wishlist_id 
                                          AND item_ID = $item_id");
        
        if ($check_wish_result->num_rows == 0) {
            $conn->query("INSERT INTO Wishlist_Items (wishlist_ID, item_ID, item_name) 
                         VALUES ($wishlist_id, $item_id, '$item_name')");
            $success = "Added to wishlist!";
        } else {
            $success = "Already in wishlist!";
        }
    }
}

// Get comments for this item
$comments = $conn->query("SELECT c.profile_ID, c.item_ID, ct.comment_text, p.name as user_name 
                          FROM Comments c 
                          JOIN Comment_Texts ct ON c.profile_ID = ct.profile_ID 
                          JOIN Profile p ON c.profile_ID = p.profile_ID 
                          WHERE c.item_ID = $item_id");

$page_title = $item['name'];
include 'includes/header.php';
?>

<?php if (isset($success)): ?>
    <div class="alert alert-success"><?php echo $success; ?></div>
<?php endif; ?>

<?php if (isset($_SESSION['comment_success'])): ?>
    <div class="alert alert-success"><?php echo $_SESSION['comment_success']; unset($_SESSION['comment_success']); ?></div>
<?php endif; ?>

<?php if (isset($_SESSION['comment_error'])): ?>
    <div class="alert alert-error"><?php echo $_SESSION['comment_error']; unset($_SESSION['comment_error']); ?></div>
<?php endif; ?>

<div class="tool-detail">
    <div class="tool-detail-header">
        <div>
            <?php if (!empty($item['image'])): ?>
                <img src="<?php echo $item['image']; ?>" alt="<?php echo $item['name']; ?>" class="tool-detail-image" style="width: 100%; height: 400px; object-fit: cover; border-radius: 16px; box-shadow: 0 8px 32px rgba(0, 0, 0, 0.1);">
            <?php else: ?>
                <div class="tool-detail-image"></div>
            <?php endif; ?>
        </div>
        
        <div class="tool-detail-info">
            <h1><?php echo $item['name']; ?></h1>
            <p><strong>Owner:</strong> <?php echo $item['owner_name']; ?></p>
            <p><strong>Category:</strong> <?php echo $item['category']; ?></p>
            <p class="tool-price">৳<?php echo number_format($item['price'], 2); ?> per hour</p>
            
            <?php if (!empty($item['description'])): ?>
                <div style="margin-top: 1.5rem; padding: 1rem; background: #f5f5f5; border-radius: 8px;">
                    <h3 style="margin-top: 0; margin-bottom: 0.5rem; font-size: 1.1rem;">Description</h3>
                    <p style="margin: 0; line-height: 1.6; white-space: pre-wrap;"><?php echo nl2br($item['description']); ?></p>
                </div>
            <?php endif; ?>
            
            <?php if ($item['quantity'] > 0): ?>
                <p><strong>Available Quantity:</strong> <?php echo $item['quantity']; ?></p>
            <?php else: ?>
                <p><strong>Available Quantity:</strong> <span style="color: #d32f2f; font-weight: bold;">0 (Sold Out)</span></p>
            <?php endif; ?>
            
            <p><strong>Status:</strong> <?php echo ucfirst($item['status']); ?></p>
            
            <?php if (!$is_owner && $item['status'] != 'deleted' && $item['quantity'] > 0): ?>
                <form method="POST" style="margin-top: 1.5rem;">
                    <div class="form-group">
                        <label for="quantity">Quantity (Max: <?php echo $item['quantity']; ?>)</label>
                        <input type="number" id="quantity" name="quantity" min="1" max="<?php echo $item['quantity']; ?>" value="1" required>
                    </div>
                    <div style="display: flex; gap: 1rem;">
                        <button type="submit" name="add_to_cart" class="btn btn-primary">Add to Cart</button>
                        <button type="submit" name="add_to_wishlist" class="btn btn-secondary">Add to Wishlist</button>
                    </div>
                </form>
            <?php elseif ($is_owner): ?>
                <p style="color: #666; margin-top: 1rem;">This is your item. You cannot rent it.</p>
            <?php elseif ($item['quantity'] == 0): ?>
                <p style="color: #d32f2f; margin-top: 1rem; font-weight: bold;">This item is currently sold out.</p>
            <?php else: ?>
                <p style="color: #d32f2f; margin-top: 1rem;">This item has been deleted and is no longer available.</p>
            <?php endif; ?>
        </div>
    </div>
</div>

<div class="comments-section">
    <h2>Comments</h2>
    
    <?php if (!$is_owner): ?>
        <form method="POST" action="add_comment.php" style="margin-bottom: 2rem;">
            <input type="hidden" name="item_id" value="<?php echo $item_id; ?>">
            <div class="form-group">
                <label for="comment_text">Your Comment</label>
                <textarea id="comment_text" name="comment_text" required></textarea>
            </div>
            <button type="submit" class="btn btn-primary">Submit Comment</button>
        </form>
    <?php endif; ?>
    
    <?php if ($comments && $comments->num_rows > 0): ?>
        <?php while ($comment = $comments->fetch_assoc()): ?>
            <div class="comment">
                <div class="comment-header">
                    <span class="comment-author"><?php echo $comment['user_name']; ?></span>
                </div>
                <p><?php echo nl2br($comment['comment_text']); ?></p>
            </div>
        <?php endwhile; ?>
    <?php else: ?>
        <p>No comments yet. Be the first to comment!</p>
    <?php endif; ?>
</div>

<?php
$conn->close();
include 'includes/footer.php';
?>
