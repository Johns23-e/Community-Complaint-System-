<?php
/**
 * Quick Export Test
 * Tests if the export files work correctly
 */

echo "<h2>🔧 Quick Export Test</h2>";
echo "<style>
    body { font-family: Arial, sans-serif; margin: 20px; }
    .test-section { background: #f8f9fa; padding: 15px; margin: 10px 0; border-radius: 5px; }
    .success { color: green; font-weight: bold; }
    .error { color: red; font-weight: bold; }
    .info { color: blue; }
    .btn { background: #3a5a40; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px; margin: 5px; display: inline-block; }
</style>";

// Test 1: Check if files exist
echo "<div class='test-section'>";
echo "<h3>1. File Existence Check</h3>";

$files_to_check = [
    '../includes/db_connect.php' => 'Database Connection',
    '../includes/functions.php' => 'Functions File',
    'export_excel.php' => 'Excel Export',
    'export_csv.php' => 'CSV Export'
];

foreach ($files_to_check as $file => $description) {
    if (file_exists($file)) {
        echo "<p class='success'>✅ $description exists</p>";
    } else {
        echo "<p class='error'>❌ $description missing: $file</p>";
    }
}
echo "</div>";

// Test 2: Check include paths
echo "<div class='test-section'>";
echo "<h3>2. Include Path Test</h3>";

try {
    // Test if we can include the files
    if (file_exists('../includes/db_connect.php')) {
        include '../includes/db_connect.php';
        echo "<p class='success'>✅ Database connection file included successfully</p>";
        
        // Test database connection
        if (isset($pdo)) {
            $stmt = $pdo->query("SELECT COUNT(*) as count FROM complaints");
            $count = $stmt->fetch()['count'];
            echo "<p class='success'>✅ Database connection working - $count complaints found</p>";
        }
    }
    
    if (file_exists('../includes/functions.php')) {
        include '../includes/functions.php';
        echo "<p class='success'>✅ Functions file included successfully</p>";
        
        // Test if functions are available
        if (function_exists('isLoggedIn')) {
            echo "<p class='success'>✅ isLoggedIn() function available</p>";
        } else {
            echo "<p class='error'>❌ isLoggedIn() function not found</p>";
        }
    }
    
} catch (Exception $e) {
    echo "<p class='error'>❌ Include error: " . $e->getMessage() . "</p>";
}
echo "</div>";

// Test 3: Export URL Test
echo "<div class='test-section'>";
echo "<h3>3. Export URL Test</h3>";

$start_date = date('Y-m-01');
$end_date = date('Y-m-d');

echo "<p class='info'>Test these URLs:</p>";
echo "<p><a href='export_excel.php?start_date=$start_date&end_date=$end_date' class='btn' target='_blank'>📊 Test Excel Export</a></p>";
echo "<p><a href='export_csv.php?start_date=$start_date&end_date=$end_date' class='btn' target='_blank'>📄 Test CSV Export</a></p>";
echo "</div>";

echo "<div class='test-section'>";
echo "<h3>🎯 Test Complete!</h3>";
echo "<p><strong>If all files exist and include paths are correct, your exports should work now.</strong></p>";
echo "<p><a href='reports.php' class='btn'>📊 Go to Reports Page</a></p>";
echo "</div>";

?>
