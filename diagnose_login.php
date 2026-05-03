<?php
/**
 * Comprehensive Login Diagnosis Script
 * This will diagnose all login-related issues
 */

echo "<h2>🔍 Login Diagnosis Report</h2>";
echo "<style>
    body { font-family: Arial, sans-serif; margin: 20px; }
    .success { color: green; }
    .error { color: red; }
    .info { color: blue; }
    .warning { color: orange; }
</style>";

// Test 1: Database Connection
echo "<h3>1. Database Connection Test</h3>";
try {
    require_once 'includes/db_connect.php';
    require_once 'includes/functions.php';
    echo "<p class='success'>✅ Database connection successful!</p>";
} catch (Exception $e) {
    echo "<p class='error'>❌ Database connection failed: " . $e->getMessage() . "</p>";
    exit;
}

// Test 2: Check if users table exists
echo "<h3>2. Database Schema Test</h3>";
try {
    $stmt = $pdo->query("DESCRIBE users");
    $columns = $stmt->fetchAll();
    echo "<p class='success'>✅ Users table exists!</p>";
    echo "<p class='info'>Columns: ";
    foreach ($columns as $col) {
        echo $col['Field'] . " ";
    }
    echo "</p>";
} catch (Exception $e) {
    echo "<p class='error'>❌ Users table not found: " . $e->getMessage() . "</p>";
    echo "<p class='warning'>Please run setup_database.php first!</p>";
    exit;
}

// Test 3: Check if admin user exists
echo "<h3>3. Admin User Test</h3>";
try {
    $stmt = $pdo->prepare("SELECT * FROM users WHERE username = ?");
    $stmt->execute(['admin']);
    $user = $stmt->fetch();
    
    if ($user) {
        echo "<p class='success'>✅ Admin user found!</p>";
        echo "<p class='info'>ID: " . $user['id'] . "</p>";
        echo "<p class='info'>Username: " . $user['username'] . "</p>";
        echo "<p class='info'>Email: " . $user['email'] . "</p>";
        echo "<p class='info'>Role: " . $user['role'] . "</p>";
        echo "<p class='info'>Active: " . ($user['is_active'] ? 'Yes' : 'No') . "</p>";
        echo "<p class='info'>Password Hash: " . substr($user['password'], 0, 20) . "...</p>";
    } else {
        echo "<p class='error'>❌ Admin user not found!</p>";
        echo "<p class='warning'>Creating admin user...</p>";
        
        $admin_password = ccs_password_hash('OneDulag');
        $stmt = $pdo->prepare("
            INSERT INTO users (username, email, password, full_name, role, department, is_active) 
            VALUES (?, ?, ?, ?, ?, ?, ?)
        ");
        $result = $stmt->execute([
            'admin', 
            'admin@dulag.gov.ph', 
            $admin_password, 
            'System Administrator', 
            'admin', 
            'IT Department', 
            TRUE
        ]);
        
        if ($result) {
            echo "<p class='success'>✅ Admin user created successfully!</p>";
        } else {
            echo "<p class='error'>❌ Failed to create admin user!</p>";
        }
    }
} catch (Exception $e) {
    echo "<p class='error'>❌ Error checking admin user: " . $e->getMessage() . "</p>";
}

// Test 4: Password Verification Test
echo "<h3>4. Password Verification Test</h3>";
if (isset($user)) {
    $test_passwords = ['OneDulag', 'admin123', 'admin', 'password', ''];
    
    foreach ($test_passwords as $test_pass) {
        if (ccs_password_verify($test_pass, $user['password'])) {
            echo "<p class='success'>✅ Password '$test_pass' works!</p>";
            break;
        } else {
            echo "<p class='info'>❌ Password '$test_pass' doesn't work</p>";
        }
    }
    
    // If no password works, reset it
    if (!ccs_password_verify('OneDulag', $user['password'])) {
        echo "<p class='warning'>Resetting password to 'OneDulag'...</p>";
        $new_password = ccs_password_hash('OneDulag');
        $stmt = $pdo->prepare("UPDATE users SET password = ? WHERE username = ?");
        $stmt->execute([$new_password, 'admin']);
        echo "<p class='success'>✅ Password reset successfully!</p>";
    }
}

// Test 5: Session Test
echo "<h3>5. Session Test</h3>";
session_start();
echo "<p class='info'>Session ID: " . session_id() . "</p>";
echo "<p class='info'>Session Status: " . (session_status() === PHP_SESSION_ACTIVE ? 'Active' : 'Inactive') . "</p>";

// Test 6: Functions Test
echo "<h3>6. Functions Test</h3>";
try {
    require_once 'includes/functions.php';
    echo "<p class='success'>✅ Functions file loaded!</p>";
    
    // Test isLoggedIn function
    $logged_in = isLoggedIn();
    echo "<p class='info'>isLoggedIn(): " . ($logged_in ? 'TRUE' : 'FALSE') . "</p>";
    
    // Test isAdmin function
    $is_admin = isAdmin();
    echo "<p class='info'>isAdmin(): " . ($is_admin ? 'TRUE' : 'FALSE') . "</p>";
    
} catch (Exception $e) {
    echo "<p class='error'>❌ Functions error: " . $e->getMessage() . "</p>";
}

// Test 7: Manual Login Simulation
echo "<h3>7. Manual Login Simulation</h3>";
try {
    $username = 'admin';
    $password = 'OneDulag';
    
    $stmt = $pdo->prepare("SELECT * FROM users WHERE username = ? AND is_active = 1");
    $stmt->execute([$username]);
    $user = $stmt->fetch();
    
    if ($user && ccs_password_verify($password, $user['password'])) {
        echo "<p class='success'>✅ Login simulation successful!</p>";
        echo "<p class='info'>User ID: " . $user['id'] . "</p>";
        echo "<p class='info'>Username: " . $user['username'] . "</p>";
        echo "<p class='info'>Role: " . $user['role'] . "</p>";
        
        // Set session variables
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['username'] = $user['username'];
        $_SESSION['user_role'] = $user['role'];
        $_SESSION['full_name'] = $user['full_name'];
        
        echo "<p class='success'>✅ Session variables set!</p>";
        echo "<p class='info'>isLoggedIn(): " . (isLoggedIn() ? 'TRUE' : 'FALSE') . "</p>";
        echo "<p class='info'>isAdmin(): " . (isAdmin() ? 'TRUE' : 'FALSE') . "</p>";
        
    } else {
        echo "<p class='error'>❌ Login simulation failed!</p>";
        if (!$user) {
            echo "<p class='error'>User not found or inactive</p>";
        } else {
            echo "<p class='error'>Password verification failed</p>";
        }
    }
} catch (Exception $e) {
    echo "<p class='error'>❌ Login simulation error: " . $e->getMessage() . "</p>";
}

// Test 8: Login Form Test
echo "<h3>8. Login Form Test</h3>";
echo "<form method='POST' action='login.php' style='border: 1px solid #ccc; padding: 20px; margin: 10px 0;'>";
echo "<h4>Try Login Here:</h4>";
echo "<p><label>Username: <input type='text' name='username' value='admin' required></label></p>";
echo "<p><label>Password: <input type='password' name='password' value='OneDulag' required></label></p>";
echo "<p><button type='submit' style='background: #3a5a40; color: white; padding: 10px 20px; border: none; border-radius: 5px;'>Login</button></p>";
echo "</form>";

echo "<h3>🎯 Summary</h3>";
echo "<p><strong>If all tests pass, try:</strong></p>";
echo "<p>1. <a href='login.php' style='background: #3a5a40; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px;'>🔐 Go to Login Page</a></p>";
echo "<p>2. <a href='admin/dashboard.php' style='background: #588157; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px;'>⚙️ Go to Admin Dashboard</a></p>";
echo "<p>3. <a href='setup_database.php' style='background: #dc3545; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px;'>🔄 Reset Database</a></p>";

?>
