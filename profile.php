<?php
require_once 'config/database.php';
requireLogin();

$current_user_id = getCurrentUserId();
$conn = getDBConnection();

// Initialize variables
$error = '';
$success = '';

// Handle profile picture upload
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['upload_profile_picture'])) {
    if (isset($_FILES['profile_picture']) && $_FILES['profile_picture']['error'] == 0) {
        $file = $_FILES['profile_picture'];
        $max_size = 10 * 1024 * 1024; // 10MB - basic size limit only
        
        if ($file['size'] <= $max_size) {
            $extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
            $filename = 'profile_' . $current_user_id . '_' . time() . '.' . $extension;
            
            // Get the base directory
            $base_dir = dirname(__FILE__);
            $upload_dir = $base_dir . '/uploads/profiles/';
            $upload_path = $upload_dir . $filename;
            
            // Ensure upload directory exists
            if (!file_exists($upload_dir)) {
                mkdir($upload_dir, 0755, true);
            }
            
            if (move_uploaded_file($file['tmp_name'], $upload_path)) {
                // Delete old profile picture if exists
                $old_result = $conn->query("SELECT profile_image FROM Profile WHERE profile_ID = $current_user_id");
                if ($old_result && $old_result->num_rows > 0) {
                    $old_user = $old_result->fetch_assoc();
                    if (!empty($old_user['profile_image'])) {
                        $old_path = $base_dir . '/' . $old_user['profile_image'];
                        if (file_exists($old_path)) {
                            @unlink($old_path);
                        }
                    }
                }
                
                // Store relative path in database
                $db_path = 'uploads/profiles/' . $filename;
                $update_result = $conn->query("UPDATE Profile SET profile_image = '$db_path' WHERE profile_ID = $current_user_id");
                if ($update_result) {
                    $success = "Profile picture updated successfully!";
                } else {
                    $error = "Picture uploaded but failed to save to database: " . $conn->error;
                }
            } else {
                $error = "Failed to upload profile picture. Please check folder permissions.";
            }
        } else {
            if ($file['error'] != 0) {
                $error = "File upload error: " . $file['error'];
            } else {
                $error = "File too large. Maximum size is 10MB.";
            }
        }
    } else {
        if (isset($_FILES['profile_picture'])) {
            $error = "File upload error: " . $_FILES['profile_picture']['error'];
        } else {
            $error = "Please select a valid image file.";
        }
    }
}

// Handle profile update
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_profile'])) {
    $name = trim($_POST['name']);
    $email = trim($_POST['email']);
    $phone = trim($_POST['phone']);
    $gender = trim($_POST['gender']);
    $house = trim($_POST['house']);
    $division = trim($_POST['division']);
    $district = trim($_POST['district']);
    $area = trim($_POST['area']);
    
    $conn->query("UPDATE Profile SET name = '$name', email = '$email', phone = '$phone', gender = '$gender', house = '$house', division = '$division', district = '$district', area = '$area' WHERE profile_ID = $current_user_id");
    $success = "Profile updated successfully!";
    $_SESSION['name'] = $name;
    $_SESSION['email'] = $email;
}

// Get user data
$result = $conn->query("SELECT * FROM Profile WHERE profile_ID = $current_user_id");
if ($result && $result->num_rows > 0) {
    $user = $result->fetch_assoc();
} else {
    $error = "User not found.";
    $user = array();
}

// Get stats
$items_count = $conn->query("SELECT COUNT(*) as count FROM Item WHERE profile_ID = $current_user_id AND status != 'deleted'")->fetch_assoc()['count'];
$orders_count = $conn->query("SELECT COUNT(*) as count FROM Renting WHERE renter_ID = $current_user_id OR rentee_ID = $current_user_id")->fetch_assoc()['count'];

// All users can be both renter and rentee - get history for all users
// Get renter history (active and deleted items)
$active_items = $conn->query("SELECT * FROM Item WHERE profile_ID = $current_user_id AND status != 'deleted' ORDER BY date_entered DESC");
$deleted_items = $conn->query("SELECT * FROM Item WHERE profile_ID = $current_user_id AND status = 'deleted' ORDER BY date_entered DESC");

// Get rentee history (current and past rentals)
// Since return_time is VARCHAR, we'll get all rentals and separate them in PHP
$current_rentals_array = [];
$past_rentals_array = [];
// Only get approved rentals for history
$all_rentals_result = $conn->query("SELECT r.*, i.name as item_name, i.category, i.image, p.name as owner_name 
                                     FROM Renting r 
                                     JOIN Item i ON r.item_ID = i.item_id 
                                     JOIN Profile p ON r.renter_ID = p.profile_ID 
                                     WHERE r.rentee_ID = $current_user_id 
                                     AND r.status = 'approved'
                                     ORDER BY r.date DESC");

if ($all_rentals_result && $all_rentals_result->num_rows > 0) {
    while ($rental = $all_rentals_result->fetch_assoc()) {
        // Check if return time has passed (simple comparison since it's VARCHAR)
        $return_time = $rental['return_time'];
        if (!empty($return_time)) {
            $return_timestamp = @strtotime($return_time);
            $now_timestamp = time();
            if ($return_timestamp !== false && $return_timestamp > $now_timestamp) {
                $current_rentals_array[] = $rental;
            } else {
                $past_rentals_array[] = $rental;
            }
        } else {
            // If no return time, treat as current
            $current_rentals_array[] = $rental;
        }
    }
}

$page_title = 'My Profile';
include 'includes/header.php';
?>

<h1>My Profile</h1>

<?php if (isset($success)): ?>
    <div class="alert alert-success"><?php echo $success; ?></div>
<?php endif; ?>

<?php if (isset($error)): ?>
    <div class="alert alert-error"><?php echo $error; ?></div>
<?php endif; ?>

<div class="profile-container">
    <div class="profile-header">
        <div style="position: relative;">
            <?php if (!empty($user['profile_image'])): ?>
                <img src="<?php echo $user['profile_image']; ?>" alt="Profile Picture" class="profile-image">
            <?php else: ?>
                <div class="profile-image"></div>
            <?php endif; ?>
            <form method="POST" enctype="multipart/form-data" style="margin-top: 1rem;">
                <input type="file" name="profile_picture" required style="margin-bottom: 0.5rem;">
                <button type="submit" name="upload_profile_picture" class="btn btn-secondary" style="width: 100%;">Change Picture</button>
            </form>
        </div>
        <div>
            <h2><?php echo $user['name']; ?></h2>
            <p>Email: <?php echo $user['email']; ?></p>
                    <div style="margin-top: 1rem;">
                        <p><strong>Items Listed:</strong> <?php echo $items_count; ?></p>
                        <p><strong>Total Orders:</strong> <?php echo $orders_count; ?></p>
                    </div>
        </div>
    </div>
    
    <form method="POST" enctype="multipart/form-data">
        <div class="form-group">
            <label for="name">Full Name</label>
            <input type="text" id="name" name="name" value="<?php echo $user['name'] ?? ''; ?>" required>
        </div>
        
        <div class="form-group">
            <label for="email">Email</label>
            <input type="email" id="email" name="email" value="<?php echo $user['email']; ?>" required>
        </div>
        
        <div class="form-group">
            <label for="phone">Phone</label>
            <input type="text" id="phone" name="phone" value="<?php echo $user['phone'] ?? ''; ?>">
        </div>
        
        <div class="form-group">
            <label for="gender">Gender</label>
            <select id="gender" name="gender">
                <option value="">Select</option>
                <option value="Male" <?php echo ($user['gender'] ?? '') == 'Male' ? 'selected' : ''; ?>>Male</option>
                <option value="Female" <?php echo ($user['gender'] ?? '') == 'Female' ? 'selected' : ''; ?>>Female</option>
                <option value="Other" <?php echo ($user['gender'] ?? '') == 'Other' ? 'selected' : ''; ?>>Other</option>
            </select>
        </div>
        
        <div class="form-group">
            <label for="house">House/Street</label>
            <input type="text" id="house" name="house" value="<?php echo $user['house'] ?? ''; ?>">
        </div>
        
        <div class="form-group">
            <label for="division">Division</label>
            <input type="text" id="division" name="division" value="<?php echo $user['division'] ?? ''; ?>">
        </div>
        
        <div class="form-group">
            <label for="district">District</label>
            <input type="text" id="district" name="district" value="<?php echo $user['district'] ?? ''; ?>">
        </div>
        
        <div class="form-group">
            <label for="area">Area</label>
            <input type="text" id="area" name="area" value="<?php echo $user['area'] ?? ''; ?>">
        </div>
        
        <button type="submit" name="update_profile" class="btn btn-primary">Update Profile</button>
    </form>
</div>

<!-- Renter History Section -->
<div style="margin-top: 3rem;">
    <h2>My Posted Items History</h2>
        
        <!-- Active Items -->
        <div style="margin-top: 2rem;">
            <h3>Currently Posted Items</h3>
            <?php if ($active_items && $active_items->num_rows > 0): ?>
                <div class="tools-grid">
                    <?php while ($item = $active_items->fetch_assoc()): ?>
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
                                    Quantity: <?php echo $item['quantity']; ?> 
                                    <?php if ($item['quantity'] == 0): ?>
                                        <span style="color: #d32f2f; font-weight: bold;">(Sold Out)</span>
                                    <?php endif; ?>
                                    | Status: <strong><?php echo ucfirst($item['status']); ?></strong>
                                </p>
                                <p style="font-size: 0.85rem; color: #666;">Posted: <?php echo date('M d, Y', strtotime($item['date_entered'])); ?></p>
                                <div class="tool-actions">
                                    <a href="item_detail.php?id=<?php echo $item['item_id']; ?>" class="btn btn-primary">View</a>
                                </div>
                            </div>
                        </div>
                    <?php endwhile; ?>
                </div>
            <?php else: ?>
                <div class="empty-state">
                    <p>📦 You don't have any active items posted.</p>
                </div>
            <?php endif; ?>
        </div>
        
        <!-- Deleted Items -->
        <div style="margin-top: 2rem;">
            <h3>Previously Posted Items (Deleted)</h3>
            <?php if ($deleted_items && $deleted_items->num_rows > 0): ?>
                <div class="tools-grid">
                    <?php while ($item = $deleted_items->fetch_assoc()): ?>
                        <div class="tool-card" style="opacity: 0.7;">
                            <?php if (!empty($item['image'])): ?>
                                <img src="<?php echo $item['image']; ?>" alt="<?php echo $item['name']; ?>" class="tool-image" style="width: 100%; height: 220px; object-fit: cover;">
                            <?php else: ?>
                                <div class="tool-image"></div>
                            <?php endif; ?>
                            <div class="tool-info">
                                <h3 class="tool-name"><?php echo $item['name']; ?> <span style="color: #999; font-size: 0.85rem;">(Deleted)</span></h3>
                                <p class="tool-description">Category: <?php echo $item['category']; ?></p>
                                <p class="tool-price">৳<?php echo number_format($item['price'], 2); ?> per hour</p>
                                <p style="font-size: 0.85rem; color: #666;">Quantity: <?php echo $item['quantity']; ?></p>
                                <p style="font-size: 0.85rem; color: #666;">Posted: <?php echo date('M d, Y', strtotime($item['date_entered'])); ?></p>
                            </div>
                        </div>
                    <?php endwhile; ?>
                </div>
            <?php else: ?>
                <div class="empty-state">
                    <p>🗑️ You don't have any deleted items.</p>
                </div>
            <?php endif; ?>
        </div>
    </div>

<!-- Rentee History Section -->
<div style="margin-top: 3rem;">
    <h2>My Rental History</h2>
        
        <!-- Current Rentals -->
        <div style="margin-top: 2rem;">
            <h3>Current Rentals</h3>
            <?php if (!empty($current_rentals_array)): ?>
                <div class="tools-grid">
                    <?php foreach ($current_rentals_array as $rental): ?>
                        <div class="tool-card">
                            <?php if (!empty($rental['image'])): ?>
                                <img src="<?php echo $rental['image']; ?>" alt="<?php echo $rental['item_name']; ?>" class="tool-image" style="width: 100%; height: 220px; object-fit: cover;">
                            <?php else: ?>
                                <div class="tool-image"></div>
                            <?php endif; ?>
                            <div class="tool-info">
                                <h3 class="tool-name"><?php echo $rental['item_name']; ?></h3>
                                <p class="tool-description">Category: <?php echo $rental['category']; ?></p>
                                <p><strong>Total: ৳<?php echo number_format($rental['price'], 2); ?></strong></p>
                                <p style="font-size: 0.85rem; color: #666;">Owner: <?php echo $rental['owner_name']; ?></p>
                                <p style="font-size: 0.85rem; color: #666;">
                                    Renting Time: <?php echo date('M d, Y H:i', strtotime($rental['renting_time'])); ?><br>
                                    Return Time: <?php echo date('M d, Y H:i', strtotime($rental['return_time'])); ?>
                                </p>
                                <div class="tool-actions">
                                    <a href="item_detail.php?id=<?php echo $rental['item_ID']; ?>" class="btn btn-primary">View Item</a>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="empty-state">
                    <p>📋 You don't have any current rentals.</p>
                </div>
            <?php endif; ?>
        </div>
        
        <!-- Past Rentals -->
        <div style="margin-top: 2rem;">
            <h3>Past Rentals</h3>
            <?php if (!empty($past_rentals_array)): ?>
                <div class="tools-grid">
                    <?php foreach ($past_rentals_array as $rental): ?>
                        <div class="tool-card" style="opacity: 0.7;">
                            <?php if (!empty($rental['image'])): ?>
                                <img src="<?php echo $rental['image']; ?>" alt="<?php echo $rental['item_name']; ?>" class="tool-image" style="width: 100%; height: 220px; object-fit: cover;">
                            <?php else: ?>
                                <div class="tool-image"></div>
                            <?php endif; ?>
                            <div class="tool-info">
                                <h3 class="tool-name"><?php echo $rental['item_name']; ?></h3>
                                <p class="tool-description">Category: <?php echo $rental['category']; ?></p>
                                <p><strong>Total: ৳<?php echo number_format($rental['price'], 2); ?></strong></p>
                                <p style="font-size: 0.85rem; color: #666;">Owner: <?php echo $rental['owner_name']; ?></p>
                                <p style="font-size: 0.85rem; color: #666;">
                                    Renting Time: <?php echo date('M d, Y H:i', strtotime($rental['renting_time'])); ?><br>
                                    Return Time: <?php echo date('M d, Y H:i', strtotime($rental['return_time'])); ?><br>
                                    Date: <?php echo date('M d, Y', strtotime($rental['date'])); ?>
                                </p>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="empty-state">
                    <p>📜 You don't have any past rentals.</p>
                </div>
            <?php endif; ?>
        </div>
    </div>

<?php
$conn->close();
include 'includes/footer.php';
?>
