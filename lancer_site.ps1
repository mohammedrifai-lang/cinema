# Script PowerShell pour lancer Cine Marina Saidia
Write-Host "========================================================" -ForegroundColor Cyan
Write-Host "   Lancement de la plateforme Ciné Marina Saïdia" -ForegroundColor Yellow
Write-Host "========================================================" -ForegroundColor Cyan

$root = $PSScriptRoot

# 1. Démarrer MySQL (XAMPP) si pas déjà actif
Write-Host "`n[1/3] Vérification de MySQL..." -ForegroundColor Green
$mysqlRunning = Get-Process mysqld -ErrorAction SilentlyContinue
if (-not $mysqlRunning) {
    if (Test-Path "C:\xampp1\mysql\bin\mysqld.exe") {
        Start-Process "C:\xampp1\mysql\bin\mysqld.exe" -ArgumentList "--defaults-file=C:\xampp1\mysql\bin\my.ini --standalone" -WindowStyle Hidden
        Write-Host "      MySQL démarré en arrière-plan." -ForegroundColor Gray
    } else {
        Write-Host "      Pensez à lancer MySQL depuis XAMPP Control Panel." -ForegroundColor Yellow
    }
} else {
    Write-Host "      MySQL est déjà actif." -ForegroundColor Gray
}

# 2. Démarrer Backend Symfony (Port 8000)
Write-Host "`n[2/3] Démarrage du Backend Symfony (Port 8000)..." -ForegroundColor Green
Start-Process powershell -ArgumentList "-NoExit", "-Command", "cd '$root\backend'; php -S 127.0.0.1:8000 -t public/"

Start-Sleep -Seconds 2

# 3. Démarrer Frontend React (Port 3000)
Write-Host "`n[3/3] Démarrage du Frontend React (Port 3000)..." -ForegroundColor Green
Start-Process powershell -ArgumentList "-NoExit", "-Command", "cd '$root'; npm run dev"

Start-Sleep -Seconds 2

# 4. Ouvrir les pages web
Write-Host "`n========================================================" -ForegroundColor Cyan
Write-Host "   Serveurs opérationnels !" -ForegroundColor Green
Write-Host "   - Site Public  : http://localhost:3000" -ForegroundColor White
Write-Host "   - Espace Admin : http://127.0.0.1:8000/admin" -ForegroundColor White
Write-Host "========================================================`n" -ForegroundColor Cyan

Start-Process "http://localhost:3000"
Start-Process "http://127.0.0.1:8000/admin"
