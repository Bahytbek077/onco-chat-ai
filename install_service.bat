@echo off
setlocal
cd /d "%~dp0"
title Umitai startup installer

echo ================================
echo UMITAI STARTUP INSTALLER
echo ================================
echo.
echo This is optional. It adds Umitai to Windows startup and creates a desktop shortcut.
echo For a normal demo use start.bat.
echo.

echo [1/3] Installing shortcut dependencies...
python -m pip install pywin32 winshell
if errorlevel 1 (
    echo Failed to install optional shortcut dependencies.
    echo Startup script can still be created, but the desktop shortcut may fail.
)

echo.
echo [2/3] Creating startup files...
python service_installer.py
if errorlevel 1 (
    echo Failed to create startup files.
    pause
    exit /b 1
)

echo.
echo [3/3] Done.
echo.
echo Umitai can now start with Windows and is available on the local network.
echo Manual launch: start_service.bat
echo.
pause
