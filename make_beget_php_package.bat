@echo off
setlocal
cd /d "%~dp0"

powershell -NoProfile -ExecutionPolicy Bypass -File "%CD%\make_beget_php_package.ps1"

if /i not "%~1"=="--no-pause" pause
