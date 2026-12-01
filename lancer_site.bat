@echo off
title Lancement de Cine Marina Saidia
chcp 65001 >nul
echo ========================================================
echo   Lancement de la plateforme Cine Marina Saidia
echo ========================================================
echo.

REM 1. Demarrage de MySQL (XAMPP) si besoin
echo [1/3] Demarrage de la base de donnees MySQL...
start "" "C:\xampp1\mysql\bin\mysqld.exe" --defaults-file="C:\xampp1\mysql\bin\my.ini" --standalone >nul 2>&1
timeout /t 2 /nobreak >nul

REM 2. Demarrage du Backend Symfony (Port 8000)
echo [2/3] Demarrage du Backend Symfony (Port 8000)...
start "Backend Symfony - Cine Marina" cmd /k "cd /d %~dp0backend && php -S 127.0.0.1:8000 -t public/"
timeout /t 2 /nobreak >nul

REM 3. Demarrage du Frontend React Vite (Port 3000)
echo [3/3] Demarrage du Frontend React (Port 3000)...
start "Frontend React - Cine Marina" cmd /k "cd /d %~dp0 && npm run dev"
timeout /t 3 /nobreak >nul

REM 4. Ouverture dans le navigateur
echo.
echo ========================================================
echo   Serveurs lances avec succes !
echo   - Site Spectateur : http://localhost:3000
echo   - Espace Admin    : http://127.0.0.1:8000/admin
echo ========================================================
echo.

start http://localhost:3000
start http://127.0.0.1:8000/admin

pause
