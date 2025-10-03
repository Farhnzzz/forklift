<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Services\GpsTrackerService;
use App\Models\Forklift;
use App\Models\ForkliftLocation;
use Illuminate\Support\Facades\Log;

class SyncGpsData extends Command
{
    protected $signature = 'gps:sync {--device=*} {--all}';
    protected $description = 'Sync GPS data from external tracker API';

    private $gpsService;

    public function __construct(GpsTrackerService $gpsService)
    {
        parent::__construct();
        $this->gpsService = $gpsService;
    }

    public function handle()
    {
        $this->info('Starting GPS data synchronization...');

        // Get devices to sync
        $devices = $this->getDevicesToSync();

        if (empty($devices)) {
            $this->error('No devices specified. Use --device=ATL001 or --all');
            return;
        }

        foreach ($devices as $deviceId) {
            $this->syncDeviceData($deviceId);
        }

        $this->info('GPS data synchronization completed.');
    }

    private function getDevicesToSync()
    {
        if ($this->option('all')) {
            // Get all forklift devices from database
            return Forklift::pluck('gps_device_id')->filter()->toArray();
        }

        $devices = $this->option('device');
        return is_array($devices) ? $devices : [$devices];
    }

    private function syncDeviceData($deviceId)
    {
        $this->line("Syncing data for device: {$deviceId}");

        try {
            // Get only new GPS data that hasn't been synced yet
            $gpsData = $this->gpsService->getNewDeviceData($deviceId);
            
            if (!$gpsData) {
                $this->line("No new GPS data for device {$deviceId}");
                return;
            }

            // Transform the data
            $transformedData = $this->gpsService->transformGpsData($gpsData, $deviceId);
            
            if (!$transformedData || !$transformedData['latitude'] || !$transformedData['longitude']) {
                $this->warn("Invalid GPS data for device {$deviceId}");
                return;
            }

            // Find the forklift by GPS device ID
            $forklift = Forklift::where('gps_device_id', $deviceId)->first();
            
            if (!$forklift) {
                $this->warn("No forklift found for GPS device {$deviceId}");
                return;
            }

            // Check if this GPS data already exists based on gps_timestamp
            $gpsTimestamp = $transformedData['timestamp'];
            $existingLocation = ForkliftLocation::where('forklift_id', $forklift->id)
                ->where('gps_timestamp', $gpsTimestamp)
                ->first();
            
            if ($existingLocation) {
                $this->line("GPS data already exists for {$forklift->unit_id} at {$gpsTimestamp}");
                return;
            }

            // Additional check: don't sync data older than today
            $gpsTime = strtotime($gpsTimestamp);
            $todayStart = strtotime('today');
            
            if ($gpsTime < $todayStart) {
                $gpsDate = date('Y-m-d', $gpsTime);
                $this->line("Skipping old GPS data for {$forklift->unit_id} from {$gpsDate} (only sync today's data)");
                return;
            }

            // Check if this is duplicate data based on coordinates and time
            $latestLocation = $forklift->latestLocation;
            if ($latestLocation && $latestLocation->gps_timestamp) {
                $timeDiff = abs(strtotime($latestLocation->gps_timestamp) - $gpsTime);
                $coordinateDiff = abs($latestLocation->latitude - $transformedData['latitude']) + 
                                abs($latestLocation->longitude - $transformedData['longitude']);
                
                // If same coordinates (within 10m) and within 5 minutes, skip
                if ($coordinateDiff < 0.0001 && $timeDiff < 300) {
                    $this->line("No new position data for {$forklift->unit_id} (same location within 5 minutes)");
                    return;
                }
            }

            // Final check: ensure we're not syncing data older than what we already have
            if ($latestLocation && $latestLocation->gps_timestamp) {
                $latestTime = strtotime($latestLocation->gps_timestamp);
                if ($gpsTime <= $latestTime) {
                    $this->line("Skipping older GPS data for {$forklift->unit_id} ({$gpsTimestamp} vs {$latestLocation->gps_timestamp})");
                    return;
                }
            }

            // Update forklift area first to get the correct area_id
            $this->updateForkliftArea($forklift, $transformedData['latitude'], $transformedData['longitude']);
            
            // Refresh forklift to get updated area_id
            $forklift->refresh();

            // Determine if forklift is stopped (no movement for 10 minutes)
            $isStoppedStatus = $this->determineStoppedStatus($forklift, $transformedData);

            // Create new location record with correct area_id
            $location = ForkliftLocation::create([
                'forklift_id' => $forklift->id,
                'latitude' => $transformedData['latitude'],
                'longitude' => $transformedData['longitude'],
                'speed' => $transformedData['speed'],
                'heading' => $transformedData['heading'],
                'is_stopped' => $isStoppedStatus,
                'area_id' => $forklift->current_area_id, // Set area_id from forklift
                'gps_timestamp' => $transformedData['timestamp'],
                'raw_gps_data' => json_encode($transformedData['raw_data'])
            ]);

            // Update forklift status and current data
            $status = $this->gpsService->getForkliftStatus($transformedData);
            
            $forklift->update([
                'current_latitude' => $transformedData['latitude'],
                'current_longitude' => $transformedData['longitude'],
                'current_speed' => $transformedData['speed'],
                'status' => $status,
                'last_active_at' => now(),
            ]);

            $statusText = $isStoppedStatus ? 'STOPPED' : 'MOVING';
            $this->info("✓ Updated {$forklift->unit_id}: lat={$transformedData['latitude']}, lng={$transformedData['longitude']}, speed={$transformedData['speed']}, status={$statusText}");

        } catch (\Exception $e) {
            $this->error("Error syncing device {$deviceId}: " . $e->getMessage());
            Log::error("GPS sync error for device {$deviceId}", [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
        }
    }

    private function updateForkliftArea($forklift, $latitude, $longitude)
    {
        // Create a point from the forklift coordinates
        $point = [
            'type' => 'Point',
            'coordinates' => [$longitude, $latitude]
        ];
        
        // Get all warehouse areas
        $areas = \App\Models\WarehouseArea::all();
        
        foreach ($areas as $area) {
            if (!$area->geojson || !isset($area->geojson['type']) || $area->geojson['type'] !== 'Polygon') {
                continue;
            }
            
            if ($this->pointInPolygon($point, $area->geojson)) {
                // Update forklift's area if it's different
                if ($forklift->current_area_id !== $area->id) {
                    $forklift->update(['current_area_id' => $area->id]);
                    
                    // Also update the location record
                    if ($forklift->latestLocation) {
                        $forklift->latestLocation->update(['area_id' => $area->id]);
                    }
                }
                
                return true;
            }
        }
        
        // If no area found, set to null
        if ($forklift->current_area_id !== null) {
            $forklift->update(['current_area_id' => null]);
        }
        
        return false;
    }

    private function pointInPolygon($point, $polygon)
    {
        if (!isset($point['coordinates']) || !isset($polygon['coordinates'])) {
            return false;
        }
        
        $x = $point['coordinates'][0];
        $y = $point['coordinates'][1];
        
        if (!isset($polygon['coordinates'][0]) || !is_array($polygon['coordinates'][0])) {
            return false;
        }
        
        $coordinates = $polygon['coordinates'][0];
        
        if (count($coordinates) < 3) {
            return false;
        }
        
        $inside = false;
        for ($i = 0, $j = count($coordinates) - 1; $i < count($coordinates); $j = $i++) {
            $xi = $coordinates[$i][0];
            $yi = $coordinates[$i][1];
            $xj = $coordinates[$j][0];
            $yj = $coordinates[$j][1];
            
            $intersect = (($yi > $y) !== ($yj > $y))
                && ($x < ($xj - $xi) * ($y - $yi) / ($yj - $yi) + $xi);
                
            if ($intersect) {
                $inside = !$inside;
            }
        }
        
        return $inside;
    }

    /**
     * Determine if forklift is stopped based on 10 minutes of no movement
     */
    private function determineStoppedStatus($forklift, $transformedData)
    {
        // If speed is significant, forklift is definitely moving
        if ($transformedData['speed'] > 1.0) {
            return false;
        }

        // Get recent locations in the last 10 minutes
        $tenMinutesAgo = now()->subMinutes(10);
        $recentLocations = ForkliftLocation::where('forklift_id', $forklift->id)
            ->where('gps_timestamp', '>=', $tenMinutesAgo)
            ->orderBy('gps_timestamp', 'desc')
            ->take(10)
            ->get();

        // If we don't have enough data, use speed-based detection
        if ($recentLocations->count() < 3) {
            return $transformedData['speed'] < 0.5;
        }

        // Check if forklift has been in the same location (within 10 meters) for 10 minutes
        $currentLat = $transformedData['latitude'];
        $currentLng = $transformedData['longitude'];
        $movementThreshold = 0.0001; // approximately 10 meters

        $hasMovedRecently = false;
        foreach ($recentLocations as $location) {
            $distance = abs($location->latitude - $currentLat) + abs($location->longitude - $currentLng);
            if ($distance > $movementThreshold) {
                $hasMovedRecently = true;
                break;
            }
        }

        // If no significant movement in last 10 minutes, consider stopped
        return !$hasMovedRecently;
    }
}