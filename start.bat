@echo off
title NextGen Student Placement Portal
echo ========================================================
echo   NEXTGEN STUDENT PLACEMENT PORTAL
echo ========================================================
echo.

REM 1. Check if php is in current PATH
where php >nul 2>nul
if %errorlevel% equ 0 (
    set PHP_EXE=php
    goto START_SERVER
)

REM 2. Check WinGet PHP installation path
if exist "%LOCALAPPDATA%\Microsoft\WinGet\Packages\PHP.PHP.8.2_Microsoft.Winget.Source_8wekyb3d8bbwe\php.exe" (
    set "PHP_EXE=%LOCALAPPDATA%\Microsoft\WinGet\Packages\PHP.PHP.8.2_Microsoft.Winget.Source_8wekyb3d8bbwe\php.exe"
    goto START_SERVER
)

REM 3. Check XAMPP PHP path
if exist "C:\xampp\php\php.exe" (
    set "PHP_EXE=C:\xampp\php\php.exe"
    goto START_SERVER
)

REM 4. Check WAMP PHP path
if exist "C:\wamp64\bin\php\php8.2.0\php.exe" (
    set "PHP_EXE=C:\wamp64\bin\php\php8.2.0\php.exe"
    goto START_SERVER
)

echo [ERROR] PHP executable was not found.
echo Please ensure PHP is installed and added to your PATH.
echo.
pause
exit /b 1

:START_SERVER
echo [OK] Using PHP: %PHP_EXE%
echo [INFO] Starting Placement Portal at: http://localhost:8000
echo.
echo ========================================================
echo   DEMO CREDENTIALS:
echo   - Student:   student@example.com   / Password@123
echo   - Recruiter: recruiter@example.com / Password@123
echo   - Admin:     admin@example.com     / Password@123
echo ========================================================
echo.
echo Press Ctrl+C in this window to stop the server anytime.
echo.

REM Automatically open browser
start http://localhost:8000

REM Launch PHP built-in server with router
"%PHP_EXE%" -S localhost:8000 router.php

pause
