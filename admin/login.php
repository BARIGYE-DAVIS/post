<?php
session_start();

// Check if admin is already logged in
if (isset($_SESSION['admin_id'])) {
    header('Location: index.php');
    exit();
}

$error = '';
$success = '';

// Handle login form submission
if ($_POST && isset($_POST['action']) && $_POST['action'] === 'admin_login') {
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    $remember = isset($_POST['remember']);
    
    if (empty($email) || empty($password)) {
        $error = 'Please enter both email and password';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address';
    } else {
        // Database connection
        $mysqli = new mysqli("localhost", "root", "", "socialmedia");
        if ($mysqli->connect_errno) {
            $error = 'Database connection failed';
        } else {
            // Check admin credentials by email only
            $stmt = $mysqli->prepare("SELECT id, username, password, email, full_name, status, last_login FROM admin_users WHERE email = ?");
            $stmt->bind_param("s", $email);
            $stmt->execute();
            $result = $stmt->get_result();
            
            if ($admin = $result->fetch_assoc()) {
                if ($admin['status'] !== 'active') {
                    $error = 'Admin account is inactive. Contact super admin.';
                } elseif (password_verify($password, $admin['password'])) {
                    // Successful login
                    $_SESSION['admin_id'] = $admin['id'];
                    $_SESSION['admin_username'] = $admin['username'];
                    $_SESSION['admin_email'] = $admin['email'];
                    $_SESSION['admin_name'] = $admin['full_name'];
                    $_SESSION['admin_login_time'] = time();
                    
                    // Update last login
                    $update_stmt = $mysqli->prepare("UPDATE admin_users SET last_login = NOW(), updated_at = NOW() WHERE id = ?");
                    $update_stmt->execute([$admin['id']]);
                    
                    // Handle remember me
                    if ($remember) {
                        $token = bin2hex(random_bytes(32));
                        $expires = time() + (30 * 24 * 60 * 60); // 30 days
                        
                        setcookie('admin_remember_token', $token, $expires, '/', '', false, true);
                        
                        // Store token in database
                        $token_stmt = $mysqli->prepare("INSERT INTO admin_remember_tokens (admin_id, token, expires_at) VALUES (?, ?, FROM_UNIXTIME(?))");
                        $token_stmt->bind_param("isi", $admin['id'], $token, $expires);
                        $token_stmt->execute();
                    }
                    
                    // Log admin login
                    $log_stmt = $mysqli->prepare("INSERT INTO admin_activity_log (admin_id, action, ip_address, user_agent, created_at) VALUES (?, 'login', ?, ?, NOW())");
                    $ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
                    $user_agent = $_SERVER['HTTP_USER_AGENT'] ?? 'unknown';
                    $log_stmt->bind_param("iss", $admin['id'], $ip, $user_agent);
                    $log_stmt->execute();
                    
                    header('Location: index.php');
                    exit();
                } else {
                    $error = 'Invalid email or password';
                    
                    // Log failed login attempt
                    $fail_stmt = $mysqli->prepare("INSERT INTO admin_login_attempts (email, ip_address, user_agent, success, created_at) VALUES (?, ?, ?, 0, NOW())");
                    $ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
                    $user_agent = $_SERVER['HTTP_USER_AGENT'] ?? 'unknown';
                    $fail_stmt->bind_param("sss", $email, $ip, $user_agent);
                    $fail_stmt->execute();
                }
            } else {
                $error = 'Invalid email or password';
            }
            
            $stmt->close();
            $mysqli->close();
        }
    }
}

// Handle success message from registration or password reset
if (isset($_GET['message'])) {
    $success = $_GET['message'];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Login - AI Social Content Generator</title>
    <link rel="stylesheet" href="../assets/css/admin-auth.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>
    <div class="admin-auth-container">
        <div class="admin-auth-card">
            <div class="admin-auth-header">
                <div class="admin-logo">
                    <i class="fas fa-shield-alt"></i>
                </div>
                <h1>Admin Panel</h1>
                <p>AI Social Content Generator</p>
                <div class="admin-badge">
                    <i class="fas fa-crown"></i>
                    <span>Administrator Access</span>
                </div>
            </div>
            
            <?php if ($error): ?>
                <div class="error-message">
                    <i class="fas fa-exclamation-triangle"></i>
                    <?php echo htmlspecialchars($error); ?>
                </div>
            <?php endif; ?>
            
            <?php if ($success): ?>
                <div class="success-message">
                    <i class="fas fa-check-circle"></i>
                    <?php echo htmlspecialchars($success); ?>
                </div>
            <?php endif; ?>
            
            <form method="POST" class="admin-auth-form" id="adminLoginForm">
                <input type="hidden" name="action" value="admin_login">
                
                <div class="form-group">
                    <label for="email">
                        <i class="fas fa-envelope"></i>
                        Admin Email Address
                    </label>
                    <input type="email" id="email" name="email" required 
                           value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>"
                           placeholder="Enter your admin email address"
                           autocomplete="email">
                </div>
                
                <div class="form-group">
                    <label for="password">
                        <i class="fas fa-lock"></i>
                        Admin Password
                    </label>
                    <div class="password-input-container">
                        <input type="password" id="password" name="password" required
                               placeholder="Enter your admin password"
                               autocomplete="current-password">
                        <button type="button" class="password-toggle" onclick="togglePassword('password')">
                            <i class="fas fa-eye" id="password-eye"></i>
                        </button>
                    </div>
                </div>
                
                <div class="form-options">
                    <div class="remember-me">
                        <input type="checkbox" id="remember" name="remember">
                        <label for="remember">
                            <span class="checkmark"></span>
                            Remember me for 30 days
                        </label>
                    </div>
                    
                    <a href="forgot-password.php" class="forgot-password">
                        <i class="fas fa-key"></i>
                        Forgot Password?
                    </a>
                </div>
                
                <button type="submit" class="admin-login-btn" id="submitBtn">
                    <i class="fas fa-sign-in-alt"></i>
                    <span>Access Admin Panel</span>
                </button>
            </form>
            
            <div class="admin-auth-footer">
                <div class="security-notice">
                    <i class="fas fa-info-circle"></i>
                    <small>This is a secure admin area. All activities are logged and monitored.</small>
                </div>
                
                <div class="back-to-site">
                    <a href="../index.php">
                        <i class="fas fa-arrow-left"></i>
                        Back to Main Site
                    </a>
                </div>
                
                <div class="admin-help">
                    <p>Need help? Contact: <a href="mailto:barigyedavis6@gmail.com">barigyedavis6@gmail.com</a></p>
                </div>
            </div>
        </div>
        
        <!-- Login Activity Monitor -->
        <div class="login-activity" id="loginActivity">
            <div class="activity-header">
                <i class="fas fa-history"></i>
                <span>Recent Login Activity</span>
            </div>
            <div class="activity-content">
                <div class="activity-item">
                    <i class="fas fa-clock"></i>
                    <span>Current Time: <strong id="currentTime">2025-08-04 16:52:38 UTC</strong></span>
                </div>
                <div class="activity-item">
                    <i class="fas fa-globe"></i>
                    <span>Your IP: <strong><?php echo $_SERVER['REMOTE_ADDR'] ?? 'Unknown'; ?></strong></span>
                </div>
                <div class="activity-item">
                    <i class="fas fa-desktop"></i>
                    <span>Browser: <strong id="browserInfo">Loading...</strong></span>
                </div>
                <div class="activity-item">
                    <i class="fas fa-user"></i>
                    <span>Current User: <strong>BARIGYE-DAVIS</strong></span>
                </div>
            </div>
        </div>
    </div>
    
    <script src="../assets/js/admin-auth.js"></script>
    <script>
        // Update current time every second
        function updateTime() {
            const now = new Date();
            const utcTime = now.toISOString().slice(0, 19).replace('T', ' ');
            document.getElementById('currentTime').textContent = utcTime + ' UTC';
        }
        
        // Update browser info
        function updateBrowserInfo() {
            const browser = navigator.userAgent.split(' ').pop();
            document.getElementById('browserInfo').textContent = browser.substring(0, 20) + '...';
        }
        
        // Initialize
        updateTime();
        updateBrowserInfo();
        setInterval(updateTime, 1000);
        
        // Password visibility toggle
        function togglePassword(inputId) {
            const input = document.getElementById(inputId);
            const eyeIcon = document.getElementById(inputId + '-eye');
            
            if (input.type === 'password') {
                input.type = 'text';
                eyeIcon.classList.remove('fa-eye');
                eyeIcon.classList.add('fa-eye-slash');
            } else {
                input.type = 'password';
                eyeIcon.classList.remove('fa-eye-slash');
                eyeIcon.classList.add('fa-eye');
            }
        }
        
        // Form validation and submission
        document.getElementById('adminLoginForm').addEventListener('submit', function(e) {
            const submitBtn = document.getElementById('submitBtn');
            submitBtn.disabled = true;
            submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> <span>Authenticating...</span>';
        });
        
        // Auto-focus email field
        document.getElementById('email').focus();
    </script>
</body>
</html>