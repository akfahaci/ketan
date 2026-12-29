@echo off
rem Seperti jalankan-ketan.bat, tetapi KETAN juga bisa dibuka dari HP di Wi-Fi yang sama. Pakai hanya di Wi-Fi rumah atau kantor sendiri.
setlocal enableextensions
title KETAN untuk HP
cd /d "%~dp0"
if not exist .env copy /y env-lokal.txt .env >nul

rem Kalau PHP 8.2 tidak ditemukan sendiri, tulis letaknya di baris berikut, contoh: set "PHP=C:\php82\php.exe"
set "PHP="

if defined PHP call :periksa "%PHP%"
if defined PHP goto jalan
for /d %%D in (C:\xampp* D:\xampp* E:\xampp*) do call :periksa "%%~D\php\php.exe"
for /d %%D in (C:\php* D:\php* C:\xampp\php* D:\xampp\php* C:\tools\php* C:\laragon\bin\php\php* D:\laragon\bin\php\php* C:\wamp64\bin\php\php*) do call :periksa "%%~D\php.exe"
for %%P in (php.exe) do if not "%%~$PATH:P"=="" call :periksa "%%~$PATH:P"
if defined PHP goto jalan

:tanya
echo.
echo PHP 8.2 belum ditemukan.
echo Buka folder tempat PHP 8.2 dipasang, lalu seret berkas php.exe ke jendela ini dan tekan Enter.
set "JAWAB="
set /p "JAWAB=Letak php.exe: "
if not defined JAWAB goto gagal
set "JAWAB=%JAWAB:"=%"
call :periksa "%JAWAB%"
if not defined PHP goto gagal

:jalan
for %%F in ("%PHP%") do set "EXT=%%~dpFext"
echo.
echo Memakai %PHP%
echo.
"%PHP%" -n app\Lokal\alamat.php
echo.
echo Biarkan jendela ini terbuka. Tutup jendela ini untuk menghentikan KETAN.
echo.
if not defined KETAN_TANPA_BROWSER start "" http://localhost:8082/
"%PHP%" -n -d extension_dir="%EXT%" -d extension=mbstring -d extension=intl -d extension=mysqli -d extension=openssl -d extension=fileinfo -d extension=zip -d extension=curl -S 0.0.0.0:8082 -t public vendor\codeigniter4\framework\system\rewrite.php
echo.
echo KETAN berhenti. Bila tertulis Failed to listen, tutup dulu jendela KETAN yang lain.
echo Bila ada pesan galat di atas, kirimkan fotonya.
pause
exit /b

:gagal
echo.
echo Berkas itu bukan PHP 8.2 ke atas. Tutup jendela ini lalu coba lagi.
pause
exit /b 1

rem Memilih PHP pertama yang versinya 8.2 ke atas.
:periksa
if defined PHP if not "%PHP%"=="%~1" exit /b
set "PHP="
if not exist "%~1" exit /b
"%~1" -n -r "exit(PHP_VERSION_ID >= 80200 ? 0 : 1);" >nul 2>&1
if not errorlevel 1 set "PHP=%~1"
exit /b
