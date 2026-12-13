@echo off
REM Menjalankan aplikasi dengan OPcache aktif. Pemakaian:  serve.bat [port]   (default 8000)
REM PHP CLI bawaan tidak memuat OPcache, sehingga tanpa ini setiap request memakan ~1 detik
REM karena framework di-compile ulang. Dengan OPcache turun menjadi ~0,1 detik.
cd /d "%~dp0"
set PORT=%1
if "%PORT%"=="" set PORT=8000
for /f "delims=" %%i in ('php -r "echo dirname(PHP_BINARY);"') do set PHPDIR=%%i
echo Aplikasi berjalan di http://127.0.0.1:%PORT%  (tekan Ctrl+C untuk berhenti)
php -d zend_extension="%PHPDIR%\ext\php_opcache.dll" -d opcache.enable_cli=1 -d opcache.memory_consumption=128 -d opcache.max_accelerated_files=10000 -d opcache.validate_timestamps=1 -d opcache.revalidate_freq=2 -S 127.0.0.1:%PORT% -t public
