@echo off
setlocal
cd /d "%~dp0"

set "NO_PAUSE=0"
if /i "%~1"=="--no-pause" set "NO_PAUSE=1"
if /i "%~2"=="--no-pause" set "NO_PAUSE=1"
if /i "%~3"=="--no-pause" set "NO_PAUSE=1"

if "%~1"=="" goto list_backups
if /i "%~1"=="--no-pause" goto list_backups

goto restore_backup

:list_backups
    python restore_backup.py --list
    echo.
    echo To restore a backup, run:
    echo restore_backup.bat BACKUP_FOLDER_NAME
    echo.
    echo To restore only one file:
    echo restore_backup.bat BACKUP_FOLDER_NAME database.db
    echo restore_backup.bat BACKUP_FOLDER_NAME knowledge_base.json
    echo restore_backup.bat BACKUP_FOLDER_NAME clinic_knowledge_base_v2.json
    if not "%NO_PAUSE%"=="1" pause
    exit /b 0

:restore_backup
set "BACKUP_NAME=%~1"
set "FILE_ARG="
if not "%~2"=="" if /i not "%~2"=="--no-pause" set "FILE_ARG=--file %~2"

echo Restoring backup: %BACKUP_NAME%
echo A safety backup of current files will be created first.
python restore_backup.py --backup "%BACKUP_NAME%" %FILE_ARG%

if errorlevel 1 (
    echo Restore failed.
    if not "%NO_PAUSE%"=="1" pause
    exit /b 1
)

echo Restore finished.
if not "%NO_PAUSE%"=="1" pause
