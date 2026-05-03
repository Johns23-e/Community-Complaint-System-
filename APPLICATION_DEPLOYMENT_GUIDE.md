# Community Complaint System - Application Deployment Guide

## 🚀 **Converting to a Standalone Application**

### **Option 1: Web Application (Recommended)**

#### **A. Local Development Setup**
```bash
# 1. Install XAMPP/WAMP/MAMP
# 2. Place your CCS folder in htdocs/www
# 3. Start Apache and MySQL services
# 4. Access via http://localhost/CCS
```

#### **B. Production Deployment**

**1. Shared Hosting (Easiest)**
```
Requirements:
- PHP 7.4+ support
- MySQL database
- File upload support
- Email functionality

Steps:
1. Upload all files via FTP/cPanel
2. Create MySQL database
3. Import database/community_db.sql
4. Update database connection in includes/db_connect.php
5. Set proper file permissions (755 for folders, 644 for files)
6. Configure email settings
```

**2. VPS/Cloud Server (Advanced)**
```bash
# Ubuntu/Debian Server Setup
sudo apt update
sudo apt install apache2 mysql-server php php-mysql php-curl php-gd php-mbstring
sudo systemctl start apache2
sudo systemctl start mysql

# Configure virtual host
sudo nano /etc/apache2/sites-available/ccs.conf
```

---

## 📱 **Option 2: Mobile Application**

### **A. Progressive Web App (PWA) - Easiest**

#### **1. Create Manifest File**
```json
{
  "name": "Dulag Community Complaint System",
  "short_name": "Dulag CCS",
  "description": "Community Complaint System for Dulag, Leyte",
  "start_url": "/",
  "display": "standalone",
  "background_color": "#3a5a40",
  "theme_color": "#3a5a40",
  "icons": [
    {
      "src": "assets/images/logo-192.png",
      "sizes": "192x192",
      "type": "image/png"
    },
    {
      "src": "assets/images/logo-512.png",
      "sizes": "512x512",
      "type": "image/png"
    }
  ]
}
```

#### **2. Add Service Worker**
```javascript
// sw.js
const CACHE_NAME = 'dulag-ccs-v1';
const urlsToCache = [
  '/',
  '/assets/css/style.css',
  '/assets/js/admin.js',
  '/includes/header.php',
  '/includes/footer.php'
];

self.addEventListener('install', function(event) {
  event.waitUntil(
    caches.open(CACHE_NAME)
      .then(function(cache) {
        return cache.addAll(urlsToCache);
      })
  );
});
```

#### **3. Register Service Worker**
```javascript
// Add to includes/header.php
if ('serviceWorker' in navigator) {
  navigator.serviceWorker.register('/sw.js');
}
```

### **B. Native Mobile App (Advanced)**

#### **1. Using Cordova/PhoneGap**
```bash
# Install Cordova
npm install -g cordova

# Create new project
cordova create dulag-ccs com.dulag.ccs "Dulag CCS"

# Add platforms
cordova platform add android
cordova platform add ios

# Add plugins
cordova plugin add cordova-plugin-geolocation
cordova plugin add cordova-plugin-camera
cordova plugin add cordova-plugin-file-transfer
```

#### **2. Using React Native**
```bash
# Install React Native
npx react-native init DulagCCS

# Install dependencies
npm install @react-navigation/native
npm install @react-navigation/stack
npm install react-native-geolocation-service
npm install react-native-image-picker
```

---

## 🖥️ **Option 3: Desktop Application**

### **A. Electron Application**

#### **1. Setup Electron**
```bash
# Install Electron
npm install -g electron

# Create package.json
{
  "name": "dulag-ccs",
  "version": "1.0.0",
  "main": "main.js",
  "scripts": {
    "start": "electron ."
  }
}
```

#### **2. Create main.js**
```javascript
const { app, BrowserWindow } = require('electron');
const path = require('path');

function createWindow() {
  const win = new BrowserWindow({
    width: 1200,
    height: 800,
    webPreferences: {
      nodeIntegration: true
    }
  });

  // Load your PHP application
  win.loadURL('http://localhost/CCS');
}

app.whenReady().then(createWindow);
```

### **B. Windows Application (Advanced)**

#### **1. Using PHP Desktop**
```bash
# Download PHP Desktop
# Extract and place your CCS files
# Configure phpdesktop.ini
# Create executable
```

---

## ☁️ **Option 4: Cloud Application**

### **A. Docker Container**

#### **1. Create Dockerfile**
```dockerfile
FROM php:7.4-apache

# Install extensions
RUN docker-php-ext-install pdo pdo_mysql

# Copy application files
COPY . /var/www/html/

# Set permissions
RUN chown -R www-data:www-data /var/www/html
RUN chmod -R 755 /var/www/html

# Expose port
EXPOSE 80
```

#### **2. Create docker-compose.yml**
```yaml
version: '3.8'
services:
  web:
    build: .
    ports:
      - "80:80"
    environment:
      - MYSQL_HOST=db
      - MYSQL_DATABASE=ccs_db
      - MYSQL_USER=ccs_user
      - MYSQL_PASSWORD=ccs_password
  
  db:
    image: mysql:8.0
    environment:
      - MYSQL_ROOT_PASSWORD=root_password
      - MYSQL_DATABASE=ccs_db
      - MYSQL_USER=ccs_user
      - MYSQL_PASSWORD=ccs_password
    volumes:
      - db_data:/var/lib/mysql

volumes:
  db_data:
```

#### **3. Deploy to Cloud**
```bash
# Build and run
docker-compose up -d

# Deploy to AWS/Azure/GCP
docker build -t dulag-ccs .
docker tag dulag-ccs:latest your-registry/dulag-ccs:latest
docker push your-registry/dulag-ccs:latest
```

---

## 📦 **Application Packaging**

### **A. Windows Executable**

#### **1. Using PHP Desktop**
```bash
# Download PHP Desktop from https://github.com/cztomczak/phpdesktop
# Extract to a folder
# Copy your CCS files to www/ directory
# Configure phpdesktop.ini
# Run phpdesktop.exe
```

#### **2. Using Electron + PHP**
```javascript
// main.js
const { app, BrowserWindow } = require('electron');
const { spawn } = require('child_process');

let phpProcess;

app.whenReady().then(() => {
  // Start PHP built-in server
  phpProcess = spawn('php', ['-S', 'localhost:8000', '-t', './CCS']);
  
  const win = new BrowserWindow({
    width: 1200,
    height: 800
  });
  
  win.loadURL('http://localhost:8000');
});
```

### **B. Linux Package**

#### **1. Create .deb Package**
```bash
# Create package structure
mkdir -p dulag-ccs/usr/share/dulag-ccs
mkdir -p dulag-ccs/usr/bin
mkdir -p dulag-ccs/DEBIAN

# Copy files
cp -r CCS/* dulag-ccs/usr/share/dulag-ccs/

# Create control file
cat > dulag-ccs/DEBIAN/control << EOF
Package: dulag-ccs
Version: 1.0.0
Section: web
Priority: optional
Architecture: all
Depends: apache2, mysql-server, php
Maintainer: Your Name <your.email@example.com>
Description: Community Complaint System for Dulag, Leyte
EOF

# Build package
dpkg-deb --build dulag-ccs
```

### **C. macOS Application**

#### **1. Create .app Bundle**
```bash
# Create app structure
mkdir -p "Dulag CCS.app/Contents/MacOS"
mkdir -p "Dulag CCS.app/Contents/Resources"

# Copy files
cp -r CCS/* "Dulag CCS.app/Contents/Resources/"

# Create Info.plist
cat > "Dulag CCS.app/Contents/Info.plist" << EOF
<?xml version="1.0" encoding="UTF-8"?>
<!DOCTYPE plist PUBLIC "-//Apple//DTD PLIST 1.0//EN" "http://www.apple.com/DTDs/PropertyList-1.0.dtd">
<plist version="1.0">
<dict>
    <key>CFBundleExecutable</key>
    <string>Dulag CCS</string>
    <key>CFBundleIdentifier</key>
    <string>com.dulag.ccs</string>
    <key>CFBundleName</key>
    <string>Dulag CCS</string>
    <key>CFBundleVersion</key>
    <string>1.0.0</string>
</dict>
</plist>
EOF
```

---

## 🔧 **Configuration Files**

### **A. Environment Configuration**
```php
// config/app.php
<?php
return [
    'app_name' => 'Dulag Community Complaint System',
    'app_version' => '1.0.0',
    'app_url' => 'http://localhost/CCS',
    'database' => [
        'host' => 'localhost',
        'name' => 'community_complaint_system',
        'user' => 'root',
        'pass' => ''
    ],
    'email' => [
        'smtp_host' => 'smtp.gmail.com',
        'smtp_port' => 587,
        'smtp_user' => 'your-email@gmail.com',
        'smtp_pass' => 'your-password'
    ],
    'upload' => [
        'max_size' => '5MB',
        'allowed_types' => ['jpg', 'jpeg', 'png', 'pdf', 'doc', 'docx']
    ]
];
```

### **B. Installation Script**
```php
<?php
// install.php
session_start();

if (isset($_POST['install'])) {
    $db_host = $_POST['db_host'];
    $db_name = $_POST['db_name'];
    $db_user = $_POST['db_user'];
    $db_pass = $_POST['db_pass'];
    
    try {
        $pdo = new PDO("mysql:host=$db_host", $db_user, $db_pass);
        $pdo->exec("CREATE DATABASE IF NOT EXISTS $db_name");
        $pdo->exec("USE $db_name");
        
        // Import database schema
        $sql = file_get_contents('database/community_db.sql');
        $pdo->exec($sql);
        
        // Create config file
        $config = "<?php
define('DB_HOST', '$db_host');
define('DB_NAME', '$db_name');
define('DB_USER', '$db_user');
define('DB_PASS', '$db_pass');
?>";
        file_put_contents('includes/config.php', $config);
        
        echo "Installation completed successfully!";
    } catch (Exception $e) {
        echo "Installation failed: " . $e->getMessage();
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Installation - Dulag CCS</title>
</head>
<body>
    <h1>Installation</h1>
    <form method="POST">
        <input type="text" name="db_host" placeholder="Database Host" required>
        <input type="text" name="db_name" placeholder="Database Name" required>
        <input type="text" name="db_user" placeholder="Database User" required>
        <input type="password" name="db_pass" placeholder="Database Password">
        <button type="submit" name="install">Install</button>
    </form>
</body>
</html>
```

---

## 🚀 **Deployment Options**

### **A. Local Network Deployment**
```bash
# 1. Install on local server
# 2. Configure Apache virtual host
# 3. Set up MySQL database
# 4. Configure network access
# 5. Access via http://server-ip/CCS
```

### **B. Internet Deployment**
```bash
# 1. Purchase domain name
# 2. Get hosting service
# 3. Upload files via FTP
# 4. Configure database
# 5. Set up SSL certificate
# 6. Access via https://yourdomain.com
```

### **C. Cloud Deployment**
```bash
# AWS
aws ec2 run-instances --image-id ami-12345678 --count 1 --instance-type t2.micro

# Azure
az vm create --resource-group myRG --name myVM --image UbuntuLTS --admin-username azureuser

# Google Cloud
gcloud compute instances create my-instance --zone=us-central1-a
```

---

## 📱 **Mobile App Features**

### **A. PWA Features**
- Offline functionality
- Push notifications
- App-like experience
- Installable on mobile devices

### **B. Native App Features**
- Camera integration for photos
- GPS location services
- Offline data storage
- Push notifications
- App store distribution

---

## 🎯 **Recommended Approach**

### **For Quick Deployment:**
1. **Shared Hosting** - Upload files, configure database
2. **PWA** - Add manifest and service worker
3. **Domain Setup** - Point domain to hosting

### **For Professional Deployment:**
1. **VPS/Cloud Server** - Full control and customization
2. **Docker Container** - Easy deployment and scaling
3. **Mobile App** - React Native or Cordova
4. **Desktop App** - Electron wrapper

### **For Enterprise Deployment:**
1. **Cloud Infrastructure** - AWS/Azure/GCP
2. **Microservices** - Split into smaller services
3. **API Development** - RESTful API for mobile apps
4. **Security** - SSL, authentication, encryption

---

## 📋 **Deployment Checklist**

### **Pre-Deployment:**
- [ ] Test all functionality locally
- [ ] Optimize database queries
- [ ] Compress images and files
- [ ] Set up error logging
- [ ] Configure email settings

### **Deployment:**
- [ ] Upload files to server
- [ ] Create database and import schema
- [ ] Configure web server
- [ ] Set file permissions
- [ ] Test all features

### **Post-Deployment:**
- [ ] Monitor system performance
- [ ] Set up backups
- [ ] Configure SSL certificate
- [ ] Test mobile responsiveness
- [ ] Train users

---

*This guide provides multiple options for converting your Community Complaint System into a standalone application, from simple web deployment to advanced mobile and desktop applications.*
