<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once 'config/database.php';
requireLogin();

$current_user_id = getCurrentUserId();
$conn = getDBConnection();

$error = '';
$success = '';

// Handle approve request
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['approve_request'])) {
    $rent_id = intval($_POST['rent_id']);
    $rental_hours = intval($_POST['rental_hours']);
    $item_id = intval($_POST['item_id']);
    $quantity = intval($_POST['quantity']);
    
    if ($rental_hours <= 0) {
        $error = "Rental hours must be greater than 0.";
    } else {
        // Verify request belongs to current user
        $check_result = $conn->query("SELECT rent_ID FROM Renting 
                                     WHERE rent_ID = $rent_id 
                                     AND renter_ID = $current_user_id 
                                     AND status = 'pending'");
        
        if ($check_result && $check_result->num_rows > 0) {
            // Check if item has enough quantity
            $item_check = $conn->query("SELECT quantity FROM Item WHERE item_id = $item_id");
            if ($item_check && $item_check->num_rows > 0) {
                $item_data = $item_check->fetch_assoc();
                if ($item_data['quantity'] >= $quantity) {
                    // Calculate return time based on rental hours
                    $renting_time = date('Y-m-d H:i:s');
                    $return_time = date('Y-m-d H:i:s', strtotime("+$rental_hours hours"));
                    
                    // Update rental to approved and reduce quantity
                    $update_query = "UPDATE Renting 
                                    SET status = 'approved', 
                                        rental_hours = $rental_hours,
                                        renting_time = '$renting_time',
                                        return_time = '$return_time'
                                    WHERE rent_ID = $rent_id";
                    
                    if ($conn->query($update_query)) {
                        $conn->query("UPDATE Item SET quantity = quantity - $quantity WHERE item_id = $item_id");
                        $success = "Rental request approved! Item quantity has been reduced.";
                    } else {
                        $error = "Failed to approve request: " . $conn->error;
                    }
                } else {
                    $error = "Not enough quantity available. Only " . $item_data['quantity'] . " items available.";
                }
            } else {
                $error = "Item not found.";
            }
        } else {
            $error = "Request not found or already processed.";
        }
    }
}

// Handle reject request
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['reject_request'])) {
    $rent_id = intval($_POST['rent_id']);
    
    $check_result = $conn->query("SELECT rent_ID FROM Renting 
                                 WHERE rent_ID = $rent_id 
                                 AND renter_ID = $current_user_id 
                                 AND status = 'pending'");
    
    if ($check_result && $check_result->num_rows > 0) {
        $conn->query("UPDATE Renting SET status = 'rejected' WHERE rent_ID = $rent_id");
        $success = "Rental request rejected.";
    } else {
        $error = "Request not found or already processed.";
    }
}

// Get pending requests for items owned by current user
$pending_requests = $conn->query("SELECT r.*, i.name as item_name, i.category, i.quantity as item_quantity, i.image,
                                          p.name as rentee_name, p.email as rentee_email
                                   FROM Renting r
                                   JOIN Item i ON r.item_ID = i.item_id
                                   JOIN Profile p ON r.rentee_ID = p.profile_ID
                                   WHERE r.renter_ID = $current_user_id 
                                   AND r.status = 'pending'
                                   ORDER BY r.date DESC");

$page_title = 'Pending Rental Requests';
include 'includes/header.php';
?>

<h1>Pending Rental Requests</h1>
<p style="margin-bottom: 2rem; color: #666;">
    Review and approve or reject rental requests for your items. 
    When approving, set how many hours the rentee can keep the item.
</p>

<?php if (!empty($success)): ?>
    <div class="alert alert-success"><?php echo $success; ?></div>
<?php endif; ?>

<?php if (!empty($error)): ?>
    <div class="alert alert-error"><?php echo $error; ?></div>
<?php endif; ?>

<?php if ($pending_requests && $pending_requests->num_rows > 0): ?>
    <div class="tools-grid">
        <?php while ($request = $pending_requests->fetch_assoc()): ?>
            <div class="tool-card">
                <?php if (!empty($request['image'])): ?>
                    <img src="<?php echo $request['image']; ?>" alt="<?php echo $request['item_name']; ?>" class="tool-image" style="width: 100%; height: 220px; object-fit: cover;">
                <?php else: ?>
                    <div class="tool-image"></div>
                <?php endif; ?>
                
                <div class="tool-info">
                    <h3 class="tool-name"><?php echo $request['item_name']; ?></h3>
                    <p class="tool-description">Category: <?php echo $request['category']; ?></p>
                    <p><strong>Requested by:</strong> <?php echo $request['rentee_name']; ?></p>
                    <p><strong>Email:</strong> <?php echo $request['rentee_email']; ?></p>
                    <p><strong>Request Date:</strong> <?php echo date('M d, Y', strtotime($request['date'])); ?></p>
                    <p><strong>Requested Quantity:</strong> <?php echo isset($request['quantity']) ? $request['quantity'] : 1; ?></p>
                    <p><strong>Available Quantity:</strong> <?php echo $request['item_quantity']; ?></p>
                    <p><strong>Price:</strong> ৳<?php echo number_format($request['price'], 2); ?></p>
                    
                    <form method="POST" style="margin-top: 1rem; padding: 1rem; background: #f5f5f5; border-radius: 8px;">
                        <input type="hidden" name="rent_id" value="<?php echo $request['rent_ID']; ?>">
                        <input type="hidden" name="item_id" value="<?php echo $request['item_ID']; ?>">
                        <input type="hidden" name="quantity" value="<?php echo isset($request['quantity']) ? $request['quantity'] : 1; ?>">
                        
                        <div class="form-group" style="margin-bottom: 1rem;">
                            <label for="rental_hours_<?php echo $request['rent_ID']; ?>"><strong>Rental Duration (Hours):</strong></label>
                            <input type="number" id="rental_hours_<?php echo $request['rent_ID']; ?>" name="rental_hours" min="1" max="8760" value="24" required style="width: 100px; padding: 0.5rem;">
                            <small style="display: block; color: #666; margin-top: 0.25rem;">How many hours can the rentee keep this item? (e.g., 24 = 1 day, 48 = 2 days)</small>
                        </div>
                        
                        <div style="display: flex; gap: 0.5rem;">
                            <button type="submit" name="approve_request" class="btn btn-primary">Approve Request</button>
                            <button type="submit" name="reject_request" class="btn btn-danger" onclick="return confirm('Are you sure you want to reject this request?');">Reject</button>
                        </div>
                    </form>
                </div>
            </div>
        <?php endwhile; ?>
    </div>
<?php else: ?>
    <div class="empty-state">
        <p>📋 No pending rental requests at the moment.</p>
        <p style="margin-top: 0.5rem; color: #666;">When someone requests to rent your items, they will appear here.</p>
    </div>
<?php endif; ?>

<?php
$conn->close();
include 'includes/footer.php';
?>
