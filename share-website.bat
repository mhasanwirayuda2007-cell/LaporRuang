@echo off
setlocal
title LaporRuang - Link Publik untuk Dibagikan
echo ===================================================
echo   Menyiapkan LaporRuang agar bisa diakses dari HP
echo ===================================================
echo.

if exist public\hot (
    del /f /q public\hot
)

echo [1/3] Membangun aset tampilan (npm run build)...
call npm run build
if errorlevel 1 (
    echo Gagal build Vite. Pastikan Node.js/npm terpasang.
    pause
    exit /b 1
)

echo.
echo [2/3] Menyalakan server Laravel di background...
start /min "LaporRuang Server (Jangan Ditutup)" cmd /c "php artisan serve --host=0.0.0.0 --port=8000"
timeout /t 3 /nobreak >nul

set "CF_BIN="
for /f "delims=" %%i in ('where cloudflared 2^>nul') do set "CF_BIN=%%i"
if "%CF_BIN%"=="" if exist "%ProgramFiles(x86)%\cloudflared\cloudflared.exe" set "CF_BIN=%ProgramFiles(x86)%\cloudflared\cloudflared.exe"
if "%CF_BIN%"=="" if exist "%ProgramFiles%\cloudflared\cloudflared.exe" set "CF_BIN=%ProgramFiles%\cloudflared\cloudflared.exe"
if "%CF_BIN%"=="" if exist "%LocalAppData%\Microsoft\WinGet\Links\cloudflared.exe" set "CF_BIN=%LocalAppData%\Microsoft\WinGet\Links\cloudflared.exe"

echo.
echo ===================================================================
echo   PENTING: JANGAN buka 0.0.0.0:8000 atau localhost:8000 di HP!
echo   Buka dan bagikan HANYA link https://... yang muncul di bawah ini:
echo ===================================================================
echo.

if not "%CF_BIN%"=="" (
    "%CF_BIN%" tunnel --url http://127.0.0.1:8000
) else (
    ssh -o StrictHostKeyChecking=no -R 80:127.0.0.1:8000 nokey@localhost.run
)
pause
