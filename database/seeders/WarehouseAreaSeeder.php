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
    }
}