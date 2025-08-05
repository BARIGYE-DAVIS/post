<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST');
header('Access-Control-Allow-Headers: Content-Type, X-Requested-With');

session_start();

// Current Date and Time (UTC): 2025-08-05 13:53:01

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode([
        'success' => false, 
        'error' => 'Please log in to delete posts',
        'timestamp' => '2025-08-05 13:53:01'
    ]);
    exit;
}

// Check request method
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode([
        'success' => false, 
        'error' => 'Method not allowed',
        'timestamp' => '2025-08-05 13:53:01'
    ]);
    exit;
}

// Get and validate input
$input = json_decode(file_get_contents('php://input'), true);

if (!$input || !isset($input['post_id'])) {
    http_response_code(400);
    echo json_encode([
        'success' => false, 
        'error' => 'Post ID is required',
        'timestamp' => '2025-08-05 13:53:01'
    ]);
    exit;
}

$post_id = (int)$input['post_id'];
$user_id = $_SESSION['user_id'];

if ($post_id <= 0) {
    http_response_code(400);
    echo json_encode([
        'success' => false, 
        'error' => 'Invalid post ID',
        'timestamp' => '2025-08-05 13:53:01'
    ]);
    exit;
}

try {
    // Database connection
    $mysqli = new mysqli("localhost", "root", "", "socialmedia");
    
    if ($mysqli->connect_errno) {
        throw new Exception("Database connection failed: " . $mysqli->connect_error);
    }
    
    // Get user info for logging
    $stmt = $mysqli->prepare("SELECT email, first_name, last_name FROM users WHERE id = ?");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $user = $result->fetch_assoc();
    
    if (!$user) {
        throw new Exception("User not found");
    }
    
    // Check if post exists and belongs to user
    $stmt = $mysqli->prepare("
        SELECT id, original_content, linkedin_headline, linkedin_post, x_post, facebook_post, 
               webhook_response, raw_webhook_response, twitter_id, created_at 
        FROM posts 
        WHERE id = ? AND user_id = ?
    ");
    $stmt->bind_param("ii", $post_id, $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $post = $result->fetch_assoc();
    
    if (!$post) {
        http_response_code(404);
        echo json_encode([
            'success' => false, 
            'error' => 'Post not found or you do not have permission to delete it',
            'timestamp' => '2025-08-05 13:53:01'
        ]);
        exit;
    }
    
    // Log deletion attempt
    error_log("Post deletion request - User: " . $user['email'] . " | Post ID: $post_id | Time: 2025-08-05 13:53:01");
    
    // Perform deletion
    $stmt = $mysqli->prepare("DELETE FROM posts WHERE id = ? AND user_id = ?");
    $stmt->bind_param("ii", $post_id, $user_id);
    
    if ($stmt->execute()) {
        if ($stmt->affected_rows > 0) {
            // Log successful deletion
            error_log("Post deleted successfully - User: " . $user['email'] . 
                     " | Post ID: $post_id" .
                     " | Original content length: " . strlen($post['original_content']) .
                     " | Had webhook data: " . (!empty($post['webhook_response']) ? 'yes' : 'no') .
                     " | Time: 2025-08-05 13:53:01");
            
            echo json_encode([
                'success' => true,
                'message' => 'Post deleted successfully',
                'post_id' => $post_id,
                'deleted_data' => [
                    'original_content_length' => strlen($post['original_content']),
                    'linkedin_headline_length' => strlen($post['linkedin_headline'] ?? ''),
                    'linkedin_post_length' => strlen($post['linkedin_post'] ?? ''),
                    'x_post_length' => strlen($post['x_post'] ?? ''),
                    'facebook_post_length' => strlen($post['facebook_post'] ?? ''),
                    'had_webhook_response' => !empty($post['webhook_response']),
                    'had_raw_webhook_response' => !empty($post['raw_webhook_response']),
                    'twitter_id' => $post['twitter_id'],
                    'created_at' => $post['created_at']
                ],
                'timestamp' => '2025-08-05 13:53:01',
                'user_id' => $user_id,
                'user_email' => $user['email'],
                'user_name' => $user['first_name'] . ' ' . $user['last_name']
            ]);
        } else {
            throw new Exception("Post not found or already deleted");
        }
    } else {
        throw new Exception("Database error during deletion: " . $stmt->error);
    }
    
    $stmt->close();
    $mysqli->close();
    
} catch (Exception $e) {
    error_log("Post deletion error at 2025-08-05 13:53:01 - User ID: $user_id | Post ID: $post_id | Error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'success' => false, 
        'error' => 'Failed to delete post: ' . $e->getMessage(),
        'timestamp' => '2025-08-05 13:53:01',
        'user_id' => $user_id,
        'post_id' => $post_id
    ]);
}
?>