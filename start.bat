@echo off
rem Double-click to open the site on this computer: http://localhost:8000
cd /d "%~dp0"
where php >nul 2>nul || (echo PHP is not installed. Run this once, then open a new window: & echo    winget install PHP.PHP.8.3 & pause & exit /b)
for /f "delims=" %%i in ('php -r "echo realpath(dirname(PHP_BINARY).'/ext') ?: ini_get('extension_dir');"') do set EXT=%%i
set SETUP_KEY=alloloa-local-setup
start "" http://localhost:8000/admin
php -d extension_dir="%EXT%" -d extension=mbstring -d extension=pdo_sqlite -d extension=gd -d extension=exif -d extension=openssl -d upload_max_filesize=20M -d post_max_size=80M -S localhost:8000 -t public public/index.php
pause
