<?php
/**
 * Debug Login Script
 * This will show exactly what's happening during login
 */

session_start();
include 'includes/db_connect.php';
include 'includes/functions.php';

echo "<h2>🐛 Debug Login Process</h2>";
echo "<style>
    body { font-family: Arial, sans-serif; margin: 20px; }
    .debug { background: #f8f9fa; padding: 10px; margin: 10px 0; border-left: 4px solid #007bff; }
    .success { background: #d4edda; padding: 10px; margin: 10px 0; border-left: 4px solid #28a745; }
    .error { background: #f8d7da; padding: 10px; margin: 10px 0; border-left: 4px solid #dc3545; }
</style>";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    echo "<div class='debug'>";
    echo "<h3>📝 POST Data Received:</h3>";
    echo "<p><strong>Username:</strong> " . ($_POST['username'] ?? 'NOT SET') . "</p>";
    echo "<p><strong>Password:</strong> " . (isset($_POST['password']) ? 'SET (length: ' . strlen($_POST['password']) . ')' : 'NOT SET') . "</p>";
    echo "</div>";
    
    $username = sanitizeInput($_POST['username']);
    $password = $_POST['password'];
    
    echo "<div class='debug'>";
    echo "<h3>🧹 After Sanitization:</h3>";
    echo "<p><strong>Username:</strong> '$username'</p>";
    echo "<p><strong>Password:</strong> '$password'</p>";
    echo "</div>";
    
    try {
        echo "<div class='debug'>";
        echo "<h3>🔍 Database Query:</h3>";
        echo "<p>SELECT * FROM users WHERE username = '$username' AND is_active = 1</p>";
        echo "</div>";
        
        $stmt = $pdo->prepare("SELECT * FROM users WHERE username = ? AND is_active = 1");
        $stmt->execute([$username]);
        $user = $stmt->fetch();
        
        if ($user) {
            echo "<div class='success'>";
            echo "<h3>✅ User Found in Database:</h3>";
            echo "<p><strong>ID:</strong> " . $user['id'] . "</p>";
            echo "<p><strong>Username:</strong> " . $user['username'] . "</p>";
            echo "<p><strong>Email:</strong> " . $user['email'] . "</p>";
            echo "<p><strong>Role:</strong> " . $user['role'] . "</p>";
            echo "<p><strong>Active:</strong> " . ($user['is_active'] ? 'Yes' : 'No') . "</p>";
            echo "<p><strong>Password Hash:</strong> " . substr($user['password'], 0, 30) . "...</p>";
            echo "</div>";
            
            echo "<div class='debug'>";
            echo "<h3>🔐 Password Verification:</h3>";
            echo "<p><strong>Input Password:</strong> '$password'</p>";
            echo "<p><strong>Stored Hash:</strong> " . substr($user['password'], 0, 30) . "...</p>";
            $password_check = ccs_password_verify($password, $user['password']);
            echo "<p><strong>Password Verify Result:</strong> " . ($password_check ? 'TRUE' : 'FALSE') . "</p>";
            echo "</div>";
            
            if ($password_check) {
                echo "<div class='success'>";
                echo "<h3>🎉 Login Successful!</h3>";
                echo "<p>Setting session variables...</p>";
                echo "</div>";
                
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['username'] = $user['username'];
                $_SESSION['user_role'] = $user['role'];
                $_SESSION['full_name'] = $user['full_name'];
                
                echo "<div class='success'>";
                echo "<p><strong>Session Variables Set:</strong></p>";
                echo "<p>user_id: " . $_SESSION['user_id'] . "</p>";
                echo "<p>username: " . $_SESSION['username'] . "</p>";
                echo "<p>user_role: " . $_SESSION['user_role'] . "</p>";
                echo "<p>full_name: " . $_SESSION['full_name'] . "</p>";
                echo "</div>";
                
                echo "<div class='success'>";
                echo "<p><strong>Function Tests:</strong></p>";
                echo "<p>isLoggedIn(): " . (isLoggedIn() ? 'TRUE' : 'FALSE') . "</p>";
                echo "<p>isAdmin(): " . (isAdmin() ? 'TRUE' : 'FALSE') . "</p>";
                echo "</div>";
                
                echo "<p><a href='admin/dashboard.php' style='background: #28a745; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px;'>🚀 Go to Dashboard</a></p>";
                
            } else {
                echo "<div class='error'>";
                echo "<h3>❌ Password Verification Failed!</h3>";
                echo "<p>The password you entered doesn't match the stored hash.</p>";
                echo "<p><strong>Try these passwords:</strong></p>";
                echo "<ul>";
                echo "<li>OneDulag</li>";
                echo "<li>admin123</li>";
                echo "<li>admin</li>";
                echo "<li>password</li>";
                echo "</ul>";
                echo "</div>";
            }
        } else {
            echo "<div class='error'>";
            echo "<h3>❌ User Not Found!</h3>";
            echo "<p>No user found with username: '$username'</p>";
            echo "<p>Or user is not active (is_active = 0)</p>";
            echo "</div>";
        }
        
    } catch (Exception $e) {
        echo "<div class='error'>";
        echo "<h3>❌ Database Error:</h3>";
        echo "<p>" . $e->getMessage() . "</p>";
        echo "</div>";
    }
} else {
    echo "<div class='debug'>";
    echo "<h3>📝 Login Form</h3>";
    echo "<p>Enter your credentials to test login:</p>";
    echo "</div>";
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Debug Login</title>
</head>
<body>
    <form method="POST" style="border: 1px solid #ccc; padding: 20px; margin: 20px 0; max-width: 400px;">
        <h3>🔐 Test Login</h3>
        <p>
            <label><strong>Username:</strong><br>
            <input type="text" name="username" value="admin" required style="width: 100%; padding: 8px; margin: 5px 0;"></label>
        </p>
        <p>
            <label><strong>Password:</strong><br>
            <input type="password" name="password" value="OneDulag" required style="width: 100%; padding: 8px; margin: 5px 0;"></label>
        </p>
        <p>
            <button type="submit" style="background: #3a5a40; color: white; padding: 10px 20px; border: none; border-radius: 5px; cursor: pointer;">🔍 Debug Login</button>
        </p>
    </form>
    
    <div style="margin-top: 20px;">
        <p><a href="diagnose_login.php" style="background: #007bff; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px;">🔍 Full Diagnosis</a></p>
        <p><a href="login.php" style="background: #6c757d; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px;">🔐 Original Login Page</a></p>
        <p><a href="setup_database.php" style="background: #dc3545; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px;">🔄 Reset Database</a></p>
    </div>
</body>
</html>
