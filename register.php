<?php
require_once 'config/database.php';

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $name = trim($_POST['name']);
    $email = trim($_POST['email']);
    $phone = trim($_POST['phone']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    $gender = isset($_POST['gender']) ? trim($_POST['gender']) : '';
    $house = trim($_POST['house']);
    $division = trim($_POST['division']);
    $district = trim($_POST['district']);
    $area = trim($_POST['area']);
    
    if (empty($name) || empty($email) || empty($password)) {
        $error = 'Please fill in all required fields.';
    } elseif ($password !== $confirm_password) {
        $error = 'Passwords do not match.';
    } elseif (strlen($password) < 6) {
        $error = 'Password must be at least 6 characters long.';
    } else {
        $conn = getDBConnection();
        
        $result = $conn->query("SELECT profile_ID FROM Profile WHERE email = '$email'");
        
        if ($result->num_rows > 0) {
            $error = 'Email already exists.';
        } else {
            // Get next profile ID
            $id_result = $conn->query("SELECT COALESCE(MAX(profile_ID), 0) + 1 as next_id FROM Profile");
            $next_id = $id_result->fetch_assoc()['next_id'];
            
            // Create user profile
            $conn->query("INSERT INTO Profile (profile_ID, name, phone, email, gender, house, division, district, area, password) 
                         VALUES ($next_id, '$name', '$phone', '$email', '$gender', '$house', '$division', '$district', '$area', '$password')");
            
            // All users can both rent out items and rent items
            $conn->query("INSERT INTO Rentee (profile_ID) VALUES ($next_id)");
            $conn->query("INSERT INTO Renter (profile_ID) VALUES ($next_id)");
            
            // Create shopping cart
            $cart_id_result = $conn->query("SELECT COALESCE(MAX(cart_ID), 0) + 1 as next_cart_id FROM Cart");
            $next_cart_id = $cart_id_result->fetch_assoc()['next_cart_id'];
            $conn->query("INSERT INTO Cart (cart_ID) VALUES ($next_cart_id)");
            $conn->query("INSERT INTO Profile_has_Cart (profile_ID, cart_ID) VALUES ($next_id, $next_cart_id)");
            
            // Create wishlist
            $wishlist_id_result = $conn->query("SELECT COALESCE(MAX(wishlist_ID), 0) + 1 as next_wishlist_id FROM Wishlist");
            $next_wishlist_id = $wishlist_id_result->fetch_assoc()['next_wishlist_id'];
            $conn->query("INSERT INTO Wishlist (wishlist_ID, profile_ID) VALUES ($next_wishlist_id, $next_id)");
            
            $success = 'Registration successful! You can now login.';
        }
        
        $conn->close();
    }
}

$page_title = 'Register';
include 'includes/header.php';
?>

<div class="form-container">
    <h2>Register</h2>
    
    <?php if ($error): ?>
        <div class="alert alert-error"><?php echo $error; ?></div>
    <?php endif; ?>
    
    <?php if ($success): ?>
        <div class="alert alert-success"><?php echo $success; ?></div>
    <?php endif; ?>
    
    <form method="POST" action="">
        <div class="form-group">
            <label for="name">Full Name *</label>
            <input type="text" id="name" name="name" required value="<?php echo isset($_POST['name']) ? $_POST['name'] : ''; ?>">
        </div>
        
        <div class="form-group">
            <label for="email">Email *</label>
            <input type="email" id="email" name="email" required value="<?php echo isset($_POST['email']) ? $_POST['email'] : ''; ?>">
        </div>
        
        <div class="form-group">
            <label for="phone">Phone</label>
            <input type="text" id="phone" name="phone" value="<?php echo isset($_POST['phone']) ? $_POST['phone'] : ''; ?>">
        </div>
        
        <div class="form-group">
            <label for="gender">Gender</label>
            <select id="gender" name="gender">
                <option value="">Select</option>
                <option value="Male" <?php echo (isset($_POST['gender']) && $_POST['gender'] == 'Male') ? 'selected' : ''; ?>>Male</option>
                <option value="Female" <?php echo (isset($_POST['gender']) && $_POST['gender'] == 'Female') ? 'selected' : ''; ?>>Female</option>
                <option value="Other" <?php echo (isset($_POST['gender']) && $_POST['gender'] == 'Other') ? 'selected' : ''; ?>>Other</option>
            </select>
        </div>
        
        <div class="form-group">
            <label for="house">House/Street</label>
            <input type="text" id="house" name="house" value="<?php echo isset($_POST['house']) ? $_POST['house'] : ''; ?>">
        </div>
        
        <div class="form-group">
            <label for="division">Division</label>
            <input type="text" id="division" name="division" value="<?php echo isset($_POST['division']) ? $_POST['division'] : ''; ?>">
        </div>
        
        <div class="form-group">
            <label for="district">District</label>
            <input type="text" id="district" name="district" value="<?php echo isset($_POST['district']) ? $_POST['district'] : ''; ?>">
        </div>
        
        <div class="form-group">
            <label for="area">Area</label>
            <input type="text" id="area" name="area" value="<?php echo isset($_POST['area']) ? $_POST['area'] : ''; ?>">
        </div>
        
        <div class="form-group">
            <label for="password">Password *</label>
            <input type="password" id="password" name="password" required>
        </div>
        
        <div class="form-group">
            <label for="confirm_password">Confirm Password *</label>
            <input type="password" id="confirm_password" name="confirm_password" required>
        </div>
        
        <button type="submit" class="btn btn-primary">Register</button>
    </form>
    
    <p style="margin-top: 1rem; text-align: center;">
        Already have an account? <a href="login.php">Login here</a>
    </p>
</div>

<?php include 'includes/footer.php'; ?>
