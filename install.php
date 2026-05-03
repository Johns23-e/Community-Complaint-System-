<?php
/**
 * Community Complaint System - Installation Script
 * Run this file to set up the application
 */

session_start();

$step = isset($_GET['step']) ? (int)$_GET['step'] : 1;
$error = '';
$success = '';

// Check if already installed
if (file_exists('includes/config.php') && $step == 1) {
    $error = 'Application is already installed. Delete includes/config.php to reinstall.';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if ($step == 2) {
        // Database configuration
        $db_host = $_POST['db_host'] ?? 'localhost';
        $db_name = $_POST['db_name'] ?? 'community_complaint_system';
        $db_user = $_POST['db_user'] ?? 'root';
        $db_pass = $_POST['db_pass'] ?? '';
        
        try {
            // Test database connection
            $pdo = new PDO("mysql:host=$db_host", $db_user, $db_pass);
            $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            
            // Create database if it doesn't exist
            $pdo->exec("CREATE DATABASE IF NOT EXISTS `$db_name`");
            $pdo->exec("USE `$db_name`");
            
            // Import database schema
            $sql = file_get_contents('database/community_db.sql');
            if ($sql) {
                $pdo->exec($sql);
            }
            
            // Create config file
            $config_content = "<?php
// Database Configuration
define('DB_HOST', '$db_host');
define('DB_NAME', '$db_name');
define('DB_USER', '$db_user');
define('DB_PASS', '$db_pass');

// Application Configuration
define('APP_NAME', 'Dulag Community Complaint System');
define('APP_VERSION', '1.0.0');
define('APP_URL', 'http://" . $_SERVER['HTTP_HOST'] . dirname($_SERVER['PHP_SELF']) . "');

// Email Configuration (Update these with your SMTP settings)
define('SMTP_HOST', 'smtp.gmail.com');
define('SMTP_PORT', 587);
define('SMTP_USER', 'your-email@gmail.com');
define('SMTP_PASS', 'your-password');

// Upload Configuration
define('UPLOAD_MAX_SIZE', 5 * 1024 * 1024); // 5MB
define('UPLOAD_ALLOWED_TYPES', ['jpg', 'jpeg', 'png', 'gif', 'pdf', 'doc', 'docx']);

// Security
define('SESSION_TIMEOUT', 3600); // 1 hour
define('PASSWORD_MIN_LENGTH', 6);
?>";
            
            file_put_contents('includes/config.php', $config_content);
            
            // Create upload directories
            $upload_dirs = [
                'assets/uploads/complaints',
                'assets/uploads/proofs',
                'assets/uploads/reviews'
            ];
            
            foreach ($upload_dirs as $dir) {
                if (!is_dir($dir)) {
                    mkdir($dir, 0755, true);
                }
            }
            
            $success = 'Database configured successfully!';
            $step = 3;
            
        } catch (Exception $e) {
            $error = 'Database configuration failed: ' . $e->getMessage();
        }
    }
    
    if ($step == 3) {
        // Admin user creation
        $admin_username = $_POST['admin_username'] ?? 'admin';
        $admin_email = $_POST['admin_email'] ?? 'admin@dulag.gov.ph';
        $admin_password = $_POST['admin_password'] ?? 'admin123';
        $admin_name = $_POST['admin_name'] ?? 'System Administrator';
        
        try {
            include 'includes/config.php';
            $pdo = new PDO("mysql:host=" . DB_HOST . ";dbname=" . DB_NAME, DB_USER, DB_PASS);
            $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            
            // Check if admin user already exists
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM users WHERE username = ?");
            $stmt->execute([$admin_username]);
            
            if ($stmt->fetchColumn() == 0) {
                require_once __DIR__ . '/includes/crypto_password.php';
                // Create admin user (PBKDF2-HMAC-SHA256 — no plaintext password stored)
                $hashed_password = ccs_password_hash($admin_password);
                $stmt = $pdo->prepare("
                    INSERT INTO users (username, email, password, full_name, role, department, is_active) 
                    VALUES (?, ?, ?, ?, 'admin', 'IT Department', 1)
                ");
                $stmt->execute([$admin_username, $admin_email, $hashed_password, $admin_name]);
            }
            
            $success = 'Admin user created successfully!';
            $step = 4;
            
        } catch (Exception $e) {
            $error = 'Admin user creation failed: ' . $e->getMessage();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Installation - Dulag Community Complaint System</title>
    <style>
        body {
            font-family: 'Open Sans', sans-serif;
            background: linear-gradient(135deg, #3a5a40, #588157);
            margin: 0;
            padding: 20px;
            min-height: 100vh;
        }
        .container {
            max-width: 600px;
            margin: 0 auto;
            background: white;
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.2);
            overflow: hidden;
        }
        .header {
            background: #3a5a40;
            color: white;
            padding: 2rem;
            text-align: center;
        }
        .header h1 {
            margin: 0;
            font-size: 2rem;
        }
        .content {
            padding: 2rem;
        }
        .step {
            margin-bottom: 2rem;
        }
        .step h2 {
            color: #3a5a40;
            margin-bottom: 1rem;
        }
        .form-group {
            margin-bottom: 1rem;
        }
        .form-group label {
            display: block;
            margin-bottom: 0.5rem;
            font-weight: 600;
            color: #333;
        }
        .form-group input {
            width: 100%;
            padding: 0.75rem;
            border: 2px solid #e0e0e0;
            border-radius: 5px;
            font-size: 1rem;
        }
        .form-group input:focus {
            outline: none;
            border-color: #3a5a40;
        }
        .btn {
            background: #3a5a40;
            color: white;
            padding: 0.75rem 2rem;
            border: none;
            border-radius: 5px;
            font-size: 1rem;
            cursor: pointer;
            text-decoration: none;
            display: inline-block;
        }
        .btn:hover {
            background: #2d4a32;
        }
        .error {
            background: #f8d7da;
            color: #721c24;
            padding: 1rem;
            border-radius: 5px;
            margin-bottom: 1rem;
        }
        .success {
            background: #d4edda;
            color: #155724;
            padding: 1rem;
            border-radius: 5px;
            margin-bottom: 1rem;
        }
        .progress {
            display: flex;
            justify-content: space-between;
            margin-bottom: 2rem;
        }
        .progress-step {
            flex: 1;
            text-align: center;
            padding: 0.5rem;
            background: #f0f0f0;
            margin: 0 0.25rem;
            border-radius: 5px;
        }
        .progress-step.active {
            background: #3a5a40;
            color: white;
        }
        .progress-step.completed {
            background: #28a745;
            color: white;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>🌿 Dulag CCS</h1>
            <p>Community Complaint System Installation</p>
        </div>
        
        <div class="content">
            <div class="progress">
                <div class="progress-step <?php echo $step >= 1 ? 'active' : ''; ?>">1. Welcome</div>
                <div class="progress-step <?php echo $step >= 2 ? 'active' : ''; ?>">2. Database</div>
                <div class="progress-step <?php echo $step >= 3 ? 'active' : ''; ?>">3. Admin User</div>
                <div class="progress-step <?php echo $step >= 4 ? 'active' : ''; ?>">4. Complete</div>
            </div>
            
            <?php if ($error): ?>
                <div class="error"><?php echo $error; ?></div>
            <?php endif; ?>
            
            <?php if ($success): ?>
                <div class="success"><?php echo $success; ?></div>
            <?php endif; ?>
            
            <?php if ($step == 1): ?>
                <div class="step">
                    <h2>Welcome to Dulag CCS Installation</h2>
                    <p>This installation wizard will help you set up the Community Complaint System for Dulag, Leyte.</p>
                    <p><strong>Requirements:</strong></p>
                    <ul>
                        <li>PHP 7.4 or higher</li>
                        <li>MySQL 5.7 or higher</li>
                        <li>Apache/Nginx web server</li>
                        <li>File upload permissions</li>
                    </ul>
                    <p>Click "Next" to begin the installation process.</p>
                    <a href="?step=2" class="btn">Next</a>
                </div>
                
            <?php elseif ($step == 2): ?>
                <div class="step">
                    <h2>Database Configuration</h2>
                    <p>Please provide your database connection details:</p>
                    <form method="POST">
                        <div class="form-group">
                            <label for="db_host">Database Host:</label>
                            <input type="text" id="db_host" name="db_host" value="localhost" required>
                        </div>
                        <div class="form-group">
                            <label for="db_name">Database Name:</label>
                            <input type="text" id="db_name" name="db_name" value="community_complaint_system" required>
                        </div>
                        <div class="form-group">
                            <label for="db_user">Database Username:</label>
                            <input type="text" id="db_user" name="db_user" value="root" required>
                        </div>
                        <div class="form-group">
                            <label for="db_pass">Database Password:</label>
                            <input type="password" id="db_pass" name="db_pass">
                        </div>
                        <button type="submit" class="btn">Configure Database</button>
                    </form>
                </div>
                
            <?php elseif ($step == 3): ?>
                <div class="step">
                    <h2>Create Admin User</h2>
                    <p>Create an administrator account to manage the system:</p>
                    <form method="POST">
                        <div class="form-group">
                            <label for="admin_username">Admin Username:</label>
                            <input type="text" id="admin_username" name="admin_username" value="admin" required>
                        </div>
                        <div class="form-group">
                            <label for="admin_email">Admin Email:</label>
                            <input type="email" id="admin_email" name="admin_email" value="admin@dulag.gov.ph" required>
                        </div>
                        <div class="form-group">
                            <label for="admin_name">Full Name:</label>
                            <input type="text" id="admin_name" name="admin_name" value="System Administrator" required>
                        </div>
                        <div class="form-group">
                            <label for="admin_password">Admin Password:</label>
                            <input type="password" id="admin_password" name="admin_password" value="admin123" required>
                        </div>
                        <button type="submit" class="btn">Create Admin User</button>
                    </form>
                </div>
                
            <?php elseif ($step == 4): ?>
                <div class="step">
                    <h2>Installation Complete!</h2>
                    <p>🎉 Congratulations! The Dulag Community Complaint System has been successfully installed.</p>
                    
                    <h3>Next Steps:</h3>
                    <ol>
                        <li>Delete this installation file (install.php) for security</li>
                        <li>Configure your email settings in includes/config.php</li>
                        <li>Test the system by logging in as admin</li>
                        <li>Create additional user accounts if needed</li>
                    </ol>
                    
                    <h3>Login Credentials:</h3>
                    <p><strong>Username:</strong> <?php echo $_POST['admin_username'] ?? 'admin'; ?></p>
                    <p><strong>Password:</strong> <?php echo $_POST['admin_password'] ?? 'admin123'; ?></p>
                    
                    <div style="margin-top: 2rem;">
                        <a href="index.php" class="btn">Go to Homepage</a>
                        <a href="admin/dashboard.php" class="btn">Go to Admin Dashboard</a>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>
