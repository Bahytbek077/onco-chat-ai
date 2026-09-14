@echo off
setlocal
cd /d "%~dp0"

for /f "delims=" %%a in ('python -m site --user-site 2^>nul') do set "PYTHON_USER_SITE=%%a"
if defined PYTHON_USER_SITE if exist "%PYTHON_USER_SITE%" set "PYTHONPATH=%PYTHON_USER_SITE%;%PYTHONPATH%"

python watchdog.py

if /i not "%~1"=="--no-pause" pause
