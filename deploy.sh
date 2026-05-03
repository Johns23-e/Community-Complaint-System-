#!/bin/bash

# Dulag Community Complaint System - Deployment Script
# This script helps deploy the application in various ways

set -e

# Colors for output
RED='\033[0;31m'
GREEN='\033[0;32m'
YELLOW='\033[1;33m'
BLUE='\033[0;34m'
NC='\033[0m' # No Color

# Function to print colored output
print_status() {
    echo -e "${BLUE}[INFO]${NC} $1"
}

print_success() {
    echo -e "${GREEN}[SUCCESS]${NC} $1"
}

print_warning() {
    echo -e "${YELLOW}[WARNING]${NC} $1"
}

print_error() {
    echo -e "${RED}[ERROR]${NC} $1"
}

# Function to check if command exists
command_exists() {
    command -v "$1" >/dev/null 2>&1
}

# Function to check system requirements
check_requirements() {
    print_status "Checking system requirements..."
    
    # Check PHP
    if command_exists php; then
        PHP_VERSION=$(php -v | head -n 1 | cut -d " " -f 2 | cut -d "." -f 1,2)
        print_success "PHP $PHP_VERSION found"
    else
        print_error "PHP not found. Please install PHP 7.4 or higher."
        exit 1
    fi
    
    # Check MySQL/MariaDB
    if command_exists mysql; then
        print_success "MySQL/MariaDB found"
    else
        print_warning "MySQL/MariaDB not found. You may need to install it."
    fi
    
    # Check Apache/Nginx
    if command_exists apache2 || command_exists nginx; then
        print_success "Web server found"
    else
        print_warning "Web server not found. You may need to install Apache or Nginx."
    fi
}

# Function to deploy locally
deploy_local() {
    print_status "Deploying locally..."
    
    # Check if XAMPP/WAMP is running
    if pgrep -x "httpd" > /dev/null || pgrep -x "apache2" > /dev/null; then
        print_success "Web server is running"
    else
        print_warning "Web server is not running. Please start your web server."
    fi
    
    # Set permissions
    chmod -R 755 .
    chmod -R 777 assets/uploads
    
    print_success "Local deployment completed!"
    print_status "Access your application at: http://localhost/CCS"
}

# Function to deploy with Docker
deploy_docker() {
    print_status "Deploying with Docker..."
    
    if ! command_exists docker; then
        print_error "Docker not found. Please install Docker first."
        exit 1
    fi
    
    if ! command_exists docker-compose; then
        print_error "Docker Compose not found. Please install Docker Compose first."
        exit 1
    fi
    
    # Build and start containers
    docker-compose up -d --build
    
    print_success "Docker deployment completed!"
    print_status "Access your application at: http://localhost"
    print_status "Access phpMyAdmin at: http://localhost:8080"
}

# Function to create PWA
create_pwa() {
    print_status "Creating Progressive Web App..."
    
    # Check if manifest.json exists
    if [ -f "manifest.json" ]; then
        print_success "PWA manifest already exists"
    else
        print_error "PWA manifest not found. Please run the PWA setup first."
        exit 1
    fi
    
    # Check if service worker exists
    if [ -f "sw.js" ]; then
        print_success "Service worker already exists"
    else
        print_error "Service worker not found. Please run the PWA setup first."
        exit 1
    fi
    
    print_success "PWA setup completed!"
    print_status "Your application can now be installed as a mobile app!"
}

# Function to create desktop app
create_desktop_app() {
    print_status "Creating desktop application..."
    
    if ! command_exists node; then
        print_error "Node.js not found. Please install Node.js first."
        exit 1
    fi
    
    if ! command_exists npm; then
        print_error "npm not found. Please install npm first."
        exit 1
    fi
    
    # Install Electron dependencies
    if [ ! -d "node_modules" ]; then
        print_status "Installing dependencies..."
        npm install
    fi
    
    # Build desktop app
    print_status "Building desktop application..."
    npm run build
    
    print_success "Desktop application created!"
    print_status "Check the 'dist' folder for your executable files."
}

# Function to deploy to cloud
deploy_cloud() {
    print_status "Deploying to cloud..."
    
    print_warning "Cloud deployment requires manual configuration."
    print_status "Please refer to APPLICATION_DEPLOYMENT_GUIDE.md for detailed instructions."
    
    echo "Available cloud options:"
    echo "1. AWS EC2"
    echo "2. Google Cloud Platform"
    echo "3. Microsoft Azure"
    echo "4. DigitalOcean"
    echo "5. Heroku"
    echo "6. Vercel"
    echo "7. Netlify"
}

# Function to backup database
backup_database() {
    print_status "Creating database backup..."
    
    if [ -f "includes/config.php" ]; then
        # Extract database credentials from config
        DB_HOST=$(grep "define('DB_HOST'" includes/config.php | cut -d "'" -f 4)
        DB_NAME=$(grep "define('DB_NAME'" includes/config.php | cut -d "'" -f 4)
        DB_USER=$(grep "define('DB_USER'" includes/config.php | cut -d "'" -f 4)
        DB_PASS=$(grep "define('DB_PASS'" includes/config.php | cut -d "'" -f 4)
        
        BACKUP_FILE="backup_$(date +%Y%m%d_%H%M%S).sql"
        
        mysqldump -h "$DB_HOST" -u "$DB_USER" -p"$DB_PASS" "$DB_NAME" > "$BACKUP_FILE"
        
        print_success "Database backup created: $BACKUP_FILE"
    else
        print_error "Config file not found. Please run installation first."
    fi
}

# Function to restore database
restore_database() {
    print_status "Restoring database..."
    
    if [ -z "$1" ]; then
        print_error "Please provide backup file: ./deploy.sh restore backup_file.sql"
        exit 1
    fi
    
    if [ ! -f "$1" ]; then
        print_error "Backup file not found: $1"
        exit 1
    fi
    
    if [ -f "includes/config.php" ]; then
        # Extract database credentials from config
        DB_HOST=$(grep "define('DB_HOST'" includes/config.php | cut -d "'" -f 4)
        DB_NAME=$(grep "define('DB_NAME'" includes/config.php | cut -d "'" -f 4)
        DB_USER=$(grep "define('DB_USER'" includes/config.php | cut -d "'" -f 4)
        DB_PASS=$(grep "define('DB_PASS'" includes/config.php | cut -d "'" -f 4)
        
        mysql -h "$DB_HOST" -u "$DB_USER" -p"$DB_PASS" "$DB_NAME" < "$1"
        
        print_success "Database restored from: $1"
    else
        print_error "Config file not found. Please run installation first."
    fi
}

# Function to show help
show_help() {
    echo "Dulag Community Complaint System - Deployment Script"
    echo ""
    echo "Usage: ./deploy.sh [OPTION]"
    echo ""
    echo "Options:"
    echo "  local          Deploy locally (XAMPP/WAMP/MAMP)"
    echo "  docker         Deploy using Docker"
    echo "  pwa            Create Progressive Web App"
    echo "  desktop        Create desktop application"
    echo "  cloud          Show cloud deployment options"
    echo "  backup         Create database backup"
    echo "  restore FILE   Restore database from backup"
    echo "  check          Check system requirements"
    echo "  help           Show this help message"
    echo ""
    echo "Examples:"
    echo "  ./deploy.sh local"
    echo "  ./deploy.sh docker"
    echo "  ./deploy.sh backup"
    echo "  ./deploy.sh restore backup_20231201_120000.sql"
}

# Main script logic
case "${1:-help}" in
    "local")
        check_requirements
        deploy_local
        ;;
    "docker")
        deploy_docker
        ;;
    "pwa")
        create_pwa
        ;;
    "desktop")
        create_desktop_app
        ;;
    "cloud")
        deploy_cloud
        ;;
    "backup")
        backup_database
        ;;
    "restore")
        restore_database "$2"
        ;;
    "check")
        check_requirements
        ;;
    "help"|*)
        show_help
        ;;
esac
