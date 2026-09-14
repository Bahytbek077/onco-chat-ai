@echo off
setlocal
cd /d "%~dp0"

set "UMITAI_URL=http://127.0.0.1:5000/"

powershell -NoProfile -ExecutionPolicy Bypass -Command ^
    "$conn = Get-NetTCPConnection -LocalPort 5000 -ErrorAction SilentlyContinue | Where-Object { $_.State -eq 'Listen' } | Select-Object -First 1; " ^
    "if (-not $conn) { Start-Process -FilePath 'cmd' -ArgumentList '/c start_service.bat' -WorkingDirectory '%CD%' -WindowStyle Hidden; Start-Sleep -Seconds 5 }; " ^
    "Start-Process '%UMITAI_URL%'"

if errorlevel 1 (
    echo Failed to open Umitai.
    echo Try running start.bat, then open %UMITAI_URL%
    pause
    exit /b 1
)
