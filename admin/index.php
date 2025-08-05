<?php
require_once 'config.php';
redirectIfNotAdmin();

$adminInfo = getAdminInfo();

// Handle user status updates and webhook URL updates
$message = '';
$error = '';

if ($_POST) {
    try {
        if (isset($_POST['action'])) {
            $userId = (int)$_POST['user_id'];
            
            if ($_POST['action'] === 'toggle_status') {
                $stmt = $pdo->prepare("UPDATE users SET status = CASE WHEN status = 'active' THEN 'inactive' ELSE 'active' END WHERE id = ?");
                $stmt->execute([$userId]);
                $message = "User status updated successfully!";
                
                // Log admin activity
                $stmt = $pdo->prepare("INSERT INTO admin_activity_log (admin_id, action, description, ip_address, created_at) VALUES (?, 'user_status_update', ?, ?, NOW())");
                $stmt->execute([$_SESSION['admin_id'], "Updated status for user ID: $userId", $_SERVER['REMOTE_ADDR'] ?? 'unknown']);
                
            } elseif ($_POST['action'] === 'update_webhook') {
                $webhookUrl = trim($_POST['webhook_url']);
                $webhookUrl = empty($webhookUrl) ? null : $webhookUrl;
                $stmt = $pdo->prepare("UPDATE users SET webhook_url = ? WHERE id = ?");
                $stmt->execute([$webhookUrl, $userId]);
                $message = "Webhook URL updated successfully!";
                
                // Log admin activity
                $stmt = $pdo->prepare("INSERT INTO admin_activity_log (admin_id, action, description, ip_address, created_at) VALUES (?, 'webhook_update', ?, ?, NOW())");
                $stmt->execute([$_SESSION['admin_id'], "Updated webhook for user ID: $userId", $_SERVER['REMOTE_ADDR'] ?? 'unknown']);
                
            } elseif ($_POST['action'] === 'delete_user') {
                // First delete user's posts
                $stmt = $pdo->prepare("DELETE FROM posts WHERE user_id = ?");
                $stmt->execute([$userId]);
                
                // Then delete user
                $stmt = $pdo->prepare("DELETE FROM users WHERE id = ?");
                $stmt->execute([$userId]);
                $message = "User and all their posts deleted successfully!";
                
                // Log admin activity
                $stmt = $pdo->prepare("INSERT INTO admin_activity_log (admin_id, action, description, ip_address, created_at) VALUES (?, 'user_delete', ?, ?, NOW())");
                $stmt->execute([$_SESSION['admin_id'], "Deleted user ID: $userId", $_SERVER['REMOTE_ADDR'] ?? 'unknown']);
            }
        }
    } catch (Exception $e) {
        $error = "An error occurred: " . $e->getMessage();
    }
}

// Get all users with post counts
$stmt = $pdo->prepare("
    SELECT u.*, 
           COUNT(p.id) as post_count,
           MAX(p.created_at) as last_post_date
    FROM users u 
    LEFT JOIN posts p ON u.id = p.user_id 
    GROUP BY u.id 
    ORDER BY u.created_at DESC
");
$stmt->execute();
$users = $stmt->fetchAll();

// Get statistics
$stmt = $pdo->prepare("SELECT COUNT(*) as total_users FROM users");
$stmt->execute();
$totalUsers = $stmt->fetch()['total_users'];

$stmt = $pdo->prepare("SELECT COUNT(*) as active_users FROM users WHERE status = 'active'");
$stmt->execute();
$activeUsers = $stmt->fetch()['active_users'];

$stmt = $pdo->prepare("SELECT COUNT(*) as total_posts FROM posts");
$stmt->execute();
$totalPosts = $stmt->fetch()['total_posts'];

$stmt = $pdo->prepare("SELECT COUNT(*) as posts_today FROM posts WHERE DATE(created_at) = CURDATE()");
$stmt->execute();
$postsToday = $stmt->fetch()['posts_today'];

// Get recent activity
$stmt = $pdo->prepare("
    SELECT p.*, u.first_name, u.last_name, u.email 
    FROM posts p 
    JOIN users u ON p.user_id = u.id 
    ORDER BY p.created_at DESC 
    LIMIT 10
");
$stmt->execute();
$recentPosts = $stmt->fetchAll();

// Get admin activity log
$stmt = $pdo->prepare("
    SELECT al.*, au.full_name as admin_name 
    FROM admin_activity_log al 
    JOIN admin_users au ON al.admin_id = au.id 
    ORDER BY al.created_at DESC 
    LIMIT 10
");
$stmt->execute();
$adminActivity = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - AI Social Content Generator</title>
    <link rel="stylesheet" href="../assets/css/admin.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        .admin-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 1rem 0;
            margin-bottom: 2rem;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
        }
        
        .admin-nav {
            display: flex;
            justify-content: space-between;
            align-items: center;
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 2rem;
        }
        
        .admin-logo {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            font-size: 1.5rem;
            font-weight: bold;
        }
        
        .admin-user-info {
            display: flex;
            align-items: center;
            gap: 1rem;
        }
        
        .user-welcome {
            text-align: right;
        }
        
        .user-name {
            font-weight: bold;
            display: block;
        }
        
        .user-email {
            font-size: 0.9rem;
            opacity: 0.9;
        }
        
        .logout-btn {
            background: rgba(255, 255, 255, 0.2);
            color: white;
            border: none;
            padding: 0.5rem 1rem;
            border-radius: 5px;
            text-decoration: none;
            display: flex;
            align-items: center;
            gap: 0.5rem;
            transition: background 0.3s;
        }
        
        .logout-btn:hover {
            background: rgba(255, 255, 255, 0.3);
        }
        
        .dashboard-container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 2rem;
        }
        
        .alert {
            padding: 1rem;
            border-radius: 5px;
            margin-bottom: 2rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        .alert-success {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }
        
        .alert-error {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }
        
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 2rem;
            margin-bottom: 3rem;
        }
        
        .stat-card {
            background: white;
            padding: 2rem;
            border-radius: 10px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
            display: flex;
            align-items: center;
            gap: 1rem;
        }
        
        .stat-icon {
            width: 60px;
            height: 60px;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
            color: white;
        }
        
        .stat-icon.users { background: #667eea; }
        .stat-icon.active { background: #48bb78; }
        .stat-icon.posts { background: #ed8936; }
        .stat-icon.today { background: #9f7aea; }
        
        .stat-content h3 {
            font-size: 2rem;
            margin: 0;
            color: #2d3748;
        }
        
        .stat-content p {
            margin: 0;
            color: #718096;
        }
        
        .section {
            background: white;
            border-radius: 10px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
            margin-bottom: 2rem;
            overflow: hidden;
        }
        
        .section-header {
            background: #f7fafc;
            padding: 1.5rem 2rem;
            border-bottom: 1px solid #e2e8f0;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .section-title {
            font-size: 1.2rem;
            font-weight: bold;
            color: #2d3748;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        .section-actions {
            display: flex;
            gap: 1rem;
        }
        
        .btn {
            padding: 0.5rem 1rem;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            font-size: 0.9rem;
            transition: all 0.3s;
        }
        
        .btn-primary {
            background: #667eea;
            color: white;
        }
        
        .btn-primary:hover {
            background: #5a67d8;
        }
        
        .btn-secondary {
            background: #718096;
            color: white;
        }
        
        .btn-secondary:hover {
            background: #4a5568;
        }
        
        .btn-danger {
            background: #e53e3e;
            color: white;
            padding: 0.3rem 0.5rem;
            font-size: 0.8rem;
        }
        
        .btn-danger:hover {
            background: #c53030;
        }
        
        .btn-info {
            background: #3182ce;
            color: white;
            padding: 0.3rem 0.5rem;
            font-size: 0.8rem;
        }
        
        .btn-info:hover {
            background: #2c5282;
        }
        
        .btn-toggle {
            padding: 0.3rem 0.5rem;
            font-size: 0.8rem;
        }
        
        .btn-toggle.active {
            background: #e53e3e;
            color: white;
        }
        
        .btn-toggle.inactive {
            background: #48bb78;
            color: white;
        }
        
        .table-container {
            overflow-x: auto;
            padding: 2rem;
        }
        
        .admin-table {
            width: 100%;
            border-collapse: collapse;
        }
        
        .admin-table th,
        .admin-table td {
            padding: 1rem;
            text-align: left;
            border-bottom: 1px solid #e2e8f0;
        }
        
        .admin-table th {
            background: #f7fafc;
            font-weight: bold;
            color: #2d3748;
        }
        
        .status-badge {
            padding: 0.25rem 0.75rem;
            border-radius: 15px;
            font-size: 0.8rem;
            font-weight: bold;
        }
        
        .status-badge.active {
            background: #c6f6d5;
            color: #22543d;
        }
        
        .status-badge.inactive {
            background: #fed7d7;
            color: #742a2a;
        }
        
        .webhook-form {
            display: flex;
            gap: 0.5rem;
            align-items: center;
        }
        
        .webhook-form input {
            padding: 0.3rem;
            border: 1px solid #e2e8f0;
            border-radius: 3px;
            font-size: 0.8rem;
            width: 150px;
        }
        
        .action-buttons {
            display: flex;
            gap: 0.5rem;
        }
        
        .activity-list {
            padding: 2rem;
        }
        
        .activity-item {
            display: flex;
            align-items: center;
            gap: 1rem;
            padding: 1rem;
            border-bottom: 1px solid #e2e8f0;
        }
        
        .activity-item:last-child {
            border-bottom: none;
        }
        
        .activity-icon {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: #667eea;
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        
        .activity-content {
            flex: 1;
        }
        
        .activity-header {
            display: flex;
            align-items: center;
            gap: 1rem;
            margin-bottom: 0.25rem;
        }
        
        .activity-time {
            color: #718096;
            font-size: 0.9rem;
        }
        
        .activity-description {
            color: #4a5568;
            font-size: 0.9rem;
        }
        
        .empty-state {
            text-align: center;
            padding: 3rem;
            color: #718096;
        }
        
        .empty-state i {
            font-size: 3rem;
            margin-bottom: 1rem;
            opacity: 0.5;
        }
        
        .modal {
            display: none;
            position: fixed;
            z-index: 1000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0, 0, 0, 0.5);
        }
        
        .modal-content {
            background-color: white;
            margin: 5% auto;
            padding: 2rem;
            border-radius: 10px;
            width: 90%;
            max-width: 500px;
            position: relative;
        }
        
        .close {
            position: absolute;
            right: 1rem;
            top: 1rem;
            font-size: 1.5rem;
            cursor: pointer;
            color: #718096;
        }
        
        .close:hover {
            color: #e53e3e;
        }
        
        .form-group {
            margin-bottom: 1rem;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 0.5rem;
            font-weight: bold;
            color: #2d3748;
        }
        
        .form-group input {
            width: 100%;
            padding: 0.75rem;
            border: 1px solid #e2e8f0;
            border-radius: 5px;
            font-size: 1rem;
        }
        
        .form-group input:focus {
            outline: none;
            border-color: #667eea;
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
        }
        
        .modal-actions {
            display: flex;
            gap: 1rem;
            justify-content: flex-end;
            margin-top: 2rem;
        }
        
        @media (max-width: 768px) {
            .admin-nav {
                flex-direction: column;
                gap: 1rem;
                text-align: center;
            }
            
            .stats-grid {
                grid-template-columns: 1fr;
            }
            
            .section-header {
                flex-direction: column;
                gap: 1rem;
                align-items: stretch;
            }
            
            .section-actions {
                justify-content: center;
            }
        }
    </style>
</head>
<body>
    <!-- Header -->
    <header class="admin-header">
        <nav class="admin-nav">
            <div class="admin-logo">
                <i class="fas fa-shield-alt"></i>
                <span>Admin Dashboard</span>
            </div>
            <div class="admin-user-info">
                <div class="user-welcome">
                    <span class="user-name">Welcome, <?php echo htmlspecialchars($adminInfo['full_name']); ?>!</span>
                    <span class="user-email"><?php echo htmlspecialchars($adminInfo['email']); ?></span>
                </div>
                <a href="logout.php" class="logout-btn">
                    <i class="fas fa-sign-out-alt"></i>
                    Logout
                </a>
            </div>
        </nav>
    </header>

    <div class="dashboard-container">
        <?php if ($message): ?>
            <div class="alert alert-success">
                <i class="fas fa-check-circle"></i>
                <?php echo htmlspecialchars($message); ?>
            </div>
        <?php endif; ?>

        <?php if ($error): ?>
            <div class="alert alert-error">
                <i class="fas fa-exclamation-triangle"></i>
                <?php echo htmlspecialchars($error); ?>
            </div>
        <?php endif; ?>

        <!-- Statistics Cards -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-icon users">
                    <i class="fas fa-users"></i>
                </div>
                <div class="stat-content">
                    <h3><?php echo $totalUsers; ?></h3>
                    <p>Total Users</p>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon active">
                    <i class="fas fa-user-check"></i>
                </div>
                <div class="stat-content">
                    <h3><?php echo $activeUsers; ?></h3>
                    <p>Active Users</p>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon posts">
                    <i class="fas fa-share-alt"></i>
                </div>
                <div class="stat-content">
                    <h3><?php echo $totalPosts; ?></h3>
                    <p>Total Posts</p>
                </div>
            </div>

            <div class="stat-card">
                <div class="stat-icon today">
                    <i class="fas fa-calendar-day"></i>
                </div>
                <div class="stat-content">
                    <h3><?php echo $postsToday; ?></h3>
                    <p>Posts Today</p>
                </div>
            </div>
        </div>

        <!-- Users Management -->
        <div class="section">
            <div class="section-header">
                <h2 class="section-title">
                    <i class="fas fa-users-cog"></i>
                    User Management
                </h2>
                <div class="section-actions">
                    <button class="btn btn-primary" onclick="showAddAdminModal()">
                        <i class="fas fa-user-plus"></i> Add New Admin
                    </button>
                    <button class="btn btn-secondary" onclick="exportUsers()">
                        <i class="fas fa-download"></i> Export Users
                    </button>
                </div>
            </div>
            
            <div class="table-container">
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Name</th>
                            <th>Email</th>
                            <th>Status</th>
                            <th>Posts</th>
                            <th>Last Activity</th>
                            <th>Webhook URL</th>
                            <th>Created</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($users as $user): ?>
                            <tr>
                                <td><?php echo $user['id']; ?></td>
                                <td>
                                    <strong><?php echo htmlspecialchars($user['first_name'] . ' ' . $user['last_name']); ?></strong>
                                </td>
                                <td><?php echo htmlspecialchars($user['email']); ?></td>
                                <td>
                                    <span class="status-badge <?php echo $user['status']; ?>">
                                        <?php echo ucfirst($user['status']); ?>
                                    </span>
                                </td>
                                <td>
                                    <span><?php echo $user['post_count']; ?></span>
                                </td>
                                <td>
                                    <?php if ($user['last_post_date']): ?>
                                        <?php echo date('M j, Y', strtotime($user['last_post_date'])); ?>
                                    <?php else: ?>
                                        <span style="color: #718096;">No posts yet</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <form method="POST" class="webhook-form">
                                        <input type="hidden" name="action" value="update_webhook">
                                        <input type="hidden" name="user_id" value="<?php echo $user['id']; ?>">
                                        <input type="url" name="webhook_url" 
                                               value="<?php echo htmlspecialchars($user['webhook_url'] ?? ''); ?>" 
                                               placeholder="https://example.com/webhook">
                                        <button type="submit" class="btn btn-info" style="padding: 0.2rem 0.5rem;">
                                            <i class="fas fa-save"></i>
                                        </button>
                                    </form>
                                </td>
                                <td>
                                    <?php echo date('M j, Y', strtotime($user['created_at'])); ?>
                                </td>
                                <td>
                                    <div class="action-buttons">
                                        <form method="POST" style="display: inline;">
                                            <input type="hidden" name="action" value="toggle_status">
                                            <input type="hidden" name="user_id" value="<?php echo $user['id']; ?>">
                                            <button type="submit" class="btn btn-toggle <?php echo $user['status']; ?>" 
                                                    title="<?php echo $user['status'] === 'active' ? 'Deactivate' : 'Activate'; ?> user">
                                                <?php if ($user['status'] === 'active'): ?>
                                                    <i class="fas fa-ban"></i>
                                                <?php else: ?>
                                                    <i class="fas fa-check"></i>
                                                <?php endif; ?>
                                            </button>
                                        </form>
                                        
                                        <button class="btn btn-info" onclick="viewUserDetails(<?php echo $user['id']; ?>)">
                                            <i class="fas fa-eye"></i>
                                        </button>
                                        
                                        <form method="POST" style="display: inline;" 
                                              onsubmit="return confirm('Are you sure you want to delete this user? This action cannot be undone.')">
                                            <input type="hidden" name="action" value="delete_user">
                                            <input type="hidden" name="user_id" value="<?php echo $user['id']; ?>">
                                            <button type="submit" class="btn btn-danger">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Recent Activity -->
        <div class="section">
            <div class="section-header">
                <h2 class="section-title">
                    <i class="fas fa-clock"></i>
                    Recent Activity
                </h2>
            </div>
            
            <div class="activity-list">
                <?php if (empty($recentPosts)): ?>
                    <div class="empty-state">
                        <i class="fas fa-inbox"></i>
                        <p>No recent activity</p>
                    </div>
                <?php else: ?>
                    <?php foreach ($recentPosts as $post): ?>
                        <div class="activity-item">
                            <div class="activity-icon">
                                <i class="fas fa-share-alt"></i>
                            </div>
                            <div class="activity-content">
                                <div class="activity-header">
                                    <strong><?php echo htmlspecialchars($post['first_name'] . ' ' . $post['last_name']); ?></strong>
                                    <span style="color: #718096;"><?php echo htmlspecialchars($post['email']); ?></span>
                                    <span class="activity-time"><?php echo date('M j, Y - g:i A', strtotime($post['created_at'])); ?></span>
                                </div>
                                <div class="activity-description">
                                    Generated social media posts
                                    <?php if (isset($post['original_content'])): ?>
                                        <div style="margin-top: 0.5rem; font-style: italic; color: #718096;">
                                            "<?php echo htmlspecialchars(substr($post['original_content'], 0, 60)) . '...'; ?>"
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>

        <!-- Admin Activity Log -->
        <div class="section">
            <div class="section-header">
                <h2 class="section-title">
                    <i class="fas fa-history"></i>
                    Admin Activity Log
                </h2>
            </div>
            
            <div class="activity-list">
                <?php if (empty($adminActivity)): ?>
                    <div class="empty-state">
                        <i class="fas fa-clipboard-list"></i>
                        <p>No admin activity recorded</p>
                    </div>
                <?php else: ?>
                    <?php foreach ($adminActivity as $activity): ?>
                        <div class="activity-item">
                            <div class="activity-icon" style="background: #ed8936;">
                                <i class="fas fa-user-shield"></i>
                            </div>
                            <div class="activity-content">
                                <div class="activity-header">
                                    <strong><?php echo htmlspecialchars($activity['admin_name']); ?></strong>
                                    <span style="color: #718096;"><?php echo htmlspecialchars($activity['action']); ?></span>
                                    <span class="activity-time"><?php echo date('M j, Y - g:i A', strtotime($activity['created_at'])); ?></span>
                                </div>
                                <div class="activity-description">
                                    <?php echo htmlspecialchars($activity['description'] ?? 'No description available'); ?>
                                    <?php if ($activity['ip_address']): ?>
                                        <div style="margin-top: 0.25rem; font-size: 0.8rem; color: #a0aec0;">
                                            IP: <?php echo htmlspecialchars($activity['ip_address']); ?>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Add Admin Modal -->
    <div id="addAdminModal" class="modal">
        <div class="modal-content">
            <span class="close" onclick="closeAddAdminModal()">&times;</span>
            <h3><i class="fas fa-user-plus"></i> Add New Admin</h3>
            <form id="addAdminForm" method="POST" action="add_admin.php">
                <div class="form-group">
                    <label for="admin_username">Username</label>
                    <input type="text" id="admin_username" name="username" required>
                </div>
                
                <div class="form-group">
                    <label for="admin_email">Email Address</label>
                    <input type="email" id="admin_email" name="email" required>
                </div>
                
                <div class="form-group">
                    <label for="admin_full_name">Full Name</label>
                    <input type="text" id="admin_full_name" name="full_name" required>
                </div>
                
                <div class="form-group">
                    <label for="admin_password">Password</label>
                    <input type="password" id="admin_password" name="password" required minlength="6">
                </div>
                
                <div class="modal-actions">
                    <button type="button" class="btn btn-secondary" onclick="closeAddAdminModal()">Cancel</button>
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-user-plus"></i> Add Admin
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function showAddAdminModal() {
            document.getElementById('addAdminModal').style.display = 'block';
        }

        function closeAddAdminModal() {
            document.getElementById('addAdminModal').style.display = 'none';
        }

        function viewUserDetails(userId) {
            // You can implement a user details modal here
            alert('View user details for ID: ' + userId);
        }

        function exportUsers() {
            window.location.href = 'export_users.php';
        }

        // Close modal when clicking outside
        window.onclick = function(event) {
            const modal = document.getElementById('addAdminModal');
            if (event.target == modal) {
                modal.style.display = 'none';
            }
        }

        // Auto-hide alerts after 5 seconds
        setTimeout(function() {
            const alerts = document.querySelectorAll('.alert');
            alerts.forEach(function(alert) {
                alert.style.opacity = '0';
                setTimeout(function() {
                    alert.style.display = 'none';
                }, 300);
            });
        }, 5000);
    </script>
</body>
</html>