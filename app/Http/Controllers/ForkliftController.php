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

    public function getStats($unitId)
    {
        // As implemented earlier
    }

    public function getOverview()
    {
        // As implemented earlier
    }
}