<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once 'config/database.php';
requireLogin();

$current_user_id = getCurrentUserId();
$conn = getDBConnection();

$error = '';
$success = '';

// Delete item (soft delete - changes status to 'deleted')
if (isset($_GET['delete'])) {
    $item_id = intval($_GET['delete']);
    $check_result = $conn->query("SELECT profile_ID FROM Item WHERE item_id = $item_id AND profile_ID = $current_user_id");
    if ($check_result && $check_result->num_rows > 0) {
        $conn->query("UPDATE Item SET status = 'deleted' WHERE item_id = $item_id AND profile_ID = $current_user_id");
        $success = "Item deleted successfully!";
    } else {
        $error = "Item not found or you don't have permission to delete it.";
    }
}

// Update quantity
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_quantity'])) {
    $item_id = intval($_POST['item_id']);
    $new_quantity = intval($_POST['quantity']);
    
    $check_result = $conn->query("SELECT profile_ID FROM Item WHERE item_id = $item_id AND profile_ID = $current_user_id");
    if ($check_result && $check_result->num_rows > 0) {
        if ($new_quantity >= 0) {
            $conn->query("UPDATE Item SET quantity = $new_quantity WHERE item_id = $item_id AND profile_ID = $current_user_id");
            $success = "Quantity updated successfully!";
        } else {
            $error = "Quantity cannot be negative.";
        }
    } else {
        $error = "Item not found or you don't have permission to update it.";
    }
}

// Add new item
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_item'])) {
    $name = trim($_POST['name']);
    $category = trim($_POST['category']);
    $price = floatval($_POST['price']);
    $quantity = intval($_POST['quantity']);
    $description = trim($_POST['description']);
    $image_path = '';
    
    // Handle image upload
    if (isset($_FILES['item_image']) && $_FILES['item_image']['error'] == 0) {
        $file = $_FILES['item_image'];
        $max_size = 10 * 1024 * 1024; // 10MB
        
        if ($file['size'] <= $max_size) {
            $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
            $filename = 'item_' . time() . '_' . rand(1000, 9999) . '.' . $extension;
            $upload_dir = __DIR__ . '/uploads/products/';
            $upload_path = $upload_dir . $filename;
            
            if (!is_dir($upload_dir)) {
                mkdir($upload_dir, 0755, true);
            }
            
            if (!is_writable($upload_dir)) {
                $error = "Upload directory is not writable. Please check folder permissions.";
            } elseif (move_uploaded_file($file['tmp_name'], $upload_path)) {
                $image_path = 'uploads/products/' . $filename;
            } else {
                $error = "Failed to upload image. Check folder permissions.";
            }
        } else {
            $error = "File too large. Maximum size is 10MB.";
        }
    }
    
    if (!empty($name) && $price > 0 && $quantity > 0 && empty($error)) {
        $id_result = $conn->query("SELECT COALESCE(MAX(item_id), 0) + 1 as next_id FROM Item");
        if (!$id_result) {
            $error = "Database error: " . $conn->error;
        } else {
            $next_id = $id_result->fetch_assoc()['next_id'];
            $position = $next_id;
            
            // Escape string fields for SQL
            $name_escaped = mysqli_real_escape_string($conn, $name);
            $category_escaped = mysqli_real_escape_string($conn, $category);
            $description_escaped = mysqli_real_escape_string($conn, $description);
            $image_path_escaped = mysqli_real_escape_string($conn, $image_path);
            
            // Check if description column exists (for backward compatibility)
            $check_desc = $conn->query("SHOW COLUMNS FROM Item LIKE 'description'");
            $has_description = $check_desc && $check_desc->num_rows > 0;
            
            // Build INSERT query based on available columns
            if (!empty($image_path_escaped)) {
                if ($has_description && !empty($description_escaped)) {
                    $insert_query = "INSERT INTO Item (item_id, price, category, name, description, quantity, status, profile_ID, position, image) 
                                    VALUES ($next_id, $price, '$category_escaped', '$name_escaped', '$description_escaped', $quantity, 'available', $current_user_id, $position, '$image_path_escaped')";
                } elseif ($has_description) {
                    $insert_query = "INSERT INTO Item (item_id, price, category, name, description, quantity, status, profile_ID, position, image) 
                                    VALUES ($next_id, $price, '$category_escaped', '$name_escaped', NULL, $quantity, 'available', $current_user_id, $position, '$image_path_escaped')";
                } else {
                    $insert_query = "INSERT INTO Item (item_id, price, category, name, quantity, status, profile_ID, position, image) 
                                    VALUES ($next_id, $price, '$category_escaped', '$name_escaped', $quantity, 'available', $current_user_id, $position, '$image_path_escaped')";
                }
            } else {
                if ($has_description && !empty($description_escaped)) {
                    $insert_query = "INSERT INTO Item (item_id, price, category, name, description, quantity, status, profile_ID, position) 
                                    VALUES ($next_id, $price, '$category_escaped', '$name_escaped', '$description_escaped', $quantity, 'available', $current_user_id, $position)";
                } elseif ($has_description) {
                    $insert_query = "INSERT INTO Item (item_id, price, category, name, description, quantity, status, profile_ID, position) 
                                    VALUES ($next_id, $price, '$category_escaped', '$name_escaped', NULL, $quantity, 'available', $current_user_id, $position)";
                } else {
                    $insert_query = "INSERT INTO Item (item_id, price, category, name, quantity, status, profile_ID, position) 
                                    VALUES ($next_id, $price, '$category_escaped', '$name_escaped', $quantity, 'available', $current_user_id, $position)";
                }
            }
            
            $insert_result = $conn->query($insert_query);
            
            if ($insert_result) {
                $success = "Item added successfully!";
            } else {
                $error = "Failed to add item: " . $conn->error;
            }
        }
    }
}

// Get user's active items
$items = $conn->query("SELECT * FROM Item WHERE profile_ID = $current_user_id AND status != 'deleted' ORDER BY date_entered DESC");

$page_title = 'My Items';
include 'includes/header.php';
?>

<h1>My Items</h1>

<?php if (isset($success)): ?>
    <div class="alert alert-success"><?php echo $success; ?></div>
<?php endif; ?>

<?php if (isset($error)): ?>
    <div class="alert alert-error"><?php echo $error; ?></div>
<?php endif; ?>

<div class="form-container" style="margin-bottom: 2rem;">
    <h2>Add New Item</h2>
    <form method="POST" enctype="multipart/form-data">
        <div class="form-group">
            <label for="name">Item Name *</label>
            <input type="text" id="name" name="name" required>
        </div>
        <div class="form-group">
            <label for="category">Category</label>
            <input type="text" id="category" name="category" placeholder="e.g., Power Tools, Hand Tools">
        </div>
        <div class="form-group">
            <label for="price">Price per Hour (৳) *</label>
            <input type="number" id="price" name="price" step="0.01" min="0" required>
        </div>
        <div class="form-group">
            <label for="quantity">Quantity *</label>
            <input type="number" id="quantity" name="quantity" min="1" required>
        </div>
        <div class="form-group">
            <label for="description">Product Description</label>
            <textarea id="description" name="description" rows="4" placeholder="Describe your product... (optional)"></textarea>
            <small style="color: #666; font-size: 0.85rem;">Add details about your product to help buyers understand what they're renting</small>
        </div>
        <div class="form-group">
            <label for="item_image">Product Image</label>
            <input type="file" id="item_image" name="item_image">
            <small style="color: #666; font-size: 0.85rem;">Max 10MB</small>
        </div>
        <button type="submit" name="add_item" class="btn btn-primary">Add Item</button>
    </form>
</div>

<h2>Your Listed Items</h2>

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
                    <p style="font-size: 0.85rem; color: #666;">
                        Current Quantity: <strong><?php echo $item['quantity']; ?></strong> | Status: <strong><?php echo ucfirst($item['status']); ?></strong>
                        <?php if ($item['quantity'] == 0): ?>
                            <span style="color: #d32f2f; font-weight: bold;">(Sold Out)</span>
                        <?php endif; ?>
                    </p>
                    <form method="POST" style="margin: 1rem 0; display: flex; gap: 0.5rem; align-items: center;">
                        <input type="hidden" name="item_id" value="<?php echo $item['item_id']; ?>">
                        <label for="quantity_<?php echo $item['item_id']; ?>" style="font-size: 0.9rem;">Update Quantity:</label>
                        <input type="number" id="quantity_<?php echo $item['item_id']; ?>" name="quantity" min="0" value="<?php echo $item['quantity']; ?>" style="width: 80px; padding: 0.4rem;">
                        <button type="submit" name="update_quantity" class="btn btn-secondary" style="padding: 0.4rem 1rem;">Update</button>
                    </form>
                    <div class="tool-actions">
                        <a href="item_detail.php?id=<?php echo $item['item_id']; ?>" class="btn btn-primary">View</a>
                        <a href="my_items.php?delete=<?php echo $item['item_id']; ?>" class="btn btn-danger" onclick="return confirm('Are you sure you want to delete this item?');">Delete</a>
                    </div>
                </div>
            </div>
        <?php endwhile; ?>
    </div>
<?php else: ?>
    <div class="empty-state">
        <p>📦 You haven't listed any items yet. Add one above!</p>
    </div>
<?php endif; ?>

<?php
$conn->close();
include 'includes/footer.php';
?>
