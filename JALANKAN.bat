@echo off
cd /d "%~dp0"
set PHPEXE=C:\xampp\php\php.exe
if not exist "%PHPEXE%" set PHPEXE=php
echo Server berjalan di http://localhost:8000 - jangan tutup jendela ini.
start "" http://localhost:8000/login.php
"%PHPEXE%" -S localhost:8000
