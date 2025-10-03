@echo off
echo Starting GPS Data Synchronization Service...
echo This will sync GPS data continuously. Press Ctrl+C to stop.
echo.

cd /d "d:\MAGANG\web-forklift"

REM Default device and interval, can be changed
set DEVICE=ATL001
set INTERVAL=30

REM Check if parameters provided
if not "%1"=="" set DEVICE=%1
if not "%2"=="" set INTERVAL=%2

echo Running continuous sync for device: %DEVICE%
echo Sync interval: %INTERVAL% seconds
echo.

php artisan gps:continuous-sync --device=%DEVICE% --interval=%INTERVAL%

echo.
echo GPS Synchronization stopped.
pause