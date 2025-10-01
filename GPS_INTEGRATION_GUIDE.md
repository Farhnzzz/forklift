# GPS Tracker Integration - Migration to Real IoT Data

## Overview
This document outlines the migration from seeder-based dummy data to real GPS tracker data from the IoT endpoint `https://gpstracker.atlasdigitalize.com/api/gps-tracks/device/ATL001`.

## What Changed

### 1. New GPS Service Layer
- **File**: `app/Services/GpsTrackerService.php`
- **Purpose**: Handles communication with external GPS API
- **Features**:
  - Fetches real-time GPS data from IoT device
  - Caches data to prevent excessive API calls
  - Transforms API response to our internal format
  - Provides GPS track history for path visualization
  - Determines forklift status based on GPS data

### 2. Enhanced Database Schema
- **Migration**: `add_gps_device_id_to_forklifts_table`
  - Added `gps_device_id` column to map forklifts to GPS devices
- **Migration**: `add_gps_fields_to_forklift_locations_table`
  - Added `gps_timestamp` for actual GPS timestamp
  - Added `raw_gps_data` for storing complete GPS payload

### 3. Updated Models
- **Forklift Model**: Added `gps_device_id` to fillable fields
- **ForkliftLocation Model**: Added GPS-related fields with proper casting

### 4. Enhanced Controller
- **ForkliftController**: Modified to use real GPS data
- **New Methods**:
  - `syncAllForkliftData()`: Sync GPS data for all forklifts
  - `syncForkliftData()`: Sync GPS data for individual forklift
  - `forceSync()`: Manual GPS sync endpoint
  - `getGpsStatus()`: Get GPS connection status
  - `testGpsConnection()`: Test individual device connection

### 5. Automated Sync Command
- **File**: `app/Console/Commands/SyncGpsData.php`
- **Purpose**: Command-line tool to sync GPS data
- **Usage**: 
  - `php artisan gps:sync --device=ATL001` (single device)
  - `php artisan gps:sync --all` (all devices)
- **Scheduling**: Configured to run every minute via `routes/console.php`

### 6. Monitoring Dashboard
- **File**: `resources/views/gps-dashboard.html`
- **Features**:
  - Real-time GPS status monitoring
  - Force sync functionality
  - GPS connection testing
  - Activity logging
  - Auto-refresh every 30 seconds

### 7. New API Endpoints
- `GET /forklift/gps-status` - Get GPS connection status for all forklifts
- `POST /forklift/sync` - Force synchronization of GPS data
- `GET /forklift/test-gps/{deviceId}` - Test GPS connection for specific device
- `GET /gps-dashboard` - Access GPS monitoring dashboard

## How It Works

### Data Flow
1. **Real-time Sync**: GPS data is fetched from `https://gpstracker.atlasdigitalize.com/api/gps-tracks/device/ATL001`
2. **Data Transformation**: Raw GPS data is transformed to match our internal format
3. **Storage**: Processed data is stored in `forklift_locations` table
4. **Status Update**: Forklift status is updated based on GPS data freshness and movement
5. **Area Detection**: Forklift area is automatically updated based on GPS coordinates

### GPS Data Format
The external API returns data in this format:
```json
{
  "success": true,
  "data": [
    {
      "id": 107,
      "gps_device_id": 1,
      "latitude": "-6.9919692",
      "longitude": "110.3674413",
      "speed": "0",
      "course": "0",
      "direction": "Diam",
      "devices_timestamp": null,
      "created_at": "2025-09-29T05:00:00Z"
    }
  ]
}
```

### Data Mapping
- `latitude` → `latitude` (float)
- `longitude` → `longitude` (float)
- `speed` → `speed` (float, km/h)
- `course` → `heading` (integer, degrees)
- `created_at` → `gps_timestamp` (datetime)
- Full record → `raw_gps_data` (JSON)

## Setup Instructions

### 1. Run Migrations
```bash
php artisan migrate
```

### 2. Update Seeders (if needed)
```bash
php artisan migrate:refresh --seed
```

### 3. Start GPS Sync Service
Option A: Manual sync
```bash
php artisan gps:sync --all
```

Option B: Continuous sync (Windows)
```bash
start-gps-sync.bat
```

Option C: Schedule-based (requires Laravel scheduler)
```bash
php artisan schedule:work
```

### 4. Test the System
1. Visit `/forklift` for the main tracking interface
2. Visit `/gps-dashboard` for GPS monitoring
3. Use API endpoints for integration testing

## Configuration

### Forklift-to-Device Mapping
Currently configured in the seeder:
- Forklift `FL-001` → GPS Device `ATL001`

To add more forklifts, update the seeder or add records manually:
```sql
INSERT INTO forklifts (unit_id, gps_device_id, operator, status) 
VALUES ('FL-002', 'ATL002', 'Operator Name', 'active');
```

### Cache Settings
GPS data is cached for 1 minute to balance real-time accuracy with API rate limits. Adjust in `GpsTrackerService.php`:
```php
$this->gpsService->getCachedDeviceData($deviceId, 1); // 1 minute cache
```

### Sync Frequency
Current sync frequency is every minute. Adjust in `routes/console.php`:
```php
Schedule::command('gps:sync --all')->everyMinute();  // Change as needed
```

## Monitoring & Troubleshooting

### Check GPS Status
```bash
php artisan gps:sync --device=ATL001
```

### View Logs
GPS sync operations are logged to `storage/logs/laravel.log`

### Test API Connection
```bash
# PowerShell
Invoke-WebRequest -Uri "https://gpstracker.atlasdigitalize.com/api/gps-tracks/device/ATL001"

# Or visit the dashboard test function
/gps-dashboard → Test GPS Connection
```

### Database Verification
```sql
-- Check latest GPS data
SELECT f.unit_id, fl.latitude, fl.longitude, fl.speed, fl.gps_timestamp 
FROM forklifts f 
LEFT JOIN forklift_locations fl ON f.id = fl.forklift_id 
WHERE fl.created_at = (
    SELECT MAX(created_at) FROM forklift_locations fl2 WHERE fl2.forklift_id = f.id
);
```

## Benefits of Real GPS Integration

1. **Real-time Accuracy**: Data comes directly from GPS devices, not simulated
2. **Continuous Updates**: System automatically stays current with IoT data
3. **Scalability**: Easy to add more GPS devices and forklifts
4. **Monitoring**: Built-in dashboard for system health monitoring
5. **Flexibility**: Configurable sync frequency and caching
6. **Reliability**: Includes error handling and retry mechanisms
7. **Path History**: Real GPS tracks for accurate movement analysis

## Future Enhancements

1. **Multiple Devices**: Extend to support multiple GPS devices
2. **Real-time WebSocket**: Push updates to frontend without polling
3. **Alert System**: Notifications for offline devices or geofence violations
4. **Analytics**: Historical reporting and trend analysis
5. **Mobile App**: Native mobile interface for field operations
6. **API Authentication**: Secure access to GPS endpoints if required