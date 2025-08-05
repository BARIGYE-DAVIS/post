<?php
require_once '../config.php';
redirectIfNotAdmin();

header('Content-Type: application/json');

try {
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

    echo json_encode([
        'success' => true,
        'total_users' => $totalUsers,
        'active_users' => $activeUsers,
        'total_posts' => $totalPosts,
        'posts_today' => $postsToday
    ]);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'Failed to fetch statistics']);
}
?>