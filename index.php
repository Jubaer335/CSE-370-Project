<?php
require_once 'config/database.php';

$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$category = isset($_GET['category']) ? trim($_GET['category']) : '';

$conn = getDBConnection();

// Build query - only show available, non-deleted items with quantity > 0
$query = "SELECT i.*, p.name as owner_name 
          FROM Item i 
          JOIN Profile p ON i.profile_ID = p.profile_ID 
          WHERE i.status = 'available' 
          AND i.status != 'deleted' 
          AND i.quantity > 0";

if (!empty($search)) {
    $query .= " AND i.name LIKE '%$search%'";
}

if (!empty($category)) {
    $query .= " AND i.category = '$category'";
}

$query .= " ORDER BY i.date_entered DESC";

$items = $conn->query($query);

// Get categories for filter dropdown
$categories_result = $conn->query("SELECT DISTINCT category 
                                   FROM Item 
                                   WHERE category IS NOT NULL 
                                   ORDER BY category");

$categories = [];
while ($row = $categories_result->fetch_assoc()) {
    $categories[] = $row['category'];
}

$page_title = 'Home - Tool Rental';
include 'includes/header.php';
?>

<div class="search-container">
    <form method="GET" action="" class="search-form">
        <input type="text" name="search" placeholder="Search for items..." value="<?php echo $search; ?>">
        <select name="category">
            <option value="">All Categories</option>
            <?php foreach ($categories as $cat): ?>
                <option value="<?php echo $cat; ?>" <?php echo $category === $cat ? 'selected' : ''; ?>>
                    <?php echo $cat; ?>
                </option>
            <?php endforeach; ?>
        </select>
        <button type="submit" class="btn btn-primary">Search</button>
    </form>
</div>

<?php if ($items->num_rows > 0): ?>
    <div class="tools-grid">
        <?php while ($item = $items->fetch_assoc()): ?>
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
                    <p class="text-muted">👤 Owner: <?php echo $item['owner_name']; ?></p>
                    <p class="text-muted">📦 Available: <?php echo $item['quantity']; ?></p>
                    <div class="tool-actions">
                        <a href="item_detail.php?id=<?php echo $item['item_id']; ?>" class="btn btn-primary">View Details</a>
                    </div>
                </div>
            </div>
        <?php endwhile; ?>
    </div>
<?php else: ?>
    <div class="empty-state">
        <p>🔍 No items found. Try adjusting your search criteria.</p>
        <a href="index.php" class="btn btn-primary">View All Items</a>
    </div>
<?php endif; ?>

<?php
$conn->close();
include 'includes/footer.php';
?>
