@echo off
echo Checking Cloudflare Tunnel Status...
echo.

REM Check if cloudflared is running
tasklist /fi "imagename eq cloudflared.exe" 2>nul | find /i "cloudflared.exe" >nul
if %errorlevel% equ 0 (
    echo ✓ Cloudflare Tunnel is running
) else (
    echo ✗ Cloudflare Tunnel is not running
)

echo.

REM Check if XAMPP Apache is running on port 80
netstat -an | find ":80 " | find "LISTENING" >nul
if %errorlevel% equ 0 (
    echo ✓ Port 80 is listening (XAMPP Apache likely running)
) else (
    echo ✗ Port 80 is not listening
)

echo.

REM Check if Jobkash is accessible locally
curl -s -o nul -w "%%{http_code}" http://localhost/jobkash/ 2>nul | find "200" >nul
if %errorlevel% equ 0 (
    echo ✓ Jobkash is accessible locally at http://localhost/jobkash/
) else (
    echo ✗ Jobkash is not accessible locally
    echo   Try: http://localhost/jobkash/ or http://localhost:8000/
)

echo.
pause
