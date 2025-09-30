<?php

namespace App\Http\Controllers;

use App\Models\WarehouseArea;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class WarehouseAreaController extends Controller
{
    public function index()
    {
        $areas = WarehouseArea::all();
        return view('warehouse.areas', compact('areas'));
    }
    
    public function getAreasGeoJson()
    {
        $areas = WarehouseArea::all();
        
        $geoJson = [
            'type' => 'FeatureCollection',
            'features' => []
        ];
        
        foreach ($areas as $area) {
            $geoJson['features'][] = [
                'type' => 'Feature',
                'properties' => [
                    'id' => $area->id,
                    'name' => $area->name,
                    'type' => $area->type,
                    'color' => $area->color,
                ],
                'geometry' => $area->geojson,
            ];
        }
        
        return response()->json($geoJson);
    }
    
    public function create()
    {
        return view('warehouse.create');
    }
    
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'type' => 'required|string|max:50',
            'color' => 'nullable|string|max:20',
            'geojson' => 'required|json',
        ]);
        
        $validated['geojson'] = json_decode($validated['geojson'], true);
        
        // Create temporary area to check intersection
        $tempArea = new WarehouseArea($validated);
        $intersecting = $tempArea->intersectsWithExisting();
        
        if ($intersecting->isNotEmpty()) {
            $overlapDetails = $tempArea->getOverlapDetails();
            $errorMessage = 'Warehouse area intersects with existing areas: ';
            
            foreach ($overlapDetails as $overlap) {
                $errorMessage .= "\n- {$overlap->name} ({$overlap->overlap_percentage}% overlap)";
            }
            
            throw ValidationException::withMessages([
                'geojson' => [$errorMessage]
            ]);
        }
        
        WarehouseArea::create($validated);
        
        return redirect()->route('warehouse.areas')
            ->with('success', 'Warehouse area created successfully');
    }
    
    public function edit(WarehouseArea $area)
    {
        return view('warehouse.edit', compact('area'));
    }
    
    public function update(Request $request, WarehouseArea $area)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'type' => 'required|string|max:50',
            'color' => 'nullable|string|max:20',
            'geojson' => 'required|json',
        ]);
        
        $validated['geojson'] = json_decode($validated['geojson'], true);
        
        // Check intersection excluding current area
        $tempArea = new WarehouseArea($validated);
        $intersecting = $tempArea->intersectsWithExisting($area->id);
        
        if ($intersecting->isNotEmpty()) {
            $overlapDetails = $tempArea->getOverlapDetails($area->id);
            $errorMessage = 'Updated area would intersect with existing areas: ';
            
            foreach ($overlapDetails as $overlap) {
                $errorMessage .= "\n- {$overlap->name} ({$overlap->overlap_percentage}% overlap)";
            }
            
            throw ValidationException::withMessages([
                'geojson' => [$errorMessage]
            ]);
        }
        
        $area->update($validated);
        
        return redirect()->route('warehouse.areas')
            ->with('success', 'Warehouse area updated successfully');
    }
    
    public function destroy(WarehouseArea $area)
    {
        $area->delete();
        
        return redirect()->route('warehouse.areas')
            ->with('success', 'Warehouse area deleted successfully');
    }

    /**
     * API endpoint to check intersection before saving
     */
    public function checkIntersection(Request $request)
    {
        $request->validate([
            'geojson' => 'required|string',
            'exclude_id' => 'nullable|integer'
        ]);

        $geojsonData = json_decode($request->geojson, true);
        $tempArea = new WarehouseArea(['geojson' => $geojsonData]);
        
        $intersecting = $tempArea->intersectsWithExisting($request->exclude_id);
        
        if ($intersecting->isNotEmpty()) {
            $overlapDetails = $tempArea->getOverlapDetails($request->exclude_id);
            
            return response()->json([
                'intersects' => true,
                'intersecting_areas' => $intersecting->toArray(),
                'overlap_details' => $overlapDetails->toArray()
            ]);
        }

        return response()->json(['intersects' => false]);
    }
}