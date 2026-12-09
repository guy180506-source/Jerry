@echo off
title Jerry - PHP Localhost Server
echo ===================================================
echo   Starting Jerry Gaming Panel ^& Admin Studio
echo   URL: http://localhost:8000
echo ===================================================
echo.

set "PHP_EXE="

where php >nul 2>nul
if %ERRORLEVEL% EQU 0 (
    set "PHP_EXE=php"
)

if not defined PHP_EXE if exist "C:\xampp\php\php.exe" set "PHP_EXE=C:\xampp\php\php.exe"
if not defined PHP_EXE if exist "D:\xampp\php\php.exe" set "PHP_EXE=D:\xampp\php\php.exe"
if not defined PHP_EXE if exist "E:\xampp\php\php.exe" set "PHP_EXE=E:\xampp\php\php.exe"

if not defined PHP_EXE (
    for /d %%d in ("C:\wamp64\bin\php\php*") do (
        if exist "%%d\php.exe" set "PHP_EXE=%%d\php.exe"
    )
)

if not defined PHP_EXE (
    for /d %%d in ("C:\laragon\bin\php\php*") do (
        if exist "%%d\php.exe" set "PHP_EXE=%%d\php.exe"
    )
)

if not defined PHP_EXE (
    echo [!] PHP was not found in PATH or default XAMPP/WAMP/Laragon folders.
    echo     Copy this JerryCollection folder into your XAMPP htdocs folder
    echo     and open http://localhost/JerryCollection/
    echo.
    pause
    exit /b 1
)

echo [OK] Using PHP: %PHP_EXE%
echo [OK] Opening http://localhost:8000 ...
echo.
start http://localhost:8000
"%PHP_EXE%" -S localhost:8000 router.php
