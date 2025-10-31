@echo off
echo ========================================
echo    JOBKASH CLOUDFLARE TUNNEL STATUS
echo ========================================
echo.

REM Check if cloudflared is running
tasklist /fi "imagename eq cloudflared.exe" 2>nul | find /i "cloudflared.exe" >nul
if %errorlevel% equ 0 (
    echo ✓ Cloudflare Tunnel: RUNNING
) else (
    echo ✗ Cloudflare Tunnel: NOT RUNNING
    echo   Run: start-tunnel.bat
)

echo.

REM Check if XAMPP Apache is running on port 80
netstat -an | find ":80 " | find "LISTENING" >nul
if %errorlevel% equ 0 (
    echo ✓ Apache (Port 80): RUNNING
) else (
    echo ✗ Apache (Port 80): NOT RUNNING
    echo   Start XAMPP Apache
)

echo.

REM Check if Jobkash is accessible locally
curl -s -o nul -w "%%{http_code}" http://localhost/jobkash/ 2>nul | find "200" >nul
if %errorlevel% equ 0 (
    echo ✓ Local Access: http://localhost/jobkash/ - OK
) else (
    echo ✗ Local Access: FAILED
    echo   Try: http://localhost:8000/ (PHP dev server)
)

echo.

REM Check if virtual host is configured
if exist "C:\xampp\apache\conf\extra\jobkash-vhost.conf" (
    echo ✓ Virtual Host: CONFIGURED
) else (
    echo ✗ Virtual Host: NOT CONFIGURED
    echo   Run: setup-xampp-vhost.bat
)

echo.

REM Check if tunnel credentials exist
if exist "jobkash-tunnel.json" (
    echo ✓ Tunnel Credentials: EXISTS
) else (
    echo ✗ Tunnel Credentials: MISSING
    echo   Run: setup-tunnel.bat
)

echo.
echo ========================================
echo   QUICK ACTIONS:
echo ========================================
echo.
echo 1. Start Tunnel:     start-tunnel.bat
echo 2. Stop Tunnel:      stop-tunnel.bat
echo 3. Setup VHost:     setup-xampp-vhost.bat
echo 4. Check DNS:        dns-manual-setup.md
echo.
echo Domain: https://jobkash.com
echo Local:  http://localhost/jobkash/
echo.
pause
