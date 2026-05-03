<?php
/**
 * Add Complaint Attachments Table
 * This script adds the complaint_attachments table to existing databases
 */

echo "<h2>🔧 Adding Complaint Attachments Table</h2>";
echo "<style>
    body { font-family: Arial, sans-serif; margin: 20px; }
    .success { color: green; font-weight: bold; }
    .error { color: red; font-weight: bold; }
    .info { color: blue; }
</style>";

try {
    // Connect to database
    $pdo = new PDO("mysql:host=localhost;dbname=community_complaint_system", "root", "");
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    echo "<p>✅ Connected to database successfully!</p>";
    
    // Check if table already exists
    $stmt = $pdo->query("SHOW TABLES LIKE 'complaint_attachments'");
    $table_exists = $stmt->fetch();
    
    if ($table_exists) {
        echo "<p class='info'>ℹ️ complaint_attachments table already exists</p>";
    } else {
        echo "<p class='info'>ℹ️ Creating complaint_attachments table...</p>";
        
        // Create the table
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
        
        echo "<p class='success'>✅ complaint_attachments table created successfully!</p>";
    }
    
    // Create uploads directory if it doesn't exist
    $upload_dir = 'assets/uploads/complaints';
    if (!is_dir($upload_dir)) {
        mkdir($upload_dir, 0755, true);
        echo "<p class='success'>✅ Created uploads directory: $upload_dir</p>";
    } else {
        echo "<p class='info'>ℹ️ Uploads directory already exists: $upload_dir</p>";
    }
    
    // Check if directory is writable
    if (is_writable($upload_dir)) {
        echo "<p class='success'>✅ Uploads directory is writable</p>";
    } else {
        echo "<p class='error'>❌ Uploads directory is not writable. Please check permissions.</p>";
    }
    
    // Test the view_image.php file
    if (file_exists('admin/view_image.php')) {
        echo "<p class='success'>✅ view_image.php exists</p>";
    } else {
        echo "<p class='error'>❌ view_image.php is missing</p>";
    }
    
    echo "<h3>🎯 Setup Complete!</h3>";
    echo "<p><strong>Image viewing functionality is now ready.</strong></p>";
    echo "<p><a href='admin/test_image_viewing.php' style='background: #3a5a40; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px;'>Test Image Viewing</a></p>";
    
} catch (Exception $e) {
    echo "<p class='error'>❌ Error: " . $e->getMessage() . "</p>";
}

?>
