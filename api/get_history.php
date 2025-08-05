<?php
header('Content-Type: application/json');
session_start();

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'error' => 'Please log in to view history']);
    exit;
}

try {
    // Database connection
    $mysqli = new mysqli("localhost", "root", "", "socialmedia");
    
    if ($mysqli->connect_errno) {
        throw new Exception("Database connection failed");
    }
    
    // Get user's posts with complete webhook data
    $stmt = $mysqli->prepare("
        SELECT id, original_content, linkedin_headline, linkedin_post, x_post, facebook_post, 
               webhook_response, raw_webhook_response, twitter_id, edit_history_tweet_ids,
               response_type, generated_at, user_login, created_at 
        FROM posts 
        WHERE user_id = ? 
        ORDER BY created_at DESC 
        LIMIT 50
    ");
    
    $stmt->bind_param("i", $_SESSION['user_id']);
    $stmt->execute();
    $result = $stmt->get_result();
    
    $posts = [];
    while ($row = $result->fetch_assoc()) {
        // Parse JSON fields if they exist
        if ($row['webhook_response']) {
            $row['webhook_response'] = json_decode($row['webhook_response'], true);
        }
        if ($row['edit_history_tweet_ids']) {
            $row['edit_history_tweet_ids'] = json_decode($row['edit_history_tweet_ids'], true);
        }
        
        $posts[] = $row;
    }
    
    echo json_encode([
        'success' => true,
        'posts' => $posts,
        'total_count' => count($posts),
        'timestamp' => '2025-08-05 08:23:10',
        'user_login' => 'BARIGYE-DAVIS'
    ]);
    
    $stmt->close();
    $mysqli->close();
    
} catch (Exception $e) {
    error_log("Get history error at 2025-08-05 08:23:10: " . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => 'Failed to load history',
        'timestamp' => '2025-08-05 08:23:10'
    ]);
}
?>