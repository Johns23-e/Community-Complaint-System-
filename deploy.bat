@echo off
REM Dulag Community Complaint System - Windows Deployment Script

setlocal enabledelayedexpansion

echo.
echo ========================================
echo Dulag Community Complaint System
echo Deployment Script for Windows
echo ========================================
echo.

if "%1"=="help" goto :help
if "%1"=="local" goto :local
if "%1"=="docker" goto :docker
if "%1"=="pwa" goto :pwa
if "%1"=="desktop" goto :desktop
if "%1"=="cloud" goto :cloud
if "%1"=="backup" goto :backup
if "%1"=="restore" goto :restore
if "%1"=="check" goto :check
goto :help

:help
echo Usage: deploy.bat [OPTION]
echo.
echo Options:
echo   local          Deploy locally (XAMPP/WAMP/MAMP)
echo   docker         Deploy using Docker
echo   pwa            Create Progressive Web App
echo   desktop        Create desktop application
echo   cloud          Show cloud deployment options
echo   backup         Create database backup
echo   restore        Restore database from backup
echo   check          Check system requirements
echo   help           Show this help message
echo.
echo Examples:
echo   deploy.bat local
echo   deploy.bat docker
echo   deploy.bat backup
goto :end

:check
echo [INFO] Checking system requirements...
echo.

REM Check PHP
php --version >nul 2>&1
if %errorlevel% equ 0 (
    echo [SUCCESS] PHP found
    php --version | findstr "PHP"
) else (
    echo [ERROR] PHP not found. Please install PHP 7.4 or higher.
    goto :end
)

REM Check MySQL
mysql --version >nul 2>&1
if %errorlevel% equ 0 (
    echo [SUCCESS] MySQL/MariaDB found
) else (
    echo [WARNING] MySQL/MariaDB not found. You may need to install it.
)

REM Check Apache
tasklist /FI "IMAGENAME eq httpd.exe" 2>NUL | find /I /N "httpd.exe">NUL
if %errorlevel% equ 0 (
    echo [SUCCESS] Apache web server is running
) else (
    echo [WARNING] Apache web server is not running.
)

echo.
echo [SUCCESS] System requirements check completed!
goto :end

:local
echo [INFO] Deploying locally...
echo.

REM Check if XAMPP is running
tasklist /FI "IMAGENAME eq httpd.exe" 2>NUL | find /I /N "httpd.exe">NUL
if %errorlevel% equ 0 (
    echo [SUCCESS] Web server is running
) else (
    echo [WARNING] Web server is not running. Please start your web server.
)

REM Set permissions (Windows doesn't need chmod, but we can set attributes)
attrib -R /S /D *.* >nul 2>&1

echo [SUCCESS] Local deployment completed!
echo [INFO] Access your application at: http://localhost/CCS
goto :end

:docker
echo [INFO] Deploying with Docker...
echo.

REM Check if Docker is installed
docker --version >nul 2>&1
if %errorlevel% neq 0 (
    echo [ERROR] Docker not found. Please install Docker Desktop first.
    goto :end
)

REM Check if Docker Compose is available
docker-compose --version >nul 2>&1
if %errorlevel% neq 0 (
    echo [ERROR] Docker Compose not found. Please install Docker Compose first.
    goto :end
)

echo [INFO] Building and starting containers...
docker-compose up -d --build

echo [SUCCESS] Docker deployment completed!
echo [INFO] Access your application at: http://localhost
echo [INFO] Access phpMyAdmin at: http://localhost:8080
goto :end

:pwa
echo [INFO] Creating Progressive Web App...
echo.

if exist "manifest.json" (
    echo [SUCCESS] PWA manifest already exists
) else (
    echo [ERROR] PWA manifest not found. Please run the PWA setup first.
    goto :end
)

if exist "sw.js" (
    echo [SUCCESS] Service worker already exists
) else (
    echo [ERROR] Service worker not found. Please run the PWA setup first.
    goto :end
)

echo [SUCCESS] PWA setup completed!
echo [INFO] Your application can now be installed as a mobile app!
goto :end

:desktop
echo [INFO] Creating desktop application...
echo.

REM Check if Node.js is installed
node --version >nul 2>&1
if %errorlevel% neq 0 (
    echo [ERROR] Node.js not found. Please install Node.js first.
    goto :end
)

REM Check if npm is available
npm --version >nul 2>&1
if %errorlevel% neq 0 (
    echo [ERROR] npm not found. Please install npm first.
    goto :end
)

REM Install dependencies if node_modules doesn't exist
if not exist "node_modules" (
    echo [INFO] Installing dependencies...
    npm install
)

echo [INFO] Building desktop application...
npm run build

echo [SUCCESS] Desktop application created!
echo [INFO] Check the 'dist' folder for your executable files.
goto :end

:cloud
echo [INFO] Cloud deployment options:
echo.
echo Available cloud platforms:
echo 1. AWS EC2
echo 2. Google Cloud Platform
echo 3. Microsoft Azure
echo 4. DigitalOcean
echo 5. Heroku
echo 6. Vercel
echo 7. Netlify
echo.
echo [INFO] Please refer to APPLICATION_DEPLOYMENT_GUIDE.md for detailed instructions.
goto :end

:backup
echo [INFO] Creating database backup...
echo.

if exist "includes\config.php" (
    echo [INFO] Config file found, extracting database credentials...
    REM Note: In a real implementation, you would parse the config file
    echo [WARNING] Manual database backup required.
    echo [INFO] Please use phpMyAdmin or MySQL command line to create backup.
    echo [INFO] Example: mysqldump -u username -p database_name > backup.sql
) else (
    echo [ERROR] Config file not found. Please run installation first.
)
goto :end

:restore
echo [INFO] Restoring database...
echo.

if "%2"=="" (
    echo [ERROR] Please provide backup file: deploy.bat restore backup_file.sql
    goto :end
)

if not exist "%2" (
    echo [ERROR] Backup file not found: %2
    goto :end
)

echo [WARNING] Manual database restore required.
echo [INFO] Please use phpMyAdmin or MySQL command line to restore backup.
echo [INFO] Example: mysql -u username -p database_name < %2
goto :end

:end
echo.
pause
