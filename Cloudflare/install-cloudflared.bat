@echo off
echo Installing Cloudflare Tunnel (cloudflared)...
echo.

REM Create temp directory
if not exist "%TEMP%\cloudflared" mkdir "%TEMP%\cloudflared"
cd /d "%TEMP%\cloudflared"

echo Downloading cloudflared...
powershell -Command "Invoke-WebRequest -Uri 'https://github.com/cloudflare/cloudflared/releases/latest/download/cloudflared-windows-amd64.exe' -OutFile 'cloudflared.exe'"

if exist "cloudflared.exe" (
    echo Download successful!
    copy "cloudflared.exe" "C:\xampp\htdocs\Jobkash\Cloudflare\cloudflared.exe"
    echo cloudflared.exe installed to Cloudflare folder
    del "cloudflared.exe"
    rmdir /s /q "%TEMP%\cloudflared"
    echo.
    echo Installation complete! You can now run setup-tunnel.bat
) else (
    echo Download failed! Please download manually from:
    echo https://github.com/cloudflare/cloudflared/releases/latest
)

pause
