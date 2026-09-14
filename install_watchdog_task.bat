@echo off
setlocal
cd /d "%~dp0"

net session >nul 2>&1
if not "%errorlevel%"=="0" (
    echo Requesting administrator permissions...
    powershell -NoProfile -ExecutionPolicy Bypass -Command "Start-Process -FilePath '%~f0' -Verb RunAs"
    exit /b
)

echo Installing Umitai watchdog scheduled task...

powershell -NoProfile -ExecutionPolicy Bypass -File "%CD%\install_watchdog_task.ps1" -ProjectDir "%CD%"
if errorlevel 1 (
    echo Failed to install watchdog task.
    pause
    exit /b 1
)

echo Watchdog task installed.
echo It will start after Windows logon and check Umitai every 60 seconds.
if /i not "%~1"=="--no-pause" pause
