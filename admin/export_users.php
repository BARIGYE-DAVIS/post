<?php
require_once '../config.php';
redirectIfNotAdmin();

// Set headers for CSV download
header('Content-Type: text/csv');
header('Content-Disposition: attachment; filename="users_export_' . date('Y-m-d') . '.csv"');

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

// Output CSV headers
$output = fopen('php://output', 'w');
fputcsv($output, [
    'ID',
    'First Name',
    'Last Name', 
    'Email',
    'Status',
    'Post Count',
    'Last Post Date',
    'Webhook URL',
    'Created Date'
]);

// Output user data
foreach ($users as $user) {
    fputcsv($output, [
        $user['id'],
        $user['first_name'],
        $user['last_name'],
        $user['email'],
        $user['status'],
        $user['post_count'],
        $user['last_post_date'] ? date('Y-m-d H:i:s', strtotime($user['last_post_date'])) : 'Never',
        $user['webhook_url'] ?: 'Not set',
        date('Y-m-d H:i:s', strtotime($user['created_at']))
    ]);
}

fclose($output);
?>