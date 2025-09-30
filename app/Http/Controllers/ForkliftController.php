<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Forklift;
use App\Models\ForkliftLocation;
use Illuminate\Http\Request;

class ForkliftController extends Controller
{
    // Implementation as provided earlier
    public function getPositions()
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

        // Get last 24 hours of location data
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
            $areaLocations = $todayLocations->where('area_id', $forklift->current_area_id);
            if ($areaLocations->count() > 0) {
                // Find the most recent continuous session in this area
                $latestAreaEntry = $areaLocations->last();
                $now = now();
                
                // Calculate time from last entry to current time for ongoing session
                if ($latestAreaEntry) {
                    $diff = $latestAreaEntry->created_at->diff($now);
                    $timeInArea = sprintf('%02d:%02d:%02d', $diff->h, $diff->i, $diff->s);
                }
                
                // Alternative: calculate total time spent in area today
                if ($areaLocations->count() > 1) {
                    $firstInArea = $areaLocations->first()->created_at;
                    $lastInArea = $areaLocations->last()->created_at;
                    $totalDiff = $firstInArea->diff($lastInArea);
                    
                    // Use the longer duration (current session vs total time)
                    if ($totalDiff->h > $diff->h || ($totalDiff->h == $diff->h && $totalDiff->i > $diff->i)) {
                        $timeInArea = sprintf('%02d:%02d:%02d', $totalDiff->h, $totalDiff->i, $totalDiff->s);
                    }
                }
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

        // Calculate operation hours (simplified - based on active forklifts)
        $operationHours = $activeForklifts * 8; // Assume 8 hours per active forklift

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
}