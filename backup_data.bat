@echo off
setlocal
cd /d "%~dp0"

if not exist "backups" mkdir "backups"

for /f %%a in ('powershell -NoProfile -Command "Get-Date -Format yyyyMMdd_HHmmss"') do set "STAMP=%%a"
set "BACKUP_DIR=backups\%STAMP%"
mkdir "%BACKUP_DIR%"

echo Creating Umitai backup: %BACKUP_DIR%

if exist "database.db" copy /y "database.db" "%BACKUP_DIR%\database.db" >nul
if exist "knowledge_base.json" copy /y "knowledge_base.json" "%BACKUP_DIR%\knowledge_base.json" >nul
if exist "clinic_knowledge_base_v2.json" copy /y "clinic_knowledge_base_v2.json" "%BACKUP_DIR%\clinic_knowledge_base_v2.json" >nul
if exist "DEMO.md" copy /y "DEMO.md" "%BACKUP_DIR%\DEMO.md" >nul

echo Backup created.
echo %BACKUP_DIR%

if /i not "%~1"=="--no-pause" pause
