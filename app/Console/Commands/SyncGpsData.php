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
            // Get GPS data from external API
            $gpsData = $this->gpsService->getDeviceData($deviceId);
            
            if (!$gpsData) {
                $this->warn("No GPS data received for device {$deviceId}");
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

            // Check if this is new data (avoid duplicates)
            $latestLocation = $forklift->latestLocation;
            if ($latestLocation && 
                abs($latestLocation->latitude - $transformedData['latitude']) < 0.0001 &&
                abs($latestLocation->longitude - $transformedData['longitude']) < 0.0001 &&
                $latestLocation->created_at > now()->subMinutes(1)) {
                
                $this->line("No new position data for {$forklift->unit_id}");
                return;
            }

            // Update forklift area first to get the correct area_id
            $this->updateForkliftArea($forklift, $transformedData['latitude'], $transformedData['longitude']);
            
            // Refresh forklift to get updated area_id
            $forklift->refresh();

            // Create new location record with correct area_id
            $location = ForkliftLocation::create([
                'forklift_id' => $forklift->id,
                'latitude' => $transformedData['latitude'],
                'longitude' => $transformedData['longitude'],
                'speed' => $transformedData['speed'],
                'heading' => $transformedData['heading'],
                'is_stopped' => $transformedData['speed'] < 0.5,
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

            $this->info("✓ Updated {$forklift->unit_id}: lat={$transformedData['latitude']}, lng={$transformedData['longitude']}, speed={$transformedData['speed']}");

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
}