@echo off
setlocal
cd /d "%~dp0"

if not exist "logs\umitai_service.log" (
    echo logs\umitai_service.log was not found.
    echo Start Umitai with start_service.bat or install_service.bat first.
    pause
    exit /b 1
)

echo ================================
echo LAST UMITAI SERVICE LOG LINES
echo ================================
echo.
powershell -NoProfile -ExecutionPolicy Bypass -Command "Get-Content -LiteralPath 'logs\umitai_service.log' -Tail 120"
echo.
if /i not "%~1"=="--no-pause" pause
