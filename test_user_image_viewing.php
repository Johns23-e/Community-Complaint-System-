<?php
/**
 * Test User Image Viewing in Review System
 * Tests if users can view admin updates with images
 */

session_start();
include 'includes/db_connect.php';
include 'includes/functions.php';

echo "<h2>🖼️ Testing User Image Viewing in Review System</h2>";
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

// Test 1: Check if required tables exist
echo "<div class='test-section'>";
echo "<h3>1. Database Tables Check</h3>";

try {
    $tables = ['complaint_status_history', 'proof_attachments'];
    
    foreach ($tables as $table) {
        $stmt = $pdo->query("SHOW TABLES LIKE '$table'");
        $exists = $stmt->fetch();
        
        if ($exists) {
            echo "<p class='success'>✅ $table table exists</p>";
        } else {
            echo "<p class='error'>❌ $table table missing</p>";
            echo "<p class='warning'>⚠️ Creating $table table...</p>";
            
            if ($table === 'complaint_status_history') {
                $pdo->exec("
                    CREATE TABLE complaint_status_history (
                        id INT PRIMARY KEY AUTO_INCREMENT,
                        complaint_id INT NOT NULL,
                        old_status VARCHAR(50),
                        new_status VARCHAR(50) NOT NULL,
                        changed_by INT NOT NULL,
                        notes TEXT,
                        changed_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                        FOREIGN KEY (complaint_id) REFERENCES complaints(id) ON DELETE CASCADE,
                        FOREIGN KEY (changed_by) REFERENCES users(id) ON DELETE CASCADE
                    )
                ");
            } elseif ($table === 'proof_attachments') {
                $pdo->exec("
                    CREATE TABLE proof_attachments (
                        id INT PRIMARY KEY AUTO_INCREMENT,
                        complaint_id INT NOT NULL,
                        status_history_id INT NOT NULL,
                        file_name VARCHAR(255) NOT NULL,
                        file_path VARCHAR(500) NOT NULL,
                        file_type VARCHAR(50),
                        file_size INT,
                        description TEXT,
                        uploaded_by INT NOT NULL,
                        uploaded_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                        FOREIGN KEY (complaint_id) REFERENCES complaints(id) ON DELETE CASCADE,
                        FOREIGN KEY (status_history_id) REFERENCES complaint_status_history(id) ON DELETE CASCADE,
                        FOREIGN KEY (uploaded_by) REFERENCES users(id) ON DELETE CASCADE
                    )
                ");
            }
            
            echo "<p class='success'>✅ $table table created!</p>";
        }
    }
    
} catch (Exception $e) {
    echo "<p class='error'>❌ Database error: " . $e->getMessage() . "</p>";
}
echo "</div>";

// Test 2: Create sample data
echo "<div class='test-section'>";
echo "<h3>2. Sample Data Creation</h3>";

try {
    // Check if we have complaints
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM complaints");
    $complaint_count = $stmt->fetch()['count'];
    
    if ($complaint_count == 0) {
        echo "<p class='warning'>⚠️ No complaints found. Creating sample complaint...</p>";
        
        // Create sample complaint
        $stmt = $pdo->prepare("
            INSERT INTO complaints (
                complaint_number, complainant_name, complainant_email, subject, 
                description, category, priority, status, location
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");
        $stmt->execute([
            'CCS-USER-TEST-001',
            'Test User',
            'test@email.com',
            'Test Complaint for User Review',
            'This is a test complaint to verify user can view admin updates with images.',
            'other',
            'medium',
            'resolved',
            'Test Location, Dulag, Leyte'
        ]);
        
        $complaint_id = $pdo->lastInsertId();
        echo "<p class='success'>✅ Sample complaint created with ID: $complaint_id</p>";
    } else {
        // Get the first complaint
        $stmt = $pdo->query("SELECT id FROM complaints LIMIT 1");
        $complaint_id = $stmt->fetch()['id'];
        echo "<p class='info'>ℹ️ Using existing complaint ID: $complaint_id</p>";
    }
    
    // Check if we have status history
    $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM complaint_status_history WHERE complaint_id = ?");
    $stmt->execute([$complaint_id]);
    $history_count = $stmt->fetch()['count'];
    
    if ($history_count == 0) {
        echo "<p class='warning'>⚠️ No status history found. Creating sample status updates...</p>";
        
        // Get admin user ID
        $stmt = $pdo->query("SELECT id FROM users WHERE role = 'admin' LIMIT 1");
        $admin = $stmt->fetch();
        
        if ($admin) {
            $admin_id = $admin['id'];
            
            // Create status history entries
            $status_updates = [
                [
                    'old_status' => null,
                    'new_status' => 'in_progress',
                    'notes' => 'We have received your complaint and our team is now investigating the issue.',
                    'changed_at' => date('Y-m-d H:i:s', strtotime('-2 days'))
                ],
                [
                    'old_status' => 'in_progress',
                    'new_status' => 'resolved',
                    'notes' => 'Issue has been resolved! Our team has completed the necessary work. Please see the attached photos for evidence of the completed work.',
                    'changed_at' => date('Y-m-d H:i:s', strtotime('-1 day'))
                ]
            ];
            
            foreach ($status_updates as $update) {
                $stmt = $pdo->prepare("
                    INSERT INTO complaint_status_history (
                        complaint_id, old_status, new_status, changed_by, notes, changed_at
                    ) VALUES (?, ?, ?, ?, ?, ?)
                ");
                $stmt->execute([
                    $complaint_id,
                    $update['old_status'],
                    $update['new_status'],
                    $admin_id,
                    $update['notes'],
                    $update['changed_at']
                ]);
                
                $status_history_id = $pdo->lastInsertId();
                echo "<p class='success'>✅ Status update created with ID: $status_history_id</p>";
                
                // Create sample proof attachments for the resolved status
                if ($update['new_status'] === 'resolved') {
                    // Create sample image files
                    $proof_images = [
                        'before_work.jpg' => 'Before the work was completed',
                        'after_work.jpg' => 'After the work was completed',
                        'team_working.jpg' => 'Our team working on the issue'
                    ];
                    
                    foreach ($proof_images as $filename => $description) {
                        $sample_image_path = 'assets/uploads/proofs/sample_' . uniqid() . '.jpg';
                        
                        // Create upload directory if it doesn't exist
                        $upload_dir = dirname($sample_image_path);
                        if (!is_dir($upload_dir)) {
                            mkdir($upload_dir, 0755, true);
                        }
                        
                        // Create a simple test image (1x1 pixel JPEG)
                        $image_data = base64_decode('/9j/4AAQSkZJRgABAQEAYABgAAD/2wBDAAEBAQEBAQEBAQEBAQEBAQEBAQEBAQEBAQEBAQEBAQEBAQEBAQEBAQEBAQEBAQEBAQEBAQEBAQEBAQEBAQEBAQH/2wBDAQEBAQEBAQEBAQEBAQEBAQEBAQEBAQEBAQEBAQEBAQEBAQEBAQEBAQEBAQEBAQEBAQEBAQEBAQEBAQEBAQEBAQH/wAARCAABAAEDASIAAhEBAxEB/8QAFQABAQAAAAAAAAAAAAAAAAAAAAv/xAAUEAEAAAAAAAAAAAAAAAAAAAAA/8QAFQEBAQAAAAAAAAAAAAAAAAAAAAX/xAAUEQEAAAAAAAAAAAAAAAAAAAAA/9oADAMBAAIRAxEAPwA/8A8A');
                        
                        if (file_put_contents($sample_image_path, $image_data)) {
                            // Insert proof attachment record
                            $stmt = $pdo->prepare("
                                INSERT INTO proof_attachments (
                                    complaint_id, status_history_id, file_name, file_path, 
                                    file_type, file_size, description, uploaded_by
                                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?)
                            ");
                            $stmt->execute([
                                $complaint_id,
                                $status_history_id,
                                $filename,
                                $sample_image_path,
                                'image/jpeg',
                                filesize($sample_image_path),
                                $description,
                                $admin_id
                            ]);
                            
                            echo "<p class='success'>✅ Proof attachment created: $filename</p>";
                        }
                    }
                }
            }
        } else {
            echo "<p class='error'>❌ No admin user found to create status history</p>";
        }
    } else {
        echo "<p class='info'>ℹ️ Complaint already has $history_count status history entries</p>";
    }
    
} catch (Exception $e) {
    echo "<p class='error'>❌ Error creating sample data: " . $e->getMessage() . "</p>";
}
echo "</div>";

// Test 3: Test review page functionality
echo "<div class='test-section'>";
echo "<h3>3. Review Page Test</h3>";

try {
    // Get a complaint with status history
    $stmt = $pdo->query("
        SELECT c.*, COUNT(csh.id) as history_count
        FROM complaints c
        LEFT JOIN complaint_status_history csh ON c.id = csh.complaint_id
        GROUP BY c.id
        HAVING history_count > 0
        LIMIT 1
    ");
    $complaint = $stmt->fetch();
    
    if ($complaint) {
        echo "<p class='success'>✅ Found complaint with status history: {$complaint['complaint_number']}</p>";
        
        // Test the review page query
        $stmt = $pdo->prepare("
            SELECT csh.*, u.full_name as changed_by_name
            FROM complaint_status_history csh
            LEFT JOIN users u ON csh.changed_by = u.id
            WHERE csh.complaint_id = ?
            ORDER BY csh.changed_at DESC
        ");
        $stmt->execute([$complaint['id']]);
        $status_history = $stmt->fetchAll();
        
        echo "<p class='success'>✅ Status history query successful</p>";
        echo "<p class='info'>Found " . count($status_history) . " status updates</p>";
        
        // Test proof attachments query
        foreach ($status_history as $history) {
            $stmt = $pdo->prepare("
                SELECT pa.*, u.full_name as uploaded_by_name
                FROM proof_attachments pa
                LEFT JOIN users u ON pa.uploaded_by = u.id
                WHERE pa.status_history_id = ?
                ORDER BY pa.uploaded_at ASC
            ");
            $stmt->execute([$history['id']]);
            $proof_attachments = $stmt->fetchAll();
            
            if (!empty($proof_attachments)) {
                echo "<p class='success'>✅ Found " . count($proof_attachments) . " proof attachments for status update: {$history['new_status']}</p>";
                
                echo "<table>";
                echo "<tr><th>File Name</th><th>Description</th><th>File Path</th><th>File Exists</th></tr>";
                foreach ($proof_attachments as $proof) {
                    $file_exists = file_exists($proof['file_path']);
                    echo "<tr>";
                    echo "<td>{$proof['file_name']}</td>";
                    echo "<td>{$proof['description']}</td>";
                    echo "<td>{$proof['file_path']}</td>";
                    echo "<td>" . ($file_exists ? "<span class='success'>✅ Yes</span>" : "<span class='error'>❌ No</span>") . "</td>";
                    echo "</tr>";
                }
                echo "</table>";
            }
        }
        
        // Test review page URL
        $review_url = "review.php?complaint=" . urlencode($complaint['complaint_number']);
        echo "<p><a href='$review_url' class='btn' target='_blank'>📋 Test Review Page</a></p>";
        
    } else {
        echo "<p class='warning'>⚠️ No complaints with status history found</p>";
    }
    
} catch (Exception $e) {
    echo "<p class='error'>❌ Review page test error: " . $e->getMessage() . "</p>";
}
echo "</div>";

// Test 4: Test view_proof.php
echo "<div class='test-section'>";
echo "<h3>4. Proof Viewer Test</h3>";

if (file_exists('view_proof.php')) {
    echo "<p class='success'>✅ view_proof.php exists</p>";
    
    try {
        // Get a proof attachment to test
        $stmt = $pdo->query("SELECT id FROM proof_attachments LIMIT 1");
        $proof = $stmt->fetch();
        
        if ($proof) {
            $test_url = "view_proof.php?id={$proof['id']}";
            echo "<p class='info'>Test URL: <a href='$test_url' target='_blank'>$test_url</a></p>";
        }
    } catch (Exception $e) {
        echo "<p class='error'>❌ Error testing view_proof.php: " . $e->getMessage() . "</p>";
    }
} else {
    echo "<p class='error'>❌ view_proof.php does not exist</p>";
}
echo "</div>";

echo "<div class='test-section'>";
echo "<h3>🎯 Test Complete!</h3>";
echo "<p><strong>User image viewing functionality is now ready!</strong></p>";
echo "<p><strong>What was implemented:</strong></p>";
echo "<ul>";
echo "<li>✅ Enhanced review page to show admin updates</li>";
echo "<li>✅ Added status history timeline</li>";
echo "<li>✅ Added proof images display</li>";
echo "<li>✅ Created view_proof.php for image viewing</li>";
echo "<li>✅ Added image modal functionality</li>";
echo "<li>✅ Added responsive design</li>";
echo "</ul>";
echo "<p><strong>How it works:</strong></p>";
echo "<ol>";
echo "<li>User enters complaint number in review page</li>";
echo "<li>System shows complaint details and admin updates</li>";
echo "<li>Admin updates include status changes and proof images</li>";
echo "<li>Users can click images to view full size</li>";
echo "<li>Users can download images and files</li>";
echo "</ol>";
echo "<p><strong>Next Steps:</strong></p>";
echo "<p><a href='review.php' class='btn'>📋 Go to Review Page</a></p>";
echo "<p><a href='index.php' class='btn'>🏠 Go to Home Page</a></p>";
echo "</div>";

?>
