<?php

namespace Database\Seeders;

use App\Models\Forklift;
use App\Models\ForkliftLocation;
use App\Models\WarehouseArea;
use Illuminate\Database\Seeder;

class ForkliftSeeder extends Seeder
{
    public function run(): void
    {
        // Create forklift FL-001 without pre-assigning area
        $forklift1 = Forklift::create([
            'unit_id' => 'FL-001',
            'operator' => 'Wetan',
            'status' => 'active',
            'current_speed' => 3.2,
            'avg_speed' => 2.8,
            'last_active_at' => now(),
            // No area assigned initially
        ]);
        
        // Location for FL-001
        $location1 = [
            'latitude' => -7.6271899545691,
            'longitude' => 112.81674775838,
            'speed' => 3.2,
            'heading' => 45,
            'is_stopped' => false,
        ];
        
        // Create forklift FL-002 without pre-assigning area
        $forklift2 = Forklift::create([
            'unit_id' => 'FL-002',
            'operator' => 'Syuhada',
            'status' => 'idle',
            'current_speed' => 0,
            'avg_speed' => 2.1,
            'last_active_at' => now(),
            // No area assigned initially
        ]);
        
        // Location for FL-002
        $location2 = [
            'latitude' => -7.6273731224868,
            'longitude' => 112.81633542984,
            'speed' => 0,
            'heading' => 0,
            'is_stopped' => true,
        ];
        
        // Create forklift FL-003
        $forklift3 = Forklift::create([
            'unit_id' => 'FL-003',
            'operator' => 'Ramli',
            'status' => 'active',
            'current_speed' => 2.5,
            'avg_speed' => 3.2,
            'last_active_at' => now(),
        ]);
        
        // Location for FL-003
        $location3 = [
            'latitude' => -7.6274567890123,
            'longitude' => 112.81712345678,
            'speed' => 2.5,
            'heading' => 90,
            'is_stopped' => false,
        ];
        
        // Determine area based on coordinates for each forklift
        $this->determineAndAssignArea($forklift1, $location1);
        $this->determineAndAssignArea($forklift2, $location2);
        $this->determineAndAssignArea($forklift3, $location3);
    }
    
    /**
     * Determine which warehouse area the forklift is in and assign it
     */
    private function determineAndAssignArea(Forklift $forklift, array $location): void
    {
        // Find all areas
        $areas = WarehouseArea::all();
        $areaId = null;
        
        // Check each area to see if the forklift is inside
        foreach ($areas as $area) {
            if ($this->isPointInArea(
                $location['latitude'], 
                $location['longitude'], 
                $area->geojson
            )) {
                $areaId = $area->id;
                break;
            }
        }
        
        // Update the forklift with the area ID (might be null if not in any area)
        $forklift->update(['current_area_id' => $areaId]);
        
        // Create the location record with the area ID
        ForkliftLocation::create([
            'forklift_id' => $forklift->id,
            'latitude' => $location['latitude'],
            'longitude' => $location['longitude'],
            'speed' => $location['speed'],
            'heading' => $location['heading'],
            'is_stopped' => $location['is_stopped'],
            'area_id' => $areaId,
        ]);
    }
    
    /**
     * Check if a point is inside a polygon using ray casting algorithm
     */
    private function isPointInArea(float $lat, float $lng, ?array $geojson): bool
    {
        // If no geojson, definitely not in this area
        if (!$geojson || !isset($geojson['coordinates'][0])) {
            return false;
        }
        
        $point = ['coordinates' => [$lng, $lat]];
        $inside = false;
        
        $coordinates = $geojson['coordinates'][0];
        for ($i = 0, $j = count($coordinates) - 1; $i < count($coordinates); $j = $i++) {
            $xi = $coordinates[$i][0];
            $yi = $coordinates[$i][1];
            $xj = $coordinates[$j][0];
            $yj = $coordinates[$j][1];
            
            $intersect = (($yi > $lat) !== ($yj > $lat))
                && ($lng < ($xj - $xi) * ($lat - $yi) / ($yj - $yi) + $xi);
                
            if ($intersect) {
                $inside = !$inside;
            }
        }
        
        return $inside;
    }
}