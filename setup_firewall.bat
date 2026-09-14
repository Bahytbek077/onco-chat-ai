@echo off
setlocal
cd /d "%~dp0"

net session >nul 2>&1
if not "%errorlevel%"=="0" (
    echo Requesting administrator permissions...
    powershell -NoProfile -ExecutionPolicy Bypass -Command "Start-Process -FilePath '%~f0' -Verb RunAs"
    exit /b
)

echo Configuring Windows Firewall for Umitai...

powershell -NoProfile -ExecutionPolicy Bypass -Command ^
    "$rule = Get-NetFirewallRule -DisplayName 'Umitai Flask 5000' -ErrorAction SilentlyContinue; " ^
    "if ($rule) { Set-NetFirewallRule -DisplayName 'Umitai Flask 5000' -Enabled True -Direction Inbound -Action Allow -Profile Private } " ^
    "else { New-NetFirewallRule -DisplayName 'Umitai Flask 5000' -Direction Inbound -Protocol TCP -LocalPort 5000 -Action Allow -Profile Private | Out-Null }; " ^
    "Get-NetFirewallRule -DisplayName 'Umitai Flask 5000' | Format-List DisplayName,Enabled,Direction,Action,Profile"

if errorlevel 1 (
    echo Failed to configure firewall.
    pause
    exit /b 1
)

echo.
echo Done. Port 5000 is allowed for Private networks.
echo Use start.bat, then open http://THIS_PC_IP:5000/chat from another PC on the same Wi-Fi.
echo.
pause
