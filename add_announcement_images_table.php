<?php
/**
 * Add Announcement Images Table
 * Run this script once to add support for photo attachments on announcements.
 */

echo "<h2>🛠️ Adding Announcement Images Support</h2>";
echo "<style>
    body { font-family: Arial, sans-serif; margin: 20px; line-height: 1.6; }
    .success { color: green; font-weight: bold; }
    .error { color: red; font-weight: bold; }
    .info { color: #0d6efd; }
    code { background: #f8f9fa; padding: 2px 4px; border-radius: 3px; }
</style>";

try {
    // Connect to database (adjust credentials if needed)
    $pdo = new PDO("mysql:host=localhost;dbname=community_complaint_system", "root", "");
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    echo "<p class='success'>✅ Connected to database successfully.</p>";

    // Check if table already exists
    $stmt = $pdo->query("SHOW TABLES LIKE 'announcement_images'");
    $tableExists = $stmt->fetch();

    if ($tableExists) {
        echo "<p class='info'>ℹ️ Table <code>announcement_images</code> already exists. Skipping creation.</p>";
    } else {
        echo "<p class='info'>ℹ️ Creating <code>announcement_images</code> table...</p>";

        $pdo->exec("
            CREATE TABLE announcement_images (
                id INT PRIMARY KEY AUTO_INCREMENT,
                announcement_id INT NOT NULL,
                file_name VARCHAR(255) NOT NULL,
                file_path VARCHAR(500) NOT NULL,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY (announcement_id) REFERENCES announcements(id) ON DELETE CASCADE
            )
        ");

        $pdo->exec("CREATE INDEX idx_announcement_images_announcement ON announcement_images(announcement_id)");

        echo "<p class='success'>✅ Table created successfully.</p>";
    }

    // Ensure uploads directory exists
    $uploadDir = __DIR__ . '/assets/uploads/announcements';
    if (!is_dir($uploadDir)) {
        if (mkdir($uploadDir, 0755, true)) {
            echo "<p class='success'>✅ Created uploads directory: <code>assets/uploads/announcements</code></p>";
        } else {
            echo "<p class='error'>❌ Failed to create uploads directory. Please create it manually with write permissions.</p>";
        }
    } else {
        echo "<p class='info'>ℹ️ Uploads directory already exists: <code>assets/uploads/announcements</code></p>";
    }

    if (is_writable($uploadDir)) {
        echo "<p class='success'>✅ Uploads directory is writable.</p>";
    } else {
        echo "<p class='error'>❌ Uploads directory is not writable. Please adjust its permissions.</p>";
    }

    echo "<h3>🎉 Setup Complete!</h3>";
    echo "<p>You can now attach photos to announcements from the admin dashboard.</p>";
} catch (Exception $e) {
    echo "<p class='error'>❌ Error: " . htmlspecialchars($e->getMessage()) . "</p>";
}

?>

