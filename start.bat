@echo off
setlocal

cd /d "%~dp0"

echo ========================================
echo Umitai demo server
echo ========================================
echo.

echo [1/3] Checking Python...
python --version >nul 2>&1
if errorlevel 1 (
    echo Python was not found. Install Python and try again.
    pause
    exit /b 1
)

if not exist ".env" (
    echo .env was not found.
    echo Copy .env.example to .env and set SECRET_KEY.
    pause
    exit /b 1
)

set "PYTHON_USER_SITE=%APPDATA%\Python\Python314\site-packages"
for /f "delims=" %%a in ('python -m site --user-site 2^>nul') do set "PYTHON_USER_SITE=%%a"
if exist "%PYTHON_USER_SITE%" (
    set "PYTHONPATH=%PYTHON_USER_SITE%;%PYTHONPATH%"
)

echo [2/3] Checking dependencies...
python -c "import flask, flask_cors, requests, dotenv, waitress" >nul 2>&1
if errorlevel 1 (
    echo Installing local dependencies...
    python -m pip install -r requirements.txt
    if errorlevel 1 (
        echo Dependency installation failed.
        pause
        exit /b 1
    )
)

echo [3/3] Network addresses...
echo Local:   http://127.0.0.1:5000

for /f "tokens=2 delims=:" %%a in ('ipconfig ^| findstr /c:"IPv4 Address" /c:"IPv4-?????" /c:"IPv4"') do (
    set "LOCAL_IP=%%a"
)

if defined LOCAL_IP (
    set "LOCAL_IP=%LOCAL_IP: =%"
    echo Network: http://%LOCAL_IP%:5000
)

echo.
echo Scenario check: check_scenarios.bat
echo Ollama is optional for demo; knowledge-base scenarios work without it.
echo Press Ctrl+C to stop the server.
echo.

python run_server.py

pause
