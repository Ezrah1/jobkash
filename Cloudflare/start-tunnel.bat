@echo off
echo Starting Cloudflare Tunnel for Jobkash...
echo.

REM Check if XAMPP is running
netstat -an | find "80" >nul
if %errorlevel% neq 0 (
    echo Warning: No service detected on port 80
    echo Please make sure XAMPP Apache is running
    echo.
)

echo Starting tunnel...
.\cloudflared.exe tunnel --config config.yml run jobkash-tunnel
