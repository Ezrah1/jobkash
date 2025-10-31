@echo off
echo Setting up Cloudflare Tunnel for Jobkash...
echo.

REM Check if cloudflared is installed
if not exist "cloudflared.exe" (
    echo cloudflared.exe not found. Please download it from:
    echo https://github.com/cloudflare/cloudflared/releases/latest
    echo Download the Windows 64-bit version and place it in this folder.
    pause
    exit /b 1
)

echo Creating tunnel...
.\cloudflared.exe tunnel create jobkash-tunnel

echo.
echo Tunnel created! Now you need to:
echo 1. Go to your Cloudflare dashboard
echo 2. Navigate to Zero Trust > Access > Tunnels
echo 3. Find your tunnel and configure the DNS records
echo 4. Set up CNAME records for jobkash.com and www.jobkash.com
echo.

echo Starting tunnel...
.\cloudflared.exe tunnel --config config.yml run jobkash-tunnel

pause
