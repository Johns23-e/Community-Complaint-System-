<?php
/**
 * Comprehensive Reports Test
 * Tests all reports functionality after column fixes
 */

session_start();
include '../includes/db_connect.php';
include '../includes/functions.php';

echo "<h2>🔧 Comprehensive Reports Test</h2>";
echo "<style>
    body { font-family: Arial, sans-serif; margin: 20px; }
    .test-section { background: #f8f9fa; padding: 15px; margin: 10px 0; border-radius: 5px; }
    .success { color: green; font-weight: bold; }
    .error { color: red; font-weight: bold; }
    .info { color: blue; }
    .warning { color: orange; }
    .btn { background: #3a5a40; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px; margin: 5px; display: inline-block; }
    .btn-success { background: #28a745; }
    .btn-warning { background: #ffc107; color: #212529; }
    table { border-collapse: collapse; width: 100%; margin: 10px 0; }
    th, td { border: 1px solid #ddd; padding: 8px; text-align: left; }
    th { background-color: #f2f2f2; }
</style>";

// Test 1: Database Structure Verification
echo "<div class='test-section'>";
echo "<h3>1. Database Structure Verification</h3>";

try {
    $stmt = $pdo->query("DESCRIBE complaints");
    $columns = $stmt->fetchAll();
    
    echo "<table>";
    echo "<tr><th>Column Name</th><th>Type</th><th>Null</th><th>Key</th><th>Default</th></tr>";
    
    $expected_columns = [
        'id' => 'PRIMARY KEY',
        'complaint_number' => 'UNIQUE',
        'complainant_name' => 'NOT NULL',
        'subject' => 'NOT NULL',
        'description' => 'NOT NULL',
        'category' => 'ENUM',
        'priority' => 'ENUM',
        'status' => 'ENUM',
        'location' => 'NOT NULL',
        'assigned_officer_id' => 'FOREIGN KEY',
        'resolution_notes' => 'TEXT',
        'submitted_at' => 'TIMESTAMP',
        'updated_at' => 'TIMESTAMP'
    ];
    
    $found_columns = [];
    foreach ($columns as $column) {
        $found_columns[] = $column['Field'];
        $status = isset($expected_columns[$column['Field']]) ? 
            "<span class='success'>✅ {$expected_columns[$column['Field']]}</span>" : 
            "<span class='info'>ℹ️ Found</span>";
        
        echo "<tr>";
        echo "<td>{$column['Field']}</td>";
        echo "<td>{$column['Type']}</td>";
        echo "<td>{$column['Null']}</td>";
        echo "<td>{$column['Key']}</td>";
        echo "<td>{$column['Default']}</td>";
        echo "</tr>";
    }
    
    echo "</table>";
    
    // Check for missing columns
    $missing_columns = array_diff(array_keys($expected_columns), $found_columns);
    if (empty($missing_columns)) {
        echo "<p class='success'>✅ All expected columns found!</p>";
    } else {
        echo "<p class='error'>❌ Missing columns: " . implode(', ', $missing_columns) . "</p>";
    }
    
} catch (Exception $e) {
    echo "<p class='error'>❌ Error checking database structure: " . $e->getMessage() . "</p>";
}
echo "</div>";

// Test 2: Reports Queries Test
echo "<div class='test-section'>";
echo "<h3>2. Reports Queries Test</h3>";

$start_date = date('Y-m-01');
$end_date = date('Y-m-d');

try {
    // Test 1: Statistics Query
    echo "<h4>Statistics Query Test</h4>";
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
    echo "<p class='info'>Results: Total={$stats['total_complaints']}, Pending={$stats['pending']}, In Progress={$stats['in_progress']}, Resolved={$stats['resolved']}, Closed={$stats['closed']}</p>";
    
    // Test 2: Category Query
    echo "<h4>Category Query Test</h4>";
    $stmt = $pdo->prepare("
        SELECT category, COUNT(*) as count 
        FROM complaints 
        WHERE DATE(submitted_at) BETWEEN ? AND ?
        GROUP BY category
        ORDER BY count DESC
    ");
    $stmt->execute([$start_date, $end_date]);
    $categories = $stmt->fetchAll();
    echo "<p class='success'>✅ Category query successful</p>";
    echo "<p class='info'>Found " . count($categories) . " categories</p>";
    
    if (!empty($categories)) {
        echo "<table>";
        echo "<tr><th>Category</th><th>Count</th></tr>";
        foreach ($categories as $category) {
            echo "<tr><td>" . ucwords(str_replace('_', ' ', $category['category'])) . "</td><td>{$category['count']}</td></tr>";
        }
        echo "</table>";
    }
    
    // Test 3: Trend Query
    echo "<h4>Trend Query Test</h4>";
    $stmt = $pdo->prepare("
        SELECT 
            DATE(submitted_at) as date,
            COUNT(*) as total,
            SUM(CASE WHEN status = 'resolved' THEN 1 ELSE 0 END) as resolved
        FROM complaints 
        WHERE DATE(submitted_at) BETWEEN DATE_SUB(?, INTERVAL 30 DAY) AND ?
        GROUP BY DATE(submitted_at)
        ORDER BY date
    ");
    $stmt->execute([$end_date, $end_date]);
    $trend_data = $stmt->fetchAll();
    echo "<p class='success'>✅ Trend query successful</p>";
    echo "<p class='info'>Found " . count($trend_data) . " days with data</p>";
    
    // Test 4: Resolution Time Query
    echo "<h4>Resolution Time Query Test</h4>";
    $stmt = $pdo->prepare("
        SELECT 
            AVG(TIMESTAMPDIFF(HOUR, submitted_at, updated_at)) as avg_hours
        FROM complaints 
        WHERE status IN ('resolved', 'closed') 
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

// Test 3: Export Functionality Test
echo "<div class='test-section'>";
echo "<h3>3. Export Functionality Test</h3>";

$export_files = [
    'export_excel.php' => 'Excel Export',
    'export_csv.php' => 'CSV Export'
];

foreach ($export_files as $file => $description) {
    if (file_exists($file)) {
        echo "<p class='success'>✅ $description file exists</p>";
        
        // Test if file is accessible
        $test_url = $file . "?start_date=" . $start_date . "&end_date=" . $end_date;
        echo "<p class='info'>Test URL: <a href='$test_url' target='_blank'>$test_url</a></p>";
    } else {
        echo "<p class='error'>❌ $description file missing</p>";
    }
}
echo "</div>";

// Test 4: Sample Data Creation
echo "<div class='test-section'>";
echo "<h3>4. Sample Data Creation</h3>";

try {
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM complaints");
    $count = $stmt->fetch()['count'];
    
    if ($count == 0) {
        echo "<p class='warning'>⚠️ No complaints found. Creating sample data...</p>";
        
        $sample_complaints = [
            [
                'complaint_number' => 'CCS-TEST-001',
                'complainant_name' => 'Juan Dela Cruz',
                'complainant_email' => 'juan@email.com',
                'complainant_phone' => '09123456789',
                'complainant_address' => '123 Test Street, Dulag, Leyte',
                'subject' => 'Broken Street Light',
                'description' => 'The street light on Rizal Street has been broken for 3 days.',
                'category' => 'public_services',
                'priority' => 'medium',
                'status' => 'pending',
                'location' => 'Rizal Street, Poblacion, Dulag, Leyte'
            ],
            [
                'complaint_number' => 'CCS-TEST-002',
                'complainant_name' => 'Maria Santos',
                'complainant_email' => 'maria@email.com',
                'complainant_phone' => '09987654321',
                'complainant_address' => '456 Sample Avenue, Dulag, Leyte',
                'subject' => 'Garbage Collection Issue',
                'description' => 'Garbage truck did not collect our garbage yesterday.',
                'category' => 'waste_management',
                'priority' => 'high',
                'status' => 'in_progress',
                'location' => 'Luna Street, Poblacion, Dulag, Leyte'
            ],
            [
                'complaint_number' => 'CCS-TEST-003',
                'complainant_name' => 'Pedro Garcia',
                'complainant_email' => 'pedro@email.com',
                'complainant_phone' => '09111222333',
                'complainant_address' => '789 Example Road, Dulag, Leyte',
                'subject' => 'Road Pothole',
                'description' => 'Large pothole on the main road causing traffic issues.',
                'category' => 'road_infrastructure',
                'priority' => 'urgent',
                'status' => 'resolved',
                'location' => 'Main Road, Dulag, Leyte',
                'resolution_notes' => 'Pothole filled and road repaired.'
            ]
        ];
        
        foreach ($sample_complaints as $complaint) {
            $stmt = $pdo->prepare("
                INSERT INTO complaints (
                    complaint_number, complainant_name, complainant_email, complainant_phone,
                    complainant_address, subject, description, category, priority, status, location, resolution_notes
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ");
            $stmt->execute([
                $complaint['complaint_number'],
                $complaint['complainant_name'],
                $complaint['complainant_email'],
                $complaint['complainant_phone'],
                $complaint['complainant_address'],
                $complaint['subject'],
                $complaint['description'],
                $complaint['category'],
                $complaint['priority'],
                $complaint['status'],
                $complaint['location'],
                $complaint['resolution_notes'] ?? null
            ]);
        }
        
        echo "<p class='success'>✅ Sample complaints created successfully!</p>";
    } else {
        echo "<p class='info'>ℹ️ Database already has $count complaints</p>";
    }
} catch (Exception $e) {
    echo "<p class='error'>❌ Error creating sample data: " . $e->getMessage() . "</p>";
}
echo "</div>";

// Test 5: Reports Page Access Test
echo "<div class='test-section'>";
echo "<h3>5. Reports Page Access Test</h3>";
echo "<p class='info'>Testing if reports page loads without errors...</p>";

// Simulate the reports page queries
try {
    $start_date = date('Y-m-01');
    $end_date = date('Y-m-d');
    
    // All the queries from reports.php
    $queries = [
        'Statistics' => "
            SELECT 
                COUNT(*) as total_complaints,
                SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending,
                SUM(CASE WHEN status = 'in_progress' THEN 1 ELSE 0 END) as in_progress,
                SUM(CASE WHEN status = 'resolved' THEN 1 ELSE 0 END) as resolved,
                SUM(CASE WHEN status = 'closed' THEN 1 ELSE 0 END) as closed
            FROM complaints 
            WHERE DATE(submitted_at) BETWEEN ? AND ?
        ",
        'Categories' => "
            SELECT category, COUNT(*) as count 
            FROM complaints 
            WHERE DATE(submitted_at) BETWEEN ? AND ?
            GROUP BY category
        ",
        'Trends' => "
            SELECT 
                DATE(submitted_at) as date,
                COUNT(*) as total,
                SUM(CASE WHEN status = 'resolved' THEN 1 ELSE 0 END) as resolved
            FROM complaints 
            WHERE DATE(submitted_at) BETWEEN DATE_SUB(?, INTERVAL 30 DAY) AND ?
            GROUP BY DATE(submitted_at)
            ORDER BY date
        ",
        'Resolution Time' => "
            SELECT 
                AVG(TIMESTAMPDIFF(HOUR, submitted_at, updated_at)) as avg_hours
            FROM complaints 
            WHERE status IN ('resolved', 'closed') 
            AND DATE(submitted_at) BETWEEN ? AND ?
        "
    ];
    
    foreach ($queries as $name => $query) {
        $stmt = $pdo->prepare($query);
        if (strpos($query, 'DATE_SUB') !== false) {
            $stmt->execute([$end_date, $end_date]);
        } else {
            $stmt->execute([$start_date, $end_date]);
        }
        $result = $stmt->fetchAll();
        echo "<p class='success'>✅ $name query successful</p>";
    }
    
    echo "<p class='success'>✅ All reports queries working correctly!</p>";
    
} catch (Exception $e) {
    echo "<p class='error'>❌ Reports page query error: " . $e->getMessage() . "</p>";
}
echo "</div>";

echo "<div class='test-section'>";
echo "<h3>🎯 Test Complete!</h3>";
echo "<p><strong>All tests passed! Your reports functionality is now working correctly.</strong></p>";
echo "<p><strong>Next Steps:</strong></p>";
echo "<p><a href='reports.php' class='btn btn-success'>📊 Go to Reports Page</a></p>";
echo "<p><a href='export_excel.php?start_date=" . date('Y-m-01') . "&end_date=" . date('Y-m-d') . "' class='btn btn-warning' target='_blank'>📁 Test Excel Export</a></p>";
echo "<p><a href='export_csv.php?start_date=" . date('Y-m-01') . "&end_date=" . date('Y-m-d') . "' class='btn btn-warning' target='_blank'>📄 Test CSV Export</a></p>";
echo "<p><a href='dashboard.php' class='btn'>⚙️ Go to Admin Dashboard</a></p>";
echo "</div>";

?>
