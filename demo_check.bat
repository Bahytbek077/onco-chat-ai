@echo off
setlocal
cd /d "%~dp0"

echo ================================
echo UMITAI DEMO CHECK
echo ================================
echo.

for /f "delims=" %%a in ('python -m site --user-site 2^>nul') do set "PYTHON_USER_SITE=%%a"
if defined PYTHON_USER_SITE if exist "%PYTHON_USER_SITE%" set "PYTHONPATH=%PYTHON_USER_SITE%;%PYTHONPATH%"

echo [1/10] Config check
python config_check.py
if errorlevel 1 (
    echo Config check failed.
    if /i not "%~1"=="--no-pause" pause
    exit /b 1
)
echo.

echo [2/10] Current network address
powershell -NoProfile -ExecutionPolicy Bypass -Command "$ip = (Get-NetIPConfiguration | Where-Object { $_.IPv4DefaultGateway -ne $null -and $_.NetAdapter.Status -eq 'Up' } | Select-Object -First 1 -ExpandProperty IPv4Address).IPAddress; if ($ip) { Write-Host ('Open from another PC: http://' + $ip + ':5000/') } else { Write-Host 'Network IP was not detected.' }"
echo.

echo [3/10] Server port
powershell -NoProfile -ExecutionPolicy Bypass -Command "$conn = Get-NetTCPConnection -LocalPort 5000 -ErrorAction SilentlyContinue | Where-Object { $_.State -eq 'Listen' } | Select-Object -First 1; if ($conn) { Write-Host 'Port 5000 is listening.' } else { Write-Host 'Port 5000 is not listening. Run start.bat first.'; exit 1 }"
echo.

echo [4/10] Health check
powershell -NoProfile -ExecutionPolicy Bypass -Command "try { $r = Invoke-WebRequest -Uri 'http://127.0.0.1:5000/api/health' -UseBasicParsing -TimeoutSec 10; Write-Host ('HTTP ' + $r.StatusCode); Write-Host $r.Content } catch { Write-Host ('Health check failed: ' + $_.Exception.Message); exit 1 }"
echo.

echo [5/10] Watchdog check
cmd /c watchdog_check.bat --no-pause
if errorlevel 1 (
    echo Watchdog check failed.
    if /i not "%~1"=="--no-pause" pause
    exit /b 1
)
echo.

echo [6/10] Watchdog scheduled task check
cmd /c watchdog_task_check.bat --no-pause
if errorlevel 1 (
    echo Watchdog scheduled task is not ready. Run install_watchdog_task.bat as administrator.
)
echo.

echo [7/10] Admin knowledge editor check
python admin_check.py
if errorlevel 1 (
    echo Admin check failed.
    if /i not "%~1"=="--no-pause" pause
    exit /b 1
)
echo.

echo [8/10] Full scenario audit
python audit_scenarios.py
if errorlevel 1 (
    echo Scenario audit failed.
    if /i not "%~1"=="--no-pause" pause
    exit /b 1
)

echo.
echo [9/10] Demo scenario audit
python demo_scenarios.py --summary
if errorlevel 1 (
    echo Demo scenario audit failed.
    if /i not "%~1"=="--no-pause" pause
    exit /b 1
)

echo.
echo [10/10] Account history check
python account_history_check.py
if errorlevel 1 (
    echo Account history check failed.
    if /i not "%~1"=="--no-pause" pause
    exit /b 1
)

echo.
echo Firewall rule
powershell -NoProfile -ExecutionPolicy Bypass -Command "$rule = Get-NetFirewallRule -DisplayName 'Umitai Flask 5000' -ErrorAction SilentlyContinue; if ($rule) { $rule | Format-List DisplayName,Enabled,Direction,Action,Profile } else { Write-Host 'Firewall rule is missing. Run setup_firewall.bat as administrator.' }"

echo.
echo Demo check finished.
if /i not "%~1"=="--no-pause" pause
