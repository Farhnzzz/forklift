<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Services\GpsTrackerService;
use App\Models\Forklift;
use App\Models\ForkliftLocation;
use Illuminate\Support\Facades\Log;

class ContinuousGpsSync extends Command
{
    protected $signature = 'gps:continuous-sync {--interval=10 : Sync interval in seconds (minimum 5)} {--device=* : Specific device to sync} {--all : Sync all devices}';
    protected $description = 'Continuously sync GPS data from external tracker API at specified intervals';

    private $gpsService;
    private $shouldStop = false;

    public function __construct(GpsTrackerService $gpsService)
    {
        parent::__construct();
        $this->gpsService = $gpsService;
    }

    public function handle()
    {
        $interval = (int) $this->option('interval');
        
        if ($interval < 5) {
            $this->error('Interval must be at least 5 seconds');
            return 1;
        }

        // Get devices to sync
        $devices = $this->getDevicesToSync();

        if (empty($devices)) {
            $this->error('No devices specified. Use --device=ATL001 or --all');
            return 1;
        }

        $this->info("Starting continuous GPS synchronization...");
        $this->info("Interval: {$interval} seconds");
        $this->info("Devices: " . implode(', ', $devices));
        $this->info("Press Ctrl+C to stop");

        // Handle Ctrl+C gracefully
        if (function_exists('pcntl_signal') && defined('SIGINT')) {
            pcntl_signal(SIGINT, function() {
                $this->shouldStop = true;
                $this->info("\nReceived stop signal. Finishing current sync...");
            });
        }

        $syncCount = 0;
        while (!$this->shouldStop) {
            $startTime = microtime(true);
            $syncCount++;
            
            $this->line("\n--- Sync #{$syncCount} at " . now()->format('Y-m-d H:i:s') . " ---");

            foreach ($devices as $deviceId) {
                if ($this->shouldStop) break;
                $this->syncDeviceData($deviceId);
            }

            if ($this->shouldStop) break;

            // Calculate how long the sync took
            $syncDuration = microtime(true) - $startTime;
            $sleepTime = max(0, $interval - $syncDuration);

            if ($sleepTime > 0) {
                $this->line("Waiting {$sleepTime} seconds until next sync...");
                sleep((int) $sleepTime);
            }

            // Check for signals if available
            if (function_exists('pcntl_signal_dispatch')) {
                pcntl_signal_dispatch();
            }
        }

        $this->info("\nContinuous GPS synchronization stopped.");
        return 0;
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
            // Check for data gaps before syncing
            $gap = $this->gpsService->detectDataGap($deviceId, 15);
            if ($gap && $gap['has_gap']) {
                $this->warn("⚠ Data gap detected for device {$deviceId}: {$gap['gap_minutes']} minutes since last sync");
                $this->warn("  Last sync: {$gap['last_sync']}");
                
                // If gap is very large (>2 hours), recommend manual recovery
                if ($gap['gap_minutes'] > 120) {
                    $this->error("  Gap is too large! Consider running: php artisan gps:recover-backlog --device={$deviceId}");
                }
            }

            // Get only new GPS data that hasn't been synced yet
            // This now automatically fetches backlog data if gap is detected
            $gpsData = $this->gpsService->getNewDeviceData($deviceId, 24); // Max 24 hours backlog

            if (!$gpsData || !isset($gpsData['data']) || empty($gpsData['data'])) {
                $this->line("No new GPS data for device {$deviceId}");
                return;
            }

            $newRecords = $gpsData['data'];
            $recordCount = count($newRecords);
            $this->line("Found {$recordCount} new GPS records for device {$deviceId}");

            // Show warning if processing many records (possible backlog)
            if ($recordCount > 100) {
                $this->warn("  Processing large backlog ({$recordCount} records) - this may take a while...");
            }

            // Process each new record with progress indicator for large batches
            $processed = 0;
            $skipped = 0;
            $errors = 0;

            foreach ($newRecords as $record) {
                $result = $this->processGpsRecord($deviceId, $record);
                
                if ($result === true) {
                    $processed++;
                } elseif ($result === false) {
                    $skipped++;
                } else {
                    $errors++;
                }

                // Show progress for large batches
                if ($recordCount > 50 && ($processed + $skipped + $errors) % 20 == 0) {
                    $this->line("  Progress: {$processed} processed, {$skipped} skipped, {$errors} errors...");
                }
            }

            // Summary
            if ($recordCount > 10) {
                $this->info("✓ Sync complete for {$deviceId}: {$processed} processed, {$skipped} skipped, {$errors} errors");
            }

        } catch (\Exception $e) {
            $this->error("Error syncing device {$deviceId}: " . $e->getMessage());
            Log::error("GPS continuous sync error for device {$deviceId}", [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
        }
    }

    private function processGpsRecord($deviceId, $record)
    {
        try {
            // Transform the single record
            $transformedData = $this->gpsService->transformSingleGpsRecord($record, $deviceId);

            if (!$transformedData || !$transformedData['latitude'] || !$transformedData['longitude']) {
                $this->warn("Invalid GPS data for device {$deviceId}");
                return null; // Invalid data
            }

            // Find the forklift by GPS device ID
            $forklift = Forklift::where('gps_device_id', $deviceId)->first();

            if (!$forklift) {
                $this->warn("No forklift found for GPS device {$deviceId}");
                return null; // No forklift found
            }

            // Check if this GPS data already exists based on gps_timestamp
            $gpsTimestamp = $transformedData['timestamp'];
            $existingLocation = ForkliftLocation::where('forklift_id', $forklift->id)
                ->where('gps_timestamp', $gpsTimestamp)
                ->first();

            if ($existingLocation) {
                // $this->line("GPS data already exists for {$forklift->unit_id} at {$gpsTimestamp}");
                return false; // Skipped - duplicate
            }

            // Also check if this is duplicate data based on coordinates and recent time
            $latestLocation = $forklift->latestLocation;
            if ($latestLocation &&
                abs($latestLocation->latitude - $transformedData['latitude']) < 0.0001 &&
                abs($latestLocation->longitude - $transformedData['longitude']) < 0.0001 &&
                $latestLocation->gps_timestamp &&
                abs(strtotime($latestLocation->gps_timestamp) - strtotime($gpsTimestamp)) < 60) {

                // $this->line("No new position data for {$forklift->unit_id} (same coordinates within 1 minute)");
                return false; // Skipped - same position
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
            
            return true; // Successfully processed

        } catch (\Exception $e) {
            $this->error("Error processing GPS record for device {$deviceId}: " . $e->getMessage());
            Log::error("GPS record processing error for device {$deviceId}", [
                'error' => $e->getMessage(),
                'record' => $record
            ]);
            return null; // Error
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