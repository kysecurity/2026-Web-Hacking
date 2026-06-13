@echo off
chcp 65001 >nul
title MyCloset - Server Launcher
color 0B
cls
echo.
echo ==============================================
echo    MyCloset Server Launcher (English)
echo ==============================================
echo.
echo [*] Cleaning up old processes...
taskkill /F /IM node.exe >nul 2>&1
timeout /t 1 /nobreak >nul
echo.

echo [*] Starting Backend Server...
cd /d "%~dp0backend"
start "MyCloset_Server_Window" cmd /k "node index.js"
timeout /t 2 /nobreak >nul
echo.

echo [*] Generating Shareable Tunnelmole Link...
cd /d "%~dp0"
if exist tunnel_url.txt del tunnel_url.txt
start "MyCloset_Tunnel_Window" /min cmd /c "npx --yes tunnelmole 3001 > tunnel_url.txt 2>&1"

set /a "retry=0"
:check_url
timeout /t 1 /nobreak >nul
findstr /C:"http" tunnel_url.txt >nul 2>&1
if %errorlevel% equ 0 goto link_found
set /a "retry+=1"
if %retry% lss 10 goto check_url

:link_found
echo.
echo ==============================================
echo  SERVER IS RUNNING! SHARE THIS LINK:
echo ==============================================
echo.
if exist "%~dp0tunnel_url.txt" (
    node -e "const fs=require('fs');const t=fs.readFileSync('tunnel_url.txt','utf8');const m=t.match(/https:\/\/[a-zA-Z0-9-]+\.(?:tunnelmole\.net|tmole\.run)/);if(m)console.log('   LINK: ' + m[0]);"
) else (
    echo   [Error] Could not generate link.
)
echo.
echo ==============================================
echo  (Or use Local IP: http://192.168.30.169:3001)
echo ==============================================
echo.
pause
