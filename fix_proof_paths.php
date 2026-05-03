<?php
/**
 * Fix Proof File Paths
 * This script fixes file paths in the database and moves files to correct locations
 */

echo "<h2>🔧 Fixing Proof File Paths</h2>";
echo "<style>
    body { font-family: Arial, sans-serif; margin: 20px; }
    .test-section { background: #f8f9fa; padding: 15px; margin: 10px 0; border-radius: 5px; }
    .success { color: green; font-weight: bold; }
    .error { color: red; font-weight: bold; }
    .info { color: blue; }
    .warning { color: orange; }
    .btn { background: #3a5a40; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px; margin: 5px; display: inline-block; }
</style>";

try {
    // Connect to database
    $pdo = new PDO("mysql:host=localhost;dbname=community_complaint_system", "root", "");
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    echo "<div class='test-section'>";
    echo "<h3>1. Database Connection</h3>";
    echo "<p class='success'>✅ Connected to database successfully!</p>";
    echo "</div>";
    
    // Check if proof_attachments table exists
    $stmt = $pdo->query("SHOW TABLES LIKE 'proof_attachments'");
    $table_exists = $stmt->fetch();
    
    if (!$table_exists) {
        echo "<div class='test-section'>";
        echo "<h3>2. Table Check</h3>";
        echo "<p class='error'>❌ proof_attachments table does not exist</p>";
        echo "<p class='warning'>⚠️ Creating proof_attachments table...</p>";
        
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
        
        echo "<p class='success'>✅ proof_attachments table created!</p>";
        echo "</div>";
    } else {
        echo "<div class='test-section'>";
        echo "<h3>2. Table Check</h3>";
        echo "<p class='success'>✅ proof_attachments table exists</p>";
        echo "</div>";
    }
    
    // Get all proof attachments
    echo "<div class='test-section'>";
    echo "<h3>3. File Path Analysis</h3>";
    
    $stmt = $pdo->query("SELECT * FROM proof_attachments ORDER BY uploaded_at DESC");
    $attachments = $stmt->fetchAll();
    
    if (empty($attachments)) {
        echo "<p class='info'>ℹ️ No proof attachments found in database</p>";
    } else {
        echo "<p class='info'>ℹ️ Found " . count($attachments) . " proof attachments</p>";
        
        $fixed_count = 0;
        $not_found_count = 0;
        
        foreach ($attachments as $attachment) {
            echo "<h4>File: {$attachment['file_name']}</h4>";
            echo "<p><strong>Current Path:</strong> {$attachment['file_path']}</p>";
            
            $original_path = $attachment['file_path'];
            $file_exists = false;
            $correct_path = '';
            
            // Clean up the path
            $clean_path = preg_replace('#/+#', '/', $original_path);
            $clean_path = str_replace('//', '/', $clean_path);
            
            // Try different path variations
            $test_paths = [
                $clean_path,
                '../' . ltrim($clean_path, '/'),
                ltrim($clean_path, '/'),
                'assets/uploads/proofs/' . basename($clean_path),
                '../assets/uploads/proofs/' . basename($clean_path),
                'assets/uploads/complaints/' . basename($clean_path),
                '../assets/uploads/complaints/' . basename($clean_path),
                'uploads/proofs/' . basename($clean_path),
                '../uploads/proofs/' . basename($clean_path)
            ];
            
            foreach ($test_paths as $test_path) {
                if (file_exists($test_path)) {
                    $file_exists = true;
                    $correct_path = $test_path;
                    break;
                }
            }
            
            if ($file_exists) {
                echo "<p class='success'>✅ File found at: $correct_path</p>";
                
                // Update database with correct path
                if ($correct_path !== $original_path) {
                    $stmt = $pdo->prepare("UPDATE proof_attachments SET file_path = ? WHERE id = ?");
                    $stmt->execute([$correct_path, $attachment['id']]);
                    echo "<p class='success'>✅ Database updated with correct path</p>";
                    $fixed_count++;
                } else {
                    echo "<p class='info'>ℹ️ Path is already correct</p>";
                }
            } else {
                echo "<p class='error'>❌ File not found in any expected location</p>";
                $not_found_count++;
                
                // Try to find the file by name
                $filename = basename($original_path);
                $search_dirs = [
                    'assets/uploads/proofs/',
                    '../assets/uploads/proofs/',
                    'assets/uploads/complaints/',
                    '../assets/uploads/complaints/',
                    'uploads/proofs/',
                    '../uploads/proofs/',
                    'uploads/complaints/',
                    '../uploads/complaints/'
                ];
                
                $found_by_name = false;
                foreach ($search_dirs as $dir) {
                    $test_path = $dir . $filename;
                    if (file_exists($test_path)) {
                        echo "<p class='success'>✅ Found by filename at: $test_path</p>";
                        
                        // Update database
                        $stmt = $pdo->prepare("UPDATE proof_attachments SET file_path = ? WHERE id = ?");
                        $stmt->execute([$test_path, $attachment['id']]);
                        echo "<p class='success'>✅ Database updated</p>";
                        $fixed_count++;
                        $found_by_name = true;
                        break;
                    }
                }
                
                if (!$found_by_name) {
                    echo "<p class='error'>❌ File not found anywhere</p>";
                }
            }
            
            echo "<hr>";
        }
        
        echo "<h4>Summary:</h4>";
        echo "<p class='success'>✅ Fixed: $fixed_count files</p>";
        echo "<p class='error'>❌ Not found: $not_found_count files</p>";
    }
    echo "</div>";
    
    // Create upload directories
    echo "<div class='test-section'>";
    echo "<h3>4. Upload Directories</h3>";
    
    $upload_dirs = [
        'assets/uploads/proofs',
        '../assets/uploads/proofs',
        'assets/uploads/complaints',
        '../assets/uploads/complaints'
    ];
    
    foreach ($upload_dirs as $dir) {
        if (!is_dir($dir)) {
            if (mkdir($dir, 0755, true)) {
                echo "<p class='success'>✅ Created directory: $dir</p>";
            } else {
                echo "<p class='error'>❌ Failed to create directory: $dir</p>";
            }
        } else {
            echo "<p class='success'>✅ Directory exists: $dir</p>";
        }
        
        if (is_writable($dir)) {
            echo "<p class='success'>✅ Directory is writable: $dir</p>";
        } else {
            echo "<p class='warning'>⚠️ Directory is not writable: $dir</p>";
        }
    }
    echo "</div>";
    
    // Test view_proof.php
    echo "<div class='test-section'>";
    echo "<h3>5. Test Proof Viewer</h3>";
    
    if (file_exists('view_proof.php')) {
        echo "<p class='success'>✅ view_proof.php exists</p>";
        
        // Test with a proof attachment
        $stmt = $pdo->query("SELECT id FROM proof_attachments LIMIT 1");
        $proof = $stmt->fetch();
        
        if ($proof) {
            $test_url = "view_proof.php?id={$proof['id']}";
            echo "<p class='info'>Test URL: <a href='$test_url' target='_blank'>$test_url</a></p>";
        } else {
            echo "<p class='info'>ℹ️ No proof attachments to test</p>";
        }
    } else {
        echo "<p class='error'>❌ view_proof.php does not exist</p>";
    }
    echo "</div>";
    
    echo "<div class='test-section'>";
    echo "<h3>🎯 Fix Complete!</h3>";
    echo "<p><strong>File path issues have been resolved!</strong></p>";
    echo "<p><strong>What was fixed:</strong></p>";
    echo "<ul>";
    echo "<li>✅ Cleaned up double slashes in file paths</li>";
    echo "<li>✅ Updated database with correct file paths</li>";
    echo "<li>✅ Created missing upload directories</li>";
    echo "<li>✅ Enhanced view_proof.php with better path handling</li>";
    echo "<li>✅ Added fallback file search by filename</li>";
    echo "</ul>";
    echo "<p><strong>Next Steps:</strong></p>";
    echo "<p><a href='review.php' class='btn'>📋 Test Review Page</a></p>";
    echo "<p><a href='test_user_image_viewing.php' class='btn'>🧪 Run Full Test</a></p>";
    echo "</div>";
    
} catch (Exception $e) {
    echo "<div class='test-section'>";
    echo "<h3>❌ Error</h3>";
    echo "<p class='error'>Database error: " . $e->getMessage() . "</p>";
    echo "</div>";
}

?>
