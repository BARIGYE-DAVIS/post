<?php
header('Content-Type: application/json');
session_start();

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'error' => 'Please log in to save posts']);
    exit;
}

// Check request method
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'error' => 'Method not allowed']);
    exit;
}

// Get input
$input = json_decode(file_get_contents('php://input'), true);

if (!$input) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Invalid JSON data']);
    exit;
}

try {
    // Database connection
    $mysqli = new mysqli("localhost", "root", "", "socialmedia");
    
    if ($mysqli->connect_errno) {
        throw new Exception("Database connection failed");
    }
    
    // Insert post
    $stmt = $mysqli->prepare("
        INSERT INTO posts (user_id, original_content, linkedin_headline, linkedin_post, x_post, facebook_post, created_at) 
        VALUES (?, ?, ?, ?, ?, ?, NOW())
    ");
    
    $stmt->bind_param("isssss", 
        $_SESSION['user_id'],
        $input['original_content'],
        $input['linkedin_headline'],
        $input['linkedin_post'],
        $input['x_post'],
        $input['facebook_post']
    );
    
    if ($stmt->execute()) {
        $post_id = $stmt->insert_id;
        
        echo json_encode([
            'success' => true,
            'message' => 'Posts saved successfully',
            'post_id' => $post_id
        ]);
    } else {
        throw new Exception("Failed to save posts");
    }
    
    $stmt->close();
    $mysqli->close();
    
} catch (Exception $e) {
    error_log("Save posts error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => 'Failed to save posts. Please try again.'
    ]);
}
?>