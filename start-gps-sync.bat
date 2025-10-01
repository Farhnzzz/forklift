@echo off
echo Starting GPS Data Synchronization Service...
echo This will sync GPS data every 30 seconds. Press Ctrl+C to stop.
echo.

:loop
echo [%date% %time%] Syncing GPS data...
cd /d "d:\MAGANG\web-forklift"
php artisan gps:sync --all
echo [%date% %time%] Sync completed. Waiting 30 seconds...
timeout /t 30 /nobreak >nul
goto loop