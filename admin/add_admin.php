<?php
require_once '../config.php';
redirectIfNotAdmin();

$error = '';
$success = '';

if ($_POST) {
    $first_name = trim($_POST['first_name']);
    $last_name = trim($_POST['last_name']);
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    
    if (empty($first_name) || empty($last_name) || empty($email) || empty($password)) {
        $error = 'Please fill in all fields';
    } elseif (strlen($password) < 6) {
        $error = 'Password must be at least 6 characters';
    } else {
        // Check if email already exists
        $stmt = $pdo->prepare("SELECT id FROM admin_users WHERE email = ?");
        $stmt->execute([$email]);
        
        if ($stmt->fetch()) {
            $error = 'Email already registered';
        } else {
            // Create admin
            $hashed_password = hashPassword($password);
            $stmt = $pdo->prepare("INSERT INTO admin_users (first_name, last_name, email, password) VALUES (?, ?, ?, ?)");
            
            if ($stmt->execute([$first_name, $last_name, $email, $hashed_password])) {
                $success = 'Admin account created successfully!';
                header('Location: index.php?message=Admin added successfully');
                exit();
            } else {
                $error = 'Failed to create admin account. Please try again.';
            }
        }
    }
}

if ($error) {
    header('Location: index.php?error=' . urlencode($error));
    exit();
}
?>