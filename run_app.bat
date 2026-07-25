@echo off
chcp 65001 > nul
title Lango Center Launcher
echo ===================================================
echo   DANG KHOI CHAY HE THONG LANGO CENTER
echo ===================================================
echo.
echo 1. Tu dong mo trinh duyet web (http://127.0.0.1:8000)...
start http://127.0.0.1:8000

echo 2. Dang khoi chạy Web Server PHP...
echo ---------------------------------------------------
echo [LƯU Ý] Đừng đóng cửa sổ này khi đang làm việc.
echo ---------------------------------------------------
echo.

php -S 127.0.0.1:8000
if %errorlevel% neq 0 (
    echo.
    echo [THÔNG BÁO] Không tìm thấy lệnh 'php' trong PATH hệ thống.
    echo Đang thử chạy bằng đường dẫn XAMPP mặc định (C:\xampp\php\php.exe)...
    echo.
    C:\xampp\php\php.exe -S 127.0.0.1:8000
)

pause
