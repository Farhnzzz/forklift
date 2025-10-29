# GPS Sync Commands - User Guide

## Overview
Sistem GPS sync untuk forklift tracking telah diperbaiki dengan fitur-fitur berikut:
- **Anti-duplikasi data**: Tidak akan menyimpan data GPS yang sama berulang kali
- **Deteksi berhenti 10 menit**: Forklift dianggap berhenti jika tidak bergerak selama 10 menit
- **Sync berkelanjutan**: Command untuk melakukan sinkronisasi otomatis dengan interval tertentu
- **🆕 Automatic Backlog Recovery**: Otomatis mendeteksi dan mengambil data yang hilang saat device reconnect

## Available Commands

### 1. GPS Sync (Single Run)
```bash
php artisan gps:sync --device=ATL001
php artisan gps:sync --all
```
**Deskripsi**: Melakukan sinkronisasi GPS sekali untuk device tertentu atau semua device.

**Options**:
- `--device=DEVICE_ID`: Sync device tertentu (bisa digunakan multiple: `--device=ATL001 --device=ATL002`)
- `--all`: Sync semua device yang terdaftar di database

### 2. GPS Continuous Sync (With Backlog Detection!) 🔥
```bash
php artisan gps:continuous-sync --device=ATL001 --interval=30
php artisan gps:continuous-sync --all --interval=10
```
**Deskripsi**: Melakukan sinkronisasi GPS secara berkelanjutan dengan interval tertentu. **Sekarang dengan deteksi backlog otomatis!**

**Options**:
- `--device=DEVICE_ID`: Sync device tertentu (bisa multiple)
- `--all`: Sync semua device
- `--interval=SECONDS`: Interval dalam detik (minimum 5 detik, default 30 detik)

**Fitur Baru - Automatic Backlog Recovery:**
- ✅ Deteksi otomatis jika ada gap data (>15 menit)
- ✅ Fetch semua data yang hilang saat device reconnect
- ✅ Progress tracking untuk batch besar
- ✅ Warning jika gap terlalu besar (>2 jam)

**Cara menghentikan**: Tekan `Ctrl+C`

### 3. GPS Import History
```bash
php artisan gps:import-history --all
php artisan gps:import-history --device=ATL001
```
**Deskripsi**: Import data historis GPS dari API eksternal.

## Batch File untuk Windows

### Menjalankan dengan Batch File
```batch
# Default (ATL001, interval 30 detik)
start-gps-sync.bat

# Custom device dan interval
start-gps-sync.bat ATL002 10
```

## Fitur Anti-Duplikasi

### 1. Pengecekan berdasarkan GPS Timestamp
Sistem memeriksa apakah data dengan `gps_timestamp` yang sama sudah ada di database.

### 2. Pengecekan Koordinat dan Waktu
Jika koordinat sama dalam radius ~10 meter dan dalam waktu 1 menit, data tidak akan disimpan.

## Fitur Deteksi Berhenti 10 Menit

### Logic Deteksi
1. **Kecepatan > 1.0**: Pasti bergerak (MOVING)
2. **Data kurang dari 3 record**: Gunakan deteksi kecepatan < 0.5
3. **Analisis 10 menit terakhir**: Jika tidak ada pergerakan signifikan (>10 meter) dalam 10 menit = STOPPED

### Status yang Ditampilkan
- `MOVING`: Forklift sedang bergerak
- `STOPPED`: Forklift berhenti lebih dari 10 menit

## Examples

### Sync sekali untuk device ATL001
```bash
php artisan gps:sync --device=ATL001
```
Output:
```
Starting GPS data synchronization...
Syncing data for device: ATL001
✓ Updated FL-001: lat=-6.9919317, lng=110.3674427, speed=0.01852, status=STOPPED
GPS data synchronization completed.
```

### Continuous sync dengan interval 10 detik
```bash
php artisan gps:continuous-sync --device=ATL001 --interval=10
```
Output:
```
Starting continuous GPS synchronization...
Interval: 10 seconds
Devices: ATL001
Press Ctrl+C to stop

--- Sync #1 at 2025-10-16 10:35:00 ---
Syncing data for device: ATL001
✓ Updated FL-001: lat=-6.9919317, lng=110.3674427, speed=0.01852, status=MOVING
Waiting 8.78 seconds until next sync...

--- Sync #2 at 2025-10-03 06:35:10 ---
Syncing data for device: ATL001
No new GPS data for device ATL001
Waiting 8.99 seconds until next sync...
```
### Large Backlog Recovery
Jika gap > 2 jam, gunakan recovery command terpisah:
```bash
php artisan gps:recover-backlog --device=ATL001 --hours=24
```
## Troubleshooting

### Error: Command not found
Jika command `gps:continuous-sync` tidak ditemukan:
```bash
php artisan cache:clear
composer dump-autoload
```

### Interval terlalu kecil
```
ERROR: Interval must be at least 5 seconds
```
**Solution**: Gunakan interval minimal 5 detik.

### No new GPS data
Jika selalu menampilkan "No new GPS data":
1. Pastikan API eksternal memberikan data baru
2. Check koneksi ke API GPS tracker
3. Verifikasi device ID sudah benar

## Best Practices

1. **Interval yang Disarankan**:
   - Production: 30-60 detik
   - Testing: 10-15 detik
   - Development: 5-10 detik

2. **Monitoring**:
   - Gunakan log Laravel untuk monitoring error
   - Check database untuk memastikan data tersimpan
   - Monitor performa API eksternal

3. **Resource Management**:
   - Jangan gunakan interval terlalu kecil untuk production
   - Monitor penggunaan CPU dan memory
   - Gunakan background process untuk continuous sync

## Database Changes

### New Fields in forklift_locations table:
- `gps_timestamp`: Timestamp dari GPS tracker (untuk anti-duplikasi)
- `is_stopped`: Boolean status berhenti berdasarkan analisis 10 menit

### Improved Logic:
- Duplicate detection berdasarkan `gps_timestamp`
- Movement analysis untuk status `is_stopped`
- Better error handling dan logging