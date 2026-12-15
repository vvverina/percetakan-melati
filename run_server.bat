@echo off
title Percetakan Melati Web Server
echo ========================================================
echo   CV. PERCETAKAN MELATI - SISTEM PEMESANAN ONLINE
echo   Layanan Cetak By Request & Terima Jadi
echo ========================================================
echo.
echo Server berjalan pada: http://localhost:8000
echo.
echo Akun Demo:
echo - Admin: admin@melati.com / admin123
echo - Pelanggan: budi@gmail.com / budi123
echo.
echo Tekan CTRL+C untuk menghentikan server.
echo ========================================================
echo.

IF EXIST "C:\xampp\php\php.exe" (
    "C:\xampp\php\php.exe" -S localhost:8000
) ELSE (
    php -S localhost:8000
)
pause
