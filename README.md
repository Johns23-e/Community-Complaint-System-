# 🌿 Dulag Community Complaint System

A comprehensive digital platform for community complaints and municipal services in Dulag, Leyte, Philippines.

## 📋 Table of Contents

- [Features](#features)
- [Installation](#installation)
- [Deployment Options](#deployment-options)
- [Usage](#usage)
- [API Documentation](#api-documentation)
- [Contributing](#contributing)
- [License](#license)

## ✨ Features

### 🏠 **Public Features**
- **Complaint Submission**: Easy-to-use form with location selection
- **Interactive Map**: GPS integration and barangay selection
- **Quick Templates**: Pre-filled forms for common issues
- **File Attachments**: Photo and document uploads
- **Announcements**: Municipal announcements and updates
- **Complaint Tracking**: Real-time status updates
- **Mobile Responsive**: Works on all devices

### 🔧 **Admin Features**
- **Dashboard**: Comprehensive overview and analytics
- **Complaint Management**: View, assign, and update complaints
- **User Management**: Admin and staff account management
- **Announcement System**: Create and manage public announcements
- **Reports**: Generate detailed reports and statistics
- **Settings**: System configuration and preferences

### 📱 **Progressive Web App (PWA)**
- **Offline Functionality**: Works without internet connection
- **Installable**: Can be installed on mobile devices
- **Push Notifications**: Real-time updates
- **App-like Experience**: Native mobile app feel

## 🚀 Installation

### **Option 1: Quick Installation (Recommended)**

1. **Download and Extract**
   ```bash
   # Download the project files
   # Extract to your web server directory (htdocs, www, etc.)
   ```

2. **Run Installation Script**
   ```bash
   # For Windows
   deploy.bat local
   
   # For Linux/Mac
   ./deploy.sh local
   ```

3. **Access Installation Wizard**
   - Open `http://localhost/CCS/install.php`
   - Follow the installation wizard
   - Create admin account
   - Configure database

### **Option 2: Manual Installation**

1. **System Requirements**
   - PHP 7.4 or higher
   - MySQL 5.7 or higher
   - Apache/Nginx web server
   - File upload permissions

2. **Database Setup**
   ```sql
   -- Create database
   CREATE DATABASE community_complaint_system;
   
   -- Import schema
   mysql -u root -p community_complaint_system < database/community_db.sql
   ```

3. **Configuration**
   ```php
   // Update includes/db_connect.php with your database credentials
   $host = 'localhost';
   $dbname = 'community_complaint_system';
   $username = 'your_username';
   $password = 'your_password';
   ```

4. **File Permissions**
   ```bash
   chmod -R 755 .
   chmod -R 777 assets/uploads
   ```

## 🌐 Deployment Options

### **1. Local Development**
```bash
# Using XAMPP/WAMP/MAMP
deploy.bat local          # Windows
./deploy.sh local         # Linux/Mac
```

### **2. Docker Deployment**
```bash
# Build and run with Docker
docker-compose up -d --build

# Access application
http://localhost
```

### **3. Progressive Web App**
```bash
# Enable PWA features
deploy.bat pwa            # Windows
./deploy.sh pwa          # Linux/Mac
```

### **4. Desktop Application**
```bash
# Create desktop app
deploy.bat desktop       # Windows
./deploy.sh desktop      # Linux/Mac
```

### **5. Cloud Deployment**

#### **Shared Hosting**
1. Upload files via FTP
2. Create MySQL database
3. Import database schema
4. Configure email settings

#### **VPS/Cloud Server**
1. Set up LAMP/LEMP stack
2. Configure virtual host
3. Set up SSL certificate
4. Configure firewall

#### **Docker Cloud**
1. Build Docker image
2. Push to container registry
3. Deploy to cloud platform
4. Configure load balancer

## 📱 Mobile App Creation

### **Progressive Web App (PWA)**
- **Manifest**: `manifest.json` for app metadata
- **Service Worker**: `sw.js` for offline functionality
- **Installable**: Users can install from browser
- **Offline Support**: Works without internet

### **Native Mobile App**
- **React Native**: Cross-platform mobile app
- **Cordova/PhoneGap**: Hybrid mobile app
- **Flutter**: Google's UI toolkit
- **Ionic**: Web-based mobile framework

## 🖥️ Desktop Application

### **Electron App**
```bash
# Install dependencies
npm install

# Run development
npm start

# Build for production
npm run build
```

### **PHP Desktop**
- Download PHP Desktop
- Place application files
- Configure settings
- Create executable

## 🔧 Configuration

### **Database Configuration**
```php
// includes/config.php
define('DB_HOST', 'localhost');
define('DB_NAME', 'community_complaint_system');
define('DB_USER', 'your_username');
define('DB_PASS', 'your_password');
```

### **Email Configuration**
```php
// Email settings for notifications
define('SMTP_HOST', 'smtp.gmail.com');
define('SMTP_PORT', 587);
define('SMTP_USER', 'your-email@gmail.com');
define('SMTP_PASS', 'your-password');
```

### **Upload Settings**
```php
// File upload configuration
define('UPLOAD_MAX_SIZE', 5 * 1024 * 1024); // 5MB
define('UPLOAD_ALLOWED_TYPES', ['jpg', 'jpeg', 'png', 'pdf']);
```

## 📊 System Architecture

```
┌─────────────────┐    ┌─────────────────┐    ┌─────────────────┐
│   Frontend      │    │   Backend       │    │   Database      │
│                 │    │                 │    │                 │
│ • HTML/CSS/JS   │◄──►│ • PHP           │◄──►│ • MySQL         │
│ • PWA Features  │    │ • REST API      │    │ • JSON Storage  │
│ • Mobile UI     │    │ • File Upload   │    │ • File System   │
└─────────────────┘    └─────────────────┘    └─────────────────┘
```

## 🎯 Key Features Flow

### **Complaint Submission Flow**
1. User fills complaint form
2. Location selection with map
3. File attachment upload
4. Form validation and submission
5. Email notification to admin
6. Status tracking and updates

### **Admin Management Flow**
1. Login to admin dashboard
2. View pending complaints
3. Assign to staff members
4. Update complaint status
5. Generate reports
6. Send notifications

## 📈 Performance Optimization

### **Frontend Optimization**
- **Minified CSS/JS**: Reduced file sizes
- **Image Compression**: Optimized images
- **Caching**: Browser and server caching
- **CDN**: Content delivery network

### **Backend Optimization**
- **Database Indexing**: Faster queries
- **Query Optimization**: Efficient SQL
- **Caching**: Redis/Memcached
- **Load Balancing**: Multiple servers

## 🔒 Security Features

### **Authentication**
- **Session Management**: Secure sessions
- **Password Hashing**: bcrypt encryption
- **CSRF Protection**: Cross-site request forgery
- **SQL Injection**: Prepared statements

### **File Security**
- **Upload Validation**: File type checking
- **Virus Scanning**: Malware detection
- **Access Control**: Permission-based access
- **Data Encryption**: Sensitive data protection

## 📱 Mobile Features

### **Responsive Design**
- **Mobile-First**: Optimized for mobile
- **Touch-Friendly**: Easy navigation
- **Fast Loading**: Optimized performance
- **Offline Support**: PWA capabilities

### **Native Features**
- **Camera Integration**: Photo capture
- **GPS Location**: Automatic location
- **Push Notifications**: Real-time updates
- **Offline Storage**: Local data storage

## 🌐 API Endpoints

### **Public API**
```
GET  /api/complaints          # List complaints
POST /api/complaints          # Submit complaint
GET  /api/announcements       # List announcements
GET  /api/status/{id}         # Check complaint status
```

### **Admin API**
```
GET    /api/admin/complaints     # Admin complaint list
PUT    /api/admin/complaints/{id} # Update complaint
DELETE /api/admin/complaints/{id} # Delete complaint
POST   /api/admin/announcements  # Create announcement
```

## 📊 Database Schema

### **Main Tables**
- **complaints**: Complaint records
- **users**: User accounts
- **announcements**: Public announcements
- **categories**: Complaint categories
- **statuses**: Complaint statuses

### **Relationships**
- Users → Complaints (1:many)
- Categories → Complaints (1:many)
- Statuses → Complaints (1:many)
- Users → Announcements (1:many)

## 🚀 Deployment Checklist

### **Pre-Deployment**
- [ ] Test all functionality
- [ ] Optimize database
- [ ] Compress images
- [ ] Set up error logging
- [ ] Configure email settings

### **Deployment**
- [ ] Upload files to server
- [ ] Create database
- [ ] Import schema
- [ ] Configure web server
- [ ] Set file permissions
- [ ] Test all features

### **Post-Deployment**
- [ ] Monitor performance
- [ ] Set up backups
- [ ] Configure SSL
- [ ] Test mobile responsiveness
- [ ] Train users

## 📞 Support

### **Documentation**
- [Installation Guide](APPLICATION_DEPLOYMENT_GUIDE.md)
- [System Flow Guide](SYSTEM_FLOW_GUIDE.md)
- [Visual Flowchart](VISUAL_FLOWCHART.md)
- [System Presentation](SYSTEM_PRESENTATION.md)

### **Contact**
- **Email**: support@dulag.gov.ph
- **Phone**: +63-XXX-XXX-XXXX
- **Address**: Municipal Hall, Dulag, Leyte

## 📄 License

This project is licensed under the MIT License - see the [LICENSE](LICENSE) file for details.

## 🤝 Contributing

1. Fork the repository
2. Create a feature branch
3. Make your changes
4. Test thoroughly
5. Submit a pull request

## 📈 Roadmap

### **Version 1.1**
- [ ] Advanced reporting
- [ ] Mobile app
- [ ] API integration
- [ ] Multi-language support

### **Version 1.2**
- [ ] AI-powered categorization
- [ ] Automated responses
- [ ] Integration with other systems
- [ ] Advanced analytics

---

**🌿 Dulag Community Complaint System** - Empowering communities through digital innovation."# Community-Complaint-System-" 
