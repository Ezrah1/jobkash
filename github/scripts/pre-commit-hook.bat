@echo off
REM Pre-commit hook for Git (Windows)
REM Place this in .git/hooks/pre-commit

echo Running pre-commit checks...

REM Check PHP syntax
echo Checking PHP syntax...
for /r %%f in (*.php) do (
    php -l "%%f" >nul 2>&1
    if errorlevel 1 (
        echo PHP syntax error in: %%f
        exit /b 1
    )
)

REM Check for debug statements (optional)
echo Checking for debug statements...
findstr /s /i /c:"var_dump" /c:"print_r" /c:"dd(" *.php >nul 2>&1
if not errorlevel 1 (
    echo Warning: Debug statements found. Consider removing them.
    set /p continue="Continue anyway? (y/n): "
    if /i not "%continue%"=="y" exit /b 1
)

echo Pre-commit checks passed!
exit 0

