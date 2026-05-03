<?php
/**
 * Test Reports Functionality
 * This will test if the reports page works correctly after fixes
 */

session_start();
include '../includes/db_connect.php';
include '../includes/functions.php';

echo "<h2>📊 Testing Reports Functionality</h2>";
echo "<style>
    body { font-family: Arial, sans-serif; margin: 20px; }
    .test-section { background: #f8f9fa; padding: 15px; margin: 10px 0; border-radius: 5px; }
    .success { color: green; }
    .error { color: red; }
    .info { color: blue; }
    .btn { background: #3a5a40; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px; margin: 5px; display: inline-block; }
</style>";

// Test 1: Check database connection
echo "<div class='test-section'>";
echo "<h3>1. Database Connection Test</h3>";
try {
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM complaints");
    $total = $stmt->fetch()['total'];
    echo "<p class='success'>✅ Database connection successful</p>";
    echo "<p class='info'>Total complaints in database: $total</p>";
} catch (Exception $e) {
    echo "<p class='error'>❌ Database error: " . $e->getMessage() . "</p>";
}
echo "</div>";

// Test 2: Check column names
echo "<div class='test-section'>";
echo "<h3>2. Column Name Verification</h3>";
try {
    $stmt = $pdo->query("DESCRIBE complaints");
    $columns = $stmt->fetchAll();
    
    $expected_columns = ['submitted_at', 'resolved_at', 'updated_at'];
    $found_columns = [];
    
    foreach ($columns as $column) {
        $found_columns[] = $column['Field'];
    }
    
    foreach ($expected_columns as $expected) {
        if (in_array($expected, $found_columns)) {
            echo "<p class='success'>✅ Column '$expected' exists</p>";
        } else {
            echo "<p class='error'>❌ Column '$expected' missing</p>";
        }
    }
} catch (Exception $e) {
    echo "<p class='error'>❌ Error checking columns: " . $e->getMessage() . "</p>";
}
echo "</div>";

// Test 3: Test reports queries
echo "<div class='test-section'>";
echo "<h3>3. Reports Query Test</h3>";

$start_date = date('Y-m-01');
$end_date = date('Y-m-d');

try {
    // Test statistics query
    $stmt = $pdo->prepare("
        SELECT 
            COUNT(*) as total_complaints,
            SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending,
            SUM(CASE WHEN status = 'in_progress' THEN 1 ELSE 0 END) as in_progress,
            SUM(CASE WHEN status = 'resolved' THEN 1 ELSE 0 END) as resolved,
            SUM(CASE WHEN status = 'closed' THEN 1 ELSE 0 END) as closed
        FROM complaints 
        WHERE DATE(submitted_at) BETWEEN ? AND ?
    ");
    $stmt->execute([$start_date, $end_date]);
    $stats = $stmt->fetch();
    echo "<p class='success'>✅ Statistics query successful</p>";
    echo "<p class='info'>Total: {$stats['total_complaints']}, Pending: {$stats['pending']}, Resolved: {$stats['resolved']}</p>";
    
    // Test category query
    $stmt = $pdo->prepare("
        SELECT category, COUNT(*) as count 
        FROM complaints 
        WHERE DATE(submitted_at) BETWEEN ? AND ?
        GROUP BY category
    ");
    $stmt->execute([$start_date, $end_date]);
    $categories = $stmt->fetchAll();
    echo "<p class='success'>✅ Category query successful</p>";
    echo "<p class='info'>Found " . count($categories) . " categories</p>";
    
    // Test resolution time query
    $stmt = $pdo->prepare("
        SELECT 
            AVG(TIMESTAMPDIFF(HOUR, submitted_at, resolved_at)) as avg_hours
        FROM complaints 
        WHERE status IN ('resolved', 'closed') 
        AND resolved_at IS NOT NULL
        AND DATE(submitted_at) BETWEEN ? AND ?
    ");
    $stmt->execute([$start_date, $end_date]);
    $avg_resolution = $stmt->fetch();
    echo "<p class='success'>✅ Resolution time query successful</p>";
    echo "<p class='info'>Average resolution time: " . ($avg_resolution['avg_hours'] ? round($avg_resolution['avg_hours']) : 0) . " hours</p>";
    
} catch (Exception $e) {
    echo "<p class='error'>❌ Query error: " . $e->getMessage() . "</p>";
}
echo "</div>";

// Test 4: Test export functionality
echo "<div class='test-section'>";
echo "<h3>4. Export Functionality Test</h3>";
echo "<p class='info'>Testing export file accessibility...</p>";

$export_files = ['export_excel.php', 'export_csv.php'];
foreach ($export_files as $file) {
    if (file_exists($file)) {
        echo "<p class='success'>✅ Export file '$file' exists</p>";
    } else {
        echo "<p class='error'>❌ Export file '$file' missing</p>";
    }
}
echo "</div>";

// Test 5: Sample data creation
echo "<div class='test-section'>";
echo "<h3>5. Sample Data Creation</h3>";

try {
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM complaints");
    $count = $stmt->fetch()['count'];
    
    if ($count == 0) {
        echo "<p class='info'>Creating sample complaints for testing...</p>";
        
        $sample_complaints = [
            [
                'complaint_number' => 'CCS-TEST-001',
                'complainant_name' => 'Test User 1',
                'complainant_email' => 'test1@email.com',
                'subject' => 'Test Complaint 1',
                'description' => 'This is a test complaint for reports testing.',
                'category' => 'waste_management',
                'status' => 'pending',
                'location' => 'Test Location 1'
            ],
            [
                'complaint_number' => 'CCS-TEST-002',
                'complainant_name' => 'Test User 2',
                'complainant_email' => 'test2@email.com',
                'subject' => 'Test Complaint 2',
                'description' => 'This is another test complaint.',
                'category' => 'public_services',
                'status' => 'resolved',
                'location' => 'Test Location 2'
            ]
        ];
        
        foreach ($sample_complaints as $complaint) {
            $stmt = $pdo->prepare("
                INSERT INTO complaints (complaint_number, complainant_name, complainant_email, subject, description, category, status, location) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?)
            ");
            $stmt->execute([
                $complaint['complaint_number'],
                $complaint['complainant_name'],
                $complaint['complainant_email'],
                $complaint['subject'],
                $complaint['description'],
                $complaint['category'],
                $complaint['status'],
                $complaint['location']
            ]);
        }
        
        echo "<p class='success'>✅ Sample complaints created!</p>";
    } else {
        echo "<p class='info'>ℹ️ Database already has $count complaints</p>";
    }
} catch (Exception $e) {
    echo "<p class='error'>❌ Error creating sample data: " . $e->getMessage() . "</p>";
}
echo "</div>";

echo "<div class='test-section'>";
echo "<h3>🎯 Test Complete!</h3>";
echo "<p><strong>Next Steps:</strong></p>";
echo "<p><a href='reports.php' class='btn'>📊 Go to Reports Page</a></p>";
echo "<p><a href='dashboard.php' class='btn'>⚙️ Go to Admin Dashboard</a></p>";
echo "<p><a href='complaints.php' class='btn'>📋 Go to Complaints Page</a></p>";
echo "</div>";

?>
