<?php
// Test file to check announcement functionality
session_start();
include 'includes/db_connect.php';
include 'includes/functions.php';

echo "<h1>Announcement System Test</h1>";

// Test 1: Check if announcements table exists and has data
echo "<h2>Test 1: Database Connection and Table Check</h2>";
try {
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM announcements");
    $result = $stmt->fetch();
    echo "✅ Announcements table exists. Total announcements: " . $result['count'] . "<br>";
} catch (Exception $e) {
    echo "❌ Error: " . $e->getMessage() . "<br>";
}

// Test 2: Check if we can insert a test announcement
echo "<h2>Test 2: Insert Test Announcement</h2>";
try {
    $stmt = $pdo->prepare("
        INSERT INTO announcements (title, content, author_id, priority, is_published) 
        VALUES (?, ?, ?, ?, ?)
    ");
    $result = $stmt->execute([
        'Test Announcement - ' . date('Y-m-d H:i:s'),
        'This is a test announcement to verify the system is working correctly.',
        1, // Assuming admin user ID is 1
        'normal',
        1
    ]);
    
    if ($result) {
        echo "✅ Test announcement inserted successfully<br>";
    } else {
        echo "❌ Failed to insert test announcement<br>";
    }
} catch (Exception $e) {
    echo "❌ Error inserting test announcement: " . $e->getMessage() . "<br>";
}

// Test 3: Check if we can retrieve announcements
echo "<h2>Test 3: Retrieve Announcements</h2>";
try {
    $stmt = $pdo->query("
        SELECT a.*, u.full_name as author_name 
        FROM announcements a 
        LEFT JOIN users u ON a.author_id = u.id 
        WHERE a.is_published = 1 
        ORDER BY a.created_at DESC
        LIMIT 5
    ");
    $announcements = $stmt->fetchAll();
    
    echo "✅ Retrieved " . count($announcements) . " published announcements<br>";
    
    foreach ($announcements as $announcement) {
        echo "- " . htmlspecialchars($announcement['title']) . " by " . htmlspecialchars($announcement['author_name']) . "<br>";
    }
} catch (Exception $e) {
    echo "❌ Error retrieving announcements: " . $e->getMessage() . "<br>";
}

// Test 4: Check session variables
echo "<h2>Test 4: Session Check</h2>";
if (isset($_SESSION['user_id'])) {
    echo "✅ User ID in session: " . $_SESSION['user_id'] . "<br>";
} else {
    echo "⚠️ No user ID in session (this is normal for public access)<br>";
}

if (isset($_SESSION['user_role'])) {
    echo "✅ User role in session: " . $_SESSION['user_role'] . "<br>";
} else {
    echo "⚠️ No user role in session (this is normal for public access)<br>";
}

echo "<h2>Test Complete</h2>";
echo "<p><a href='announcements.php'>View Public Announcements Page</a></p>";
echo "<p><a href='admin/announcements.php'>View Admin Announcements Page</a></p>";
?>
