<?php
require_once 'config/database.php';
requireLogin();

$current_user_id = getCurrentUserId();
$conn = getDBConnection();

// Initialize variables
$error = '';
$renter_id = isset($_GET['renter_id']) ? intval($_GET['renter_id']) : 0;
$rentee_id = isset($_GET['rentee_id']) ? intval($_GET['rentee_id']) : 0;
$item_id = isset($_GET['item_id']) ? intval($_GET['item_id']) : 0;

// Determine conversation participants
$other_user_id = 0;
$is_renter = false;

if ($renter_id > 0 && $item_id > 0 && $renter_id != $current_user_id) {
    // Viewing as rentee, talking to renter
    $other_user_id = $renter_id;
    $is_renter = false;
    $rentee_id = $current_user_id;
} elseif ($rentee_id > 0 && $item_id > 0 && $rentee_id != $current_user_id) {
    // Viewing as renter, talking to rentee
    $other_user_id = $rentee_id;
    $is_renter = true;
    $renter_id = $current_user_id;
} elseif ($renter_id > 0 && $rentee_id > 0 && $item_id > 0) {
    // Both IDs provided - determine which one is current user
    if ($renter_id == $current_user_id) {
        $other_user_id = $rentee_id;
        $is_renter = true;
    } elseif ($rentee_id == $current_user_id) {
        $other_user_id = $renter_id;
        $is_renter = false;
    } else {
        // Neither matches current user - use the one that's not current user
        $other_user_id = ($renter_id != $current_user_id) ? $renter_id : $rentee_id;
        if ($renter_id == $current_user_id) {
            $is_renter = true;
            $rentee_id = $current_user_id;
        } else {
            $is_renter = false;
            $renter_id = $current_user_id;
        }
    }
}

// Get or create conversation
$conversation_id = 0;
if ($renter_id > 0 && $rentee_id > 0 && $item_id > 0) {
    // Check if conversation exists (check both directions)
    $conv_result = $conn->query("SELECT conversation_ID FROM Text WHERE ((renter_ID = $renter_id AND rentee_ID = $rentee_id) OR (renter_ID = $rentee_id AND rentee_ID = $renter_id)) AND item_ID = $item_id");
    
    if ($conv_result && $conv_result->num_rows > 0) {
        $conversation_id = $conv_result->fetch_assoc()['conversation_ID'];
        // Update renter_id and rentee_id to match the found conversation
        $conv_check = $conn->query("SELECT renter_ID, rentee_ID FROM Text WHERE conversation_ID = $conversation_id");
        if ($conv_check && $conv_check->num_rows > 0) {
            $conv_data = $conv_check->fetch_assoc();
            $renter_id = $conv_data['renter_ID'];
            $rentee_id = $conv_data['rentee_ID'];
        }
    } else {
        // Create new conversation
        $conv_id_result = $conn->query("SELECT COALESCE(MAX(conversation_ID), 0) + 1 as next_conv_id FROM Text");
        if ($conv_id_result && $conv_id_result->num_rows > 0) {
            $conversation_id = $conv_id_result->fetch_assoc()['next_conv_id'];
            
            $insert_text = $conn->query("INSERT INTO Text (conversation_ID, renter_ID, rentee_ID, item_ID) VALUES ($conversation_id, $renter_id, $rentee_id, $item_id)");
            if ($insert_text) {
                // Create Texts_of_Text entry
                $insert_texts = $conn->query("INSERT INTO Texts_of_Text (conversation_ID, texts) VALUES ($conversation_id, '')");
                if (!$insert_texts) {
                    $error = "Failed to create conversation: " . $conn->error;
                }
            } else {
                $error = "Failed to create conversation: " . $conn->error;
            }
        } else {
            $error = "Failed to get next conversation ID: " . $conn->error;
        }
    }
}

// Handle send message
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['send_message']) && $conversation_id > 0) {
    $message = trim($_POST['message']);
    if (!empty($message)) {
        // Get current texts
        $texts_result = $conn->query("SELECT texts FROM Texts_of_Text WHERE conversation_ID = $conversation_id");
        
        if ($texts_result && $texts_result->num_rows > 0) {
            $current_texts = $texts_result->fetch_assoc()['texts'];
            $sender_name = isset($_SESSION['name']) ? $_SESSION['name'] : 'User';
            $timestamp = date('Y-m-d H:i:s');
            $new_message = "\n[" . $timestamp . "] " . $sender_name . ": " . $message;
            $updated_texts = $current_texts . $new_message;
            
            // Update texts (note: single quotes in messages might cause issues)
            $update_result = $conn->query("UPDATE Texts_of_Text SET texts = '$updated_texts' WHERE conversation_ID = $conversation_id");
            if (!$update_result) {
                $error = "Failed to send message: " . $conn->error;
            }
        } else {
            $error = "Conversation not found.";
        }
    }
}

// Get all conversations for current user
$threads = $conn->query("SELECT DISTINCT t.conversation_ID, t.item_ID, i.name as item_name,
                         CASE 
                             WHEN t.renter_ID = $current_user_id THEN t.rentee_ID 
                             ELSE t.renter_ID 
                         END as other_user_id,
                         p.name as other_user_name
                         FROM Text t
                         JOIN Item i ON t.item_ID = i.item_id
                         JOIN Profile p ON (CASE WHEN t.renter_ID = $current_user_id THEN t.rentee_ID ELSE t.renter_ID END) = p.profile_ID
                         WHERE t.renter_ID = $current_user_id OR t.rentee_ID = $current_user_id
                         ORDER BY t.conversation_ID DESC");

if (!$threads) {
    $error = "Failed to load conversations: " . $conn->error;
    $threads = false;
}

// Get conversation texts if conversation_id is set
$conversation_texts = '';
$other_user_name = '';
if ($conversation_id > 0) {
    $texts_result = $conn->query("SELECT texts FROM Texts_of_Text WHERE conversation_ID = $conversation_id");
    if ($texts_result && $texts_result->num_rows > 0) {
        $conversation_texts = $texts_result->fetch_assoc()['texts'];
    }
    
    // Get other user name
    if ($other_user_id > 0) {
        $other_result = $conn->query("SELECT name FROM Profile WHERE profile_ID = $other_user_id");
        if ($other_result && $other_result->num_rows > 0) {
            $other_user_name = $other_result->fetch_assoc()['name'];
        }
    }
}

$page_title = 'Messages';
include 'includes/header.php';
?>

<h1>Messages</h1>

<?php if (!empty($error)): ?>
    <div class="alert alert-error"><?php echo $error; ?></div>
<?php endif; ?>

<div style="display: grid; grid-template-columns: 300px 1fr; gap: 1rem; height: 600px;">
    <div class="messages-container" style="overflow-y: auto;">
        <h3 style="padding: 1rem; border-bottom: 1px solid #e0e0e0;">Conversations</h3>
        <?php if ($threads && $threads->num_rows > 0): ?>
            <?php while ($thread = $threads->fetch_assoc()): ?>
                <?php
                // Determine which user should be renter and which should be rentee
                // Check if current user is renter or rentee in this conversation
                $check_conv = $conn->query("SELECT renter_ID, rentee_ID FROM Text WHERE conversation_ID = {$thread['conversation_ID']} LIMIT 1");
                $conv_data = $check_conv->fetch_assoc();
                $link_renter_id = $conv_data['renter_ID'];
                $link_rentee_id = $conv_data['rentee_ID'];
                ?>
                <a href="messages.php?renter_id=<?php echo $link_renter_id; ?>&rentee_id=<?php echo $link_rentee_id; ?>&item_id=<?php echo $thread['item_ID']; ?>" 
                   class="message-thread"
                   style="text-decoration: none; color: inherit; display: block;">
                    <strong><?php echo $thread['other_user_name']; ?></strong>
                    <p style="font-size: 0.85rem; color: #666; margin-top: 0.5rem;">
                        Item: <?php echo $thread['item_name']; ?>
                    </p>
                </a>
            <?php endwhile; ?>
        <?php else: ?>
            <p style="padding: 1rem;">No conversations yet.</p>
        <?php endif; ?>
    </div>
    
    <div class="messages-container">
        <?php if ($conversation_id > 0 && $other_user_id > 0): ?>
            <div style="padding: 1rem; border-bottom: 1px solid #e0e0e0;">
                <h3><?php echo $other_user_name; ?></h3>
            </div>
            <div class="message-content" style="white-space: pre-wrap; font-family: monospace;">
                <?php echo $conversation_texts; ?>
            </div>
            <form method="POST" class="message-form">
                <textarea name="message" placeholder="Type your message..." required></textarea>
                <button type="submit" name="send_message" class="btn btn-primary">Send</button>
            </form>
        <?php else: ?>
            <div style="padding: 2rem; text-align: center; color: #666;">
                <p>Select a conversation to start messaging.</p>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php
$conn->close();
include 'includes/footer.php';
?>
