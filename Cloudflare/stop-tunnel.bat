@echo off
echo Stopping Cloudflare Tunnel...
echo.

REM Find and kill cloudflared processes
taskkill /f /im cloudflared.exe 2>nul

if %errorlevel% equ 0 (
    echo Tunnel stopped successfully.
) else (
    echo No tunnel processes found running.
)

echo.
pause
