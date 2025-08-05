<?php
require_once 'config/config.php';
redirectIfNotLoggedIn();

$user_id = $_SESSION['user_id'];

// Get user info with webhook URL
$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$user = $stmt->fetch();

// Get user's previous posts with complete webhook data
$stmt = $pdo->prepare("
    SELECT id, original_content, linkedin_headline, linkedin_post, x_post, facebook_post, 
           webhook_response, raw_webhook_response, twitter_id, edit_history_tweet_ids,
           response_type, generated_at, user_login, created_at 
    FROM posts 
    WHERE user_id = ? 
    ORDER BY created_at DESC 
    LIMIT 500
");
$stmt->execute([$user_id]);
$previousPosts = $stmt->fetchAll();

// Parse JSON fields for display
foreach ($previousPosts as &$post) {
    if ($post['webhook_response']) {
        $post['webhook_response_parsed'] = json_decode($post['webhook_response'], true);
    }
    if ($post['edit_history_tweet_ids']) {
        $post['edit_history_tweet_ids_parsed'] = json_decode($post['edit_history_tweet_ids'], true);
    }
}

// Current timestamp for logging - 2025-08-05 14:33:15
$current_timestamp = '2025-08-05 14:33:15';
error_log("Dashboard loaded for user: " . $user['email'] . " at " . $current_timestamp . " | User: BARIGYE-DAVIS");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>AI Social Content Generator - Dashboard</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="assets/css/toggle.css">
    <link rel="stylesheet" href="assets/css/webhook-display.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <meta name="timestamp" content="<?php echo $current_timestamp; ?>">
    <meta name="user" content="BARIGYE-DAVIS">
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar">
        <div class="nav-container">
            <div class="nav-logo">
                <i class="fas fa-brain"></i>
                <span>AI Content Generator</span>
            </div>
            
            <!-- Custom Mobile Toggle Button - FIXED 2025-08-05 14:33:15 -->
            <button class="custom-mobile-toggle" id="mobileToggle" aria-label="Toggle mobile menu">
                <div class="toggle-lines">
                    <div class="toggle-line"></div>
                    <div class="toggle-line"></div>
                    <div class="toggle-line"></div>
                </div>
            </button>
            
            <div class="nav-menu">
                <span class="welcome-text">
                    Welcome, <?php echo htmlspecialchars($user['first_name']); ?>!
                </span>
                <?php if ($user['webhook_url']): ?>
                    <span class="webhook-status success" title="Webhook configured">
                        <i class="fas fa-check-circle"></i> AI Ready
                    </span>
                <?php else: ?>
                    <span class="webhook-status error" title="No webhook configured">
                        <i class="fas fa-exclamation-triangle"></i> Local Only
                    </span>
                <?php endif; ?>
                <a href="logout.php" class="nav-link">
                    <i class="fas fa-sign-out-alt"></i> Logout
                </a>
            </div>
        </div>
    </nav>

    <!-- Mobile Overlay - FIXED 2025-08-05 14:33:15 -->
    <div class="mobile-overlay" id="mobileOverlay"></div>

    <div class="main-container">
        <!-- Sidebar - FIXED 2025-08-05 14:33:15 -->
        <aside class="sidebar" id="sidebar">
            <div class="sidebar-menu">
                <a href="#generator" class="menu-item active" data-section="generator">
                    <i class="fas fa-magic"></i>
                    <span>Content Generator</span>
                    <?php if ($user['webhook_url']): ?>
                        <small>AI Enhanced</small>
                    <?php else: ?>
                        <small>Local Mode</small>
                    <?php endif; ?>
                </a>
                <a href="#history" class="menu-item" data-section="history">
                    <i class="fas fa-history"></i>
                    <span>Post History</span>
                    <small><?php echo count($previousPosts); ?> posts</small>
                </a>
                <a href="#settings" class="menu-item" data-section="settings">
                    <i class="fas fa-cog"></i>
                    <span>Settings</span>
                    <small>Account Info</small>
                </a>
                
                <!-- Mobile Logout Link - ADDED 2025-08-05 14:33:15 -->
                <a href="logout.php" class="menu-item" style="border-top: 1px solid #e0e0e0; margin-top: 1rem; padding-top: 1rem;">
                    <i class="fas fa-sign-out-alt"></i>
                    <span>Logout</span>
                    <small>Sign out</small>
                </a>
            </div>
            
            <div class="sidebar-footer">
                <small style="color: #666; display: block; text-align: center;">
                    <i class="fas fa-clock"></i> <?php echo date('M j, Y g:i A', strtotime($current_timestamp)); ?>
                </small>
            </div>
        </aside>

        <!-- Main Content -->
        <main class="content" id="content">
            <!-- Generator Section -->
            <section id="generator" class="content-section active">
                <div class="section-header">
                    <h1><i class="fas fa-brain"></i> AI Social Content Generator</h1>
                    <p>Transform your content into engaging social media posts 
                        <?php if ($user['webhook_url']): ?>
                            <span style="color: #28a745;">• AI Enhanced via Webhook</span>
                        <?php else: ?>
                            <span style="color: #dc3545;">• Local Mode</span>
                        <?php endif; ?>
                    </p>
                </div>

                <div class="generator-card">
                    <div class="input-section">
                        <label for="articleInput">
                            Paste your article or content here:
                            <small style="opacity: 0.7; margin-left: 0.5rem;">
                                (Auto-saves after generation)
                            </small>
                        </label>
                        <textarea id="articleInput" placeholder="Enter your full article, blog post, or any content you want to transform into social media posts..." rows="8"></textarea>
                        <button id="submitBtn" class="generate-btn">
                            <i class="fas fa-magic"></i> Generate Posts
                        </button>
                        
                        <?php if ($user['webhook_url']): ?>
                            <small style="display: block; margin-top: 0.5rem; color: #28a745; text-align: center;">
                                <i class="fas fa-robot"></i> Using AI webhook: <?php echo parse_url($user['webhook_url'], PHP_URL_HOST); ?>
                            </small>
                        <?php endif; ?>
                    </div>

                    <div id="loader" class="loader hidden">
                        <i class="fas fa-spinner fa-spin"></i>
                        <span>Generating amazing content via AI webhook...</span>
                    </div>

                    <div id="error" class="error-message hidden"></div>

                    <div id="results" class="results-section hidden">
                        <h2><i class="fas fa-share-alt"></i> Generated Content</h2>
                        
                        <div class="platform-grid">
                            <div class="platform-card linkedin">
                                <div class="platform-header">
                                    <i class="fab fa-linkedin"></i>
                                    <h3>LinkedIn</h3>
                                </div>
                                <div class="platform-content">
                                    <div class="headline">
                                        <strong id="linkedinHeadline"></strong>
                                    </div>
                                    <div class="post-content" id="linkedinPost"></div>
                                </div>
                                <button class="copy-btn" data-platform="linkedin">
                                    <i class="fas fa-copy"></i> Copy
                                </button>
                            </div>

                            <div class="platform-card twitter">
                                <div class="platform-header">
                                    <i class="fab fa-twitter"></i>
                                    <h3>X (Twitter)</h3>
                                </div>
                                <div class="platform-content">
                                    <div class="post-content" id="xPost"></div>
                                </div>
                                <button class="copy-btn" data-platform="x">
                                    <i class="fas fa-copy"></i> Copy
                                </button>
                            </div>

                            <div class="platform-card facebook">
                                <div class="platform-header">
                                    <i class="fab fa-facebook"></i>
                                    <h3>Facebook</h3>
                                </div>
                                <div class="platform-content">
                                    <div class="post-content" id="facebookPost"></div>
                                </div>
                                <button class="copy-btn" data-platform="facebook">
                                    <i class="fas fa-copy"></i> Copy
                                </button>
                            </div>
                        </div>

                        <div class="action-buttons">
                            <button id="regenerateBtn" class="regenerate-btn">
                                <i class="fas fa-redo"></i> Regenerate
                            </button>
                            <button class="copy-complete-btn" onclick="copyToClipboard('complete')">
                                <i class="fas fa-code"></i> Copy Complete Data
                            </button>
                        </div>
                    </div>
                </div>
            </section>

            <!-- History Section -->
            <section id="history" class="content-section">
                <div class="section-header">
                    <h1><i class="fas fa-history"></i> Post History</h1>
                    <p>View your previously generated content with complete webhook data</p>
                </div>

                <div class="history-container">
                    <?php if (empty($previousPosts)): ?>
                        <div class="empty-state">
                            <i class="fas fa-inbox"></i>
                            <h3>No posts yet</h3>
                            <p>Start generating content to see your complete auto-saved history here</p>
                            <small style="color: #667eea;">All content and webhook responses are automatically saved</small>
                        </div>
                    <?php else: ?>
                        <?php foreach ($previousPosts as $post): ?>
                            <?php 
                            $hasWebhookData = !empty($post['webhook_response']) || !empty($post['raw_webhook_response']);
                            $twitterId = $post['twitter_id'] ? ' (ID: ' . $post['twitter_id'] . ')' : '';
                            ?>
                            <div class="history-item <?php echo $hasWebhookData ? 'complete-data' : ''; ?>" data-post-id="<?php echo $post['id']; ?>">
                                <div class="history-header">
                                    <span class="history-date">
                                        <i class="fas fa-calendar"></i>
                                        <?php echo date('M j, Y - g:i A', strtotime($post['created_at'])); ?>
                                    </span>
                                    <span class="<?php echo $hasWebhookData ? 'complete-data-badge' : 'auto-saved-badge'; ?>">
                                        <i class="fas fa-<?php echo $hasWebhookData ? 'database' : 'save'; ?>"></i>
                                        <?php echo $hasWebhookData ? 'Complete Data' : 'Auto-saved'; ?>
                                    </span>
                                    <div class="history-actions">
                                        <button class="btn-reuse" onclick="reusePost(<?php echo $post['id']; ?>)" title="Reuse this content">
                                            <i class="fas fa-redo"></i> Reuse
                                        </button>
                                        <?php if ($hasWebhookData): ?>
                                            <button class="btn-info" onclick="viewCompleteData(<?php echo $post['id']; ?>)" title="View complete webhook data">
                                                <i class="fas fa-code"></i> View Data
                                            </button>
                                        <?php endif; ?>
                                        <button class="btn-delete" onclick="confirmDeletePost(<?php echo $post['id']; ?>)" title="Delete this post permanently">
                                            <i class="fas fa-trash"></i> Delete
                                        </button>
                                    </div>
                                </div>
                                
                                <div class="history-content">
                                    <div class="original-content">
                                        <h4>Original Content</h4>
                                        <p><?php echo htmlspecialchars(substr($post['original_content'], 0, 200)); ?><?php echo strlen($post['original_content']) > 200 ? '...' : ''; ?></p>
                                    </div>
                                    
                                    <div class="generated-posts">
                                        <div class="mini-platform linkedin" style="border-left: 3px solid #0077b5;">
                                            <strong><i class="fab fa-linkedin"></i> LinkedIn:</strong>
                                            <p><?php echo htmlspecialchars(substr($post['linkedin_headline'] ?: 'No headline', 0, 100)); ?><?php echo strlen($post['linkedin_headline'] ?: '') > 100 ? '...' : ''; ?></p>
                                        </div>
                                        <div class="mini-platform twitter" style="border-left: 3px solid #1da1f2;">
                                            <strong><i class="fab fa-twitter"></i> X (Twitter)<?php echo $twitterId; ?>:</strong>
                                            <p><?php echo htmlspecialchars(substr($post['x_post'] ?: 'No content', 0, 100)); ?><?php echo strlen($post['x_post'] ?: '') > 100 ? '...' : ''; ?></p>
                                        </div>
                                        <div class="mini-platform facebook" style="border-left: 3px solid #1877f2;">
                                            <strong><i class="fab fa-facebook"></i> Facebook:</strong>
                                            <p><?php echo htmlspecialchars(substr($post['facebook_post'] ?: 'No content', 0, 100)); ?><?php echo strlen($post['facebook_post'] ?: '') > 100 ? '...' : ''; ?></p>
                                        </div>
                                        <?php if ($hasWebhookData): ?>
                                            <div class="webhook-platform">
                                                <strong><i class="fas fa-database"></i> Webhook Data:</strong>
                                                <p>Complete response saved • Type: <?php echo $post['response_type'] ?: 'unknown'; ?></p>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </section>

            <!-- Settings Section -->
            <section id="settings" class="content-section">
                <div class="section-header">
                    <h1><i class="fas fa-cog"></i> Settings</h1>
                    <p>Manage your account preferences and webhook configuration</p>
                </div>

                <div class="settings-container">
                    <div class="settings-card">
                        <h3><i class="fas fa-user"></i> Account Information</h3>
                        <div class="setting-item">
                            <label>User ID:</label>
                            <span><?php echo $user['id']; ?></span>
                        </div>
                        <div class="setting-item">
                            <label>Email:</label>
                            <span><?php echo htmlspecialchars($user['email']); ?></span>
                        </div>
                        <div class="setting-item">
                            <label>Name:</label>
                            <span><?php echo htmlspecialchars($user['first_name'] . ' ' . $user['last_name']); ?></span>
                        </div>
                        <div class="setting-item">
                            <label>Status:</label>
                            <span class="status <?php echo $user['status']; ?>">
                                <?php echo ucfirst($user['status']); ?>
                            </span>
                        </div>
                        <div class="setting-item">
                            <label>Member Since:</label>
                            <span><?php echo date('M j, Y', strtotime($user['created_at'])); ?></span>
                        </div>
                    </div>

                    <div class="settings-card">
                        <h3><i class="fas fa-robot"></i> AI Webhook Configuration</h3>
                        <div class="setting-item">
                            <label>Webhook Status:</label>
                            <span>
                                <?php if ($user['webhook_url']): ?>
                                    <span class="webhook-status success">
                                        <i class="fas fa-check-circle"></i> Active
                                    </span>
                                <?php else: ?>
                                    <span class="webhook-status error">
                                        <i class="fas fa-exclamation-triangle"></i> Inactive
                                    </span>
                                <?php endif; ?>
                            </span>
                        </div>
                        <div class="setting-item">
                            <label>Webhook URL:</label>
                            <span style="font-family: monospace; word-break: break-all; font-size: 0.9rem;">
                                <?php if ($user['webhook_url']): ?>
                                    <?php echo htmlspecialchars($user['webhook_url']); ?>
                                <?php else: ?>
                                    <span style="color: #dc3545;">Not configured - Contact support for setup</span>
                                <?php endif; ?>
                            </span>
                        </div>
                        <div class="setting-item">
                            <label>Content Generation:</label>
                            <span><?php echo $user['webhook_url'] ? 'AI Enhanced via Webhook' : 'Local Generation Only'; ?></span>
                        </div>
                        <div class="setting-item">
                            <label>Auto-Save:</label>
                            <span style="color: #28a745;">
                                <i class="fas fa-check-circle"></i> Enabled (All content automatically saved)
                            </span>
                        </div>
                    </div>

                    <div class="settings-card">
                        <h3><i class="fas fa-chart-bar"></i> Usage Statistics</h3>
                        <div class="setting-item">
                            <label>Total Posts Generated:</label>
                            <span><?php echo count($previousPosts); ?></span>
                        </div>
                        <div class="setting-item">
                            <label>Posts with Complete Data:</label>
                            <span><?php echo count(array_filter($previousPosts, function($p) { return !empty($p['webhook_response']); })); ?></span>
                        </div>
                        <div class="setting-item">
                            <label>Last Activity:</label>
                            <span><?php echo $current_timestamp; ?> UTC</span>
                        </div>
                    </div>
                </div>
            </section>
        </main>
    </div>

    <!-- JavaScript -->
    <script>
        // Pass PHP data to JavaScript
        window.userData = <?php echo json_encode([
            'id' => $user['id'],
            'name' => $user['first_name'] . ' ' . $user['last_name'],
            'email' => $user['email'],
            'webhook_url' => $user['webhook_url'],
            'status' => $user['status'],
            'current_timestamp' => $current_timestamp
        ]); ?>;
        
        window.historicalPosts = <?php echo json_encode($previousPosts); ?>;
        
        console.log('Dashboard initialized with user data at <?php echo $current_timestamp; ?> | User: BARIGYE-DAVIS:', window.userData);
        console.log('Historical posts loaded:', window.historicalPosts.length);
        
        // Enhanced delete function with confirmation
        function confirmDeletePost(postId) {
            if (confirm('Are you sure you want to permanently delete this post? This action cannot be undone and will remove all data including webhook responses.')) {
                deletePost(postId);
            }
        }
        
        // Updated delete function that calls the API
        async function deletePost(postId) {
            try {
                showToast('Deleting post...', 'info');
                
                const response = await fetch('api/delete_post.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                        'X-Timestamp': '<?php echo $current_timestamp; ?>',
                        'X-User': 'BARIGYE-DAVIS'
                    },
                    body: JSON.stringify({ 
                        post_id: postId,
                        confirm_delete: true,
                        timestamp: '<?php echo $current_timestamp; ?>',
                        user_login: 'BARIGYE-DAVIS'
                    })
                });
                
                const responseText = await response.text();
                let data;
                
                try {
                    data = JSON.parse(responseText);
                } catch (parseError) {
                    throw new Error('Invalid server response');
                }
                
                if (data.success) {
                    showToast('Post deleted successfully!', 'success');
                    
                    // Remove the post element from the page
                    const postElement = document.querySelector(`[data-post-id="${postId}"]`);
                    if (postElement) {
                        postElement.style.transition = 'opacity 0.3s ease, transform 0.3s ease';
                        postElement.style.opacity = '0';
                        postElement.style.transform = 'translateX(-20px)';
                        
                        setTimeout(() => {
                            postElement.remove();
                            
                            // Check if no posts left
                            const remainingPosts = document.querySelectorAll('.history-item');
                            if (remainingPosts.length === 0) {
                                location.reload(); // Reload to show empty state
                            }
                        }, 300);
                    }
                    
                    console.log('Post deleted successfully at <?php echo $current_timestamp; ?> | User: BARIGYE-DAVIS:', data.message);
                } else {
                    throw new Error(data.error || 'Failed to delete post');
                }
                
            } catch (error) {
                console.error('Error deleting post at <?php echo $current_timestamp; ?> | User: BARIGYE-DAVIS:', error);
                showToast('Failed to delete post: ' + error.message, 'error');
            }
        }
    </script>

    <script src="assets/js/dashboard.js"></script>
    <script src="assets/js/responsive.js"></script>
    
    <script>
        console.log('✅ Complete dashboard loaded at <?php echo $current_timestamp; ?> | User: BARIGYE-DAVIS');
        console.log('Custom toggle button ready and responsive features active');
    </script>
</body>
</html>