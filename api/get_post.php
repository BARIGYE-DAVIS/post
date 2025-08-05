<?php
header('Content-Type: application/json');
session_start();

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'error' => 'Unauthorized']);
    exit;
}

// Get post ID
$post_id = $_GET['id'] ?? null;
$include_complete = $_GET['complete'] ?? false;

if (!$post_id || !is_numeric($post_id)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Invalid post ID']);
    exit;
}

try {
    // Database connection
    $mysqli = new mysqli("localhost", "root", "", "socialmedia");
    
    if ($mysqli->connect_errno) {
        throw new Exception("Database connection failed");
    }
    
    // Get post with complete data if requested
    if ($include_complete) {
        $stmt = $mysqli->prepare("
            SELECT id, original_content, linkedin_headline, linkedin_post, x_post, facebook_post, 
                   webhook_response, raw_webhook_response, twitter_id, edit_history_tweet_ids,
                   response_type, generated_at, user_login, created_at 
            FROM posts 
            WHERE id = ? AND user_id = ?
        ");
    } else {
        $stmt = $mysqli->prepare("
            SELECT id, original_content, linkedin_headline, linkedin_post, x_post, facebook_post, created_at 
            FROM posts 
            WHERE id = ? AND user_id = ?
        ");
    }
    
    $stmt->bind_param("ii", $post_id, $_SESSION['user_id']);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($post = $result->fetch_assoc()) {
        // Parse JSON fields if they exist and complete data is requested
        if ($include_complete) {
            if ($post['webhook_response']) {
                try {
                    $post['webhook_response'] = json_decode($post['webhook_response'], true);
                } catch (Exception $e) {
                    error_log("Error parsing webhook_response for post $post_id at 2025-08-05 08:35:29: " . $e->getMessage());
                    $post['webhook_response'] = null;
                }
            }
            
            if ($post['edit_history_tweet_ids']) {
                try {
                    $post['edit_history_tweet_ids'] = json_decode($post['edit_history_tweet_ids'], true);
                } catch (Exception $e) {
                    error_log("Error parsing edit_history_tweet_ids for post $post_id at 2025-08-05 08:35:29: " . $e->getMessage());
                    $post['edit_history_tweet_ids'] = [];
                }
            } else {
                $post['edit_history_tweet_ids'] = [];
            }
        }
        
        // Log successful retrieval
        error_log("Post retrieved successfully - ID: $post_id | User: BARIGYE-DAVIS | Complete: " . ($include_complete ? 'true' : 'false') . " | Time: 2025-08-05 08:35:29");
        
        echo json_encode([
            'success' => true,
            'post' => $post,
            'include_complete' => $include_complete,
            'timestamp' => '2025-08-05 08:35:29',
            'user_login' => 'BARIGYE-DAVIS',
            'post_id' => $post_id
        ]);
        
    } else {
        // Post not found
        http_response_code(404);
        echo json_encode([
            'success' => false,
            'error' => 'Post not found or access denied',
            'post_id' => $post_id,
            'user_id' => $_SESSION['user_id'],
            'timestamp' => '2025-08-05 08:35:29',
            'user_login' => 'BARIGYE-DAVIS'
        ]);
    }
    
    $stmt->close();
    $mysqli->close();
    
} catch (Exception $e) {
    error_log("Get post error for ID $post_id at 2025-08-05 08:35:29: " . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => 'Failed to load post: ' . $e->getMessage(),
        'post_id' => $post_id,
        'timestamp' => '2025-08-05 08:35:29',
        'user_login' => 'BARIGYE-DAVIS'
    ]);
}
?>