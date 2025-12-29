<?php
require_once 'config/database.php';
requireLogin();

$current_user_id = getCurrentUserId();
$conn = getDBConnection();

// Get user's wishlist
$wishlist_result = $conn->query("SELECT wishlist_ID FROM Wishlist WHERE profile_ID = $current_user_id");

if ($wishlist_result->num_rows == 0) {
    // Create wishlist if doesn't exist
    $wishlist_id_result = $conn->query("SELECT COALESCE(MAX(wishlist_ID), 0) + 1 as next_wishlist_id FROM Wishlist");
    $next_wishlist_id = $wishlist_id_result->fetch_assoc()['next_wishlist_id'];
    $conn->query("INSERT INTO Wishlist (wishlist_ID, profile_ID) VALUES ($next_wishlist_id, $current_user_id)");
    $wishlist_id = $next_wishlist_id;
} else {
    $wishlist = $wishlist_result->fetch_assoc();
    $wishlist_id = $wishlist['wishlist_ID'];
}

// Handle remove from wishlist
if (isset($_GET['remove'])) {
    $item_id = intval($_GET['remove']);
    $conn->query("DELETE FROM Wishlist_Items WHERE wishlist_ID = $wishlist_id AND item_ID = $item_id");
    header('Location: wishlist.php');
    exit();
}

// Get wishlist items
$wishlist_items = $conn->query("SELECT wi.*, i.*, p.name as owner_name 
                                FROM Wishlist_Items wi 
                                JOIN Item i ON wi.item_ID = i.item_id 
                                JOIN Profile p ON i.profile_ID = p.profile_ID 
                                WHERE wi.wishlist_ID = $wishlist_id");

$page_title = 'Wishlist';
include 'includes/header.php';
?>

<h1>My Wishlist</h1>

<?php if ($wishlist_items->num_rows > 0): ?>
    <div class="tools-grid">
        <?php while ($item = $wishlist_items->fetch_assoc()): ?>
            <div class="tool-card">
                <?php if (!empty($item['image'])): ?>
                    <img src="<?php echo $item['image']; ?>" alt="<?php echo $item['name']; ?>" class="tool-image" style="width: 100%; height: 220px; object-fit: cover;">
                <?php else: ?>
                    <div class="tool-image"></div>
                <?php endif; ?>
                <div class="tool-info">
                    <h3 class="tool-name"><?php echo $item['name']; ?></h3>
                    <p class="tool-description">Category: <?php echo $item['category']; ?></p>
                    <p class="tool-price">৳<?php echo number_format($item['price'], 2); ?> per hour</p>
                    <p style="font-size: 0.85rem; color: #666;">Owner: <?php echo $item['owner_name']; ?></p>
                    <p style="font-size: 0.85rem; color: #666;">Available: <?php echo $item['quantity']; ?></p>
                    <div class="tool-actions">
                        <a href="item_detail.php?id=<?php echo $item['item_id']; ?>" class="btn btn-primary">View Details</a>
                        <a href="wishlist.php?remove=<?php echo $item['item_id']; ?>" class="btn btn-danger">Remove</a>
                    </div>
                </div>
            </div>
        <?php endwhile; ?>
    </div>
<?php else: ?>
    <div class="empty-state">
        <p>❤️ Your wishlist is empty.</p>
        <a href="index.php" class="btn btn-primary mt-1">Browse Items</a>
    </div>
<?php endif; ?>

<?php
$conn->close();
include 'includes/footer.php';
?>
