<?php
// Script to create an admin user for testing
session_start();
include 'includes/db_connect.php';
include 'includes/functions.php';

echo "<h1>Create Admin User</h1>";

try {
    // Check if admin user already exists
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM users WHERE username = 'admin'");
    $result = $stmt->fetch();
    
    if ($result['count'] > 0) {
        echo "<p>✅ Admin user already exists.</p>";
    } else {
        // Create admin user
        $username = 'admin';
        $email = 'admin@dulag.gov.ph';
        $password = ccs_password_hash('admin123');
        $full_name = 'System Administrator';
        $role = 'admin';
        $department = 'IT Department';
        
        $stmt = $pdo->prepare("
            INSERT INTO users (username, email, password, full_name, role, department, is_active) 
            VALUES (?, ?, ?, ?, ?, ?, 1)
        ");
        
        $result = $stmt->execute([$username, $email, $password, $full_name, $role, $department]);
        
        if ($result) {
            echo "<p>✅ Admin user created successfully!</p>";
            echo "<p><strong>Username:</strong> admin</p>";
            echo "<p><strong>Password:</strong> admin123</p>";
            echo "<p><strong>Note:</strong> Please change the password after first login.</p>";
        } else {
            echo "<p>❌ Failed to create admin user.</p>";
        }
    }
    
    // Display all users
    echo "<h2>Current Users in Database:</h2>";
    $stmt = $pdo->query("SELECT id, username, email, full_name, role, is_active FROM users");
    $users = $stmt->fetchAll();
    
    if (empty($users)) {
        echo "<p>No users found in database.</p>";
    } else {
        echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
        echo "<tr><th>ID</th><th>Username</th><th>Email</th><th>Full Name</th><th>Role</th><th>Active</th></tr>";
        
        foreach ($users as $user) {
            echo "<tr>";
            echo "<td>" . htmlspecialchars($user['id']) . "</td>";
            echo "<td>" . htmlspecialchars($user['username']) . "</td>";
            echo "<td>" . htmlspecialchars($user['email']) . "</td>";
            echo "<td>" . htmlspecialchars($user['full_name']) . "</td>";
            echo "<td>" . htmlspecialchars($user['role']) . "</td>";
            echo "<td>" . ($user['is_active'] ? 'Yes' : 'No') . "</td>";
            echo "</tr>";
        }
        
        echo "</table>";
    }
    
} catch (Exception $e) {
    echo "<p>❌ Error: " . $e->getMessage() . "</p>";
}

echo "<p><a href='login.php'>Go to Login Page</a></p>";
echo "<p><a href='admin/dashboard.php'>Go to Admin Dashboard</a></p>";
?>
