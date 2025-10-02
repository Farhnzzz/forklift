<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Services\GpsTrackerService;
use App\Models\Forklift;
use App\Models\ForkliftLocation;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;

class ImportGpsHistory extends Command
{
    protected $signature = 'gps:import-history {--device=*} {--all} {--hours=168}';
    protected $description = 'Import historical GPS data from external tracker API to local database';

    private $gpsService;

    public function __construct(GpsTrackerService $gpsService)
    {
        parent::__construct();
        $this->gpsService = $gpsService;
    }

    public function handle()
    {
        $this->info('Starting GPS historical data import...');

        // Get devices to import
        $devices = $this->getDevicesToImport();
        $hours = (int) $this->option('hours'); // Default 168 hours = 1 week

        if (empty($devices)) {
            $this->error('No devices specified. Use --device=ATL001 or --all');
            return;
        }

        $this->info("Importing {$hours} hours of historical data for " . count($devices) . " device(s)...");

        foreach ($devices as $deviceId) {
            $this->importDeviceHistory($deviceId, $hours);
        }

        $this->info('GPS historical data import completed.');
    }

    private function getDevicesToImport()
    {
        if ($this->option('all')) {
            // Get all forklift devices from database
            return Forklift::pluck('gps_device_id')->filter()->toArray();
        }

        $devices = $this->option('device');
        return is_array($devices) ? $devices : [$devices];
    }

    private function importDeviceHistory($deviceId, $hours = 168)
    {
        $this->line("Importing historical data for device: {$deviceId}");

        try {
            // Find the forklift by GPS device ID
            $forklift = Forklift::where('gps_device_id', $deviceId)->first();
            
            if (!$forklift) {
                $this->warn("No forklift found for GPS device {$deviceId}");
                return;
            }

            // Get historical GPS track data from external API
            $trackHistory = $this->gpsService->getDeviceTrackHistory($deviceId, $hours);
            
            if (empty($trackHistory)) {
                $this->warn("No historical GPS data received for device {$deviceId}");
                return;
            }

            $this->info("Found " . count($trackHistory) . " historical GPS points for device {$deviceId}");

            $importCount = 0;
            $skipCount = 0;

            // Process each historical point
            foreach ($trackHistory as $point) {
                try {
                    // Check if this location already exists (avoid duplicates)
                    $existingLocation = ForkliftLocation::where('forklift_id', $forklift->id)
                        ->where('latitude', $point['latitude'])
                        ->where('longitude', $point['longitude'])
                        ->where('created_at', $point['created_at'])
                        ->first();

                    if ($existingLocation) {
                        $skipCount++;
                        continue;
                    }

                    // Determine area for this location
                    $areaId = $this->determineArea($point['latitude'], $point['longitude']);

                    // Create location record
                    ForkliftLocation::create([
                        'forklift_id' => $forklift->id,
                        'latitude' => $point['latitude'],
                        'longitude' => $point['longitude'],
                        'speed' => $point['speed'],
                        'heading' => $point['heading'],
                        'is_stopped' => $point['speed'] < 0.5,
                        'area_id' => $areaId,
                        'gps_timestamp' => $point['timestamp'],
                        'created_at' => $point['created_at'],
                        'updated_at' => $point['created_at'],
                        'raw_gps_data' => json_encode($point)
                    ]);

                    $importCount++;

                    if ($importCount % 50 == 0) {
                        $this->line("  Imported {$importCount} points...");
                    }

                } catch (\Exception $e) {
                    $this->error("Error importing GPS point: " . $e->getMessage());
                    Log::error("GPS import error for device {$deviceId}", [
                        'point' => $point,
                        'error' => $e->getMessage()
                    ]);
                }
            }

            $this->info("✓ Imported {$importCount} new GPS points for {$forklift->unit_id} (skipped {$skipCount} duplicates)");

            // Update forklift with latest position if we have data
            if (!empty($trackHistory)) {
                $latestPoint = end($trackHistory);
                $forklift->update([
                    'current_latitude' => $latestPoint['latitude'],
                    'current_longitude' => $latestPoint['longitude'],
                    'current_speed' => $latestPoint['speed'],
                    'current_area_id' => $this->determineArea($latestPoint['latitude'], $latestPoint['longitude']),
                    'last_active_at' => Carbon::parse($latestPoint['created_at']),
                ]);
            }

        } catch (\Exception $e) {
            $this->error("Error importing history for device {$deviceId}: " . $e->getMessage());
            Log::error("GPS history import error for device {$deviceId}", [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
        }
    }

    private function determineArea($latitude, $longitude)
    {
        // Create a point from coordinates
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
            
            // Check if point is inside polygon
            if ($this->pointInPolygon($point, $area->geojson)) {
                return $area->id;
            }
        }
        
        return null; // No area found
    }

    private function pointInPolygon($point, $polygon)
    {
        if ($polygon['type'] !== 'Polygon' || empty($polygon['coordinates'])) {
            return false;
        }

        $x = $point['coordinates'][0]; // longitude
        $y = $point['coordinates'][1]; // latitude
        $vertices = $polygon['coordinates'][0]; // First ring (exterior)

        $inside = false;
        $j = count($vertices) - 1;

        for ($i = 0; $i < count($vertices); $i++) {
            $xi = $vertices[$i][0];
            $yi = $vertices[$i][1];
            $xj = $vertices[$j][0];
            $yj = $vertices[$j][1];

            if ((($yi > $y) !== ($yj > $y)) && ($x < ($xj - $xi) * ($y - $yi) / ($yj - $yi) + $xi)) {
                $inside = !$inside;
            }
            $j = $i;
        }

        return $inside;
    }
}