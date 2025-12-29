<?php
require_once 'config/database.php';
requireLogin();

$current_user_id = getCurrentUserId();
$conn = getDBConnection();

// Get pending requests where user requested to rent items
$pending_rentee_requests = $conn->query("SELECT r.*, i.name as item_name, i.category, p.name as owner_name 
                                         FROM Renting r 
                                         JOIN Item i ON r.item_ID = i.item_id 
                                         JOIN Profile p ON r.renter_ID = p.profile_ID 
                                         WHERE r.rentee_ID = $current_user_id 
                                         AND r.status = 'pending'
                                         ORDER BY r.date DESC");

// Get approved orders where user rented items
$rentee_orders = $conn->query("SELECT r.*, i.name as item_name, i.category, p.name as owner_name 
                               FROM Renting r 
                               JOIN Item i ON r.item_ID = i.item_id 
                               JOIN Profile p ON r.renter_ID = p.profile_ID 
                               WHERE r.rentee_ID = $current_user_id 
                               AND r.status = 'approved'
                               ORDER BY r.date DESC");

// Get approved orders where someone rented user's items
$renter_orders = $conn->query("SELECT r.*, i.name as item_name, i.category, p.name as rentee_name 
                               FROM Renting r 
                               JOIN Item i ON r.item_ID = i.item_id 
                               JOIN Profile p ON r.rentee_ID = p.profile_ID 
                               WHERE r.renter_ID = $current_user_id 
                               AND r.status = 'approved'
                               ORDER BY r.date DESC");

$page_title = 'Orders';
include 'includes/header.php';
?>

<h1>My Orders</h1>

<?php if (isset($_SESSION['checkout_success'])): ?>
    <div class="alert alert-success"><?php echo $_SESSION['checkout_success']; unset($_SESSION['checkout_success']); ?></div>
<?php endif; ?>

<h2 style="margin-top: 2rem;">Pending Requests (Waiting for Approval)</h2>

<?php if ($pending_rentee_requests && $pending_rentee_requests->num_rows > 0): ?>
    <?php while ($request = $pending_rentee_requests->fetch_assoc()): ?>
        <div class="order-item" style="opacity: 0.8; border-left: 4px solid #ff9800;">
            <div style="display: flex; gap: 1rem; align-items: start;">
                <div style="width: 100px; height: 100px; background: #e0e0e0; border-radius: 4px;"></div>
                <div style="flex: 1;">
                    <h3><?php echo $request['item_name']; ?> <span style="color: #ff9800; font-size: 0.9rem;">(Pending)</span></h3>
                    <p>Owner: <?php echo $request['owner_name']; ?></p>
                    <p>Category: <?php echo $request['category']; ?></p>
                    <p>Request Date: <?php echo date('M d, Y', strtotime($request['date'])); ?></p>
                    <p><strong>Price: ৳<?php echo number_format($request['price'], 2); ?></strong></p>
                    <p style="color: #666; font-style: italic;">⏳ Waiting for owner to approve your request...</p>
                </div>
            </div>
        </div>
    <?php endwhile; ?>
<?php else: ?>
    <p style="color: #666;">No pending requests.</p>
<?php endif; ?>

<h2 style="margin-top: 2rem;">Approved Orders I Made (As Rentee)</h2>

<?php if ($rentee_orders->num_rows > 0): ?>
    <?php while ($order = $rentee_orders->fetch_assoc()): ?>
        <div class="order-item">
            <div style="display: flex; gap: 1rem; align-items: start;">
                <div style="width: 100px; height: 100px; background: #e0e0e0; border-radius: 4px;"></div>
                <div style="flex: 1;">
                    <h3><?php echo $order['item_name']; ?></h3>
                    <p>Owner: <?php echo $order['owner_name']; ?></p>
                    <p>Category: <?php echo $order['category']; ?></p>
                    <?php if (!empty($order['renting_time'])): ?>
                        <p>Renting Time: <?php echo date('M d, Y H:i', strtotime($order['renting_time'])); ?></p>
                    <?php endif; ?>
                    <?php if (!empty($order['return_time'])): ?>
                        <p>Return Time: <?php echo date('M d, Y H:i', strtotime($order['return_time'])); ?></p>
                    <?php endif; ?>
                    <?php if (!empty($order['rental_hours'])): ?>
                        <p>Rental Duration: <?php echo $order['rental_hours']; ?> hour(s)</p>
                    <?php endif; ?>
                    <p>Date: <?php echo date('M d, Y', strtotime($order['date'])); ?></p>
                    <p><strong>Total: ৳<?php echo number_format($order['price'], 2); ?></strong></p>
                    <a href="messages.php?renter_id=<?php echo $order['renter_ID']; ?>&item_id=<?php echo $order['item_ID']; ?>" class="btn btn-secondary">Message Owner</a>
                </div>
            </div>
        </div>
    <?php endwhile; ?>
<?php else: ?>
    <p>You haven't made any orders yet.</p>
<?php endif; ?>

<h2 style="margin-top: 2rem;">Orders for My Items (As Renter)</h2>

<?php if ($renter_orders->num_rows > 0): ?>
    <?php while ($order = $renter_orders->fetch_assoc()): ?>
        <div class="order-item">
            <div style="display: flex; gap: 1rem; align-items: start;">
                <div style="width: 100px; height: 100px; background: #e0e0e0; border-radius: 4px;"></div>
                <div style="flex: 1;">
                    <h3><?php echo $order['item_name']; ?></h3>
                    <p>Rentee: <?php echo $order['rentee_name']; ?></p>
                    <p>Category: <?php echo $order['category']; ?></p>
                    <?php if (!empty($order['renting_time'])): ?>
                        <p>Renting Time: <?php echo date('M d, Y H:i', strtotime($order['renting_time'])); ?></p>
                    <?php endif; ?>
                    <?php if (!empty($order['return_time'])): ?>
                        <p>Return Time: <?php echo date('M d, Y H:i', strtotime($order['return_time'])); ?></p>
                    <?php endif; ?>
                    <?php if (!empty($order['rental_hours'])): ?>
                        <p>Rental Duration: <?php echo $order['rental_hours']; ?> hour(s)</p>
                    <?php endif; ?>
                    <p>Date: <?php echo date('M d, Y', strtotime($order['date'])); ?></p>
                    <p><strong>Total: ৳<?php echo number_format($order['price'], 2); ?></strong></p>
                    <a href="messages.php?rentee_id=<?php echo $order['rentee_ID']; ?>&item_id=<?php echo $order['item_ID']; ?>" class="btn btn-secondary">Message Rentee</a>
                </div>
            </div>
        </div>
    <?php endwhile; ?>
<?php else: ?>
    <p>No orders for your items yet.</p>
<?php endif; ?>

<?php
$conn->close();
include 'includes/footer.php';
?>
