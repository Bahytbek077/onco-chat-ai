@echo off
setlocal

cd /d "%~dp0"

set "PYTHON_USER_SITE=%APPDATA%\Python\Python314\site-packages"
for /f "delims=" %%a in ('python -m site --user-site 2^>nul') do set "PYTHON_USER_SITE=%%a"
if exist "%PYTHON_USER_SITE%" (
    set "PYTHONPATH=%PYTHON_USER_SITE%;%PYTHONPATH%"
)

if not exist ".env" (
    echo .env was not found.
    echo Copy .env.example to .env and set SECRET_KEY.
    pause
    exit /b 1
)

python -c "import flask, waitress, dotenv" >nul 2>&1
if errorlevel 1 (
    echo Local dependencies are missing for this Python.
    echo Run: python -m pip install -r requirements.txt
    pause
    exit /b 1
)

echo Starting Umitai local server...
echo Local: http://127.0.0.1:5000

for /f "tokens=2 delims=:" %%a in ('ipconfig ^| findstr /c:"IPv4 Address" /c:"IPv4-?????" /c:"IPv4"') do (
    set "LOCAL_IP=%%a"
)

if defined LOCAL_IP (
    set "LOCAL_IP=%LOCAL_IP: =%"
    echo Network: http://%LOCAL_IP%:5000
)

python run_server.py
