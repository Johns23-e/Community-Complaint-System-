<?php
/**
 * Test Image Viewing Functionality
 * Checks if complaint attachments and image viewing work correctly
 */

session_start();
include '../includes/db_connect.php';
include '../includes/functions.php';

echo "<h2>🖼️ Testing Image Viewing Functionality</h2>";
echo "<style>
    body { font-family: Arial, sans-serif; margin: 20px; }
    .test-section { background: #f8f9fa; padding: 15px; margin: 10px 0; border-radius: 5px; }
    .success { color: green; font-weight: bold; }
    .error { color: red; font-weight: bold; }
    .info { color: blue; }
    .warning { color: orange; }
    .btn { background: #3a5a40; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px; margin: 5px; display: inline-block; }
    table { border-collapse: collapse; width: 100%; margin: 10px 0; }
    th, td { border: 1px solid #ddd; padding: 8px; text-align: left; }
    th { background-color: #f2f2f2; }
</style>";

// Test 1: Check if complaint_attachments table exists
echo "<div class='test-section'>";
echo "<h3>1. Database Table Check</h3>";

try {
    $stmt = $pdo->query("SHOW TABLES LIKE 'complaint_attachments'");
    $table_exists = $stmt->fetch();
    
    if ($table_exists) {
        echo "<p class='success'>✅ complaint_attachments table exists</p>";
        
        // Check table structure
        $stmt = $pdo->query("DESCRIBE complaint_attachments");
        $columns = $stmt->fetchAll();
        
        echo "<table>";
        echo "<tr><th>Column</th><th>Type</th><th>Null</th><th>Key</th><th>Default</th></tr>";
        foreach ($columns as $column) {
            echo "<tr>";
            echo "<td>{$column['Field']}</td>";
            echo "<td>{$column['Type']}</td>";
            echo "<td>{$column['Null']}</td>";
            echo "<td>{$column['Key']}</td>";
            echo "<td>{$column['Default']}</td>";
            echo "</tr>";
        }
        echo "</table>";
        
        // Check if there are any attachments
        $stmt = $pdo->query("SELECT COUNT(*) as count FROM complaint_attachments");
        $count = $stmt->fetch()['count'];
        echo "<p class='info'>Total attachments in database: $count</p>";
        
    } else {
        echo "<p class='error'>❌ complaint_attachments table does not exist</p>";
        echo "<p class='warning'>⚠️ Creating complaint_attachments table...</p>";
        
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
    
} catch (Exception $e) {
    echo "<p class='error'>❌ Database error: " . $e->getMessage() . "</p>";
}
echo "</div>";

// Test 2: Check if view_image.php exists and works
echo "<div class='test-section'>";
echo "<h3>2. Image Viewer File Check</h3>";

if (file_exists('view_image.php')) {
    echo "<p class='success'>✅ view_image.php exists</p>";
    
    // Check file permissions
    if (is_readable('view_image.php')) {
        echo "<p class='success'>✅ view_image.php is readable</p>";
    } else {
        echo "<p class='error'>❌ view_image.php is not readable</p>";
    }
} else {
    echo "<p class='error'>❌ view_image.php does not exist</p>";
}
echo "</div>";

// Test 3: Check uploads directory
echo "<div class='test-section'>";
echo "<h3>3. Uploads Directory Check</h3>";

$uploads_dirs = [
    '../assets/uploads/complaints',
    '../assets/uploads',
    'uploads',
    '../uploads'
];

foreach ($uploads_dirs as $dir) {
    if (is_dir($dir)) {
        echo "<p class='success'>✅ Directory exists: $dir</p>";
        
        if (is_writable($dir)) {
            echo "<p class='success'>✅ Directory is writable: $dir</p>";
        } else {
            echo "<p class='warning'>⚠️ Directory is not writable: $dir</p>";
        }
        
        // List files in directory
        $files = scandir($dir);
        $file_count = count($files) - 2; // Subtract . and ..
        echo "<p class='info'>Files in $dir: $file_count</p>";
        
        if ($file_count > 0) {
            echo "<table>";
            echo "<tr><th>File</th><th>Size</th><th>Type</th></tr>";
            foreach ($files as $file) {
                if ($file != '.' && $file != '..') {
                    $file_path = $dir . '/' . $file;
                    $file_size = filesize($file_path);
                    $file_type = mime_content_type($file_path);
                    echo "<tr>";
                    echo "<td>$file</td>";
                    echo "<td>" . formatFileSize($file_size) . "</td>";
                    echo "<td>$file_type</td>";
                    echo "</tr>";
                }
            }
            echo "</table>";
        }
        break; // Use the first valid directory found
    }
}
echo "</div>";

// Test 4: Create sample attachment data
echo "<div class='test-section'>";
echo "<h3>4. Sample Data Creation</h3>";

try {
    // Check if we have any complaints
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM complaints");
    $complaint_count = $stmt->fetch()['count'];
    
    if ($complaint_count == 0) {
        echo "<p class='warning'>⚠️ No complaints found. Creating sample complaint...</p>";
        
        // Create a sample complaint
        $stmt = $pdo->prepare("
            INSERT INTO complaints (
                complaint_number, complainant_name, complainant_email, subject, 
                description, category, priority, status, location
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");
        $stmt->execute([
            'CCS-TEST-IMG-001',
            'Test User',
            'test@email.com',
            'Test Complaint with Image',
            'This is a test complaint to test image viewing functionality.',
            'other',
            'medium',
            'pending',
            'Test Location'
        ]);
        
        $complaint_id = $pdo->lastInsertId();
        echo "<p class='success'>✅ Sample complaint created with ID: $complaint_id</p>";
    } else {
        // Get the first complaint
        $stmt = $pdo->query("SELECT id FROM complaints LIMIT 1");
        $complaint_id = $stmt->fetch()['id'];
        echo "<p class='info'>ℹ️ Using existing complaint ID: $complaint_id</p>";
    }
    
    // Check if this complaint has attachments
    $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM complaint_attachments WHERE complaint_id = ?");
    $stmt->execute([$complaint_id]);
    $attachment_count = $stmt->fetch()['count'];
    
    if ($attachment_count == 0) {
        echo "<p class='warning'>⚠️ No attachments found for complaint. Creating sample attachment...</p>";
        
        // Create a sample image file
        $sample_image_path = '../assets/uploads/complaints/sample_image.jpg';
        $upload_dir = dirname($sample_image_path);
        
        if (!is_dir($upload_dir)) {
            mkdir($upload_dir, 0755, true);
        }
        
        // Create a simple test image (1x1 pixel JPEG)
        $image_data = base64_decode('/9j/4AAQSkZJRgABAQEAYABgAAD/2wBDAAEBAQEBAQEBAQEBAQEBAQEBAQEBAQEBAQEBAQEBAQEBAQEBAQEBAQEBAQEBAQEBAQEBAQEBAQEBAQEBAQEBAQH/2wBDAQEBAQEBAQEBAQEBAQEBAQEBAQEBAQEBAQEBAQEBAQEBAQEBAQEBAQEBAQEBAQEBAQEBAQEBAQEBAQEBAQEBAQH/wAARCAABAAEDASIAAhEBAxEB/8QAFQABAQAAAAAAAAAAAAAAAAAAAAv/xAAUEAEAAAAAAAAAAAAAAAAAAAAA/8QAFQEBAQAAAAAAAAAAAAAAAAAAAAX/xAAUEQEAAAAAAAAAAAAAAAAAAAAA/9oADAMBAAIRAxEAPwA/8A8A');
        file_put_contents($sample_image_path, $image_data);
        
        // Insert attachment record
        $stmt = $pdo->prepare("
            INSERT INTO complaint_attachments (
                complaint_id, file_name, file_path, file_type, file_size
            ) VALUES (?, ?, ?, ?, ?)
        ");
        $stmt->execute([
            $complaint_id,
            'sample_image.jpg',
            $sample_image_path,
            'image/jpeg',
            filesize($sample_image_path)
        ]);
        
        echo "<p class='success'>✅ Sample attachment created!</p>";
    } else {
        echo "<p class='info'>ℹ️ Complaint already has $attachment_count attachments</p>";
    }
    
} catch (Exception $e) {
    echo "<p class='error'>❌ Error creating sample data: " . $e->getMessage() . "</p>";
}
echo "</div>";

// Test 5: Test image viewing URLs
echo "<div class='test-section'>";
echo "<h3>5. Image Viewing Test</h3>";

try {
    // Get attachments for testing
    $stmt = $pdo->query("
        SELECT ca.*, c.complaint_number 
        FROM complaint_attachments ca
        JOIN complaints c ON ca.complaint_id = c.id
        LIMIT 5
    ");
    $attachments = $stmt->fetchAll();
    
    if (!empty($attachments)) {
        echo "<p class='success'>✅ Found " . count($attachments) . " attachments for testing</p>";
        
        echo "<table>";
        echo "<tr><th>Complaint</th><th>File Name</th><th>File Path</th><th>File Size</th><th>Actions</th></tr>";
        
        foreach ($attachments as $attachment) {
            $file_extension = strtolower(pathinfo($attachment['file_name'], PATHINFO_EXTENSION));
            $is_image = in_array($file_extension, ['jpg', 'jpeg', 'png', 'gif']);
            
            echo "<tr>";
            echo "<td>{$attachment['complaint_number']}</td>";
            echo "<td>{$attachment['file_name']}</td>";
            echo "<td>{$attachment['file_path']}</td>";
            echo "<td>" . formatFileSize($attachment['file_size']) . "</td>";
            echo "<td>";
            
            if ($is_image) {
                echo "<a href='view_image.php?id={$attachment['id']}' target='_blank' class='btn'>View</a> ";
                echo "<a href='view_image.php?id={$attachment['id']}&download=1' class='btn'>Download</a>";
            } else {
                echo "<a href='view_image.php?id={$attachment['id']}' class='btn'>Download</a>";
            }
            
            echo "</td>";
            echo "</tr>";
        }
        echo "</table>";
        
        // Test complaint details page
        $first_complaint_id = $attachments[0]['complaint_id'];
        echo "<p><a href='complaint_details.php?id=$first_complaint_id' class='btn'>📋 View Complaint Details</a></p>";
        
    } else {
        echo "<p class='warning'>⚠️ No attachments found to test</p>";
    }
    
} catch (Exception $e) {
    echo "<p class='error'>❌ Error testing attachments: " . $e->getMessage() . "</p>";
}
echo "</div>";

echo "<div class='test-section'>";
echo "<h3>🎯 Test Complete!</h3>";
echo "<p><strong>Image viewing functionality should now be working.</strong></p>";
echo "<p><strong>Next Steps:</strong></p>";
echo "<p><a href='complaints.php' class='btn'>📋 Go to Complaints Page</a></p>";
echo "<p><a href='dashboard.php' class='btn'>⚙️ Go to Admin Dashboard</a></p>";
echo "</div>";

// Helper function for file size formatting
if (!function_exists('formatFileSize')) {
    function formatFileSize($bytes) {
        if ($bytes >= 1073741824) {
            return number_format($bytes / 1073741824, 2) . ' GB';
        } elseif ($bytes >= 1048576) {
            return number_format($bytes / 1048576, 2) . ' MB';
        } elseif ($bytes >= 1024) {
            return number_format($bytes / 1024, 2) . ' KB';
        } else {
            return $bytes . ' bytes';
        }
    }
}

?>
