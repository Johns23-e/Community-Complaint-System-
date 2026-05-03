<?php
/**
 * Simple Database Setup Script
 * This will create the database and tables for you
 */

require_once __DIR__ . '/includes/crypto_password.php';

echo "<h2>🔧 Setting up Database...</h2>";

try {
    // Connect to MySQL server
    $pdo = new PDO("mysql:host=localhost", "root", "");
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    echo "<p>✅ Connected to MySQL successfully!</p>";
    
    // Create database if it doesn't exist
    $pdo->exec("CREATE DATABASE IF NOT EXISTS community_complaint_system");
    $pdo->exec("USE community_complaint_system");
    
    echo "<p>✅ Database 'community_complaint_system' created/accessed!</p>";
    
    // Disable foreign key checks temporarily to avoid constraint violations
    $pdo->exec("SET FOREIGN_KEY_CHECKS = 0");
    
    // Drop existing tables if they exist
    $pdo->exec("DROP TABLE IF EXISTS complaint_attachments");
    $pdo->exec("DROP TABLE IF EXISTS announcements");
    $pdo->exec("DROP TABLE IF EXISTS complaints");
    $pdo->exec("DROP TABLE IF EXISTS users");
    
    // Re-enable foreign key checks
    $pdo->exec("SET FOREIGN_KEY_CHECKS = 1");
    
    echo "<p>✅ Cleared existing tables!</p>";
    
    // Create users table
    $pdo->exec("
        CREATE TABLE users (
            id INT PRIMARY KEY AUTO_INCREMENT,
            username VARCHAR(50) UNIQUE NOT NULL,
            email VARCHAR(100) UNIQUE NOT NULL,
            password VARCHAR(255) NOT NULL,
            full_name VARCHAR(100) NOT NULL,
            role ENUM('admin', 'officer') DEFAULT 'officer',
            department VARCHAR(100),
            is_active BOOLEAN DEFAULT TRUE,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        )
    ");
    
    // Create complaints table
    $pdo->exec("
        CREATE TABLE complaints (
            id INT PRIMARY KEY AUTO_INCREMENT,
            complaint_number VARCHAR(20) UNIQUE NOT NULL,
            complainant_name VARCHAR(100) NOT NULL,
            complainant_email VARCHAR(100),
            complainant_phone VARCHAR(20),
            complainant_address TEXT,
            subject VARCHAR(200) NOT NULL,
            description TEXT NOT NULL,
            category ENUM('waste_management', 'road_infrastructure', 'water_supply', 'electricity', 'safety_concerns', 'noise_pollution', 'public_services', 'environment', 'health', 'other') NOT NULL,
            priority ENUM('low', 'medium', 'high', 'urgent') DEFAULT 'medium',
            status ENUM('pending', 'in_progress', 'resolved', 'closed') DEFAULT 'pending',
            location TEXT NOT NULL,
            assigned_to INT,
            resolution_notes TEXT,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            FOREIGN KEY (assigned_to) REFERENCES users(id)
        )
    ");
    
    // Create complaint attachments table
    $pdo->exec("
        CREATE TABLE complaint_attachments (
            id INT PRIMARY KEY AUTO_INCREMENT,
            complaint_id INT NOT NULL,
            file_name VARCHAR(255) NOT NULL,
            file_path VARCHAR(500) NOT NULL,
            file_type VARCHAR(50),
            file_size INT,
            uploaded_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (complaint_id) REFERENCES complaints(id) ON DELETE CASCADE
        )
    ");
    
    // Create announcements table
    $pdo->exec("
        CREATE TABLE announcements (
            id INT PRIMARY KEY AUTO_INCREMENT,
            title VARCHAR(200) NOT NULL,
            content TEXT NOT NULL,
            author_id INT NOT NULL,
            priority ENUM('low', 'medium', 'high') DEFAULT 'medium',
            is_published BOOLEAN DEFAULT FALSE,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            FOREIGN KEY (author_id) REFERENCES users(id)
        )
    ");
    
    echo "<p>✅ All tables created successfully!</p>";
    
    // Create default admin user with your specified credentials
    $admin_password = ccs_password_hash('OneDulag');
    $pdo->exec("
        INSERT INTO users (username, email, password, full_name, role, department, is_active) 
        VALUES ('admin', 'admin@dulag.gov.ph', '$admin_password', 'System Administrator', 'admin', 'IT Department', TRUE)
    ");
    
    echo "<p>✅ Default admin user created!</p>";
    echo "<p><strong>Username:</strong> admin</p>";
    echo "<p><strong>Password:</strong> OneDulag</p>";
    
    // Create sample data
    $pdo->exec("
        INSERT INTO announcements (title, content, author_id, priority, is_published) 
        VALUES 
        ('Welcome to Dulag CCS', 'Welcome to the Dulag Community Complaint System. This platform helps us serve you better.', 1, 'high', TRUE),
        ('System Maintenance', 'Regular system maintenance will be performed every Sunday from 2-4 AM.', 1, 'medium', TRUE)
    ");
    
    echo "<p>✅ Sample data added!</p>";
    
    // Create config file
    $config_content = "<?php
// Database Configuration
define('DB_HOST', 'localhost');
define('DB_NAME', 'community_complaint_system');
define('DB_USER', 'root');
define('DB_PASS', '');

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
    
    echo "<p>✅ Configuration file created!</p>";
    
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
    
    echo "<p>✅ Upload directories created!</p>";
    
    echo "<h3>🎉 Setup Complete!</h3>";
    echo "<p><strong>Admin Login:</strong></p>";
    echo "<p>Username: <strong>admin</strong></p>";
    echo "<p>Password: <strong>OneDulag</strong></p>";
    echo "<br>";
    echo "<p><a href='index.php' style='background: #3a5a40; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px;'>🏠 Go to Homepage</a></p>";
    echo "<p><a href='admin/dashboard.php' style='background: #588157; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px;'>⚙️ Go to Admin Dashboard</a></p>";
    
} catch (Exception $e) {
    echo "<h3>❌ Error:</h3>";
    echo "<p style='color: red;'>" . $e->getMessage() . "</p>";
    echo "<p>Please check your XAMPP MySQL service is running.</p>";
}
?>
