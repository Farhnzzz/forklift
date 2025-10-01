<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Forklift;
use App\Models\ForkliftLocation;
use App\Services\GpsTrackerService;
use Illuminate\Http\Request;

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
        // Sync fresh GPS data before returning positions
        $this->syncAllForkliftData();
        
        // Build query with optional warehouse filter
        $query = Forklift::with(['latestLocation', 'currentArea']);
        
        // Apply warehouse filter if provided
        if ($request->has('warehouse_id') && $request->warehouse_id !== '') {
            $query->where('current_area_id', $request->warehouse_id);
        }
        
        // Get forklifts with necessary relationships in a single query
        $forklifts = $query->get();
        
        return response()->json($forklifts->map(function ($forklift) {
            $location = $forklift->latestLocation;
            
            // Always ensure the area information is included
            $areaName = $forklift->currentArea ? $forklift->currentArea->name : null;
            
            // Use GPS coordinates from forklift table (most current) or fall back to location table
            $latitude = $forklift->current_latitude ?? ($location ? $location->latitude : 0);
            $longitude = $forklift->current_longitude ?? ($location ? $location->longitude : 0);
            $speed = $forklift->current_speed ?? ($location ? $location->speed : 0);
            $heading = $location ? $location->heading : 0;
            
            // Log for debugging with GPS coordinates
            \Log::info("Sending forklift data: {$forklift->unit_id}, GPS coords: {$latitude}, {$longitude}, area: {$areaName}");
            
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
            } catch (\Exception $e) {
                \Log::error("Error syncing forklift {$forklift->unit_id}: " . $e->getMessage());
            }
        }
    }

    /**
     * Sync GPS data for a single forklift
     */
    private function syncForkliftData($forklift)
    {
        if (!$forklift->gps_device_id) {
            return;
        }

        // Get GPS data with cache (1 minute cache)
        $gpsData = $this->gpsService->getCachedDeviceData($forklift->gps_device_id, 1);
        
        if (!$gpsData) {
            // Mark as offline if no GPS data
            $forklift->update(['status' => 'offline']);
            return;
        }

        // Transform the data
        $transformedData = $this->gpsService->transformGpsData($gpsData, $forklift->gps_device_id);
        
        if (!$transformedData || !$transformedData['latitude'] || !$transformedData['longitude']) {
            return;
        }

        // Check if this is new data (avoid duplicates)
        $latestLocation = $forklift->latestLocation;
        if ($latestLocation && 
            abs($latestLocation->latitude - $transformedData['latitude']) < 0.0001 &&
            abs($latestLocation->longitude - $transformedData['longitude']) < 0.0001 &&
            $latestLocation->created_at > now()->subMinutes(1)) {
            
            return; // No new data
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
            'raw_gps_data' => $transformedData['raw_data']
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
        
        // Create location record
        $location = ForkliftLocation::create([
            'forklift_id' => $forklift->id,
            'latitude' => $validated['latitude'],
            'longitude' => $validated['longitude'],
            'speed' => $validated['speed'] ?? 0,
            'heading' => $validated['heading'] ?? 0,
            'is_stopped' => ($validated['speed'] ?? 0) < 0.5, // Consider stopped if speed < 0.5 km/h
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
            } catch (\Exception $e) {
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

        // Try to get fresh GPS track history if device ID is available
        if ($forklift->gps_device_id) {
            try {
                $gpsTrackHistory = $this->gpsService->getDeviceTrackHistory($forklift->gps_device_id, 24);
                
                if (!empty($gpsTrackHistory)) {
                    return response()->json($gpsTrackHistory);
                }
            } catch (\Exception $e) {
                \Log::error("Error fetching GPS track history for {$unitId}: " . $e->getMessage());
            }
        }

        // Fallback to database records
        $locations = ForkliftLocation::where('forklift_id', $forklift->id)
            ->where('created_at', '>=', now()->subHours(24))
            ->orderBy('created_at', 'asc')
            ->get(['latitude', 'longitude', 'speed', 'created_at']);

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
            ->whereDate('created_at', today())
            ->orderBy('created_at', 'asc')
            ->get();

        // Calculate journey time
        $journeyTime = '00:00:00';
        if ($todayLocations->count() > 1) {
            $startTime = $todayLocations->first()->created_at;
            $endTime = $todayLocations->last()->created_at;
            $diff = $startTime->diff($endTime);
            $journeyTime = sprintf('%02d:%02d:%02d', $diff->h, $diff->i, $diff->s);
        }

        // Calculate average speed
        $averageSpeed = $todayLocations->where('speed', '>', 0)->avg('speed') ?: 0;

        // Count stops (locations where speed is near 0)
        $stopsCount = $todayLocations->where('is_stopped', true)->count();

        // Current area info
        $currentArea = $forklift->currentArea ? $forklift->currentArea->name : 'Unknown';
        
        // Time in current area (improved calculation)
        $timeInArea = '00:00:00';
        if ($forklift->current_area_id) {
            $areaLocations = $todayLocations->where('area_id', $forklift->current_area_id)
                ->sortBy('created_at');
            
            if ($areaLocations->count() > 0) {
                // Calculate total time spent in this area today
                $firstInArea = $areaLocations->first()->created_at;
                
                // If forklift is still in the same area, calculate time until now
                // Otherwise, calculate time until last record in area
                $endTime = now(); // Current time (assuming still in area)
                
                $totalMinutes = $firstInArea->diffInMinutes($endTime);
                $hours = intval($totalMinutes / 60);
                $minutes = $totalMinutes % 60;
                $seconds = 0; // We don't track seconds precisely
                
                $timeInArea = sprintf('%02d:%02d:%02d', $hours, $minutes, $seconds);
            }
        }

        // Area stops
        $areaStops = $forklift->current_area_id ? 
            $todayLocations->where('area_id', $forklift->current_area_id)->where('is_stopped', true)->count() : 0;

        $stats = [
            'journey_time' => $journeyTime,
            'average_speed' => round($averageSpeed, 3),
            'current_speed' => $forklift->current_speed ?: 0,
            'stops_count' => $stopsCount,
            'current_area' => $currentArea,
            'time_in_area' => $timeInArea,
            'area_stops' => $areaStops
        ];
        
        // Log stats for debugging
        \Log::info("Forklift stats for {$unitId}:", $stats);
        
        return response()->json($stats);
    }

    public function getOverview()
    {
        $activeForklifts = Forklift::where('status', 'active')->count();
        $warehouseAreas = \App\Models\WarehouseArea::count();
        
        // Get today's total stops across all forklifts
        $totalStops = ForkliftLocation::whereDate('created_at', today())
            ->where('is_stopped', true)
            ->count();

        // Calculate operation hours based on actual movement/activity
        $operationHours = $this->calculateOperationTime();

        // System uptime (mock value)
        $systemUptime = 99.2;

        return response()->json([
            'active_forklifts' => $activeForklifts,
            'warehouse_areas' => $warehouseAreas,
            'total_stops' => $totalStops,
            'operation_hours' => $operationHours,
            'system_uptime' => $systemUptime
        ]);
    }

    /**
     * Calculate actual operation time based on forklift activity
     */
    private function calculateOperationTime()
    {
        try {
            // Get all forklifts
            $forklifts = Forklift::all();
            $totalOperationMinutes = 0;

            foreach ($forklifts as $forklift) {
                // Get today's location records for this forklift, ordered by time
                $locations = ForkliftLocation::where('forklift_id', $forklift->id)
                    ->whereDate('created_at', today())
                    ->orderBy('created_at')
                    ->get();

                if ($locations->count() < 2) {
                    continue; // Need at least 2 records to calculate time
                }

                // Calculate operation time based on movement (speed > 0) or activity
                $operationMinutes = 0;
                $previousTime = null;

                foreach ($locations as $location) {
                    if ($previousTime) {
                        $intervalMinutes = $previousTime->diffInMinutes($location->created_at);
                        
                        // Count as operation time if:
                        // 1. Speed > 0.1 km/h (forklift is moving)
                        // 2. OR there's any GPS activity (coordinates changed)
                        if ($location->speed > 0.1 || $this->hasMovement($location, $locations)) {
                            $operationMinutes += $intervalMinutes;
                        }
                    }
                    $previousTime = $location->created_at;
                }

                $totalOperationMinutes += $operationMinutes;
            }

            // Convert to hours and round to 1 decimal place
            $operationHours = round($totalOperationMinutes / 60, 1);
            
            // Ensure minimum operation time if there's activity
            if ($totalOperationMinutes > 0 && $operationHours < 0.1) {
                $operationHours = 0.1;
            }

            return $operationHours;

        } catch (\Exception $e) {
            \Log::error('Error calculating operation time: ' . $e->getMessage());
            
            // Fallback: calculate based on time span of activity
            $firstActivity = ForkliftLocation::whereDate('created_at', today())
                ->orderBy('created_at')
                ->first();
                
            $lastActivity = ForkliftLocation::whereDate('created_at', today())
                ->orderBy('created_at', 'desc')
                ->first();

            if ($firstActivity && $lastActivity) {
                $totalMinutes = $firstActivity->created_at->diffInMinutes($lastActivity->created_at);
                return round($totalMinutes / 60, 1);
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
        } catch (\Exception $e) {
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
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'device_id' => $deviceId,
                'error' => $e->getMessage()
            ], 500);
        }
    }
}