<?php
session_start();
$client_id = '1008573632941-6sedv6o792srcdgr8nrajta1foaor6pd.apps.googleusercontent.com';
$client_secret = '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';
$redirect_uri = 'http://localhost/post/google-callback.php';

// Connect to your DB
$mysqli = new mysqli("localhost", "root", "", "social_content_generator");
if ($mysqli->connect_errno) {
    exit('Failed to connect to MySQL: ' . $mysqli->connect_error);
}

// 1. Validate state
if (!isset($_GET['code']) || !isset($_GET['state']) || $_GET['state'] !== $_SESSION['oauth2state']) {
    header("Location: register.php?error=" . urlencode('Invalid state or missing code'));
    exit;
}

// 2. Exchange code for access token
$token_url = 'https://oauth2.googleapis.com/token';
$data = [
    'code' => $_GET['code'],
    'client_id' => $client_id,
    'client_secret' => $client_secret,
    'redirect_uri' => $redirect_uri,
    'grant_type' => 'authorization_code'
];
$options = [
    'http' => [
        'header'  => "Content-type: application/x-www-form-urlencoded\r\n",
        'method'  => 'POST',
        'content' => http_build_query($data),
    ]
];
$context  = stream_context_create($options);
$result = file_get_contents($token_url, false, $context);
if ($result === FALSE) { 
    header("Location: register.php?error=" . urlencode('Error fetching OAuth token'));
    exit; 
}
$response = json_decode($result, true);
if (!isset($response['access_token'])) {
    header("Location: register.php?error=" . urlencode('No access token from Google'));
    exit;
}
$access_token = $response['access_token'];

// 3. Fetch user info
$userinfo_url = "https://www.googleapis.com/oauth2/v2/userinfo?access_token=$access_token";
$userinfo = json_decode(file_get_contents($userinfo_url), true);
if (!isset($userinfo['email'])) {
    header("Location: register.php?error=" . urlencode('Could not get user info'));
    exit;
}

$email = $userinfo['email'];
$name = $userinfo['name'];
$picture = $userinfo['picture'] ?? null;

// Parse name
$name_parts = explode(' ', trim($name), 2);
$first_name = $name_parts[0] ?? 'User';
$last_name = $name_parts[1] ?? '';

// 4. Check if user exists in DB
$stmt = $mysqli->prepare("SELECT id, first_name, last_name, email, status FROM users WHERE email=?");
$stmt->bind_param("s", $email);
$stmt->execute();
$stmt->store_result();

if ($stmt->num_rows > 0) {
    // 5a. User exists: Log them in
    $stmt->bind_result($id, $db_first_name, $db_last_name, $db_email, $status);
    $stmt->fetch();
    
    if ($status !== 'active') {
        header("Location: register.php?error=" . urlencode('Account is inactive'));
        exit;
    }
    
    $_SESSION['user_id'] = $id;
    $_SESSION['user_email'] = $db_email;
    $_SESSION['login_method'] = 'google';
    
    $stmt->close();
    header("Location: index.php?welcome_back=1");
    exit;
} else {
    // 5b. User does not exist: Register, then log in
    $default_password = bin2hex(random_bytes(16)); // Not used for Google users
    $password_hash = password_hash($default_password, PASSWORD_DEFAULT);

    $stmt = $mysqli->prepare("INSERT INTO users (first_name, last_name, email, password, status, created_at, updated_at) VALUES (?, ?, ?, ?, 'active', NOW(), NOW())");
    $stmt->bind_param("ssss", $first_name, $last_name, $email, $password_hash);
    
    if ($stmt->execute()) {
        $id = $stmt->insert_id;
        $_SESSION['user_id'] = $id;
        $_SESSION['user_email'] = $email;
        $_SESSION['login_method'] = 'google';
        $_SESSION['is_new_user'] = true;
        
        header("Location: index.php?welcome=1&new_user=1");
        exit;
    } else {
        header("Location: register.php?error=" . urlencode('Failed to create account'));
        exit;
    }
    $stmt->close();
}
?>