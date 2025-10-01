<?php

namespace Database\Seeders;

use App\Models\WarehouseArea;
use Illuminate\Database\Seeder;

class WarehouseAreaSeeder extends Seeder
{
    public function run(): void
    {
        // Main Warehouse A (Storage Area)
        WarehouseArea::create([
            'name' => 'Warehouse A',
            'type' => 'storage',
            'color' => '#9C27B0',
            'geojson' => [
                'type' => 'Polygon',
                'coordinates' => [[
                    [112.81640, -7.62680],
                    [112.81730, -7.62680],
                    [112.81730, -7.62780],
                    [112.81640, -7.62780],
                    [112.81640, -7.62680]
                ]]
            ]
        ]);
        
        // Loading Bay
        WarehouseArea::create([
            'name' => 'Loading Bay',
            'type' => 'loading',
            'color' => '#FF9800',
            'geojson' => [
                'type' => 'Polygon',
                'coordinates' => [[
                    [112.81620, -7.62700],
                    [112.81640, -7.62700],
                    [112.81640, -7.62740],
                    [112.81620, -7.62740],
                    [112.81620, -7.62700]
                ]]
            ]
        ]);
        
        // Warehouse B (Additional Storage)
        WarehouseArea::create([
            'name' => 'Warehouse B',
            'type' => 'storage',
            'color' => '#2196F3',
            'geojson' => [
                'type' => 'Polygon',
                'coordinates' => [[
                    [112.81740, -7.62680],
                    [112.81820, -7.62680],
                    [112.81820, -7.62750],
                    [112.81740, -7.62750],
                    [112.81740, -7.62680]
                ]]
            ]
        ]);
        
        // Production Area
        WarehouseArea::create([
            'name' => 'Production Area',
            'type' => 'production',
            'color' => '#4CAF50',
            'geojson' => [
                'type' => 'Polygon',
                'coordinates' => [[
                    [112.81640, -7.62600],
                    [112.81730, -7.62600],
                    [112.81730, -7.62670],
                    [112.81640, -7.62670],
                    [112.81640, -7.62600]
                ]]
            ]
        ]);
        
        // Quality Control Area
        WarehouseArea::create([
            'name' => 'Quality Control',
            'type' => 'quality',
            'color' => '#FF5722',
            'geojson' => [
                'type' => 'Polygon',
                'coordinates' => [[
                    [112.81590, -7.62640],
                    [112.81620, -7.62640],
                    [112.81620, -7.62700],
                    [112.81590, -7.62700],
                    [112.81590, -7.62640]
                ]]
            ]
        ]);

        // Rumah Nio (GPS Real Area) - Updated with correct coordinates
        WarehouseArea::create([
            'name' => 'rumah nio',
            'type' => 'loading',
            'color' => '#E91E63',
            'geojson' => [
                'type' => 'Polygon',
                'coordinates' => [[
                    [110.36685, -6.991497],
                    [110.366732, -6.990768],
                    [110.366367, -6.988995],
                    [110.366828, -6.988835],
                    [110.367054, -6.989634],
                    [110.36758, -6.991156],
                    [110.367739, -6.992261],
                    [110.367032, -6.992168],
                    [110.36685, -6.991497]
                ]]
            ]
        ]);

        // Rumah Nio B (Extension Area)
        WarehouseArea::create([
            'name' => 'rumah nio B',
            'type' => 'packaging',
            'color' => '#673AB7',
            'geojson' => [
                'type' => 'Polygon',
                'coordinates' => [[
                    [110.36328, -6.987964],
                    [110.366314, -6.988931],
                    [110.366614, -6.990326],
                    [110.362558, -6.990549],
                    [110.362376, -6.990177],
                    [110.362376, -6.989495],
                    [110.362711, -6.988688],
                    [110.36328, -6.987964]
                ]]
            ]
        ]);

        // Rumah Nio C (Maintenance Area)
        WarehouseArea::create([
            'name' => 'rumah nio c',
            'type' => 'maintenance',
            'color' => '#009688',
            'geojson' => [
                'type' => 'Polygon',
                'coordinates' => [[
                    [110.367161, -6.989229],
                    [110.367773, -6.990709],
                    [110.368094, -6.992477],
                    [110.368266, -6.993457],
                    [110.368951, -6.992387],
                    [110.368972, -6.991408],
                    [110.368478, -6.989938],
                    [110.367941, -6.988362],
                    [110.366861, -6.988164],
                    [110.367161, -6.989229]
                ]]
            ]
        ]);
    }
}