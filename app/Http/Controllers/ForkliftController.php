<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Forklift;
use App\Models\ForkliftLocation;
use App\Services\GpsTrackerService;
use Carbon\Carbon;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class ForkliftController extends Controller
{
    private $gpsService;

    public function __construct(GpsTrackerService $gpsService)
    {
        $this->gpsService = $gpsService;
    }

    /**
     * Get real-time positions from GPS tracker API
     */
    public function getPositions(Request $request)
    {
        $skipSync = $request->input('skip_sync', false);

        // Only sync fresh GPS data if not skipping sync (for performance in auto-updates)
        if (!$skipSync) {
            $this->syncAllForkliftData();
        }

        // Update offline status for forklifts without recent updates
        $this->updateOfflineStatus();
        
        // Build query with optional warehouse filter - use TODAY's data only
        $query = Forklift::with(['todayLatestLocation', 'currentArea']);
        
        // Apply warehouse filter if provided
        if ($request->has('warehouse_id') && $request->warehouse_id !== '') {
            $query->where('current_area_id', $request->warehouse_id);
        }
        
        // Get forklifts with necessary relationships in a single query
        $forklifts = $query->get();
        
        \Log::info("Fetching positions for date: " . today()->format('Y-m-d'));

        return response()->json($forklifts->map(function ($forklift) {
            $location = $forklift->todayLatestLocation;            // Always ensure the area information is included
            $areaName = $forklift->currentArea ? $forklift->currentArea->name : null;
            
            // Only use today's data for speed and coordinates
            // If no data today, show 0 for speed
            $latitude = 0;
            $longitude = 0;
            $speed = 0;
            $heading = 0;
            
            if ($location) {
                // We have data for today, use it
                $latitude = $location->latitude;
                $longitude = $location->longitude;
                $speed = $location->speed ?? 0;
                $heading = $location->heading ?? 0;
            } else {
                // No data today, check if forklift table has coordinates (but speed should be 0)
                $latitude = $forklift->current_latitude ?? 0;
                $longitude = $forklift->current_longitude ?? 0;
                $speed = 0; // Always 0 if no data today
                $heading = 0;
            }
            
            // Log for debugging with GPS coordinates
            \Log::info("Sending forklift data: {$forklift->unit_id}, GPS coords: {$latitude}, {$longitude}, area: {$areaName}, speed: {$speed}");
            
            return [
                'id' => $forklift->unit_id,
                'operator' => $forklift->operator,
                'status' => $forklift->status,
                'lat' => (float)$latitude,
                'lng' => (float)$longitude,
                'speed' => (float)$speed,
                'heading' => (int)$heading,
                'area' => $areaName,
                'area_id' => $forklift->current_area_id,
                'last_update' => $forklift->last_active_at ? $forklift->last_active_at->toDateTimeString() : now()->toDateTimeString(),
                'gps_timestamp' => $location && $location->gps_timestamp ? $location->gps_timestamp->toDateTimeString() : null,
                'is_gps_data' => $forklift->current_latitude !== null && $forklift->current_longitude !== null,
            ];
        }));
    }

    /**
     * Get list of warehouses/areas for filter dropdown
     */
    public function getWarehouses()
    {
        $warehouses = \App\Models\WarehouseArea::select('id', 'name', 'type')
            ->orderBy('name')
            ->get();
            
        return response()->json($warehouses);
    }

    /**
     * Sync GPS data for all forklifts
     */
    private function syncAllForkliftData()
    {
        $forklifts = Forklift::whereNotNull('gps_device_id')->get();
        
        foreach ($forklifts as $forklift) {
            try {
                $this->syncForkliftData($forklift);
            } catch (Exception $e) {
                \Log::error("Error syncing forklift {$forklift->unit_id}: " . $e->getMessage());
            }
        }
    }

    /**
     * Update status to offline for forklifts without recent updates
     */
    private function updateOfflineStatus()
    {
        // Consider forklift offline if no update for more than 10 minutes
        $offlineThreshold = now()->subMinutes(10);
        
        $forklifts = Forklift::where('status', '!=', 'offline')
            ->where(function($query) use ($offlineThreshold) {
                $query->whereNull('last_active_at')
                      ->orWhere('last_active_at', '<', $offlineThreshold);
            })
            ->get();

        foreach ($forklifts as $forklift) {
            $forklift->update(['status' => 'offline']);
            \Log::info("Forklift {$forklift->unit_id} set to offline - no update since " . 
                      ($forklift->last_active_at ?? 'never'));
        }
        
        if ($forklifts->count() > 0) {
            \Log::info("Updated {$forklifts->count()} forklifts to offline status");
        }

        // Update idle status for forklifts that haven't moved for 10 minutes but still sending data
        $this->updateIdleStatus();
    }

    /**
     * Update status to idle for forklifts that are sending data but with low speed (< 0.5 km/h)
     * This method is now simplified since idle status is primarily determined by GPS service
     */
    private function updateIdleStatus()
    {
        // Idle status is now determined directly in getForkliftStatus() based on speed
        // This method can be used for additional logic if needed in the future

        // For now, we can leave it as is or remove the complex distance calculation
        // since idle is determined by speed < 0.5 km/h when data is being sent
    }    /**
     * Sync GPS data for a single forklift
     */
    private function syncForkliftData($forklift)
    {
        if (!$forklift->gps_device_id) {
            return;
        }

        // Get only new GPS data that hasn't been synced yet (using improved filtering)
        $gpsData = $this->gpsService->getNewDeviceData($forklift->gps_device_id);
        
        if (!$gpsData) {
            // No new GPS data available, don't change status
            return;
        }

        // Transform the data
        $transformedData = $this->gpsService->transformGpsData($gpsData, $forklift->gps_device_id);
        
        if (!$transformedData || !$transformedData['latitude'] || !$transformedData['longitude']) {
            return;
        }

        // Check if this GPS data already exists based on gps_timestamp
        $gpsTimestamp = $transformedData['timestamp'];
        $gpsTime = strtotime($gpsTimestamp);
        $existingLocation = ForkliftLocation::where('forklift_id', $forklift->id)
            ->where('gps_timestamp', $gpsTimestamp)
            ->first();
        
        if ($existingLocation) {
            return; // GPS data already exists
        }

        // Additional check: don't sync data older than today
        $todayStart = strtotime('today');
        
        if ($gpsTime < $todayStart) {
            return; // Skip old data
        }

        // Check if this is duplicate data based on coordinates and time
        $latestLocation = $forklift->latestLocation;
        if ($latestLocation && $latestLocation->gps_timestamp) {
            $timeDiff = abs(strtotime($latestLocation->gps_timestamp) - $gpsTime);
            $coordinateDiff = abs($latestLocation->latitude - $transformedData['latitude']) + 
                            abs($latestLocation->longitude - $transformedData['longitude']);
            
            // If same coordinates (within 10m) and within 5 minutes, skip
            if ($coordinateDiff < 0.0001 && $timeDiff < 300) {
                return; // No new position data
            }
        }

        // Final check: ensure we're not syncing data older than what we already have
        if ($latestLocation && $latestLocation->gps_timestamp) {
            $latestTime = strtotime($latestLocation->gps_timestamp);
            if ($gpsTime <= $latestTime) {
                return; // Skip older GPS data
            }
        }

        // Update forklift area first to get the correct area_id
        $this->updateForkliftArea($forklift, $transformedData['latitude'], $transformedData['longitude']);
        
        // Refresh forklift to get updated area_id
        $forklift->refresh();

        // Determine if forklift is stopped (no movement for 10 minutes)
        $isStoppedStatus = $this->determineStoppedStatus($transformedData['timestamp']);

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
    }

    /**
     * Get real-time positions (alias for frontend compatibility)
     */
    public function getRealTimePositions()
    {
        // Get forklifts with necessary relationships in a single query
        $forklifts = Forklift::with(['latestLocation', 'currentArea'])->get();
        
        return response()->json($forklifts->map(function ($forklift) {
            $location = $forklift->latestLocation;
            
            // Always ensure the area information is included
            $areaName = $forklift->currentArea ? $forklift->currentArea->name : null;
            
            // Log for debugging
            \Log::info("Sending forklift data: {$forklift->unit_id}, area: {$areaName}");
            
            return [
                'id' => $forklift->unit_id,
                'operator' => $forklift->operator,
                'status' => $forklift->status,
                'lat' => $location ? $location->latitude : 0,
                'lng' => $location ? $location->longitude : 0,
                'speed' => $location ? $location->speed : 0,
                'heading' => $location ? $location->heading : 0,
                'area' => $areaName,
                'area_id' => $forklift->current_area_id,
                'last_update' => $forklift->last_active_at ? $forklift->last_active_at->toDateTimeString() : now()->toDateTimeString(),
            ];
        }));
    }

    public function updatePosition(Request $request, $unitId)
    {
        $forklift = Forklift::where('unit_id', $unitId)->firstOrFail();
        
        // Validate incoming data
        $validated = $request->validate([
            'latitude' => 'required|numeric',
            'longitude' => 'required|numeric',
            'speed' => 'nullable|numeric',
            'heading' => 'nullable|numeric',
        ]);
        
        // Determine if forklift is stopped using consistent 10-minute logic
        $isStoppedStatus = $this->determineStoppedStatusByMovement($forklift->id, $validated['latitude'], $validated['longitude']);
        
        // Create location record
        $location = ForkliftLocation::create([
            'forklift_id' => $forklift->id,
            'latitude' => $validated['latitude'],
            'longitude' => $validated['longitude'],
            'speed' => $validated['speed'] ?? 0,
            'heading' => $validated['heading'] ?? 0,
            'is_stopped' => $isStoppedStatus, // Use consistent 10-minute logic
        ]);
        
        // Update forklift status based on speed
        $status = ($validated['speed'] ?? 0) < 0.5 ? 'idle' : 'active';
        
        // Update the area
        $this->updateForkliftArea($forklift, $validated['latitude'], $validated['longitude']);
        
        // Update forklift info
        $forklift->update([
            'current_speed' => $validated['speed'] ?? 0,
            'status' => $status,
            'last_active_at' => now(),
        ]);

        $forklift->refresh();
        
        return response()->json([
            'success' => true,
            'message' => 'Position updated',
            'area' => $forklift->currentArea ? $forklift->currentArea->name : 'Unknown'
        ]);
    }

    /**
     * Check which warehouse area contains the forklift
     */
    public function updateForkliftArea($forklift, $latitude, $longitude)
    {
        \Log::info("Checking area for forklift {$forklift->unit_id} at coordinates: {$latitude}, {$longitude}");
        
        // Create a point from the forklift coordinates
        $point = [
            'type' => 'Point',
            'coordinates' => [$longitude, $latitude]
        ];
        
        // Get all warehouse areas
        $areas = \App\Models\WarehouseArea::all();
        \Log::debug("Checking against " . $areas->count() . " areas");
        
        foreach ($areas as $area) {
            \Log::debug("Checking area: " . $area->name);
            
            // Handle potential empty geojson
            if (!$area->geojson) {
                \Log::warning("Area {$area->name} has null or invalid geojson");
                continue;
            }
            
            // Ensure geojson is in the right format
            if (!isset($area->geojson['type']) || $area->geojson['type'] !== 'Polygon') {
                \Log::warning("Area {$area->name} does not have a valid Polygon geojson");
                continue;
            }
            
            if ($this->pointInPolygon($point, $area->geojson)) {
                \Log::info("Found match! Forklift {$forklift->unit_id} is in area: {$area->name}");
                
                // Update forklift's area if it's different
                if ($forklift->current_area_id !== $area->id) {
                    \Log::info("Updating forklift area from " . 
                        ($forklift->current_area_id ? "area #{$forklift->current_area_id}" : "null") . 
                        " to area #{$area->id}");
                    
                    $forklift->update(['current_area_id' => $area->id]);
                    
                    // Also update the location record
                    if ($forklift->latestLocation) {
                        $forklift->latestLocation->update(['area_id' => $area->id]);
                    }
                }
                
                return true;
            }
        }
        
        // If no area found, set to null only if it's not already null
        if ($forklift->current_area_id !== null) {
            \Log::info("Forklift {$forklift->unit_id} is not in any defined area, clearing area_id");
            $forklift->update(['current_area_id' => null]);
        }
        
        return false;
    }

    /**
     * Check if a point is inside a polygon using ray casting algorithm
     */
    private function pointInPolygon($point, $polygon)
    {
        // Debug logging
        \Log::debug("Checking point against polygon", [
            'point' => $point,
            'polygon_type' => $polygon['type'] ?? 'unknown'
        ]);

        // Make sure we have valid inputs
        if (!isset($point['coordinates']) || !isset($polygon['coordinates'])) {
            \Log::warning("Invalid point or polygon format");
            return false;
        }
        
        $x = $point['coordinates'][0];
        $y = $point['coordinates'][1];
        
        // Make sure we have a valid polygon with coordinates
        if (!isset($polygon['coordinates'][0]) || !is_array($polygon['coordinates'][0])) {
            \Log::warning("Polygon missing coordinate ring");
            return false;
        }
        
        // Get the coordinates of the polygon's outer ring
        $coordinates = $polygon['coordinates'][0];
        
        // Ensure we have enough points to form a polygon (at least 3)
        if (count($coordinates) < 3) {
            \Log::warning("Not enough points in polygon");
            return false;
        }
        
        // Implementation of ray-casting algorithm
        $inside = false;
        for ($i = 0, $j = count($coordinates) - 1; $i < count($coordinates); $j = $i++) {
            $xi = $coordinates[$i][0];
            $yi = $coordinates[$i][1];
            $xj = $coordinates[$j][0];
            $yj = $coordinates[$j][1];
            
            // Debug coordinates
            \Log::debug("Vertex check", [
                'i' => $i, 
                'xi' => $xi, 
                'yi' => $yi, 
                'xj' => $xj, 
                'yj' => $yj
            ]);
            
            $intersect = (($yi > $y) !== ($yj > $y))
                && ($x < ($xj - $xi) * ($y - $yi) / ($yj - $yi) + $xi);
                
            if ($intersect) {
                $inside = !$inside;
            }
        }
        
        \Log::info("Point check result: " . ($inside ? "INSIDE" : "OUTSIDE"), [
            'x' => $x, 
            'y' => $y
        ]);
        
        return $inside;
    }

    public function testAreaDetection($forklift, $latitude, $longitude)
    {
        $point = [
            'type' => 'Point',
            'coordinates' => [$longitude, $latitude]
        ];
        
        $areas = \App\Models\WarehouseArea::all();
        $results = [];
        
        foreach ($areas as $area) {
            $inside = false;
            $error = null;
            
            try {
                if ($area->geojson) {
                    $inside = $this->pointInPolygon($point, $area->geojson);
                } else {
                    $error = "No geojson data";
                }
            } catch (Exception $e) {
                $error = $e->getMessage();
            }
            
            $results[] = [
                'area_id' => $area->id,
                'area_name' => $area->name,
                'inside' => $inside,
                'error' => $error,
                'geojson_type' => $area->geojson['type'] ?? null,
                'coordinates_count' => isset($area->geojson['coordinates'][0]) ? count($area->geojson['coordinates'][0]) : 0
            ];
        }
        
        // Update the forklift area
        $wasUpdated = $this->updateForkliftArea($forklift, $latitude, $longitude);
        
        // Refresh to get the updated area
        $forklift->refresh();
        
        return [
            'forklift' => [
                'id' => $forklift->id,
                'unit_id' => $forklift->unit_id,
                'current_area_id' => $forklift->current_area_id,
                'current_area_name' => $forklift->currentArea ? $forklift->currentArea->name : null
            ],
            'test_point' => $point,
            'area_results' => $results,
            'area_updated' => $wasUpdated
        ];
    }

    public function getPath($unitId)
    {
        $forklift = Forklift::where('unit_id', $unitId)->first();

        if (!$forklift) {
            return response()->json([], 404);
        }

        // Try to get fresh GPS track history if device ID is available - only today's data
        if ($forklift->gps_device_id) {
            try {
                // Get today's date range for filtering
                $today = now()->startOfDay();
                $tomorrow = now()->endOfDay();

                $gpsTrackHistory = $this->gpsService->getDeviceTrackHistory(
                    $forklift->gps_device_id,
                    24, // Keep 24 hours for API compatibility
                    $today->format('Y-m-d H:i:s'), // Start of today
                    $tomorrow->format('Y-m-d H:i:s') // End of today
                );

                if (!empty($gpsTrackHistory)) {
                    return response()->json($gpsTrackHistory);
                }
            } catch (Exception $e) {
                \Log::error("Error fetching GPS track history for {$unitId}: " . $e->getMessage());
            }
        }

        // Fallback to database records - only today's data for cleaner initial view
        $locations = ForkliftLocation::where('forklift_id', $forklift->id)
            ->whereDate('gps_timestamp', today())
            ->orderBy('gps_timestamp', 'asc')
            ->get(['latitude', 'longitude', 'speed', 'gps_timestamp']);

        return response()->json($locations);
    }

    public function getStats($unitId)
    {
        $forklift = Forklift::where('unit_id', $unitId)->first();
        
        if (!$forklift) {
            return response()->json([
                'journey_time' => '00:00:00',
                'average_speed' => 0,
                'current_speed' => 0,
                'stops_count' => 0,
                'current_area' => 'Unknown',
                'time_in_area' => '00:00:00',
                'area_stops' => 0
            ]);
        }

        // Get today's location data
        $todayLocations = ForkliftLocation::where('forklift_id', $forklift->id)
            ->whereDate('gps_timestamp', today())
            ->orderBy('gps_timestamp', 'asc')
            ->get();

        // Calculate journey time
        $journeyTime = '00:00:00';
        if ($todayLocations->count() > 1) {
            $startTime = $todayLocations->first()->gps_timestamp;
            $endTime = $todayLocations->last()->gps_timestamp;
            $diff = $startTime->diff($endTime);
            $journeyTime = sprintf('%02d:%02d:%02d', $diff->h, $diff->i, $diff->s);
        }

        // Calculate average speed - only if there's data today
        $averageSpeed = $todayLocations->where('speed', '>', 0)->avg('speed') ?: 0;
        
        // Get current speed - only use if there's data today, otherwise set to 0
        $currentSpeed = 0;
        if ($todayLocations->count() > 0) {
            // Get the latest location's speed from today
            $latestLocation = $todayLocations->last();
            $currentSpeed = $latestLocation->speed ?? 0;
        }

        // Count stops based on no movement for 10 minutes (not speed)
        $stopsCount = $this->calculateStopsByMovementGap($forklift->id);

        // Current area info - determine from GPS coordinates using polygon check
        $currentArea = 'Unknown';
        if ($todayLocations->count() > 0) {
            $latestLocation = $todayLocations->last();
            if ($latestLocation->latitude && $latestLocation->longitude) {
                // Use determineAreaForPoint to check if coordinates are within any warehouse polygon
                $currentArea = $this->determineAreaForPoint($latestLocation->latitude, $latestLocation->longitude);
            }
        }
        
        // Fallback to relationship if no GPS data available
        if ($currentArea === 'Unknown' && $forklift->currentArea) {
            $currentArea = $forklift->currentArea->name;
        }
        
        // Time in current area (improved calculation)
        $timeInArea = '00:00:00';
        if ($forklift->current_area_id) {
            // Calculate time spent in the current specific area
            $areaLocations = $todayLocations->where('area_id', $forklift->current_area_id)
                ->sortBy('gps_timestamp');
            
            if ($areaLocations->count() > 0) {
                // Calculate total time spent in this area today
                $firstInArea = $areaLocations->first()->gps_timestamp;
                $lastInArea = $areaLocations->last()->gps_timestamp;
                
                $totalMinutes = $firstInArea->diffInMinutes($lastInArea);
                $hours = intval($totalMinutes / 60);
                $minutes = $totalMinutes % 60;
                $seconds = 0; // We don't track seconds precisely
                
                $timeInArea = sprintf('%02d:%02d:%02d', $hours, $minutes, $seconds);
            }
        } else {
            // If no current area (Unknown or inside polygon), show time based on today's data
            if ($todayLocations->count() > 0) {
                $firstLocation = $todayLocations->first()->gps_timestamp;
                $lastLocation = $todayLocations->last()->gps_timestamp;
                
                $totalMinutes = $firstLocation->diffInMinutes($lastLocation);
                $hours = intval($totalMinutes / 60);
                $minutes = $totalMinutes % 60;
                $seconds = 0; // We don't track seconds precisely
                
                $timeInArea = sprintf('%02d:%02d:%02d', $hours, $minutes, $seconds);
            }
        }

        // Area stops
        $areaStops = $forklift->current_area_id ? 
            $todayLocations->where('area_id', $forklift->current_area_id)->where('speed', '<', 0.01)->count() : 0;

        // Total data points for today
        $dataPoints = $todayLocations->count();

        $stats = [
            'journey_time' => $journeyTime,
            'average_speed' => round($averageSpeed, 3),
            'current_speed' => round($currentSpeed, 3), // Use calculated current speed from today's data
            'stops_count' => $stopsCount,
            'current_area' => $currentArea,
            'time_in_area' => $timeInArea,
            'area_stops' => $areaStops,
            'data_points' => $dataPoints
        ];
        
        // Log stats for debugging
        \Log::info("Forklift stats for {$unitId}:", $stats);
        
        return response()->json($stats);
    }

    public function getOverview()
    {
        \Log::info("getOverview called at " . now());
        
        $activeForklifts = Forklift::whereIn('status', ['active', 'idle'])->count();
        $warehouseAreas = \App\Models\WarehouseArea::count();
        
        // Get today's total stops across all forklifts (based on 10-minute movement gaps)
        $totalStops = $this->calculateTotalStopsByMovementGap();
        
        \Log::info("getOverview: totalStops calculated as {$totalStops} for date " . today()->format('Y-m-d'));

        // Calculate operation hours based on actual movement/activity
        $operationHours = $this->calculateOperationTime();

        // Get last GPS update time from the most recent location record
        $lastGpsUpdate = ForkliftLocation::orderBy('gps_timestamp', 'desc')
            ->first();
        $lastGpsUpdateTime = $lastGpsUpdate ? $lastGpsUpdate->gps_timestamp : null;

        // Calculate actual stop duration from database
        $actualStopDuration = $this->calculateActualStopDuration();

        return response()->json([
            'active_forklifts' => $activeForklifts,
            'warehouse_areas' => $warehouseAreas,
            'total_stops' => $totalStops,
            'stops_duration' => $actualStopDuration, // Add actual stop duration
            'operation_hours' => $operationHours,
            'last_gps_update' => $lastGpsUpdateTime
        ])->header('Cache-Control', 'no-cache, no-store, must-revalidate')
          ->header('Pragma', 'no-cache')
          ->header('Expires', '0');
    }

    /**
     * Calculate actual operation time based on forklift activity
     */
    private function calculateOperationTime()
    {
        try {
            // Get all forklifts
            $forklifts = Forklift::all();
            $totalOperationSeconds = 0;

            // Parameters to control counting behavior
            $movementSpeedThreshold = 0.1; // km/h - consider moving if speed > threshold
            $movementDistanceThreshold = 0.01; // km (~10 meters)
            $maxCountGapSeconds = 30 * 60; // 30 minutes - gaps larger than this are treated as inactive

            foreach ($forklifts as $forklift) {
                // Get today's location records for this forklift, ordered by time
                $locations = ForkliftLocation::where('forklift_id', $forklift->id)
                    ->whereDate('gps_timestamp', today())
                    ->orderBy('gps_timestamp')
                    ->get();

                if ($locations->count() < 2) {
                    continue; // Need at least 2 records to calculate time
                }

                $previous = null;
                foreach ($locations as $location) {
                    if ($previous) {
                        $intervalSeconds = $previous->diffInSeconds($location->gps_timestamp);

                        // Cap unrealistically large gaps (overnight, missing data)
                        if ($intervalSeconds > $maxCountGapSeconds) {
                            // Skip the large inactive gap entirely
                            $previous = $location->gps_timestamp;
                            continue;
                        }

                        // Determine if this interval should count as operation time
                        $isMoving = ($location->speed ?? 0) > $movementSpeedThreshold || ($previous->speed ?? 0) > $movementSpeedThreshold;

                        // Also check for significant coordinate movement between points
                        $moved = false;
                        if (isset($location->latitude, $location->longitude, $previous->latitude, $previous->longitude)) {
                            $latDiff = abs($location->latitude - $previous->latitude);
                            $lngDiff = abs($location->longitude - $previous->longitude);
                            // approximate distance check using degrees threshold
                            $moved = ($latDiff > 0.0001 || $lngDiff > 0.0001);
                        }

                        if ($isMoving || $moved) {
                            $totalOperationSeconds += $intervalSeconds;
                        }
                    }

                    // attach speed/coords to previous for next loop (use Carbon for timestamp fields)
                    $previous = $location;
                }
            }

            // Convert to hours and round to 1 decimal place
            $operationHours = round($totalOperationSeconds / 3600, 1);

            // Ensure minimum operation time if there's any activity
            if ($totalOperationSeconds > 0 && $operationHours < 0.1) {
                $operationHours = 0.1;
            }

            return $operationHours;

        } catch (Exception $e) {
            \Log::error('Error calculating operation time: ' . $e->getMessage());

            // Fallback: calculate based on time span of activity (more robust)
            $firstActivity = ForkliftLocation::whereDate('gps_timestamp', today())
                ->orderBy('gps_timestamp')
                ->first();
                
            $lastActivity = ForkliftLocation::whereDate('gps_timestamp', today())
                ->orderBy('gps_timestamp', 'desc')
                ->first();

            if ($firstActivity && $lastActivity) {
                $totalSeconds = $firstActivity->gps_timestamp->diffInSeconds($lastActivity->gps_timestamp);
                return round($totalSeconds / 3600, 1);
            }

            return 0.0;
        }
    }

    /**
     * Check if forklift has moved between location records
     */
    private function hasMovement($currentLocation, $allLocations)
    {
        $previousLocation = null;
        
        foreach ($allLocations as $location) {
            if ($location->id == $currentLocation->id) {
                break;
            }
            $previousLocation = $location;
        }

        if (!$previousLocation) {
            return true; // First record, consider as movement
        }

        // Check if coordinates changed significantly (more than ~10 meters)
        $latDiff = abs($currentLocation->latitude - $previousLocation->latitude);
        $lngDiff = abs($currentLocation->longitude - $previousLocation->longitude);
        
        return ($latDiff > 0.0001 || $lngDiff > 0.0001);
    }

    /**
     * Force sync GPS data for all forklifts
     */
    public function forceSync()
    {
        try {
            $this->syncAllForkliftData();
            
            return response()->json([
                'success' => true,
                'message' => 'GPS data synchronized successfully',
                'timestamp' => now()->toDateTimeString()
            ]);
        } catch (Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error syncing GPS data: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get GPS connection status for all forklifts
     */
    public function getGpsStatus()
    {
        $forklifts = Forklift::with('latestLocation')->get();
        
        $status = $forklifts->map(function ($forklift) {
            $latestLocation = $forklift->latestLocation;
            $isOnline = false;
            $lastUpdate = null;
            
            if ($latestLocation && $latestLocation->gps_timestamp) {
                $lastUpdate = $latestLocation->gps_timestamp;
                $isOnline = $lastUpdate->diffInMinutes(now()) <= 5; // Consider online if updated within 5 minutes
            }
            
            return [
                'unit_id' => $forklift->unit_id,
                'gps_device_id' => $forklift->gps_device_id,
                'status' => $forklift->status,
                'gps_online' => $isOnline,
                'last_gps_update' => $lastUpdate ? $lastUpdate->toDateTimeString() : null,
                'operator' => $forklift->operator
            ];
        });
        
        return response()->json($status);
    }

    /**
     * Test GPS connection for a specific device
     */
    public function testGpsConnection($deviceId)
    {
        try {
            $gpsData = $this->gpsService->getDeviceData($deviceId);
            
            if ($gpsData) {
                $transformedData = $this->gpsService->transformGpsData($gpsData, $deviceId);
                
                return response()->json([
                    'success' => true,
                    'device_id' => $deviceId,
                    'data_received' => true,
                    'latest_position' => $transformedData,
                    'raw_data' => $gpsData
                ]);
            } else {
                return response()->json([
                    'success' => false,
                    'device_id' => $deviceId,
                    'data_received' => false,
                    'message' => 'No GPS data received from device'
                ]);
            }
        } catch (Exception $e) {
            return response()->json([
                'success' => false,
                'device_id' => $deviceId,
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get filtered tracking data based on warehouse area and date range using GPS API
     */
    public function getFilteredTrackingData(Request $request)
    {
        $warehouseName = $request->input('warehouse', 'all');
        $startDate = $request->input('start_date');
        $endDate = $request->input('end_date');

            // Create cache key for consistent data with all filter parameters
            $cacheKey = 'tracking_data_' . md5($warehouseName . '_' . $startDate . '_' . $endDate);        try {
            // Check cache first for consistency (cache for 30 seconds)
            if (cache()->has($cacheKey)) {
                return response()->json(cache()->get($cacheKey));
            }

            // Get warehouse area for filtering
            $selectedArea = null;
            $warehouseId = null;
            if ($warehouseName !== 'all') {
                $selectedArea = \App\Models\WarehouseArea::where('name', $warehouseName)->first();
                if (!$selectedArea) {
                    return response()->json([
                        'error' => 'Warehouse area not found',
                        'warehouse' => $warehouseName
                    ], 404);
                }
                $warehouseId = $selectedArea->id;
            }

            // Query forklift locations directly from database instead of GPS API
            $locationsQuery = ForkliftLocation::with(['forklift', 'area'])
                ->orderBy('gps_timestamp', 'asc')
                ->orderBy('id', 'asc')
                ->whereNotNull('gps_timestamp');

            // Apply warehouse filtering if specific warehouse is selected
            if ($selectedArea) {
                $locationsQuery->where('area_id', $warehouseId);
            }

            // Apply date filtering if provided with proper timezone handling
            if ($startDate && $endDate) {
                // Use exact date range with proper time bounds
                $startDateTime = Carbon::parse($startDate)->startOfDay()->format('Y-m-d H:i:s');
                $endDateTime = Carbon::parse($endDate)->endOfDay()->format('Y-m-d H:i:s');

                $locationsQuery->whereBetween('gps_timestamp', [$startDateTime, $endDateTime]);

                \Log::info("Date filter applied", [
                    'start' => $startDateTime,
                    'end' => $endDateTime,
                    'warehouse' => $warehouseName
                ]);
            } elseif ($startDate) {
                $startDateTime = Carbon::parse($startDate)->startOfDay()->format('Y-m-d H:i:s');
                $locationsQuery->where('gps_timestamp', '>=', $startDateTime);

                \Log::info("Start date filter applied: {$startDateTime}");
            } elseif ($endDate) {
                $endDateTime = Carbon::parse($endDate)->endOfDay()->format('Y-m-d H:i:s');
                $locationsQuery->where('gps_timestamp', '<=', $endDateTime);

                \Log::info("End date filter applied: {$endDateTime}");
            } else {
                // Default to TODAY ONLY if no date filter provided - from start of day until now
                $today = Carbon::today();
                $locationsQuery->whereBetween('gps_timestamp', [
                    $today->startOfDay()->format('Y-m-d H:i:s'),
                    now()->format('Y-m-d H:i:s')
                ]);

                \Log::info("No date filter provided - showing TODAY only: {$today->format('Y-m-d')} (until now)");
            }

            // Additional safety filter: exclude very old data (more than 30 days ago)
            $thirtyDaysAgo = Carbon::now()->subDays(30)->format('Y-m-d H:i:s');
            $locationsQuery->where('gps_timestamp', '>=', $thirtyDaysAgo);

            // Get the locations
            $locations = $locationsQuery->get();

            \Log::info("Locations found for filter", [
                'warehouse' => $warehouseName,
                'start_date' => $startDate,
                'end_date' => $endDate,
                'count' => $locations->count()
            ]);

            // Process locations for frontend consumption
            $processedData = $this->processDatabaseTrackingData($locations, $selectedArea, $warehouseName);

            // Cache the processed data for consistency (30 seconds)
            cache()->put($cacheKey, $processedData, 30);

            return response()->json($processedData);

        } catch (Exception $e) {
            \Log::error("Error filtering tracking data: " . $e->getMessage());
            return response()->json([
                'error' => 'Failed to filter tracking data',
                'message' => $e->getMessage()
            ], 500);
        }
    }    /**
     * Process GPS tracking data from API for frontend consumption
     */
    private function processGpsTrackingData($gpsData, $selectedArea = null, $forklift = null, $warehouseName = 'all')
    {
        if (!isset($gpsData['data']) || empty($gpsData['data'])) {
            return [
                'warehouse_filter' => $warehouseName,
                'polyline' => null,
                'speed' => ['current' => 0, 'average' => 0],
                'journey' => ['total_distance' => 0, 'total_time' => '00:00:00', 'points_count' => 0],
                'area_info' => [],
                'total_stops' => 0,
                'selected_area' => $selectedArea ? [
                    'name' => $selectedArea->name,
                    'color' => $selectedArea->color,
                    'coordinates' => $selectedArea->geojson
                ] : null
            ];
        }

        $dataPoints = $gpsData['data'];
        
        // Apply strict date filtering if start_date and end_date are provided
        if (request()->has('start_date') && request()->has('end_date')) {
            $startDate = request()->input('start_date');
            $endDate = request()->input('end_date');
            
            // Filter data points to only include those within the exact date range
            $dataPoints = array_filter($dataPoints, function($point) use ($startDate, $endDate) {
                if (!isset($point['devices_timestamp'])) {
                    return false;
                }
                
                $pointDate = date('Y-m-d', strtotime($point['devices_timestamp']));
                return $pointDate >= $startDate && $pointDate <= $endDate;
            });
            
            Log::info("Date filtering applied", [
                'original_count' => count($gpsData['data']),
                'filtered_count' => count($dataPoints),
                'date_range' => $startDate . ' to ' . $endDate
            ]);
        }
        
        // Apply warehouse filtering if specific warehouse is selected
        if ($selectedArea) {
            $dataPoints = array_filter($dataPoints, function($point) use ($selectedArea) {
                if (!isset($point['latitude']) || !isset($point['longitude'])) {
                    return false;
                }
                
                return $this->isPointInArea(
                    (float) $point['latitude'],
                    (float) $point['longitude'],
                    $selectedArea->geojson
                );
            });
            
            Log::info("Warehouse filtering applied", [
                'warehouse' => $selectedArea->name,
                'filtered_count' => count($dataPoints)
            ]);
        }
        
        // Sort by timestamp for proper path tracking
        usort($dataPoints, function($a, $b) {
            return strtotime($a['devices_timestamp']) - strtotime($b['devices_timestamp']);
        });

        // Build polyline and calculate statistics
        $polyline = [];
        $speeds = [];
        $totalDistance = 0;
        $areaStopsInfo = [];
        $previousPoint = null;

        foreach ($dataPoints as $point) {
            // Build polyline
            if (isset($point['latitude']) && isset($point['longitude'])) {
                $polyline[] = [
                    (float) $point['latitude'],
                    (float) $point['longitude']
                ];
            }

            // Collect speed data
            $speed = (float) ($point['speed'] ?? 0);
            $speeds[] = $speed;

            // Calculate distance between points
            if ($previousPoint && isset($point['latitude']) && isset($point['longitude'])) {
                $distance = $this->calculateDistance(
                    $previousPoint['latitude'],
                    $previousPoint['longitude'],
                    $point['latitude'],
                    $point['longitude']
                );
                $totalDistance += $distance;
            }

            // Determine area for this point (with warehouse filtering)
            $areaName = $this->determineAreaForPoint($point['latitude'], $point['longitude']);
            
            // If filtering by specific warehouse and this point is not in that area, skip area processing
            if ($selectedArea && $areaName !== $selectedArea->name) {
                // Still count for general statistics but don't track area info
                $previousPoint = $point;
                continue;
            }
            
            if (!isset($areaStopsInfo[$areaName])) {
                $areaStopsInfo[$areaName] = [
                    'area_name' => $areaName,
                    'stops' => 0,
                    'time_spent' => 0,
                    'first_entry' => $point['devices_timestamp'],
                    'last_activity' => $point['devices_timestamp']
                ];
            }

            if ($speed < 0.5) {
                $areaStopsInfo[$areaName]['stops']++;
            }
            $areaStopsInfo[$areaName]['last_activity'] = $point['devices_timestamp'];

            $previousPoint = $point;
        }

        // Calculate total stops using movement gap method (consistent with overview)
        $totalStops = $this->calculateStopsByMovementGapForGpsData($dataPoints);

        // Calculate time span
        $firstTimestamp = reset($dataPoints)['devices_timestamp'] ?? null;
        $lastTimestamp = end($dataPoints)['devices_timestamp'] ?? null;
        $totalTime = '00:00:00';
        
        if ($firstTimestamp && $lastTimestamp) {
            $timeDiff = strtotime($lastTimestamp) - strtotime($firstTimestamp);
            $totalTime = gmdate('H:i:s', max(0, $timeDiff));
        }

        // Calculate time spent in each area with proper filtering
        $filteredAreaStopsInfo = [];
        foreach ($areaStopsInfo as $areaName => $areaInfo) {
            // If filtering by specific warehouse, only include that area's info
            if ($selectedArea && $areaName !== $selectedArea->name) {
                continue;
            }
            
            if ($areaInfo['first_entry'] && $areaInfo['last_activity']) {
                try {
                    $firstEntry = Carbon::parse($areaInfo['first_entry']);
                    $lastActivity = Carbon::parse($areaInfo['last_activity']);
                    $timeSpent = $lastActivity->diffInSeconds($firstEntry);
                    $areaInfo['time'] = gmdate('H:i:s', max(0, $timeSpent));
                    $areaInfo['time_spent'] = $timeSpent;
                } catch (Exception $e) {
                    // Fallback to string calculation if Carbon parsing fails
                    $timeSpent = strtotime($areaInfo['last_activity']) - strtotime($areaInfo['first_entry']);
                    $areaInfo['time'] = gmdate('H:i:s', max(0, $timeSpent));
                    $areaInfo['time_spent'] = $timeSpent;
                }
            } else {
                $areaInfo['time'] = '00:00:00';
                $areaInfo['time_spent'] = 0;
            }
            
            $filteredAreaStopsInfo[$areaName] = $areaInfo;
        }
        
        // Update areaStopsInfo with filtered data
        $areaStopsInfo = $filteredAreaStopsInfo;

        // Calculate speeds - only include speeds > 0 (moving speeds only)
        $currentSpeed = !empty($speeds) ? end($speeds) : 0;
        $movingSpeeds = array_filter($speeds, function($speed) {
            return $speed > 0;
        });
        $averageSpeed = !empty($movingSpeeds) ? array_sum($movingSpeeds) / count($movingSpeeds) : 0;

        return [
            'warehouse_filter' => $warehouseName,
            'polyline' => count($polyline) > 0 ? $polyline : null,
            'speed' => [
                'current' => round($currentSpeed, 2),
                'average' => round($averageSpeed, 2)
            ],
            'journey' => [
                'total_distance' => round($totalDistance, 2),
                'total_time' => $totalTime,
                'points_count' => count($dataPoints)
            ],
            'area_info' => array_values($filteredAreaStopsInfo),
            'total_stops' => $totalStops,
            'stops_duration' => $this->calculateStopDurationFromData($dataPoints),
            'selected_area' => $selectedArea ? [
                'name' => $selectedArea->name,
                'color' => $selectedArea->color,
                'coordinates' => $selectedArea->geojson
            ] : null
        ];
    }

    /**
     * Process database tracking data from ForkliftLocation for frontend consumption
     */
    private function processDatabaseTrackingData($locations, $selectedArea = null, $warehouseName = 'all')
    {
        if ($locations->isEmpty()) {
            return [
                'warehouse_filter' => $warehouseName,
                'polyline' => null,
                'polyline_by_day' => null,
                'speed' => ['current' => 0, 'average' => 0],
                'journey' => ['total_distance' => 0, 'total_time' => '00:00:00', 'points_count' => 0],
                'area_info' => [],
                'total_stops' => 0,
                'selected_area' => $selectedArea ? [
                    'name' => $selectedArea->name,
                    'color' => $selectedArea->color,
                    'coordinates' => $selectedArea->geojson
                ] : null
            ];
        }

        $polylineCoordinates = [];
        $polylineByDay = [];
        $speeds = [];
        $areaStopsInfo = [];
        $totalDistance = 0;
        $previousPoint = null;

        // Check if we need to separate by day (multi-day filtering)
        $startDate = request()->input('start_date');
        $endDate = request()->input('end_date');
        $dateRangeMultiDay = $startDate && $endDate &&
            (Carbon::parse($endDate)->diffInDays(Carbon::parse($startDate)) > 0);

        // Check if actual data spans multiple days
        $dataMultiDay = false;
        if ($locations->isNotEmpty()) {
            $datesInData = $locations->pluck('gps_timestamp')->map(function($timestamp) {
                return Carbon::parse($timestamp)->format('Y-m-d');
            })->unique()->sort()->values();

            $dataMultiDay = $datesInData->count() > 1;

            \Log::info("Actual data date analysis", [
                'unique_dates_in_data' => $datesInData->toArray(),
                'data_spans_days' => $datesInData->count(),
                'first_date' => $datesInData->first(),
                'last_date' => $datesInData->last()
            ]);
        }

        // Use multi-day mode if either date range is multi-day or data spans multiple days
        $isMultiDay = $dateRangeMultiDay || $dataMultiDay;

        \Log::info("Multi-day calculation", [
            'start_date' => $startDate,
            'end_date' => $endDate,
            'date_range_multi_day' => $dateRangeMultiDay,
            'data_multi_day' => $dataMultiDay,
            'is_multi_day' => $isMultiDay
        ]);        // Process each location
        foreach ($locations as $location) {
            // Build polyline coordinates
            if ($location->latitude && $location->longitude) {
                $polylineCoordinates[] = [
                    (float) $location->latitude,
                    (float) $location->longitude
                ];

                // If multi-day, also group by day
                if ($isMultiDay && $location->gps_timestamp) {
                    $dayKey = Carbon::parse($location->gps_timestamp)->format('Y-m-d');
                    if (!isset($polylineByDay[$dayKey])) {
                        $polylineByDay[$dayKey] = [];
                    }
                    $polylineByDay[$dayKey][] = [
                        (float) $location->latitude,
                        (float) $location->longitude
                    ];
                }
            }

            // Collect speed data
            $speed = (float) $location->speed;
            $speeds[] = $speed;

            // Calculate distance between points
            if ($previousPoint && $location->latitude && $location->longitude) {
                $distance = $this->calculateDistance(
                    $previousPoint->latitude,
                    $previousPoint->longitude,
                    $location->latitude,
                    $location->longitude
                );
                $totalDistance += $distance;
            }

            // Determine area for this point
            $areaName = $location->area ? $location->area->name : $this->determineAreaForPoint($location->latitude, $location->longitude);

            // If filtering by specific warehouse and this point is not in that area, skip area processing
            if ($selectedArea && $areaName !== $selectedArea->name) {
                $previousPoint = $location;
                continue;
            }

            if (!isset($areaStopsInfo[$areaName])) {
                $areaStopsInfo[$areaName] = [
                    'area_name' => $areaName,
                    'stops' => 0,
                    'time_spent' => 0,
                    'first_entry' => $location->gps_timestamp,
                    'last_activity' => $location->gps_timestamp
                ];
            }

            if ($location->speed < 0.01) {
                $areaStopsInfo[$areaName]['stops']++;
            }
            $areaStopsInfo[$areaName]['last_activity'] = $location->gps_timestamp;

            $previousPoint = $location;
        }

        // For multi-day, enhance polyline_by_day with additional info (lat, lng, address, speed)
        if ($isMultiDay && !empty($polylineByDay)) {
            foreach ($polylineByDay as $dayKey => &$dayData) {
                // Get the last location for this day to get end point info
                $dayLocations = $locations->filter(function($location) use ($dayKey) {
                    return Carbon::parse($location->gps_timestamp)->format('Y-m-d') === $dayKey;
                })->sortBy('gps_timestamp');

                if ($dayLocations->isNotEmpty()) {
                    $lastLocation = $dayLocations->last();
                    $areaName = $lastLocation->area ? $lastLocation->area->name : $this->determineAreaForPoint($lastLocation->latitude, $lastLocation->longitude);

                    $dayData = [
                        'coordinates' => $dayData,
                        'end_point' => [
                            'latitude' => (float) $lastLocation->latitude,
                            'longitude' => (float) $lastLocation->longitude,
                            'address' => $areaName,
                            'speed' => (float) $lastLocation->speed
                        ]
                    ];
                }
            }
        }

        // Calculate total stops using movement gap method (consistent with overview)
        $totalStops = $this->calculateStopsByMovementGapForLocations($locations);

        // Calculate time span - only calculate actual active journey time within reasonable working hours
        $sortedLocations = $locations->sortBy('gps_timestamp');
        $totalTime = '00:00:00';

        if ($sortedLocations->count() >= 2) {
            $firstLocation = $sortedLocations->first();
            $lastLocation = $sortedLocations->last();
            
            if ($firstLocation && $lastLocation && $firstLocation->gps_timestamp && $lastLocation->gps_timestamp) {
                $startTime = strtotime($firstLocation->gps_timestamp);
                $endTime = strtotime($lastLocation->gps_timestamp);
                $timeDiff = $endTime - $startTime;
                
                // More realistic working hours calculation
                // If time span is more than 12 hours, likely includes inactive/overnight periods
                $maxWorkingHours = 12 * 60 * 60; // 12 hours in seconds
                
                if ($timeDiff > $maxWorkingHours) {
                    // Calculate actual active time by filtering out long idle periods
                    $activeTime = $this->calculateActiveJourneyTime($sortedLocations);
                    $totalTime = gmdate('H:i:s', max(0, $activeTime));
                    
                    \Log::info("Long time span detected, using active time calculation", [
                        'original_time_diff' => gmdate('H:i:s', $timeDiff),
                        'calculated_active_time' => $totalTime,
                        'first_gps' => $firstLocation->gps_timestamp,
                        'last_gps' => $lastLocation->gps_timestamp
                    ]);
                } else {
                    // Normal time span within working hours
                    $totalTime = gmdate('H:i:s', max(0, $timeDiff));
                    
                    \Log::info("Normal journey time calculation", [
                        'first_gps' => $firstLocation->gps_timestamp,
                        'last_gps' => $lastLocation->gps_timestamp,
                        'time_diff_seconds' => $timeDiff,
                        'formatted_time' => $totalTime
                    ]);
                }
            }
        }

        // Calculate time spent in each area with realistic limits
        $filteredAreaStopsInfo = [];
        foreach ($areaStopsInfo as $areaName => $areaInfo) {
            if ($areaInfo['first_entry'] && $areaInfo['last_activity']) {
                try {
                    $firstEntry = Carbon::parse($areaInfo['first_entry']);
                    $lastActivity = Carbon::parse($areaInfo['last_activity']);
                    $timeSpent = $lastActivity->diffInSeconds($firstEntry);
                    
                    // Limit area time to maximum 12 hours per area (prevents unrealistic calculations)
                    $maxAreaSeconds = 12 * 60 * 60; // 12 hours in seconds
                    if ($timeSpent > $maxAreaSeconds) {
                        $timeSpent = $maxAreaSeconds;
                    }
                    
                    $areaInfo['time'] = gmdate('H:i:s', max(0, $timeSpent));
                    $areaInfo['time_spent'] = $timeSpent;
                } catch (Exception $e) {
                    // Fallback to string calculation if Carbon parsing fails
                    $timeSpent = strtotime($areaInfo['last_activity']) - strtotime($areaInfo['first_entry']);
                    
                    // Apply same limit for fallback calculation
                    $maxAreaSeconds = 12 * 60 * 60;
                    if ($timeSpent > $maxAreaSeconds) {
                        $timeSpent = $maxAreaSeconds;
                    }
                    
                    $areaInfo['time'] = gmdate('H:i:s', max(0, $timeSpent));
                    $areaInfo['time_spent'] = $timeSpent;
                }
            } else {
                $areaInfo['time'] = '00:00:00';
                $areaInfo['time_spent'] = 0;
            }

            $filteredAreaStopsInfo[$areaName] = $areaInfo;
        }

        // Calculate speeds - only include speeds > 0 (moving speeds only)
        $currentSpeed = !empty($speeds) ? end($speeds) : 0;
        $movingSpeeds = array_filter($speeds, function($speed) {
            return $speed > 0;
        });
        $averageSpeed = !empty($movingSpeeds) ? array_sum($movingSpeeds) / count($movingSpeeds) : 0;

        // Determine actual date from data (the date that has actual tracking data)
        $actualDate = null;
        if ($locations->isNotEmpty()) {
            // Get the most common date from actual data
            $dateCounts = [];
            foreach ($locations as $location) {
                if ($location->gps_timestamp) {
                    $date = Carbon::parse($location->gps_timestamp)->format('Y-m-d');
                    if (!isset($dateCounts[$date])) {
                        $dateCounts[$date] = 0;
                    }
                    $dateCounts[$date]++;
                }
            }
            
            // Get the date with the most data points
            if (!empty($dateCounts)) {
                arsort($dateCounts);
                $actualDate = array_key_first($dateCounts);
            }
        }

        // Add date information to response for multi-day filtering
        $response = [
            'warehouse_filter' => $warehouseName,
            'polyline' => count($polylineCoordinates) > 0 ? $polylineCoordinates : null,
            'polyline_by_day' => $isMultiDay && !empty($polylineByDay) ? $polylineByDay : null,
            'start_date' => $startDate,
            'end_date' => $endDate,
            'actual_date' => $actualDate, // Date with actual data
            'is_multi_day' => $isMultiDay,
            'speed' => [
                'current' => round($currentSpeed, 2),
                'average' => round($averageSpeed, 2)
            ],
            'journey' => [
                'total_distance' => round($totalDistance, 2),
                'total_time' => $totalTime,
                'points_count' => count($locations)
            ],
            'area_info' => array_values($filteredAreaStopsInfo),
            'total_stops' => $totalStops,
            'stops_duration' => $this->calculateStopDurationFromLocations($locations),
            'selected_area' => $selectedArea ? [
                'name' => $selectedArea->name,
                'color' => $selectedArea->color,
                'coordinates' => $selectedArea->geojson
            ] : null
        ];

        return $response;
    }

    /**
     * Calculate active journey time by filtering out long idle periods
     */
    private function calculateActiveJourneyTime($sortedLocations)
    {
        if ($sortedLocations->count() < 2) {
            return 0;
        }

        $activeTimeSeconds = 0;
        $previousLocation = null;
        $maxIdleGap = 30 * 60; // 30 minutes - consider longer gaps as inactive periods

        foreach ($sortedLocations as $location) {
            if ($previousLocation) {
                $currentTime = strtotime($location->gps_timestamp);
                $prevTime = strtotime($previousLocation->gps_timestamp);
                $gap = $currentTime - $prevTime;

                // Only count gaps less than 30 minutes as active time
                if ($gap <= $maxIdleGap) {
                    $activeTimeSeconds += $gap;
                } else {
                    // Large gap detected - likely overnight or long break
                    \Log::info("Large time gap detected", [
                        'gap_hours' => gmdate('H:i:s', $gap),
                        'from' => $previousLocation->gps_timestamp,
                        'to' => $location->gps_timestamp
                    ]);
                }
            }
            $previousLocation = $location;
        }

        // Limit active time to maximum 10 hours per day (realistic working time)
        $maxActiveTime = 10 * 60 * 60; // 10 hours
        return min($activeTimeSeconds, $maxActiveTime);
    }

    /**
     * Determine which area a GPS point belongs to
     */
    private function determineAreaForPoint($latitude, $longitude)
    {
        // Cache areas to avoid repeated database queries
        static $cachedAreas = null;
        if ($cachedAreas === null) {
            $cachedAreas = \App\Models\WarehouseArea::all();
        }
        
        foreach ($cachedAreas as $area) {
            if ($area->geojson && $this->isPointInArea($latitude, $longitude, $area->geojson)) {
                return $area->name;
            }
        }
        
        return 'Unknown Area';
    }

    /**
     * Check if a point is within an area polygon
     */
    private function isPointInArea($latitude, $longitude, $polygon)
    {
        if ($polygon['type'] !== 'Polygon' || empty($polygon['coordinates'])) {
            return false;
        }

        $x = $longitude;
        $y = $latitude;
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

    /**
     * Process tracking data for frontend consumption
     */
    private function processTrackingData($locations, $selectedArea = null)
    {
        if ($locations->isEmpty()) {
            return [
                'warehouse_filter' => $selectedArea ? $selectedArea->name : 'all',
                'polyline' => null,
                'speed' => ['current' => 0, 'average' => 0],
                'journey' => ['total_distance' => 0, 'total_time' => '00:00:00', 'points_count' => 0],
                'area_info' => [],
                'total_stops' => 0,
                'selected_area' => $selectedArea ? [
                    'id' => $selectedArea->id,
                    'name' => $selectedArea->name,
                    'type' => $selectedArea->type,
                    'color' => $selectedArea->color,
                    'geojson' => $selectedArea->geojson
                ] : null
            ];
        }

        $polylineCoordinates = [];
        $speeds = [];
        $areaStopsInfo = [];
        $totalStops = 0;
        $journeyDistance = 0;
        
        // Group locations by forklift for processing
        $locationsByForklift = $locations->groupBy('forklift_id');
        
        foreach ($locationsByForklift as $forkliftId => $forkliftLocations) {
            // Sort locations by timestamp and ID for consistent processing
            $sortedLocations = $forkliftLocations->sortBy([
                ['gps_timestamp', 'asc'],
                ['id', 'asc']
            ]);
            
            $forkliftPolyline = [];
            $previousLocation = null;
            
            foreach ($sortedLocations as $location) {
                // Build polyline coordinates with validation
                if ($location->latitude && $location->longitude) {
                    $forkliftPolyline[] = [
                        (float) $location->latitude,
                        (float) $location->longitude
                    ];
                }
                
                // Collect all speed data (including zero speeds)
                $speeds[] = (float) $location->speed;
                
                // Calculate distance if we have previous location
                if ($previousLocation) {
                    $distance = $this->calculateDistance(
                        $previousLocation->latitude,
                        $previousLocation->longitude,
                        $location->latitude,
                        $location->longitude
                    );
                    $journeyDistance += $distance;
                }
                
                // Track stops and area information
                if ($location->speed < 0.01) {
                    $totalStops++;
                }
                
                // Process area information for all locations
                $areaName = $location->area ? $location->area->name : 'Unknown Area';
                $areaKey = $areaName . '_' . $forkliftId; // Unique key per forklift per area
                
                if (!isset($areaStopsInfo[$areaKey])) {
                    $areaStopsInfo[$areaKey] = [
                        'area_name' => $areaName,
                        'stops' => 0,
                        'time_spent' => 0,
                        'first_entry' => $location->gps_timestamp,
                        'last_activity' => $location->gps_timestamp
                    ];
                }
                
                // Update area information
                if ($location->speed < 0.01) {
                    $areaStopsInfo[$areaKey]['stops']++;
                }
                $areaStopsInfo[$areaKey]['last_activity'] = $location->gps_timestamp;
                
                $previousLocation = $location;
            }
            
            // Add this forklift's polyline to main polyline
            $polylineCoordinates = array_merge($polylineCoordinates, $forkliftPolyline);
        }
        
        // Calculate time spent in each area
        foreach ($areaStopsInfo as &$areaInfo) {
            if ($areaInfo['first_entry'] && $areaInfo['last_activity']) {
                $timeSpent = $areaInfo['first_entry']->diffInMinutes($areaInfo['last_activity']);
                $areaInfo['time_spent'] = $timeSpent;
                $areaInfo['time'] = $this->formatMinutesToTime($timeSpent);
            } else {
                $areaInfo['time'] = '00:00:00';
            }
            
            // Remove helper fields
            unset($areaInfo['first_entry'], $areaInfo['last_activity']);
        }
        
        // Get current speed (from latest location) and calculate average - only include speeds > 0 (moving speeds only)
        $currentSpeed = !empty($speeds) ? $speeds[count($speeds) - 1] : 0;
        $movingSpeeds = array_filter($speeds, function($speed) {
            return $speed > 0;
        });
        $averageSpeed = !empty($movingSpeeds) ? array_sum($movingSpeeds) / count($movingSpeeds) : 0;
        
        // Filter area info for selected area if specified (improved filtering)
        $filteredAreaInfo = array_values($areaStopsInfo);
        if ($selectedArea) {
            $filteredAreaInfo = array_filter($filteredAreaInfo, function($info) use ($selectedArea) {
                // Handle both exact name match and partial match for warehouse filtering
                return $info['area_name'] === $selectedArea->name || 
                       (strpos($info['area_name'], $selectedArea->name) !== false);
            });
            $filteredAreaInfo = array_values($filteredAreaInfo);
            
            Log::info("Area info filtered for warehouse", [
                'selected_warehouse' => $selectedArea->name,
                'original_count' => count($areaStopsInfo),
                'filtered_count' => count($filteredAreaInfo)
            ]);
        }
        
        // Prepare response data
        $response = [
            'warehouse_filter' => $selectedArea ? $selectedArea->name : 'all',
            'polyline' => count($polylineCoordinates) > 0 ? $polylineCoordinates : null,
            'speed' => [
                'current' => round($currentSpeed, 2),
                'average' => round($averageSpeed, 2)
            ],
            'journey' => [
                'total_distance' => round($journeyDistance, 2), // Remove 'point' text, only numeric km
                'total_time' => $this->calculateJourneyTime($locations),
                'points_count' => count($locations)
            ],
            'area_info' => $filteredAreaInfo,
            'total_stops' => $totalStops,
            'stops_duration' => $this->calculateStopDurationFromLocations($locations),
            'selected_area' => $selectedArea ? [
                'id' => $selectedArea->id,
                'name' => $selectedArea->name,
                'type' => $selectedArea->type,
                'color' => $selectedArea->color,
                'geojson' => $selectedArea->geojson
            ] : null
        ];
        
        return $response;
    }

    /**
     * Calculate distance between two coordinates (Haversine formula)
     */
    private function calculateDistance($lat1, $lon1, $lat2, $lon2)
    {
        $earthRadius = 6371; // km
        
        $dLat = deg2rad($lat2 - $lat1);
        $dLon = deg2rad($lon2 - $lon1);
        
        $a = sin($dLat/2) * sin($dLat/2) +
             cos(deg2rad($lat1)) * cos(deg2rad($lat2)) *
             sin($dLon/2) * sin($dLon/2);
             
        $c = 2 * atan2(sqrt($a), sqrt(1-$a));
        
        return $earthRadius * $c;
    }

    /**
     * Calculate total journey time from locations
     */
    private function calculateJourneyTime($locations)
    {
        if (count($locations) < 2) {
            return '00:00:00';
        }
        
        // Sort locations by timestamp to get accurate first and last
        $sortedLocations = $locations->sortBy('gps_timestamp');
        $firstLocation = $sortedLocations->first(); // oldest
        $lastLocation = $sortedLocations->last(); // newest
        
        if (!$firstLocation->gps_timestamp || !$lastLocation->gps_timestamp) {
            return '00:00:00';
        }
        
        $diff = $lastLocation->gps_timestamp->diff($firstLocation->gps_timestamp);
        
        return sprintf('%02d:%02d:%02d', 
            $diff->h + ($diff->days * 24), 
            $diff->i, 
            $diff->s
        );
    }

    /**
     * Format minutes to HH:MM:SS format
     */
    private function formatMinutesToTime($minutes)
    {
        $hours = floor($minutes / 60);
        $remainingMinutes = $minutes % 60;
        $seconds = 0;
        
        return sprintf('%02d:%02d:%02d', $hours, $remainingMinutes, $seconds);
    }

    /**
     * Clear tracking data cache (for testing/development)
     */
    public function clearTrackingCache(Request $request)
    {
        $warehouseName = $request->input('warehouse', 'all');
        $startDate = $request->input('start_date');
        $endDate = $request->input('end_date');
        
        $cacheKey = 'tracking_data_' . md5($warehouseName . '_' . $startDate . '_' . $endDate);
        cache()->forget($cacheKey);
        
        return response()->json(['message' => 'Cache cleared successfully']);
    }

    /**
     * Determine if forklift is stopped (no movement for 10 minutes)
     * Check using last GPS timestamp from API data
     */
    private function determineStoppedStatus($gpsTime)
    {
        if (empty($gpsTime)) {
            return false; // If no GPS time, assume not stopped
        }

        try {
            // Create Carbon instance from GPS timestamp string
            $gpsCarbon = Carbon::createFromFormat('Y-m-d H:i:s', $gpsTime);
            $currentTime = Carbon::now();
            
            // Calculate difference in minutes
            $diffInMinutes = $gpsCarbon->diffInMinutes($currentTime);
            
            // If last GPS update was more than 10 minutes ago, consider stopped
            return $diffInMinutes >= 10;
            
        } catch (Exception $e) {
            Log::warning("Error determining stopped status for GPS time: {$gpsTime}", [
                'error' => $e->getMessage()
            ]);
            return false; // On error, assume not stopped
        }
    }

    /**
     * Determine if forklift is stopped based on movement within last 10 minutes
     * Used for manual location updates to maintain consistency with GPS sync logic
     */
    private function determineStoppedStatusByMovement($forkliftId, $currentLat, $currentLng)
    {
        try {
            // Get last location within 10 minutes
            $tenMinutesAgo = Carbon::now()->subMinutes(10);
            
            $lastLocation = ForkliftLocation::where('forklift_id', $forkliftId)
                ->where('created_at', '>=', $tenMinutesAgo)
                ->orderBy('created_at', 'desc')
                ->first();
            
            // If no recent location found, consider as not stopped (new activity)
            if (!$lastLocation) {
                return false;
            }
            
            // Calculate distance moved in last 10 minutes (using existing calculateDistance method)
            $distance = $this->calculateDistance(
                $lastLocation->latitude, 
                $lastLocation->longitude, 
                $currentLat, 
                $currentLng
            );
            
            // If moved less than 10 meters in 10 minutes, consider stopped
            // 10 meters threshold accounts for GPS accuracy variations
            return $distance < 0.01; // 0.01 km = 10 meters
            
        } catch (Exception $e) {
            Log::warning("Error determining stopped status by movement for forklift {$forkliftId}", [
                'error' => $e->getMessage()
            ]);
            return false; // On error, assume not stopped
        }
    }

    /**
     * Calculate actual stop duration based on gaps in GPS data (no data for 10+ minutes)
     */
    private function calculateActualStopDuration()
    {
        try {
            // Get all forklifts
            $forklifts = Forklift::all();
            $totalStopMinutes = 0;

            foreach ($forklifts as $forklift) {
                // Get today's location records for this forklift, ordered by time
                $locations = ForkliftLocation::where('forklift_id', $forklift->id)
                    ->whereDate('gps_timestamp', today())
                    ->orderBy('gps_timestamp')
                    ->get();

                if ($locations->count() < 2) {
                    continue; // Need at least 2 records to detect gaps
                }

                $previousTimestamp = null;
                $gapThreshold = 10 * 60; // 10 minutes in seconds

                foreach ($locations as $location) {
                    if ($previousTimestamp) {
                        $currentTime = strtotime($location->gps_timestamp);
                        $prevTime = strtotime($previousTimestamp);

                        // If gap between GPS points > 10 minutes, count as stop time
                        $gap = $currentTime - $prevTime;
                        if ($gap > $gapThreshold) {
                            $stopMinutes = ($gap - $gapThreshold) / 60; // Only count time beyond 10 minutes
                            $totalStopMinutes += max(0, $stopMinutes);

                            \Log::info("Stop duration detected for forklift {$forklift->id}: gap > 10 minutes", [
                                'gap_minutes' => $gap / 60,
                                'stop_minutes_added' => $stopMinutes,
                                'from' => $previousTimestamp,
                                'to' => $location->gps_timestamp
                            ]);
                        }
                    }
                    $previousTimestamp = $location->gps_timestamp;
                }
            }

            // Convert to hours and format
            $totalStopHours = round($totalStopMinutes / 60, 1);

            return $totalStopHours . 'h';

        } catch (Exception $e) {
            \Log::error('Error calculating actual stop duration: ' . $e->getMessage());

            // Fallback: return 0
            return '0.0h';
        }
    }

    /**
     * Calculate stop duration from GPS data points based on data gaps
     */
    private function calculateStopDurationFromData($dataPoints)
    {
        if (empty($dataPoints)) {
            return '0.0h';
        }

        try {
            $totalStopMinutes = 0;
            $previousTimestamp = null;
            $gapThreshold = 10 * 60; // 10 minutes in seconds

            foreach ($dataPoints as $point) {
                if (!isset($point['devices_timestamp'])) {
                    continue;
                }

                if ($previousTimestamp) {
                    $currentTime = strtotime($point['devices_timestamp']);
                    $prevTime = strtotime($previousTimestamp);

                    // If gap between GPS points > 10 minutes, count as stop time
                    $gap = $currentTime - $prevTime;
                    if ($gap > $gapThreshold) {
                        $stopMinutes = ($gap - $gapThreshold) / 60; // Only count time beyond 10 minutes
                        $totalStopMinutes += max(0, $stopMinutes);
                    }
                }
                $previousTimestamp = $point['devices_timestamp'];
            }

            // Convert to hours and format
            $totalStopHours = round($totalStopMinutes / 60, 1);
            return $totalStopHours . 'h';

        } catch (Exception $e) {
            Log::error('Error calculating stop duration from data: ' . $e->getMessage());
            return '0.0h';
        }
    }

    /**
     * Calculate stop duration from ForkliftLocation collection based on GPS data gaps
     */
    private function calculateStopDurationFromLocations($locations)
    {
        if ($locations->isEmpty()) {
            return '0.0h';
        }

        try {
            $totalStopMinutes = 0;
            $previousTimestamp = null;
            $gapThreshold = 10 * 60; // 10 minutes in seconds

            // Sort locations by timestamp
            $sortedLocations = $locations->sortBy([
                ['gps_timestamp', 'asc'],
                ['id', 'asc']
            ]);

            foreach ($sortedLocations as $location) {
                if ($previousTimestamp) {
                    $currentTime = strtotime($location->gps_timestamp);
                    $prevTime = strtotime($previousTimestamp);

                    // If gap between GPS points > 10 minutes, count as stop time
                    $gap = $currentTime - $prevTime;
                    if ($gap > $gapThreshold) {
                        $stopMinutes = ($gap - $gapThreshold) / 60; // Only count time beyond 10 minutes
                        $totalStopMinutes += max(0, $stopMinutes);
                    }
                }
                $previousTimestamp = $location->gps_timestamp;
            }

            // Convert to hours and format
            $totalStopHours = round($totalStopMinutes / 60, 1);
            return $totalStopHours . 'h';

        } catch (Exception $e) {
            Log::error('Error calculating stop duration from locations: ' . $e->getMessage());
            return '0.0h';
        }
    }

    /**
     * Calculate stops count based on no movement for 10 minutes (gap in GPS data)
     */
    private function calculateStopsByMovementGap($forkliftId)
    {
        $todayLocations = ForkliftLocation::where('forklift_id', $forkliftId)
            ->whereDate('gps_timestamp', today())
            ->orderBy('gps_timestamp', 'asc')
            ->get();

        $stopsCount = 0;
        $previousTimestamp = null;
        $gapThreshold = 10 * 60; // 10 minutes in seconds

        foreach ($todayLocations as $location) {
            if ($previousTimestamp) {
                $currentTime = strtotime($location->gps_timestamp);
                $prevTime = strtotime($previousTimestamp);
                
                // If gap between GPS points > 10 minutes, count as a stop
                if (($currentTime - $prevTime) > $gapThreshold) {
                    $stopsCount++;
                    \Log::info("Stop detected for forklift {$forkliftId}: gap > 10 minutes between GPS points");
                }
            }
            $previousTimestamp = $location->gps_timestamp;
        }

        return $stopsCount;
    }

    /**
     * Calculate total stops across all forklifts based on movement gaps
     */
    private function calculateTotalStopsByMovementGap()
    {
        $forklifts = Forklift::all();
        $totalStops = 0;

        foreach ($forklifts as $forklift) {
            $totalStops += $this->calculateStopsByMovementGap($forklift->id);
        }

        return $totalStops;
    }

    /**
     * Calculate stops by movement gap for a collection of locations (used in filtered tracking)
     */
    private function calculateStopsByMovementGapForLocations($locations)
    {
        if ($locations->isEmpty()) {
            return 0;
        }

        $stopsCount = 0;
        $previousTimestamp = null;
        $gapThreshold = 10 * 60; // 10 minutes in seconds

        foreach ($locations as $location) {
            if ($previousTimestamp) {
                $currentTime = strtotime($location->gps_timestamp);
                $prevTime = strtotime($previousTimestamp);

                // If gap between GPS points > 10 minutes, count as a stop
                if (($currentTime - $prevTime) > $gapThreshold) {
                    $stopsCount++;
                    \Log::info("Stop detected in filtered data: gap > 10 minutes between GPS points");
                }
            }
            $previousTimestamp = $location->gps_timestamp;
        }

        return $stopsCount;
    }

    /**
     * Calculate stops by movement gap for GPS data array (used in GPS API tracking)
     */
    private function calculateStopsByMovementGapForGpsData($dataPoints)
    {
        if (empty($dataPoints)) {
            return 0;
        }

        $stopsCount = 0;
        $previousTimestamp = null;
        $gapThreshold = 10 * 60; // 10 minutes in seconds

        foreach ($dataPoints as $point) {
            if (!isset($point['devices_timestamp'])) {
                continue;
            }

            if ($previousTimestamp) {
                $currentTime = strtotime($point['devices_timestamp']);
                $prevTime = strtotime($previousTimestamp);

                // If gap between GPS points > 10 minutes, count as a stop
                if (($currentTime - $prevTime) > $gapThreshold) {
                    $stopsCount++;
                    \Log::info("Stop detected in GPS data: gap > 10 minutes between GPS points");
                }
            }
            $previousTimestamp = $point['devices_timestamp'];
        }

        return $stopsCount;
    }
    
    /**
     * Get current real-time speed for a specific forklift
     */
    public function getCurrentSpeed($unitId)
    {
        try {
            $forklift = Forklift::where('unit_id', $unitId)->first();
            
            if (!$forklift) {
                return response()->json([
                    'error' => 'Forklift not found',
                    'unit_id' => $unitId
                ], 404);
            }
            
            // Get the most recent location data from TODAY only
            $latestLocation = $forklift->todayLatestLocation;
            
            // Only use speed if there's data for today
            $currentSpeed = 0;
            $lastUpdate = null;
            
            if ($latestLocation) {
                // We have data for today
                $currentSpeed = $latestLocation->speed ?? 0;
                $lastUpdate = $latestLocation->gps_timestamp;
            }
            
            // Calculate average speed for today
            $todayLocations = ForkliftLocation::where('forklift_id', $forklift->id)
                ->whereDate('gps_timestamp', today())
                ->whereNotNull('speed')
                ->get();
                
            $averageSpeed = 0;
            if ($todayLocations->count() > 0) {
                $averageSpeed = $todayLocations->avg('speed');
            }
            
            return response()->json([
                'unit_id' => $unitId,
                'current_speed' => round((float)$currentSpeed, 2),
                'average_speed' => round((float)$averageSpeed, 2),
                'last_update' => $lastUpdate ? $lastUpdate->toDateTimeString() : null,
                'is_real_time' => true,
                'has_data_today' => $latestLocation !== null,
                'timestamp' => now()->toDateTimeString()
            ]);
            
        } catch (Exception $e) {
            \Log::error("Error getting current speed for {$unitId}: " . $e->getMessage());
            return response()->json([
                'error' => 'Failed to get current speed',
                'message' => $e->getMessage()
            ], 500);
        }
    }
}