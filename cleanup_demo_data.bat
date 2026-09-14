@echo off
setlocal
cd /d "%~dp0"

set "APPLY=0"
set "NO_PAUSE=0"
if /i "%~1"=="--apply" set "APPLY=1"
if /i "%~2"=="--apply" set "APPLY=1"
if /i "%~1"=="--no-pause" set "NO_PAUSE=1"
if /i "%~2"=="--no-pause" set "NO_PAUSE=1"

if "%APPLY%"=="1" (
    call backup_data.bat --no-pause
    python cleanup_demo_data.py --apply
) else (
    python cleanup_demo_data.py
    echo.
    echo Dry-run only. To delete demo/test data, run:
    echo cleanup_demo_data.bat --apply
)

if errorlevel 1 (
    echo Cleanup check failed.
    if not "%NO_PAUSE%"=="1" pause
    exit /b 1
)

if not "%NO_PAUSE%"=="1" pause
