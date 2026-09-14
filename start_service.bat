@echo off
setlocal
cd /d "%~dp0"

for /f "delims=" %%a in ('python -m site --user-site 2^>nul') do set "PYTHON_USER_SITE=%%a"
if defined PYTHON_USER_SITE if exist "%PYTHON_USER_SITE%" set "PYTHONPATH=%PYTHON_USER_SITE%;%PYTHONPATH%"

if not exist "logs" mkdir "logs"
if exist "logs\umitai_service.log" move /y "logs\umitai_service.log" "logs\umitai_service.previous.log" >nul

echo [%date% %time%] Starting Umitai service > "logs\umitai_service.log"
python run_server.py >> "logs\umitai_service.log" 2>&1
echo [%date% %time%] Umitai service stopped with code %errorlevel% >> "logs\umitai_service.log"
