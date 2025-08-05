<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST');
header('Access-Control-Allow-Headers: Content-Type, X-Requested-With');

session_start();

// Current Date and Time (UTC): 2025-08-05 13:25:25
// Current User's Login: BARIGYE-DAVIS

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode([
        'success' => false, 
        'error' => 'Please log in to generate content',
        'timestamp' => '2025-08-05 13:25:25',
        'user_login' => 'BARIGYE-DAVIS'
    ]);
    exit;
}

// Check request method
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode([
        'success' => false, 
        'error' => 'Method not allowed',
        'timestamp' => '2025-08-05 13:25:25',
        'user_login' => 'BARIGYE-DAVIS'
    ]);
    exit;
}

// Get and validate input
$input = json_decode(file_get_contents('php://input'), true);

if (!$input || !isset($input['content'])) {
    http_response_code(400);
    echo json_encode([
        'success' => false, 
        'error' => 'Content is required',
        'timestamp' => '2025-08-05 13:25:25',
        'user_login' => 'BARIGYE-DAVIS'
    ]);
    exit;
}

$content = trim($input['content']);

if (empty($content)) {
    http_response_code(400);
    echo json_encode([
        'success' => false, 
        'error' => 'Content cannot be empty',
        'timestamp' => '2025-08-05 13:25:25',
        'user_login' => 'BARIGYE-DAVIS'
    ]);
    exit;
}

if (strlen($content) < 10) {
    http_response_code(400);
    echo json_encode([
        'success' => false, 
        'error' => 'Content must be at least 10 characters long',
        'timestamp' => '2025-08-05 13:25:25',
        'user_login' => 'BARIGYE-DAVIS'
    ]);
    exit;
}

try {
    // Database connection
    $mysqli = new mysqli("localhost", "root", "", "socialmedia");
    
    if ($mysqli->connect_errno) {
        throw new Exception("Database connection failed: " . $mysqli->connect_error);
    }
    
    // Get user details including webhook URL
    $stmt = $mysqli->prepare("SELECT id, first_name, last_name, email, webhook_url FROM users WHERE id = ?");
    $stmt->bind_param("i", $_SESSION['user_id']);
    $stmt->execute();
    $result = $stmt->get_result();
    $user = $result->fetch_assoc();
    
    if (!$user) {
        throw new Exception("User not found");
    }
    
    // Log the generation request
    error_log("Content generation request - User: " . $user['email'] . " | Time: 2025-08-05 13:25:25 | Content length: " . strlen($content) . " | User Login: BARIGYE-DAVIS");
    
    // Check if user has webhook URL configured
    if (empty($user['webhook_url'])) {
        http_response_code(400);
        echo json_encode([
            'success' => false,
            'error' => 'No webhook URL configured for this user. Please contact admin (BARIGYE-DAVIS) to configure webhook URL.',
            'user_id' => $user['id'],
            'user_email' => $user['email'],
            'timestamp' => '2025-08-05 13:25:25',
            'user_login' => 'BARIGYE-DAVIS',
            'admin_contact' => 'BARIGYE-DAVIS'
        ]);
        exit;
    }
    
    // Send HTTP request to webhook URL and process response
    $webhookResult = sendToWebhook($user['webhook_url'], $content, $user);
    
    if ($webhookResult['success']) {
        // Auto-save the webhook response to database
        $saveResult = autoSaveContent($webhookResult['data'], $user, $mysqli);
        
        // Log successful generation and save
        error_log("Webhook generation completed - User: " . $user['email'] . 
                 " | Post ID: " . ($saveResult['post_id'] ?? 'none') . 
                 " | Auto-saved: " . ($saveResult['success'] ? 'true' : 'false') . 
                 " | Time: 2025-08-05 13:25:25 | User Login: BARIGYE-DAVIS");
        
        echo json_encode([
            'success' => true,
            'data' => $webhookResult['data'],
            'source' => 'n8n_webhook_response',
            'webhook_url' => $user['webhook_url'],
            'processing_time' => $webhookResult['processing_time'],
            'auto_saved' => $saveResult['success'],
            'post_id' => $saveResult['post_id'] ?? null,
            'save_message' => $saveResult['message'],
            'timestamp' => '2025-08-05 13:25:25',
            'user_id' => $user['id'],
            'user_email' => $user['email'],
            'user_name' => $user['first_name'] . ' ' . $user['last_name'],
            'user_login' => 'BARIGYE-DAVIS',
            'admin' => 'BARIGYE-DAVIS'
        ]);
    } else {
        // Webhook failed
        error_log("Webhook generation failed - User: " . $user['email'] . 
                 " | Error: " . $webhookResult['error'] . 
                 " | Time: 2025-08-05 13:25:25 | User Login: BARIGYE-DAVIS");
        
        http_response_code(500);
        echo json_encode([
            'success' => false,
            'error' => 'Webhook generation failed: ' . $webhookResult['error'],
            'webhook_url' => $user['webhook_url'],
            'processing_time' => $webhookResult['processing_time'] ?? 'unknown',
            'raw_response' => $webhookResult['raw_response'] ?? null,
            'parsed_data' => $webhookResult['parsed_data'] ?? null,
            'debug_info' => $webhookResult['debug_info'] ?? null,
            'timestamp' => '2025-08-05 13:25:25',
            'user_id' => $user['id'],
            'user_login' => 'BARIGYE-DAVIS',
            'admin' => 'BARIGYE-DAVIS'
        ]);
    }
    
    $stmt->close();
    $mysqli->close();
    
} catch (Exception $e) {
    error_log("Content generation system error at 2025-08-05 13:25:25 - User Login: BARIGYE-DAVIS - Error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'success' => false, 
        'error' => 'System error during content generation: ' . $e->getMessage(),
        'timestamp' => '2025-08-05 13:25:25',
        'user_login' => 'BARIGYE-DAVIS',
        'admin' => 'BARIGYE-DAVIS'
    ]);
}

/**
 * Send HTTP request to your n8n webhook and process the exact response format you shared
 * @param string $webhookUrl The webhook URL configured by admin
 * @param string $content The original content to process
 * @param array $user User information
 * @return array Result of webhook processing
 */
function sendToWebhook($webhookUrl, $content, $user) {
    try {
        $start_time = microtime(true);
        
        // Generate unique request ID for tracking
        $request_id = uniqid('req_' . $user['id'] . '_', true);
        
        // Prepare payload for your n8n webhook
        $payload = [
            'event' => 'generate_social_content',
            'timestamp' => '2025-08-05T13:25:25Z',
            'request_id' => $request_id,
            'user' => [
                'id' => (int)$user['id'],
                'name' => trim($user['first_name'] . ' ' . $user['last_name']),
                'email' => $user['email'],
                'login' => 'BARIGYE-DAVIS'
            ],
            'request' => [
                'content' => $content,
                'platforms' => ['linkedin', 'x', 'facebook']
            ]
        ];
        
        // Log webhook request
        error_log("Sending HTTP request to n8n webhook - URL: $webhookUrl | Request ID: $request_id | User: " . $user['email'] . " | Time: 2025-08-05 13:25:25");
        
        // HTTP request configuration
        $options = [
            'http' => [
                'header' => [
                    "Content-Type: application/json",
                    "User-Agent: AI-Social-Content-Generator/1.0-BARIGYE-DAVIS",
                    "X-User-ID: " . $user['id'],
                    "X-User-Email: " . $user['email'],
                    "X-User-Login: BARIGYE-DAVIS",
                    "X-Request-ID: " . $request_id,
                    "X-Timestamp: 2025-08-05 13:25:25",
                    "X-Admin: BARIGYE-DAVIS",
                    "Accept: application/json"
                ],
                'method' => 'POST',
                'content' => json_encode($payload),
                'timeout' => 60
            ]
        ];
        
        $context = stream_context_create($options);
        $response = file_get_contents($webhookUrl, false, $context);
        
        $end_time = microtime(true);
        $processing_time = round(($end_time - $start_time) * 1000, 2);
        
        if ($response === false) {
            $error_message = "Failed to connect to n8n webhook: " . $webhookUrl;
            error_log("n8n webhook HTTP request failed - URL: $webhookUrl | User: " . $user['email'] . " | Time: 2025-08-05 13:25:25");
            
            return [
                'success' => false,
                'error' => $error_message,
                'processing_time' => $processing_time
            ];
        }
        
        // Log raw webhook response
        error_log("Raw n8n webhook response received - Length: " . strlen($response) . " | User: " . $user['email'] . " | Time: 2025-08-05 13:25:25");
        
        // Parse webhook response
        $webhookData = json_decode($response, true);
        
        if (!$webhookData) {
            $error_message = 'Invalid JSON response from n8n webhook. Raw response: ' . substr($response, 0, 500);
            error_log("n8n webhook JSON parse error - URL: $webhookUrl | User: " . $user['email'] . " | Time: 2025-08-05 13:25:25");
            
            return [
                'success' => false,
                'error' => $error_message,
                'processing_time' => $processing_time,
                'raw_response' => $response
            ];
        }
        
        // Process YOUR EXACT webhook response format based on what you shared
        $linkedin_headline = '';
        $linkedin_post = '';
        $x_post = '';
        $facebook_post = '';
        
        // Your webhook response format:
        // [
        //   {
        //     "linkedin": {
        //       "headline": "Transforming Game Day into Unforgettable Experiences: A Strategic Approach",
        //       "post": "Football is more than a game; it's a vehicle for connection..."
        //     },
        //     "x": {
        //       "post": "Football isn't just about the match; it's about uniting fans..."
        //     },
        //     "facebook": {
        //       "post": "I love how football brings people together, igniting passion..."
        //     }
        //   }
        // ]
        
        $debug_info = [
            'webhook_data_type' => gettype($webhookData),
            'webhook_data_count' => is_array($webhookData) ? count($webhookData) : 'not_array',
            'first_item_keys' => []
        ];
        
        if (is_array($webhookData) && count($webhookData) > 0) {
            $firstItem = $webhookData[0];
            $debug_info['first_item_keys'] = is_array($firstItem) ? array_keys($firstItem) : 'not_array';
            
            error_log("Processing n8n webhook response array with " . count($webhookData) . " items - User: " . $user['email'] . " | Time: 2025-08-05 13:25:25");
            
            // Process the first item in the array
            if (is_array($firstItem)) {
                
                // Extract LinkedIn content
                if (isset($firstItem['linkedin']) && is_array($firstItem['linkedin'])) {
                    $linkedinData = $firstItem['linkedin'];
                    
                    if (isset($linkedinData['headline'])) {
                        $linkedin_headline = $linkedinData['headline'];
                        error_log("✅ Found LinkedIn headline - Length: " . strlen($linkedin_headline) . " | Preview: " . substr($linkedin_headline, 0, 50) . "...");
                    }
                    
                    if (isset($linkedinData['post'])) {
                        $linkedin_post = $linkedinData['post'];
                        error_log("✅ Found LinkedIn post - Length: " . strlen($linkedin_post) . " | Preview: " . substr($linkedin_post, 0, 50) . "...");
                    }
                }
                
                // Extract X/Twitter content
                if (isset($firstItem['x']) && is_array($firstItem['x']) && isset($firstItem['x']['post'])) {
                    $x_post = $firstItem['x']['post'];
                    error_log("✅ Found X/Twitter post - Length: " . strlen($x_post) . " | Preview: " . substr($x_post, 0, 50) . "...");
                }
                
                // Extract Facebook content
                if (isset($firstItem['facebook']) && is_array($firstItem['facebook']) && isset($firstItem['facebook']['post'])) {
                    $facebook_post = $firstItem['facebook']['post'];
                    error_log("✅ Found Facebook post - Length: " . strlen($facebook_post) . " | Preview: " . substr($facebook_post, 0, 50) . "...");
                }
            }
        }
        
        // Prepare final data
        $finalData = [
            'linkedin_headline' => $linkedin_headline,
            'linkedin_post' => $linkedin_post,
            'x_post' => $x_post,
            'facebook_post' => $facebook_post,
            'original_content' => $content
        ];
        
        // Validate extraction results
        $total_content_length = strlen($linkedin_headline) + strlen($linkedin_post) + strlen($x_post) + strlen($facebook_post);
        
        error_log("Content extraction summary - LinkedIn headline: " . strlen($linkedin_headline) . " | LinkedIn post: " . strlen($linkedin_post) . " | X post: " . strlen($x_post) . " | Facebook: " . strlen($facebook_post) . " | Total: " . $total_content_length . " | User: " . $user['email'] . " | Time: 2025-08-05 13:25:25");
        
        if ($total_content_length === 0) {
            error_log("❌ No content extracted from n8n webhook response - User: " . $user['email'] . " | Time: 2025-08-05 13:25:25");
            error_log("Debug info: " . print_r($debug_info, true));
            error_log("Raw webhook data: " . print_r($webhookData, true));
            
            return [
                'success' => false,
                'error' => 'No content was extracted from n8n webhook response',
                'processing_time' => $processing_time,
                'raw_response' => $response,
                'parsed_data' => $webhookData,
                'debug_info' => $debug_info
            ];
        }
        
        // Success
        error_log("✅ n8n webhook processing completed successfully - Total content length: $total_content_length | Processing time: {$processing_time}ms | User: " . $user['email'] . " | Time: 2025-08-05 13:25:25");
        
        return [
            'success' => true,
            'data' => $finalData,
            'processing_time' => $processing_time,
            'request_id' => $request_id,
            'debug_info' => $debug_info
        ];
        
    } catch (Exception $e) {
        error_log("n8n webhook HTTP exception for user " . $user['id'] . " at 2025-08-05 13:25:25 - User Login: BARIGYE-DAVIS - Error: " . $e->getMessage());
        return [
            'success' => false,
            'error' => 'n8n webhook HTTP request failed: ' . $e->getMessage()
        ];
    }
}

/**
 * Auto-save n8n webhook content to database
 * @param array $data Generated content data from n8n webhook
 * @param array $user User information
 * @param mysqli $mysqli Database connection
 * @return array Save result
 */
function autoSaveContent($data, $user, $mysqli) {
    try {
        // Log what we're saving
        error_log("Auto-saving n8n webhook content - User: " . $user['email'] . 
                 " | LinkedIn headline: " . strlen($data['linkedin_headline']) . " chars" .
                 " | LinkedIn post: " . strlen($data['linkedin_post']) . " chars" .
                 " | X post: " . strlen($data['x_post']) . " chars" .
                 " | Facebook post: " . strlen($data['facebook_post']) . " chars" .
                 " | Time: 2025-08-05 13:25:25 | User Login: BARIGYE-DAVIS");
        
        // Prepare insert statement
        $stmt = $mysqli->prepare("
            INSERT INTO posts (user_id, original_content, linkedin_headline, linkedin_post, x_post, facebook_post, created_at) 
            VALUES (?, ?, ?, ?, ?, ?, NOW())
        ");
        
        if (!$stmt) {
            throw new Exception("Failed to prepare insert statement: " . $mysqli->error);
        }
        
        // Bind parameters
        $stmt->bind_param("isssss", 
            $user['id'],
            $data['original_content'],
            $data['linkedin_headline'],
            $data['linkedin_post'],
            $data['x_post'],
            $data['facebook_post']
        );
        
        // Execute insert
        if ($stmt->execute()) {
            $post_id = $stmt->insert_id;
            
            if ($post_id > 0) {
                error_log("✅ Auto-save successful - Post ID: $post_id | User: " . $user['email'] . " | Time: 2025-08-05 13:25:25 | User Login: BARIGYE-DAVIS");
                
                return [
                    'success' => true,
                    'post_id' => $post_id,
                    'message' => 'n8n webhook content automatically saved to database',
                    'save_timestamp' => '2025-08-05 13:25:25',
                    'user_login' => 'BARIGYE-DAVIS'
                ];
            } else {
                throw new Exception("Insert executed but no post ID returned");
            }
        } else {
            throw new Exception("Insert execution failed: " . $stmt->error);
        }
        
    } catch (Exception $e) {
        error_log("❌ Auto-save error at 2025-08-05 13:25:25 - User: " . $user['email'] . " | User Login: BARIGYE-DAVIS | Error: " . $e->getMessage());
        return [
            'success' => false,
            'message' => 'Auto-save failed: ' . $e->getMessage(),
            'error_timestamp' => '2025-08-05 13:25:25',
            'user_login' => 'BARIGYE-DAVIS'
        ];
    }
}
?>