@echo off
setlocal

cd /d "%~dp0"

set "PYTHON_USER_SITE=%APPDATA%\Python\Python314\site-packages"
for /f "delims=" %%a in ('python -m site --user-site 2^>nul') do set "PYTHON_USER_SITE=%%a"
if exist "%PYTHON_USER_SITE%" (
    set "PYTHONPATH=%PYTHON_USER_SITE%;%PYTHONPATH%"
)

python audit_scenarios.py
