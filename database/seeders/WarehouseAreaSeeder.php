<?php

namespace Database\Seeders;

use App\Models\WarehouseArea;
use Illuminate\Database\Seeder;

class WarehouseAreaSeeder extends Seeder
{
    public function run(): void
    {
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
    }
}