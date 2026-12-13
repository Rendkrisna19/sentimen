@echo off
REM Menjalankan layanan ML (port 8001) dan aplikasi web (port 8000) di dua jendela terpisah.
start "Layanan ML (8001)" cmd /k "%~dp0ml-service\run.bat"
start "Aplikasi Web (8000)" cmd /k "%~dp0web-app\serve.bat"
echo Menunggu server siap...
timeout /t 4 >nul
start http://127.0.0.1:8000
