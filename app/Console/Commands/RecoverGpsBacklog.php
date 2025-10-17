<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Services\GpsTrackerService;
use App\Models\Forklift;
use App\Models\ForkliftLocation;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;

class RecoverGpsBacklog extends Command
{
    protected $signature = 'gps:recover-backlog 
                            {--device=* : Specific device to recover} 
                            {--all : Recover all devices}
                            {--hours=24 : Number of hours to look back (default: 24, max: 168)}
                            {--batch=100 : Batch size for processing (default: 100)}';
    
    protected $description = 'Recover GPS backlog data when device reconnects after signal loss';

    private $gpsService;

    public function __construct(GpsTrackerService $gpsService)
    {
        parent::__construct();
        $this->gpsService = $gpsService;
    }

    public function handle()
    {
        $this->info("=== GPS Backlog Recovery Tool ===\n");

        // Get devices to recover
        $devices = $this->getDevicesToRecover();

        if (empty($devices)) {
            $this->error('No devices specified. Use --device=ATL001 or --all');
            return 1;
        }

        // Get recovery parameters
        $hours = (int) $this->option('hours');
        $hours = min(max($hours, 1), 168); // Limit between 1 and 168 hours (7 days)
        $batchSize = (int) $this->option('batch');

        $this->info("Recovery Configuration:");
        $this->info("  Devices: " . implode(', ', $devices));
        $this->info("  Lookback period: {$hours} hours");
        $this->info("  Batch size: {$batchSize}\n");

        $totalProcessed = 0;
        $totalSkipped = 0;
        $totalErrors = 0;

        foreach ($devices as $deviceId) {
            $this->line("━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━");
            $this->info("Processing device: {$deviceId}");
            
            $result = $this->recoverDeviceBacklog($deviceId, $hours, $batchSize);
            
            if ($result) {
                $totalProcessed += $result['processed'];
                $totalSkipped += $result['skipped'];
                $totalErrors += $result['errors'];
            }
        }

        // Final summary
        $this->line("\n━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━");
        $this->info("=== Recovery Complete ===");
        $this->info("Total processed: {$totalProcessed}");
        $this->info("Total skipped (duplicates): {$totalSkipped}");
        $this->info("Total errors: {$totalErrors}");

        return 0;
    }

    private function getDevicesToRecover()
    {
        if ($this->option('all')) {
            return Forklift::pluck('gps_device_id')->filter()->toArray();
        }

        $devices = $this->option('device');
        return is_array($devices) ? $devices : [$devices];
    }

    private function recoverDeviceBacklog($deviceId, $hours, $batchSize)
    {
        try {
            // Check for data gap
            $gap = $this->gpsService->detectDataGap($deviceId, 0);
            
            if (!$gap) {
                $this->warn("  No data gap detected - device is up to date");
                return null;
            }

            $this->line("  Gap detected: {$gap['gap_minutes']} minutes");
            $this->line("  Last sync: {$gap['last_sync']}");

            // Calculate recovery time range
            $startTime = Carbon::parse($gap['last_sync'])->subMinutes(5); // 5 min buffer
            $endTime = now();
            
            // Limit to specified hours
            $maxStartTime = now()->subHours($hours);
            if ($startTime->isBefore($maxStartTime)) {
                $startTime = $maxStartTime;
                $this->warn("  Limited recovery to last {$hours} hours");
            }

            $this->info("  Recovery range: {$startTime->format('Y-m-d H:i:s')} to {$endTime->format('Y-m-d H:i:s')}");

            // Fetch backlog data
            $this->line("  Fetching backlog data from API...");
            $gpsData = $this->gpsService->getBacklogData(
                $deviceId,
                $startTime->format('Y-m-d H:i:s'),
                $endTime->format('Y-m-d H:i:s')
            );

            if (!$gpsData || !isset($gpsData['data']) || empty($gpsData['data'])) {
                $this->warn("  No backlog data found");
                return null;
            }

            $records = $gpsData['data'];
            $totalRecords = count($records);
            $this->info("  Found {$totalRecords} records to process");

            // Process in batches
            $processed = 0;
            $skipped = 0;
            $errors = 0;

            $progressBar = $this->output->createProgressBar($totalRecords);
            $progressBar->start();

            foreach ($records as $record) {
                $result = $this->processBacklogRecord($deviceId, $record);
                
                if ($result === true) {
                    $processed++;
                } elseif ($result === false) {
                    $skipped++;
                } else {
                    $errors++;
                }

                $progressBar->advance();

                // Memory management for large batches
                if (($processed + $skipped + $errors) % 500 == 0) {
                    gc_collect_cycles();
                }
            }

            $progressBar->finish();
            $this->line("\n");

            // Summary for this device
            $this->info("  ✓ Device {$deviceId} recovery complete:");
            $this->info("    - Processed: {$processed}");
            $this->info("    - Skipped: {$skipped}");
            $this->info("    - Errors: {$errors}");

            return [
                'processed' => $processed,
                'skipped' => $skipped,
                'errors' => $errors
            ];

        } catch (\Exception $e) {
            $this->error("  Error recovering device {$deviceId}: " . $e->getMessage());
            Log::error("GPS backlog recovery error for device {$deviceId}", [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            return null;
        }
    }

    private function processBacklogRecord($deviceId, $record)
    {
        try {
            // Transform the record
            $transformedData = $this->gpsService->transformSingleGpsRecord($record, $deviceId);

            if (!$transformedData || !$transformedData['latitude'] || !$transformedData['longitude']) {
                return null; // Invalid data
            }

            // Find the forklift
            $forklift = Forklift::where('gps_device_id', $deviceId)->first();

            if (!$forklift) {
                return null;
            }

            // Check for duplicates
            $gpsTimestamp = $transformedData['timestamp'];
            $existingLocation = ForkliftLocation::where('forklift_id', $forklift->id)
                ->where('gps_timestamp', $gpsTimestamp)
                ->first();

            if ($existingLocation) {
                return false; // Skipped - duplicate
            }

            // Determine area
            $areaId = $this->determineArea($transformedData['latitude'], $transformedData['longitude']);

            // Determine stopped status (simplified for backlog - use speed only)
            $isStoppedStatus = $transformedData['speed'] < 0.5;

            // Create location record
            ForkliftLocation::create([
                'forklift_id' => $forklift->id,
                'latitude' => $transformedData['latitude'],
                'longitude' => $transformedData['longitude'],
                'speed' => $transformedData['speed'],
                'heading' => $transformedData['heading'],
                'is_stopped' => $isStoppedStatus,
                'area_id' => $areaId,
                'gps_timestamp' => $transformedData['timestamp'],
                'raw_gps_data' => json_encode($transformedData['raw_data'])
            ]);

            return true; // Successfully processed

        } catch (\Exception $e) {
            Log::error("GPS backlog record processing error for device {$deviceId}", [
                'error' => $e->getMessage(),
                'record' => $record
            ]);
            return null; // Error
        }
    }

    private function determineArea($latitude, $longitude)
    {
        $point = [
            'type' => 'Point',
            'coordinates' => [$longitude, $latitude]
        ];
        
        $areas = \App\Models\WarehouseArea::all();
        
        foreach ($areas as $area) {
            if (!$area->geojson || !isset($area->geojson['type']) || $area->geojson['type'] !== 'Polygon') {
                continue;
            }
            
            if ($this->pointInPolygon($point, $area->geojson)) {
                return $area->id;
            }
        }
        
        return null;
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
