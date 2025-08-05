<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST');
header('Access-Control-Allow-Headers: Content-Type, X-Requested-With');

session_start();

// Check authentication
if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'error' => 'Authentication required']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'error' => 'Method not allowed']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);

if (!$input || !isset($input['content']) || empty(trim($input['content']))) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Content is required and cannot be empty']);
    exit;
}

$content = trim($input['content']);

if (strlen($content) < 10) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Content must be at least 10 characters']);
    exit;
}

try {
    // Database connection
    $mysqli = new mysqli("localhost", "root", "", "socialmedia");
    
    if ($mysqli->connect_errno) {
        throw new Exception("Database connection failed: " . $mysqli->connect_error);
    }
    
    // Get user details with webhook URL
    $stmt = $mysqli->prepare("SELECT id, first_name, last_name, email, webhook_url FROM users WHERE id = ?");
    $stmt->bind_param("i", $_SESSION['user_id']);
    $stmt->execute();
    $result = $stmt->get_result();
    $user = $result->fetch_assoc();
    
    if (!$user) {
        throw new Exception("User not found");
    }
    
    // Log generation attempt
    error_log("Content generation requested by user: " . $user['email'] . " at " . date('Y-m-d H:i:s'));
    
    if (!$user['webhook_url']) {
        // Use local generation when no webhook configured
        $generatedContent = generateLocalContent($content, $user);
        
        echo json_encode([
            'success' => true,
            'data' => $generatedContent,
            'source' => 'local',
            'message' => 'Generated locally. Configure n8n webhook in settings for AI enhancement.',
            'timestamp' => date('Y-m-d H:i:s'),
            'user' => $user['first_name'] . ' ' . $user['last_name']
        ]);
        
    } else {
        // Send to n8n workflow
        $n8nResult = sendToN8nWorkflow($user['webhook_url'], $content, $user);
        
        if ($n8nResult['success']) {
            echo json_encode([
                'success' => true,
                'data' => $n8nResult['data'],
                'source' => 'n8n_ai',
                'workflow_id' => $n8nResult['workflow_id'] ?? 'unknown',
                'processing_time' => $n8nResult['processing_time'] ?? 'unknown',
                'timestamp' => date('Y-m-d H:i:s'),
                'user' => $user['first_name'] . ' ' . $user['last_name']
            ]);
        } else {
            // Fallback to local generation
            $generatedContent = generateLocalContent($content, $user);
            
            echo json_encode([
                'success' => true,
                'data' => $generatedContent,
                'source' => 'local_fallback',
                'n8n_error' => $n8nResult['error'],
                'message' => 'n8n workflow failed, generated locally',
                'timestamp' => date('Y-m-d H:i:s'),
                'user' => $user['first_name'] . ' ' . $user['last_name']
            ]);
        }
    }
    
    $stmt->close();
    $mysqli->close();
    
} catch (Exception $e) {
    error_log("Content generation error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => 'Content generation failed: ' . $e->getMessage(),
        'timestamp' => date('Y-m-d H:i:s')
    ]);
}

function sendToN8nWorkflow($webhookUrl, $content, $user) {
    try {
        $start_time = microtime(true);
        
        // Enhanced payload for n8n workflow
        $payload = [
            'event' => 'generate_social_content',
            'timestamp' => date('c'), // ISO 8601 format
            'request_id' => uniqid('req_', true),
            'user' => [
                'id' => (int)$user['id'],
                'name' => trim($user['first_name'] . ' ' . $user['last_name']),
                'email' => $user['email'],
                'first_name' => $user['first_name'],
                'last_name' => $user['last_name']
            ],
            'request' => [
                'content' => $content,
                'platforms' => ['linkedin', 'twitter', 'facebook'],
                'language' => 'en',
                'tone' => 'professional',
                'content_length' => strlen($content),
                'word_count' => str_word_count($content)
            ],
            'settings' => [
                'max_length' => [
                    'linkedin_headline' => 150,
                    'linkedin_post' => 3000,
                    'twitter' => 280,
                    'facebook' => 2000
                ],
                'include_hashtags' => true,
                'include_emojis' => true,
                'style' => 'professional'
            ],
            'metadata' => [
                'source' => 'ai_social_content_generator',
                'version' => '1.0',
                'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? 'Unknown',
                'ip_address' => $_SERVER['REMOTE_ADDR'] ?? 'Unknown'
            ]
        ];
        
        // Configure HTTP request
        $options = [
            'http' => [
                'header' => [
                    "Content-Type: application/json",
                    "User-Agent: AI-Social-Content-Generator/1.0",
                    "X-Source: PHP-Backend",
                    "X-User-ID: " . $user['id'],
                    "X-User-Email: " . $user['email'],
                    "X-Request-ID: " . $payload['request_id'],
                    "X-Timestamp: " . date('Y-m-d H:i:s'),
                    "Accept: application/json"
                ],
                'method' => 'POST',
                'content' => json_encode($payload, JSON_PRETTY_PRINT),
                'timeout' => 45, // Extended timeout for AI processing
                'ignore_errors' => true
            ],
            'ssl' => [
                'verify_peer' => false,
                'verify_peer_name' => false
            ]
        ];
        
        $context = stream_context_create($options);
        $response = file_get_contents($webhookUrl, false, $context);
        
        $end_time = microtime(true);
        $request_time = round(($end_time - $start_time) * 1000, 2);
        
        if ($response === false) {
            return [
                'success' => false,
                'error' => 'Failed to connect to n8n webhook. Check webhook URL and n8n instance status.',
                'request_time' => $request_time
            ];
        }
        
        // Parse HTTP response code
        $http_code = 200;
        if (isset($http_response_header)) {
            foreach ($http_response_header as $header) {
                if (preg_match('/^HTTP\/\d\.\d\s+(\d+)/', $header, $matches)) {
                    $http_code = intval($matches[1]);
                    break;
                }
            }
        }
        
        if ($http_code >= 400) {
            return [
                'success' => false,
                'error' => "n8n workflow returned HTTP $http_code",
                'response' => $response,
                'request_time' => $request_time
            ];
        }
        
        // Parse n8n response
        $n8nData = json_decode($response, true);
        
        if (!$n8nData) {
            return [
                'success' => false,
                'error' => 'Invalid JSON response from n8n workflow',
                'raw_response' => substr($response, 0, 500),
                'request_time' => $request_time
            ];
        }
        
        // Validate response structure
        if (!isset($n8nData['success']) || !$n8nData['success']) {
            return [
                'success' => false,
                'error' => $n8nData['error'] ?? 'n8n workflow reported failure',
                'response_data' => $n8nData,
                'request_time' => $request_time
            ];
        }
        
        // Extract and validate generated content
        $data = $n8nData['data'] ?? [];
        
        // Handle case where data might be JSON string
        if (is_string($data)) {
            $data = json_decode($data, true);
            if (!$data) {
                return [
                    'success' => false,
                    'error' => 'Invalid content format from n8n workflow',
                    'request_time' => $request_time
                ];
            }
        }
        
        $generatedContent = [
            'linkedin_headline' => $data['linkedin_headline'] ?? '',
            'linkedin_post' => $data['linkedin_post'] ?? '',
            'x_post' => $data['x_post'] ?? $data['twitter_post'] ?? '',
            'facebook_post' => $data['facebook_post'] ?? '',
            'original_content' => $content
        ];
        
        return [
            'success' => true,
            'data' => $generatedContent,
            'workflow_id' => $n8nData['workflow_id'] ?? 'unknown',
            'processing_time' => $n8nData['processing_time'] ?? $request_time . 'ms',
            'request_time' => $request_time
        ];
        
    } catch (Exception $e) {
        error_log("n8n workflow error: " . $e->getMessage());
        return [
            'success' => false,
            'error' => 'n8n workflow connection failed: ' . $e->getMessage()
        ];
    }
}

function generateLocalContent($content, $user) {
    // Enhanced local content generation as fallback
    $userFirstName = $user['first_name'];
    $contentLength = strlen($content);
    $wordCount = str_word_count($content);
    
    // Generate relevant hashtags based on content
    $hashtags = generateSmartHashtags($content);
    
    // LinkedIn content
    $linkedin_headline = "💡 " . substr($content, 0, 100) . "..." . ($contentLength > 100 ? " | Insights by $userFirstName" : "");
    $linkedin_post = "🚀 Sharing some valuable insights:\n\n" . $content . "\n\n" . $hashtags . "\n\n💭 What are your thoughts on this? I'd love to hear your perspective in the comments!\n\n#Innovation #Growth #Leadership #Business";
    
    // X/Twitter content
    $x_content = $content;
    if (strlen($x_content) > 200) {
        $x_content = substr($content, 0, 180) . "...";
    }
    $x_post = "🔥 " . $x_content . "\n\n" . $hashtags;
    
    // Ensure X post is under 280 characters
    if (strlen($x_post) > 280) {
        $x_post = "🔥 " . substr($content, 0, 150) . "...\n\n" . $hashtags;
    }
    
    // Facebook content
    $facebook_post = "📢 Hey everyone! 👋\n\n" . $content . "\n\n" . $hashtags . "\n\n🤔 I'm curious to know - what's your experience with this? Drop a comment below and let's start a conversation!\n\n👍 Like if you found this helpful!\n📤 Share if you think others would benefit too!\n\n#Facebook #Community #Engagement #Discussion";
    
    return [
        'linkedin_headline' => $linkedin_headline,
        'linkedin_post' => $linkedin_post,
        'x_post' => $x_post,
        'facebook_post' => $facebook_post,
        'original_content' => $content
    ];
}

function generateSmartHashtags($content) {
    // Smart hashtag generation based on content analysis
    $content_lower = strtolower($content);
    $hashtags = [];
    
    // Technology and business keywords
    $keywords = [
        'technology' => '#Technology #Tech #Innovation',
        'business' => '#Business #Entrepreneur #Growth',
        'ai' => '#AI #ArtificialIntelligence #MachineLearning',
        'marketing' => '#Marketing #DigitalMarketing #SocialMedia',
        'data' => '#Data #Analytics #BigData',
        'software' => '#Software #Development #Programming',
        'leadership' => '#Leadership #Management #Success',
        'startup' => '#Startup #Innovation #Entrepreneur',
        'finance' => '#Finance #Investment #Money',
        'education' => '#Education #Learning #Knowledge'
    ];
    
    foreach ($keywords as $keyword => $tags) {
        if (strpos($content_lower, $keyword) !== false) {
            $hashtags[] = $tags;
            break; // Use first match to avoid too many hashtags
        }
    }
    
    // Default hashtags if no matches
    if (empty($hashtags)) {
        $hashtags[] = '#Innovation #Growth #Success #Business';
    }
    
    return implode(' ', $hashtags);
}
?>