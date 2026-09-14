@echo off
setlocal
cd /d "%~dp0"

powershell -NoProfile -ExecutionPolicy Bypass -File "%CD%\watchdog_task_check.ps1"
set "CHECK_EXIT=%errorlevel%"

if /i not "%~1"=="--no-pause" pause
exit /b %CHECK_EXIT%
