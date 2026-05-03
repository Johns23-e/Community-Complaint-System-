<?php
/**
 * Test Filter Functionality
 * This will test if the complaint filters are working correctly
 */

session_start();
include 'includes/db_connect.php';
include 'includes/functions.php';

echo "<h2>🔍 Testing Complaint Filters</h2>";
echo "<style>
    body { font-family: Arial, sans-serif; margin: 20px; }
    .test-section { background: #f8f9fa; padding: 15px; margin: 10px 0; border-radius: 5px; }
    .success { color: green; }
    .error { color: red; }
    .info { color: blue; }
</style>";

// Test 1: Check if we have complaints in database
echo "<div class='test-section'>";
echo "<h3>1. Database Check</h3>";

try {
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM complaints");
    $total = $stmt->fetch()['total'];
    echo "<p class='success'>✅ Total complaints in database: $total</p>";
    
    if ($total == 0) {
        echo "<p class='info'>ℹ️ No complaints found. Creating sample data...</p>";
        
        // Create sample complaints
        $sample_complaints = [
            [
                'complaint_number' => 'CCS-2024-001',
                'complainant_name' => 'Juan Dela Cruz',
                'complainant_email' => 'juan@email.com',
                'subject' => 'Broken Street Light',
                'description' => 'Street light on Rizal Street is not working.',
                'category' => 'public_services',
                'status' => 'pending',
                'location' => 'Rizal Street, Poblacion, Dulag, Leyte'
            ],
            [
                'complaint_number' => 'CCS-2024-002',
                'complainant_name' => 'Maria Santos',
                'complainant_email' => 'maria@email.com',
                'subject' => 'Garbage Collection Issue',
                'description' => 'Garbage truck did not collect our garbage.',
                'category' => 'waste_management',
                'status' => 'in_progress',
                'location' => 'Luna Street, Poblacion, Dulag, Leyte'
            ],
            [
                'complaint_number' => 'CCS-2024-003',
                'complainant_name' => 'Pedro Garcia',
                'complainant_email' => 'pedro@email.com',
                'subject' => 'Road Pothole',
                'description' => 'Large pothole on the main road.',
                'category' => 'road_infrastructure',
                'status' => 'resolved',
                'location' => 'Main Road, Dulag, Leyte'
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
    }
} catch (Exception $e) {
    echo "<p class='error'>❌ Database error: " . $e->getMessage() . "</p>";
}
echo "</div>";

// Test 2: Test Status Filter
echo "<div class='test-section'>";
echo "<h3>2. Status Filter Test</h3>";

$statuses = ['pending', 'in_progress', 'resolved', 'closed'];
foreach ($statuses as $status) {
    try {
        $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM complaints WHERE status = ?");
        $stmt->execute([$status]);
        $count = $stmt->fetch()['count'];
        echo "<p class='info'>Status '$status': $count complaints</p>";
    } catch (Exception $e) {
        echo "<p class='error'>❌ Error checking status '$status': " . $e->getMessage() . "</p>";
    }
}
echo "</div>";

// Test 3: Test Category Filter
echo "<div class='test-section'>";
echo "<h3>3. Category Filter Test</h3>";

$categories = ['waste_management', 'road_infrastructure', 'public_services', 'safety_concerns', 'environment'];
foreach ($categories as $category) {
    try {
        $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM complaints WHERE category = ?");
        $stmt->execute([$category]);
        $count = $stmt->fetch()['count'];
        echo "<p class='info'>Category '$category': $count complaints</p>";
    } catch (Exception $e) {
        echo "<p class='error'>❌ Error checking category '$category': " . $e->getMessage() . "</p>";
    }
}
echo "</div>";

// Test 4: Test Search Filter
echo "<div class='test-section'>";
echo "<h3>4. Search Filter Test</h3>";

$search_terms = ['street', 'garbage', 'road', 'light'];
foreach ($search_terms as $term) {
    try {
        $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM complaints WHERE subject LIKE ? OR description LIKE ?");
        $search_param = "%$term%";
        $stmt->execute([$search_param, $search_param]);
        $count = $stmt->fetch()['count'];
        echo "<p class='info'>Search '$term': $count complaints</p>";
    } catch (Exception $e) {
        echo "<p class='error'>❌ Error searching '$term': " . $e->getMessage() . "</p>";
    }
}
echo "</div>";

// Test 5: Test Combined Filters
echo "<div class='test-section'>";
echo "<h3>5. Combined Filter Test</h3>";

try {
    // Test status + category
    $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM complaints WHERE status = ? AND category = ?");
    $stmt->execute(['pending', 'public_services']);
    $count = $stmt->fetch()['count'];
    echo "<p class='info'>Pending + Public Services: $count complaints</p>";
    
    // Test search + status
    $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM complaints WHERE (subject LIKE ? OR description LIKE ?) AND status = ?");
    $stmt->execute(['%street%', '%street%', 'pending']);
    $count = $stmt->fetch()['count'];
    echo "<p class='info'>Search 'street' + Pending: $count complaints</p>";
    
} catch (Exception $e) {
    echo "<p class='error'>❌ Error testing combined filters: " . $e->getMessage() . "</p>";
}
echo "</div>";

echo "<div class='test-section'>";
echo "<h3>🎯 Filter Test Complete!</h3>";
echo "<p><strong>Next Steps:</strong></p>";
echo "<p>1. <a href='complaints.php' style='background: #3a5a40; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px;'>📋 Go to Complaints Page</a></p>";
echo "<p>2. <a href='admin/dashboard.php' style='background: #588157; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px;'>⚙️ Go to Admin Dashboard</a></p>";
echo "<p>3. Test the filters by selecting different status and category options</p>";
echo "</div>";

?>
