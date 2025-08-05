<?php
session_start();

// Check if any admin exists
$mysqli = new mysqli("localhost", "root", "", "socialmedia");
if ($mysqli->connect_errno) {
    die("Connection failed: " . $mysqli->connect_error);
}

// Check if admin setup is needed
$result = $mysqli->query("SELECT COUNT(*) as admin_count FROM admin_users");
$adminCount = $result->fetch_assoc()['admin_count'];

// If admin exists and user is not logged in as admin, redirect
if ($adminCount > 0 && !isset($_SESSION['admin_id'])) {
    header("Location: login.php?error=" . urlencode("Admin setup is complete. Please login."));
    exit();
}

$error = '';
$success = '';
$step = 1;

// Handle form submissions
if ($_POST) {
    if (isset($_POST['step'])) {
        $step = (int)$_POST['step'];
        
        if ($step === 1) {
            // Database verification step
            $step = 2;
        } elseif ($step === 2) {
            // Admin creation step
            try {
                $username = trim($_POST['username']);
                $email = trim($_POST['email']);
                $full_name = trim($_POST['full_name']);
                $password = $_POST['password'];
                $confirm_password = $_POST['confirm_password'];
                
                // Validation
                if (empty($username) || empty($email) || empty($full_name) || empty($password)) {
                    throw new Exception('All fields are required');
                }
                
                if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                    throw new Exception('Invalid email address');
                }
                
                if (strlen($password) < 8) {
                    throw new Exception('Password must be at least 8 characters');
                }
                
                if ($password !== $confirm_password) {
                    throw new Exception('Passwords do not match');
                }
                
                if (!preg_match('/^[a-zA-Z0-9_]+$/', $username)) {
                    throw new Exception('Username can only contain letters, numbers, and underscores');
                }
                
                // Check if admin already exists with this email or username
                $stmt = $mysqli->prepare("SELECT id FROM admin_users WHERE email = ? OR username = ?");
                $stmt->bind_param("ss", $email, $username);
                $stmt->execute();
                if ($stmt->get_result()->fetch_assoc()) {
                    throw new Exception('Admin with this email or username already exists');
                }
                
                // Hash password and create admin
                $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                $current_time = date('Y-m-d H:i:s');
                
                $stmt = $mysqli->prepare("INSERT INTO admin_users (username, email, password, full_name, status, role, created_at, updated_at) VALUES (?, ?, ?, ?, 'active', 'super_admin', ?, ?)");
                $stmt->bind_param("ssssss", $username, $email, $hashed_password, $full_name, $current_time, $current_time);
                
                if ($stmt->execute()) {
                    $admin_id = $stmt->insert_id;
                    
                    // Log initial setup
                    $setup_stmt = $mysqli->prepare("INSERT INTO admin_activity_log (admin_id, action, description, ip_address, created_at) VALUES (?, 'initial_setup', 'Admin system initialized', ?, ?)");
                    $ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
                    $setup_stmt->bind_param("iss", $admin_id, $ip, $current_time);
                    $setup_stmt->execute();
                    
                    // Auto-login the new admin
                    $_SESSION['admin_id'] = $admin_id;
                    $_SESSION['admin_username'] = $username;
                    $_SESSION['admin_email'] = $email;
                    $_SESSION['admin_name'] = $full_name;
                    $_SESSION['admin_login_time'] = time();
                    
                    $step = 3; // Success step
                } else {
                    throw new Exception('Failed to create admin account');
                }
                
            } catch (Exception $e) {
                $error = $e->getMessage();
                $step = 2;
            }
        }
    }
}

// Get database info
$db_info = [];
try {
    $db_info['connection'] = true;
    $db_info['database'] = $mysqli->get_server_info();
    $db_info['tables'] = [];
    
    // Check required tables
    $required_tables = ['admin_users', 'admin_activity_log', 'admin_login_attempts', 'admin_remember_tokens', 'users', 'posts'];
    foreach ($required_tables as $table) {
        $result = $mysqli->query("SHOW TABLES LIKE '$table'");
        $db_info['tables'][$table] = $result->num_rows > 0;
    }
} catch (Exception $e) {
    $db_info['connection'] = false;
    $db_info['error'] = $e->getMessage();
}

$mysqli->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Setup - AI Social Content Generator</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 2rem;
            position: relative;
        }

        body::before {
            content: '';
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: url('data:image/svg+xml,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 100"><circle cx="20" cy="20" r="2" fill="rgba(255,255,255,0.1)"/><circle cx="80" cy="80" r="2" fill="rgba(255,255,255,0.1)"/><circle cx="40" cy="60" r="1" fill="rgba(255,255,255,0.05)"/></svg>');
            z-index: -1;
        }

        .setup-container {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            border-radius: 20px;
            padding: 3rem;
            box-shadow: 0 25px 50px rgba(0, 0, 0, 0.2);
            border: 1px solid rgba(255, 255, 255, 0.2);
            width: 100%;
            max-width: 600px;
        }

        .setup-header {
            text-align: center;
            margin-bottom: 2.5rem;
        }

        .setup-logo {
            width: 80px;
            height: 80px;
            background: linear-gradient(135deg, #667eea, #764ba2);
            border-radius: 20px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 1.5rem;
            box-shadow: 0 10px 30px rgba(102, 126, 234, 0.3);
        }

        .setup-logo i {
            font-size: 2.5rem;
            color: white;
        }

        .setup-header h1 {
            color: #2c3e50;
            margin-bottom: 0.5rem;
            font-size: 2rem;
            font-weight: 700;
        }

        .setup-header p {
            color: #7f8c8d;
            font-size: 1rem;
        }

        .step-indicator {
            display: flex;
            justify-content: center;
            margin-bottom: 2rem;
        }

        .step {
            display: flex;
            align-items: center;
            margin: 0 1rem;
        }

        .step-number {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: #e2e8f0;
            color: #718096;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
            margin-right: 0.5rem;
        }

        .step.active .step-number {
            background: #667eea;
            color: white;
        }

        .step.completed .step-number {
            background: #48bb78;
            color: white;
        }

        .step-text {
            color: #718096;
            font-size: 0.9rem;
        }

        .step.active .step-text {
            color: #667eea;
            font-weight: bold;
        }

        .step.completed .step-text {
            color: #48bb78;
        }

        .alert {
            padding: 1rem;
            border-radius: 10px;
            margin-bottom: 1.5rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .alert-error {
            background: rgba(220, 53, 69, 0.1);
            color: #721c24;
            border: 1px solid rgba(220, 53, 69, 0.2);
        }

        .alert-success {
            background: rgba(40, 167, 69, 0.1);
            color: #155724;
            border: 1px solid rgba(40, 167, 69, 0.2);
        }

        .alert-info {
            background: rgba(23, 162, 184, 0.1);
            color: #0c5460;
            border: 1px solid rgba(23, 162, 184, 0.2);
        }

        .form-group {
            margin-bottom: 1.5rem;
        }

        .form-group label {
            display: block;
            margin-bottom: 0.5rem;
            color: #2c3e50;
            font-weight: 600;
            font-size: 0.95rem;
        }

        .form-group input {
            width: 100%;
            padding: 1rem;
            border: 2px solid #e0e0e0;
            border-radius: 12px;
            font-size: 1rem;
            transition: all 0.3s ease;
            background: rgba(255, 255, 255, 0.9);
        }

        .form-group input:focus {
            outline: none;
            border-color: #667eea;
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
            background: white;
        }

        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 1rem;
        }

        .setup-btn {
            width: 100%;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border: none;
            padding: 1.2rem;
            border-radius: 12px;
            font-size: 1.1rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
            margin-top: 1rem;
        }

        .setup-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 15px 35px rgba(102, 126, 234, 0.4);
        }

        .setup-btn:disabled {
            opacity: 0.7;
            cursor: not-allowed;
            transform: none;
            box-shadow: none;
        }

        .status-list {
            list-style: none;
            margin: 1rem 0;
        }

        .status-item {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.5rem 0;
            border-bottom: 1px solid #e2e8f0;
        }

        .status-item:last-child {
            border-bottom: none;
        }

        .status-icon {
            width: 20px;
            height: 20px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 0.8rem;
        }

        .status-icon.success {
            background: #48bb78;
            color: white;
        }

        .status-icon.error {
            background: #e53e3e;
            color: white;
        }

        .success-actions {
            text-align: center;
            margin-top: 2rem;
        }

        .action-btn {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.75rem 1.5rem;
            border: none;
            border-radius: 10px;
            text-decoration: none;
            font-weight: 600;
            transition: all 0.3s ease;
            margin: 0 0.5rem;
        }

        .btn-primary {
            background: #667eea;
            color: white;
        }

        .btn-primary:hover {
            background: #5a67d8;
            transform: translateY(-2px);
        }

        .btn-secondary {
            background: #718096;
            color: white;
        }

        .btn-secondary:hover {
            background: #4a5568;
            transform: translateY(-2px);
        }

        .system-info {
            background: #f7fafc;
            border-radius: 10px;
            padding: 1.5rem;
            margin-bottom: 2rem;
        }

        .info-header {
            font-weight: bold;
            color: #2d3748;
            margin-bottom: 1rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .password-requirements {
            background: #f7fafc;
            border-radius: 8px;
            padding: 1rem;
            margin-top: 0.5rem;
            font-size: 0.9rem;
        }

        .requirement {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            margin: 0.25rem 0;
            color: #4a5568;
        }

        .requirement i {
            width: 16px;
            color: #a0aec0;
        }

        @media (max-width: 768px) {
            .setup-container {
                padding: 2rem;
                margin: 1rem;
            }

            .form-row {
                grid-template-columns: 1fr;
            }

            .step-indicator {
                flex-direction: column;
                gap: 1rem;
            }

            .step {
                margin: 0;
            }
        }
    </style>
</head>
<body>
    <div class="setup-container">
        <div class="setup-header">
            <div class="setup-logo">
                <i class="fas fa-cog"></i>
            </div>
            <h1>Admin Setup</h1>
            <p>Initialize your AI Social Content Generator admin panel</p>
        </div>

        <!-- Step Indicator -->
        <div class="step-indicator">
            <div class="step <?php echo $step >= 1 ? 'active' : ''; ?> <?php echo $step > 1 ? 'completed' : ''; ?>">
                <div class="step-number"><?php echo $step > 1 ? '<i class="fas fa-check"></i>' : '1'; ?></div>
                <span class="step-text">System Check</span>
            </div>
            <div class="step <?php echo $step >= 2 ? 'active' : ''; ?> <?php echo $step > 2 ? 'completed' : ''; ?>">
                <div class="step-number"><?php echo $step > 2 ? '<i class="fas fa-check"></i>' : '2'; ?></div>
                <span class="step-text">Admin Account</span>
            </div>
            <div class="step <?php echo $step >= 3 ? 'active' : ''; ?> <?php echo $step > 3 ? 'completed' : ''; ?>">
                <div class="step-number"><?php echo $step > 3 ? '<i class="fas fa-check"></i>' : '3'; ?></div>
                <span class="step-text">Complete</span>
            </div>
        </div>

        <?php if ($error): ?>
            <div class="alert alert-error">
                <i class="fas fa-exclamation-triangle"></i>
                <?php echo htmlspecialchars($error); ?>
            </div>
        <?php endif; ?>

        <?php if ($success): ?>
            <div class="alert alert-success">
                <i class="fas fa-check-circle"></i>
                <?php echo htmlspecialchars($success); ?>
            </div>
        <?php endif; ?>

        <?php if ($step === 1): ?>
            <!-- Step 1: System Check -->
            <div class="system-info">
                <div class="info-header">
                    <i class="fas fa-server"></i>
                    System Requirements Check
                </div>

                <ul class="status-list">
                    <li class="status-item">
                        <div class="status-icon <?php echo $db_info['connection'] ? 'success' : 'error'; ?>">
                            <i class="fas <?php echo $db_info['connection'] ? 'fa-check' : 'fa-times'; ?>"></i>
                        </div>
                        <span>Database Connection: <?php echo $db_info['connection'] ? 'Connected' : 'Failed'; ?></span>
                    </li>

                    <?php if ($db_info['connection']): ?>
                        <li class="status-item">
                            <div class="status-icon success">
                                <i class="fas fa-info"></i>
                            </div>
                            <span>MySQL Version: <?php echo $db_info['database']; ?></span>
                        </li>

                        <?php foreach ($db_info['tables'] as $table => $exists): ?>
                            <li class="status-item">
                                <div class="status-icon <?php echo $exists ? 'success' : 'error'; ?>">
                                    <i class="fas <?php echo $exists ? 'fa-check' : 'fa-times'; ?>"></i>
                                </div>
                                <span>Table "<?php echo $table; ?>": <?php echo $exists ? 'Exists' : 'Missing'; ?></span>
                            </li>
                        <?php endforeach; ?>
                    <?php endif; ?>

                    <li class="status-item">
                        <div class="status-icon success">
                            <i class="fas fa-check"></i>
                        </div>
                        <span>Current Time: <?php echo date('Y-m-d H:i:s'); ?> UTC</span>
                    </li>

                    <li class="status-item">
                        <div class="status-icon success">
                            <i class="fas fa-check"></i>
                        </div>
                        <span>PHP Version: <?php echo PHP_VERSION; ?></span>
                    </li>
                </ul>

                <?php if (!$db_info['connection']): ?>
                    <div class="alert alert-error">
                        <i class="fas fa-exclamation-triangle"></i>
                        Database connection failed. Please check your database configuration.
                    </div>
                <?php else: ?>
                    <div class="alert alert-info">
                        <i class="fas fa-info-circle"></i>
                        System check completed. Current admin count: <?php echo $adminCount; ?>
                    </div>
                <?php endif; ?>
            </div>

            <?php if ($db_info['connection']): ?>
                <form method="POST">
                    <input type="hidden" name="step" value="1">
                    <button type="submit" class="setup-btn">
                        <i class="fas fa-arrow-right"></i>
                        Continue to Admin Setup
                    </button>
                </form>
            <?php else: ?>
                <button type="button" class="setup-btn" disabled>
                    <i class="fas fa-times"></i>
                    Fix Database Issues First
                </button>
            <?php endif; ?>

        <?php elseif ($step === 2): ?>
            <!-- Step 2: Create Admin Account -->
            <div class="alert alert-info">
                <i class="fas fa-info-circle"></i>
                Create your super admin account to manage the system.
            </div>

            <form method="POST" id="adminForm">
                <input type="hidden" name="step" value="2">
                
                <div class="form-group">
                    <label for="username">
                        <i class="fas fa-user"></i>
                        Username
                    </label>
                    <input type="text" id="username" name="username" required 
                           placeholder="Enter admin username"
                           pattern="[a-zA-Z0-9_]+"
                           title="Username can only contain letters, numbers, and underscores"
                           value="<?php echo isset($_POST['username']) ? htmlspecialchars($_POST['username']) : ''; ?>">
                </div>

                <div class="form-group">
                    <label for="email">
                        <i class="fas fa-envelope"></i>
                        Email Address
                    </label>
                    <input type="email" id="email" name="email" required 
                           placeholder="Enter admin email"
                           value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>">
                </div>

                <div class="form-group">
                    <label for="full_name">
                        <i class="fas fa-id-card"></i>
                        Full Name
                    </label>
                    <input type="text" id="full_name" name="full_name" required 
                           placeholder="Enter your full name"
                           value="<?php echo isset($_POST['full_name']) ? htmlspecialchars($_POST['full_name']) : ''; ?>">
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="password">
                            <i class="fas fa-lock"></i>
                            Password
                        </label>
                        <input type="password" id="password" name="password" required 
                               placeholder="Enter secure password"
                               minlength="8">
                    </div>

                    <div class="form-group">
                        <label for="confirm_password">
                            <i class="fas fa-lock"></i>
                            Confirm Password
                        </label>
                        <input type="password" id="confirm_password" name="confirm_password" required 
                               placeholder="Confirm password"
                               minlength="8">
                    </div>
                </div>

                <div class="password-requirements">
                    <strong>Password Requirements:</strong>
                    <div class="requirement">
                        <i class="fas fa-check"></i>
                        At least 8 characters long
                    </div>
                    <div class="requirement">
                        <i class="fas fa-check"></i>
                        Mix of letters, numbers, and symbols recommended
                    </div>
                    <div class="requirement">
                        <i class="fas fa-check"></i>
                        Avoid common passwords
                    </div>
                </div>

                <button type="submit" class="setup-btn" id="submitBtn">
                    <i class="fas fa-user-plus"></i>
                    Create Admin Account
                </button>
            </form>

        <?php elseif ($step === 3): ?>
            <!-- Step 3: Setup Complete -->
            <div class="alert alert-success">
                <i class="fas fa-check-circle"></i>
                Admin setup completed successfully! Your account has been created and you are now logged in.
            </div>

            <div class="system-info">
                <div class="info-header">
                    <i class="fas fa-user-shield"></i>
                    Admin Account Details
                </div>

                <ul class="status-list">
                    <li class="status-item">
                        <div class="status-icon success">
                            <i class="fas fa-user"></i>
                        </div>
                        <span>Username: <strong><?php echo htmlspecialchars($_SESSION['admin_username'] ?? 'N/A'); ?></strong></span>
                    </li>
                    <li class="status-item">
                        <div class="status-icon success">
                            <i class="fas fa-envelope"></i>
                        </div>
                        <span>Email: <strong><?php echo htmlspecialchars($_SESSION['admin_email'] ?? 'N/A'); ?></strong></span>
                    </li>
                    <li class="status-item">
                        <div class="status-icon success">
                            <i class="fas fa-crown"></i>
                        </div>
                        <span>Role: <strong>Super Admin</strong></span>
                    </li>
                    <li class="status-item">
                        <div class="status-icon success">
                            <i class="fas fa-clock"></i>
                        </div>
                        <span>Created: <strong><?php echo date('Y-m-d H:i:s'); ?> UTC</strong></span>
                    </li>
                </ul>
            </div>

            <div class="success-actions">
                <a href="dashboard.php" class="action-btn btn-primary">
                    <i class="fas fa-tachometer-alt"></i>
                    Go to Dashboard
                </a>
                <a href="../index.php" class="action-btn btn-secondary">
                    <i class="fas fa-home"></i>
                    Visit Main Site
                </a>
            </div>

            <div class="alert alert-info" style="margin-top: 2rem;">
                <i class="fas fa-info-circle"></i>
                <strong>Important:</strong> Please delete this setup file (setup.php) for security reasons after completing the setup.
            </div>
        <?php endif; ?>
    </div>

    <script>
        // Form validation
        document.getElementById('adminForm')?.addEventListener('submit', function(e) {
            const password = document.getElementById('password').value;
            const confirmPassword = document.getElementById('confirm_password').value;
            const submitBtn = document.getElementById('submitBtn');
            
            if (password !== confirmPassword) {
                e.preventDefault();
                alert('Passwords do not match!');
                return false;
            }
            
            if (password.length < 8) {
                e.preventDefault();
                alert('Password must be at least 8 characters long!');
                return false;
            }
            
            // Disable submit button and show loading
            submitBtn.disabled = true;
            submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Creating Account...';
        });

        // Real-time password confirmation
        document.getElementById('confirm_password')?.addEventListener('input', function() {
            const password = document.getElementById('password').value;
            const confirmPassword = this.value;
            
            if (confirmPassword && password !== confirmPassword) {
                this.style.borderColor = '#e53e3e';
            } else {
                this.style.borderColor = '#e0e0e0';
            }
        });

        // Username validation
        document.getElementById('username')?.addEventListener('input', function() {
            const username = this.value;
            const isValid = /^[a-zA-Z0-9_]+$/.test(username);
            
            if (username && !isValid) {
                this.style.borderColor = '#e53e3e';
            } else {
                this.style.borderColor = '#e0e0e0';
            }
        });
    </script>
</body>
</html>