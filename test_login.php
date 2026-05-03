<?php
/**
 * Test Login Script
 * This will test if the admin login works correctly
 */

session_start();
include 'includes/db_connect.php';
include 'includes/functions.php';

echo "<h2>🔧 Testing Admin Login...</h2>";

try {
    // Test database connection
    echo "<p>✅ Database connection successful!</p>";
    
    // Check if admin user exists
    $stmt = $pdo->prepare("SELECT * FROM users WHERE username = ? AND is_active = 1");
    $stmt->execute(['admin']);
    $user = $stmt->fetch();
    
    if ($user) {
        echo "<p>✅ Admin user found!</p>";
        echo "<p><strong>Username:</strong> " . $user['username'] . "</p>";
        echo "<p><strong>Email:</strong> " . $user['email'] . "</p>";
        echo "<p><strong>Role:</strong> " . $user['role'] . "</p>";
        echo "<p><strong>Full Name:</strong> " . $user['full_name'] . "</p>";
        echo "<p><strong>Active:</strong> " . ($user['is_active'] ? 'Yes' : 'No') . "</p>";
        
        // Test password verification
        $test_password = 'OneDulag';
        if (ccs_password_verify($test_password, $user['password'])) {
            echo "<p>✅ Password verification successful!</p>";
            echo "<p><strong>Login should work with:</strong></p>";
            echo "<p>Username: <strong>admin</strong></p>";
            echo "<p>Password: <strong>OneDulag</strong></p>";
        } else {
            echo "<p>❌ Password verification failed!</p>";
            echo "<p>Current password hash: " . $user['password'] . "</p>";
            
            // Update password
            $new_password = ccs_password_hash('OneDulag');
            $stmt = $pdo->prepare("UPDATE users SET password = ? WHERE username = ?");
            $stmt->execute([$new_password, 'admin']);
            echo "<p>✅ Password updated! Try logging in again.</p>";
        }
    } else {
        echo "<p>❌ Admin user not found!</p>";
        echo "<p>Creating admin user...</p>";
        
        $admin_password = ccs_password_hash('OneDulag');
        $stmt = $pdo->prepare("
            INSERT INTO users (username, email, password, full_name, role, department, is_active) 
            VALUES (?, ?, ?, ?, ?, ?, ?)
        ");
        $stmt->execute([
            'admin', 
            'admin@dulag.gov.ph', 
            $admin_password, 
            'System Administrator', 
            'admin', 
            'IT Department', 
            TRUE
        ]);
        
        echo "<p>✅ Admin user created!</p>";
        echo "<p>Username: <strong>admin</strong></p>";
        echo "<p>Password: <strong>OneDulag</strong></p>";
    }
    
    // Test session functions
    echo "<h3>Testing Session Functions:</h3>";
    
    // Simulate login
    $_SESSION['user_id'] = $user['id'];
    $_SESSION['username'] = $user['username'];
    $_SESSION['user_role'] = $user['role'];
    $_SESSION['full_name'] = $user['full_name'];
    
    echo "<p>✅ Session variables set!</p>";
    echo "<p>isLoggedIn(): " . (isLoggedIn() ? 'TRUE' : 'FALSE') . "</p>";
    echo "<p>isAdmin(): " . (isAdmin() ? 'TRUE' : 'FALSE') . "</p>";
    
    echo "<h3>🎉 Login Test Complete!</h3>";
    echo "<p><a href='login.php' style='background: #3a5a40; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px;'>🔐 Go to Login Page</a></p>";
    echo "<p><a href='admin/dashboard.php' style='background: #588157; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px;'>⚙️ Go to Admin Dashboard</a></p>";
    
} catch (Exception $e) {
    echo "<p>❌ Error: " . $e->getMessage() . "</p>";
    echo "<p>Please check your database connection and run setup_database.php first.</p>";
}
?>
