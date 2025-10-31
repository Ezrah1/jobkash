@echo off
echo Setting up XAMPP Virtual Host for Jobkash...
echo.

REM Check if XAMPP is installed
if not exist "C:\xampp\apache\conf\httpd.conf" (
    echo XAMPP not found at C:\xampp\
    echo Please install XAMPP or update the path in this script
    pause
    exit /b 1
)

echo Adding virtual host configuration...
echo.

REM Backup original httpd.conf
copy "C:\xampp\apache\conf\httpd.conf" "C:\xampp\apache\conf\httpd.conf.backup"

REM Add include for jobkash vhost (only if not already present)
findstr /C:"conf/extra/jobkash-vhost.conf" "C:\xampp\apache\conf\httpd.conf" >nul
if %errorlevel% neq 0 (
    echo Include "conf/extra/jobkash-vhost.conf" >> "C:\xampp\apache\conf\httpd.conf"
    echo Virtual host include added to httpd.conf
) else (
    echo Virtual host include already exists in httpd.conf
)

REM Copy vhost config
copy "jobkash-vhost.conf" "C:\xampp\apache\conf\extra\jobkash-vhost.conf"

echo.
echo Virtual host configured!
echo.
echo Next steps:
echo 1. Restart XAMPP Apache
echo 2. Start the Cloudflare tunnel
echo 3. Test jobkash.com
echo.

pause
