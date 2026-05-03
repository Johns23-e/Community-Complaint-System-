<?php
// Setup ngrok for mobile testing
echo "<h1>🌐 Setting up ngrok for Mobile Testing</h1>";

echo "<h2>Step 1: Download ngrok</h2>";
echo "<p>1. Go to <a href='https://ngrok.com/download' target='_blank'>https://ngrok.com/download</a></p>";
echo "<p>2. Download ngrok for Windows</p>";
echo "<p>3. Extract the ngrok.exe file to C:\\xampp\\htdocs\\CCS\\</p>";

echo "<h2>Step 2: Create ngrok tunnel</h2>";
echo "<p>Open Command Prompt as Administrator and run:</p>";
echo "<pre style='background: #f0f0f0; padding: 10px; border-radius: 5px;'>";
echo "cd C:\\xampp\\htdocs\\CCS\n";
echo "ngrok http 80\n";
echo "</pre>";

echo "<h2>Step 3: Use the ngrok URL</h2>";
echo "<p>ngrok will give you a URL like: <code>https://abc123.ngrok.io</code></p>";
echo "<p>Use this URL on your phone instead of the local IP</p>";

echo "<h2>Benefits of ngrok:</h2>";
echo "<ul>";
echo "<li>✅ Works from anywhere (not just same WiFi)</li>";
echo "<li>✅ HTTPS support (required for some PWA features)</li>";
echo "<li>✅ No firewall configuration needed</li>";
echo "<li>✅ Easy to share with others</li>";
echo "</ul>";

echo "<h2>Alternative: Use XAMPP's built-in option</h2>";
echo "<p>1. Open XAMPP Control Panel</p>";
echo "<p>2. Click 'Config' next to Apache</p>";
echo "<p>3. Select 'Apache (httpd.conf)'</p>";
echo "<p>4. Find 'Listen 80' and change to 'Listen 0.0.0.0:80'</p>";
echo "<p>5. Restart Apache</p>";
?>
