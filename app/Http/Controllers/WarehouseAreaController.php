<?php

namespace App\Http\Controllers;

use App\Models\WarehouseArea;
use Illuminate\Http\Request;

class WarehouseAreaController extends Controller
{
    /**
     * Display a listing of warehouse areas
     */
    public function index()
    {
        $areas = WarehouseArea::all();
        return view('warehouse.areas', compact('areas'));
    }
    
    /**
     * Return warehouse areas as GeoJSON for the map
     */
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
    
    /**
     * Show the form for creating a new warehouse area
     */
    public function create()
    {
        return view('warehouse.create');
    }
    
    /**
     * Store a newly created warehouse area
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'type' => 'required|string|max:50',
            'color' => 'nullable|string|max:20',
            'geojson' => 'required|json',
        ]);
        
        // Convert JSON string to array for storage
        $validated['geojson'] = json_decode($validated['geojson'], true);
        
        WarehouseArea::create($validated);
        
        return redirect()->route('warehouse.areas')
            ->with('success', 'Warehouse area created successfully');
    }
    
    /**
     * Show the form for editing the warehouse area
     */
    public function edit(WarehouseArea $area)
    {
        return view('warehouse.edit', compact('area'));
    }
    
    /**
     * Update the warehouse area
     */
    public function update(Request $request, WarehouseArea $area)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'type' => 'required|string|max:50',
            'color' => 'nullable|string|max:20',
            'geojson' => 'required|json',
        ]);
        
        // Convert JSON string to array for storage
        $validated['geojson'] = json_decode($validated['geojson'], true);
        
        $area->update($validated);
        
        return redirect()->route('warehouse.areas')
            ->with('success', 'Warehouse area updated successfully');
    }
    
    /**
     * Remove the warehouse area
     */
    public function destroy(WarehouseArea $area)
    {
        $area->delete();
        
        return redirect()->route('warehouse.areas')
            ->with('success', 'Warehouse area deleted successfully');
    }
}