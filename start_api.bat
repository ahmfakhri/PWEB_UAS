@echo off
title Mulungin REST API Server
echo ===================================================
echo   MULUNGIN MOBILE REST API (PHP Built-in Server)
echo ===================================================
echo.
echo Pastikan MySQL (Laragon) sudah AKTIF dengan database db_mulungin.
echo.
echo Alamat API yang dapat digunakan:
echo   - Web / Desktop / Windows : http://localhost:8000/api
echo   - Android Emulator        : http://10.0.2.2:8000/api
echo   - HP Fisik (Wi-Fi sama)   : http://^<IP-LAPTOP-ANDA^>:8000/api
echo.
echo Tekan Ctrl+C untuk menghentikan server.
echo ===================================================
echo.
php -S 0.0.0.0:8000
pause
