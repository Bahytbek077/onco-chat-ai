@echo off
setlocal
cd /d "%~dp0"
title Umitai optional tunnel mode

echo ================================
echo UMITAI OPTIONAL TUNNEL MODE
echo ================================
echo.
echo Recommended demo launch: start.bat
echo This script is only for an optional ngrok tunnel.
echo Ollama is optional; database scenarios work without it.
echo.

set "NGROK_PATH="
if exist "tools\ngrok\ngrok.exe" set "NGROK_PATH=tools\ngrok\ngrok.exe"
if not defined NGROK_PATH if exist "ngrok.exe" set "NGROK_PATH=ngrok.exe"
if not defined NGROK_PATH if exist "%USERPROFILE%\Downloads\ngrok-v3-stable-windows-amd64\ngrok.exe" set "NGROK_PATH=%USERPROFILE%\Downloads\ngrok-v3-stable-windows-amd64\ngrok.exe"

if not defined NGROK_PATH (
    echo ngrok.exe was not found.
    echo Start the local demo with start.bat, or install/unblock ngrok first.
    echo Local network access still works from the address printed by start.bat.
    pause
    exit /b 1
)

echo Starting Umitai server in a separate window...
start "Umitai server" cmd /k start.bat

echo Waiting for the local server...
timeout /t 5 /nobreak >nul

echo Starting ngrok tunnel...
start "ngrok tunnel" cmd /k "%NGROK_PATH%" http 127.0.0.1:5000

echo.
echo Local:  http://127.0.0.1:5000
echo Public: see the ngrok window
echo.
pause
