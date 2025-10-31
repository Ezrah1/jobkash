@echo off
REM Environment check script for Jobkash (Windows)
REM Validates that all required dependencies and configurations are in place

echo Checking Jobkash environment...
echo.

set ERRORS=0
set WARNINGS=0

REM Check PHP version
echo Checking PHP version...
php -r "echo PHP_VERSION;" >nul 2>&1
if errorlevel 1 (
    echo ERROR: PHP not found in PATH
    set /a ERRORS+=1
) else (
    echo OK: PHP found
)

REM Check required PHP extensions
echo Checking PHP extensions...
php -m | findstr /i "pdo pdo_mysql mbstring openssl json" >nul
if errorlevel 1 (
    echo WARNING: Some PHP extensions may be missing
    set /a WARNINGS+=1
) else (
    echo OK: Required extensions found
)

REM Check Composer
echo Checking Composer...
composer --version >nul 2>&1
if errorlevel 1 (
    echo ERROR: Composer not found
    set /a ERRORS+=1
) else (
    echo OK: Composer found
)

REM Check vendor directory
echo Checking vendor directory...
if exist "vendor\" (
    echo OK: vendor directory exists
) else (
    echo WARNING: vendor directory not found (run: composer install)
    set /a WARNINGS+=1
)

REM Check .env file
echo Checking .env file...
if exist ".env" (
    echo OK: .env file exists
) else (
    echo WARNING: .env file not found
    set /a WARNINGS+=1
)

REM Check storage directories
echo Checking storage directories...
if exist "storage\logs\" (
    echo OK: storage\logs exists
) else (
    echo WARNING: storage\logs not found
    set /a WARNINGS+=1
)

if exist "storage\cache\" (
    echo OK: storage\cache exists
) else (
    echo WARNING: storage\cache not found
    set /a WARNINGS+=1
)

echo.
echo Summary:
echo   Errors: %ERRORS%
echo   Warnings: %WARNINGS%

if %ERRORS% EQU 0 (
    echo Environment check passed!
    exit /b 0
) else (
    echo Environment check failed! Please fix the errors above.
    exit /b 1
)

