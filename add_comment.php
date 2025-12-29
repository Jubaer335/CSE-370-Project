<?php
require_once 'config/database.php';
requireLogin();

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $item_id = intval($_POST['item_id']);
    $profile_id = getCurrentUserId();
    $comment_text = trim($_POST['comment_text']);
    
    if (!empty($comment_text)) {
        $conn = getDBConnection();
        
        // Check if user has already commented on this item
        $check_result = $conn->query("SELECT profile_ID FROM Comments 
                                     WHERE profile_ID = $profile_id 
                                     AND item_ID = $item_id");
        
        // Create relationship if user hasn't commented on this item before
        if ($check_result->num_rows == 0) {
            $insert_comment = $conn->query("INSERT INTO Comments (profile_ID, item_ID) 
                                           VALUES ($profile_id, $item_id)");
            
            if (!$insert_comment) {
                $_SESSION['comment_error'] = "Failed to save comment: " . $conn->error;
                header('Location: item_detail.php?id=' . $item_id);
                exit();
            }
        }
        
        // Note: Comment_Texts table uses profile_ID as primary key
        // Each user can only have one comment text across all items
        // Commenting on a new item will update their previous comment text
        $insert_text = $conn->query("INSERT INTO Comment_Texts (profile_ID, comment_text) 
                                    VALUES ($profile_id, '$comment_text') 
                                    ON DUPLICATE KEY UPDATE comment_text = '$comment_text'");
        
        if (!$insert_text) {
            $_SESSION['comment_error'] = "Failed to save comment text: " . $conn->error;
        } else {
            $_SESSION['comment_success'] = "Comment added successfully!";
        }
        
        $conn->close();
    }
}

header('Location: item_detail.php?id=' . $item_id);
exit();
?>
